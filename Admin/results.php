<?php
$volunteerView = isset($volunteer, $feature);
if (!$volunteerView) {
    require dirname(__DIR__) . '/app/Admin/require_admin.php';
}
require_once __DIR__ . '/config.php';
require dirname(__DIR__) . '/app/Exam/scoring.php';
require dirname(__DIR__) . '/problem_timing.php';
header('Cache-Control: no-store');

$destination = $volunteerView ? '?name=results' : 'results.php';
$exams = $pdo->query('SELECT id, title FROM exams ORDER BY available DESC, id DESC')->fetchAll(PDO::FETCH_KEY_PAIR);
$requestedExam = filter_input(INPUT_GET, 'exam', FILTER_VALIDATE_INT);
$exam = isset($exams[$requestedExam]) ? (int) $requestedExam : (int) array_key_first($exams);
$csrf = $_SESSION['scoring_csrf'] ??= bin2hex(random_bytes(32));
$message = $_SESSION['scoring_message'] ?? '';
unset($_SESSION['scoring_message']);
$error = '';
$official = false;
$teams = [];
$events = [];
$standingsLoaded = false;

try {
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$volunteerView) {
        $token = $_POST['csrf'] ?? null;
        if (!$exam || !is_string($token) || !hash_equals($csrf, $token)) {
            http_response_code(403);
            exit('Invalid scoring request.');
        }
        $pdo->beginTransaction();
        $lock = $pdo->prepare('SELECT available FROM exams WHERE id = ? FOR UPDATE');
        $lock->execute([$exam]);
        $available = $lock->fetchColumn();
        if ($available === false) {
            throw new DomainException('This exam no longer exists.');
        }
        $published = $pdo->prepare('SELECT 1 FROM exam_published_standings WHERE exam_id = ?');
        $published->execute([$exam]);
        if ($published->fetchColumn()) {
            throw new DomainException('Official standings have already been published.');
        }

        $action = $_POST['action'] ?? null;
        if ($action === 'publish') {
            if ((int) $available !== 0) {
                throw new DomainException('Close this exam before publishing the standings.');
            }
            $standings = loadExamStandings($pdo, $exam)['teams'];
            if (array_sum(array_column($standings, 'pending')) > 0) {
                throw new DomainException('Resolve pending scoring incidents before publishing.');
            }
            $pdo->prepare('INSERT INTO exam_published_standings (exam_id, standings) VALUES (?, ?)')
                ->execute([$exam, json_encode($standings, JSON_THROW_ON_ERROR | JSON_INVALID_UTF8_SUBSTITUTE)]);
            $message = 'Official standings published.';
        } elseif (in_array($action, ['deduct', 'dismiss'], true)) {
            $eventId = filter_var($_POST['event_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            $eventQuery = $pdo->prepare("SELECT a.id FROM exam_activity a JOIN teams t ON t.id = a.team_id
                WHERE a.id = ? AND a.exam_id = ? AND a.event_type IN ('tab-hidden', 'screenshot-shortcut', 'copy', 'paste')");
            $eventQuery->execute([$eventId, $exam]);
            if (!$eventQuery->fetchColumn()) {
                throw new DomainException('This scoring incident is unavailable.');
            }
            $deduct = (int) ($action === 'deduct');
            $reviewer = $_SESSION['admin_email'];
            $pdo->prepare('INSERT INTO exam_scoring_reviews (event_id, deduct, reviewed_by)
                VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE deduct = ?, reviewed_by = ?, reviewed_at = NOW()')
                ->execute([$eventId, $deduct, $reviewer, $deduct, $reviewer]);
            $message = $deduct ? 'Deduction applied.' : 'Incident dismissed.';
        } else {
            throw new DomainException('Choose a scoring action.');
        }
        $pdo->commit();
        $_SESSION['scoring_message'] = $message;
        header('Location: results.php?exam=' . $exam, true, 303);
        exit;
    }
} catch (DomainException $exception) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    $error = $exception->getMessage();
} catch (PDOException | JsonException $exception) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    $error = 'Scoring changes could not be saved.';
    error_log('Exam scoring save failed: ' . $exception->getCode());
}

try {
    if ($exam) {
        ['official' => $official, 'teams' => $teams] = loadExamStandings($pdo, $exam);
        if (!$volunteerView && !$official) {
            $eventQuery = $pdo->prepare("SELECT a.id, a.event_type, a.recorded_at, t.team_name, r.deduct
                FROM exam_activity a JOIN teams t ON t.id = a.team_id
                LEFT JOIN exam_scoring_reviews r ON r.event_id = a.id
                WHERE a.exam_id = ? AND a.event_type IN ('tab-hidden', 'screenshot-shortcut', 'copy', 'paste')
                ORDER BY (r.event_id IS NULL AND a.event_type <> 'tab-hidden') DESC, a.id DESC LIMIT 100");
            $eventQuery->execute([$exam]);
            $events = $eventQuery->fetchAll(PDO::FETCH_ASSOC);
        }
        $standingsLoaded = true;
    }
} catch (PDOException | JsonException $exception) {
    $error = 'Standings are unavailable. Check that the exam scoring migration has been applied.';
    error_log('Exam standings read failed: ' . $exception->getCode());
}

$title = 'Exam results';
require __DIR__ . '/partials/common.php';
?>
<body class="results-admin">
<?php if ($volunteerView): ?>
    <?php require dirname(__DIR__) . '/Volunteer/partials/navigation.php'; ?>
<?php else: ?>
    <?php require __DIR__ . '/partials/sidebar.php'; ?>
<?php endif; ?>
<main class="container">
    <h1>Exam results</h1>
    <?php if ($volunteerView && array_intersect(['edit', 'delete'], $volunteer['grants'][$feature])): ?>
        <p><a class="site-button" href="?name=<?= urlencode($feature) ?>&amp;records=1">Manage individual records</a></p>
    <?php endif; ?>
    <?php if ($message !== ''): ?><p role="status"><?= htmlspecialchars($message) ?></p><?php endif; ?>
    <?php if ($error !== ''): ?><p role="alert"><?= htmlspecialchars($error) ?></p><?php endif; ?>
    <?php if ($exams): ?>
        <form method="get" action="<?= htmlspecialchars($destination) ?>">
            <?php if ($volunteerView): ?><input type="hidden" name="name" value="<?= htmlspecialchars($feature) ?>"><?php endif; ?>
            <label for="results-exam">Exam</label>
            <select id="results-exam" name="exam">
                <?php foreach ($exams as $id => $examTitle): ?>
                    <option value="<?= (int) $id ?>" <?= (int) $id === $exam ? 'selected' : '' ?>><?= htmlspecialchars($examTitle) ?></option>
                <?php endforeach; ?>
            </select>
            <button type="submit">View results</button>
        </form>
        <h2><?= $official ? 'Official standings' : 'Provisional standings' ?></h2>
        <?php if ($teams): ?>
            <div class="portal-table-wrap" tabindex="0" role="region" aria-label="Exam standings">
                <table>
                    <thead><tr><th>Rank</th><th>Team</th><th>Solved</th><th>Earned</th><th>Deducted</th><th>Score</th><th>Last solve</th><th>Pending</th></tr></thead>
                    <tbody>
                        <?php foreach ($teams as $team): ?>
                            <tr>
                                <td><?= $team['rank'] ?? '—' ?></td>
                                <td><?= htmlspecialchars($team['team_name']) ?><?= $team['cancelled'] ? ' (cancelled)' : '' ?></td>
                                <td><?= $team['solved'] ?></td><td><?= $team['earned'] ?></td>
                                <td><?= $team['deducted'] ?></td><td><?= $team['score'] ?></td>
                                <td><?= formatSolveDuration($team['last_solve']) ?></td><td><?= $team['pending'] ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
        <?php if (!$volunteerView && !$official && $standingsLoaded): ?>
            <h2>Scoring incidents</h2>
            <p>Pending incidents appear first. For duplicate signals from the same incident, apply one deduction and dismiss the rest.</p>
            <?php if (!$events): ?><p>No scoring incidents recorded.</p><?php else: ?>
                <div class="portal-table-wrap" tabindex="0" role="region" aria-label="Scoring incidents">
                    <table>
                        <thead><tr><th>Recorded</th><th>Team</th><th>Incident</th><th>Status</th><th>Review</th></tr></thead>
                        <tbody>
                            <?php foreach ($events as $event): ?>
                                <?php
                                $type = $event['event_type'];
                                $status = $event['deduct'] !== null
                                    ? ($event['deduct'] ? 'Deducted' : 'Dismissed')
                                    : ($type === 'tab-hidden' ? 'Deducted automatically' : 'Pending');
                                $label = match ($type) {
                                    'tab-hidden' => 'Tab switch',
                                    'screenshot-shortcut' => 'Screenshot signal',
                                    'copy' => 'Blocked copy',
                                    'paste' => 'Blocked paste',
                                };
                                ?>
                                <tr>
                                    <td><?= htmlspecialchars($event['recorded_at']) ?></td>
                                    <td><?= htmlspecialchars($event['team_name']) ?></td>
                                    <td><?= $label ?></td><td><?= $status ?></td>
                                    <td>
                                        <form method="post" action="results.php?exam=<?= $exam ?>">
                                            <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf) ?>">
                                            <input type="hidden" name="event_id" value="<?= (int) $event['id'] ?>">
                                            <button type="submit" name="action" value="deduct">Deduct <?= EXAM_INCIDENT_POINTS[$type] ?></button>
                                            <button type="submit" name="action" value="dismiss">Dismiss</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
            <form method="post" action="results.php?exam=<?= $exam ?>">
                <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf) ?>">
                <p>Close the exam and resolve pending incidents before publishing. Publication saves the official standings.</p>
                <button type="submit" name="action" value="publish">Publish official standings</button>
            </form>
        <?php endif; ?>
    <?php else: ?>
        <p>No exams are available.</p>
    <?php endif; ?>
</main>
</body>
</html>
