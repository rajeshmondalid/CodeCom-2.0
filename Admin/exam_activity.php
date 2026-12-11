<?php
$volunteerView = isset($volunteer, $feature);
if (!$volunteerView) {
    require dirname(__DIR__) . '/app/Admin/require_admin.php';
}
require_once __DIR__ . '/config.php';
require dirname(__DIR__) . '/app/Exam/monitor.php';
header('Cache-Control: no-store');

$idOptions = ['options' => ['min_range' => 1]];
$teamId = filter_var($_GET['team'] ?? null, FILTER_VALIDATE_INT, $idOptions);
$examId = filter_var($_GET['exam'] ?? null, FILTER_VALIDATE_INT, $idOptions);
$teams = $pdo->query('SELECT id, team_name FROM teams ORDER BY team_name, id')->fetchAll(PDO::FETCH_ASSOC);
$exams = $pdo->query('SELECT id, title FROM exams ORDER BY id DESC')->fetchAll(PDO::FETCH_ASSOC);

$csrf = $_SESSION['attempt_reset_csrf'] ??= bin2hex(random_bytes(32));
$message = $_SESSION['attempt_reset_message'] ?? '';
unset($_SESSION['attempt_reset_message']);

$filters = [];
$params = [];
if ($teamId) {
    $filters[] = 'a.team_id = ?';
    $params[] = $teamId;
}
if ($examId) {
    $filters[] = 'a.exam_id = ?';
    $params[] = $examId;
}
$where = $filters ? ' WHERE ' . implode(' AND ', $filters) : '';
$unavailable = false;
try {
    $attemptQuery = $pdo->prepare("SELECT a.id, a.exam_id, a.team_id, a.deadline_at,
        e.title AS exam_title, t.team_name, a.tab_incidents, a.screenshot_signals, a.terminated_at, a.reset_at,
        CASE WHEN a.reset_at IS NOT NULL THEN 'Reset'
             WHEN a.terminated_at IS NOT NULL THEN 'Cancelled'
             WHEN e.available = 1 AND a.deadline_at > NOW() THEN 'Active'
             ELSE 'Closed' END AS attempt_status
        FROM (
            SELECT x.id, x.exam_id, x.team_id, x.deadline_at, m.tab_incidents, m.screenshot_signals,
                m.terminated_at, NULL AS reset_at
            FROM exam_attempts x
            LEFT JOIN exam_monitor m ON m.exam_id = x.exam_id AND m.team_id = x.team_id
            UNION ALL
            SELECT h.attempt_id, h.exam_id, h.team_id, h.deadline_at, h.tab_incidents, h.screenshot_signals,
                h.terminated_at, h.reset_at FROM exam_monitor_history h
        ) a
        LEFT JOIN exams e ON e.id = a.exam_id
        LEFT JOIN teams t ON t.id = a.team_id"
        . $where . ' ORDER BY a.id DESC LIMIT 100');
    $attemptQuery->execute($params);
    $attempts = $attemptQuery->fetchAll(PDO::FETCH_ASSOC);

    $eventQuery = $pdo->prepare('SELECT a.recorded_at, a.exam_id, a.team_id, a.event_type,
        e.title AS exam_title, t.team_name
        FROM exam_activity a
        LEFT JOIN exams e ON e.id = a.exam_id
        LEFT JOIN teams t ON t.id = a.team_id'
        . $where . ' ORDER BY a.id DESC LIMIT 200');
    $eventQuery->execute($params);
    $events = $eventQuery->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $error) {
    $unavailable = true;
    error_log('Exam activity dashboard query failed (SQLSTATE ' . $error->getCode() . ').');
}

$eventNames = [
    'fullscreen-enter' => 'Entered fullscreen', 'fullscreen-exit' => 'Exited fullscreen',
    'tab-hidden' => 'Exam tab hidden', 'focus-lost' => 'Window lost focus',
    'screenshot-shortcut' => 'Screenshot shortcut signal',
    'page-left' => 'Left or reloaded the exam page', 'copy' => 'Blocked copy',
    'cut' => 'Blocked cut', 'paste' => 'Blocked paste', 'drop' => 'Blocked drag and drop',
];
$statusCounts = $unavailable ? [] : array_count_values(array_column($attempts, 'attempt_status'));
$title = 'Team Activities &amp; Attempts | CodeCom';
require __DIR__ . '/partials/common.php';
?>
<body class="activity-page">
    <?php if ($volunteerView): ?>
        <?php require dirname(__DIR__) . '/Volunteer/partials/navigation.php'; ?>
    <?php else: ?>
        <?php require __DIR__ . '/partials/sidebar.php'; ?>
    <?php endif; ?>

    <?php if ($volunteerView && array_intersect(['edit', 'delete'], $volunteer['grants'][$feature])): ?>
        <p><a class="site-button" href="?name=<?= urlencode($feature) ?>&amp;records=1">Manage individual records</a></p>
    <?php endif; ?><main class="container activity-admin">
    <nav class="activity-nav" aria-label="Admin navigation">
        <a href="index.php">&larr; Dashboard</a>
        <?php if (!$volunteerView || in_array('submissions', $volunteer['permission_list'], true)): ?><a href="<?= $volunteerView ? '?name=submissions' : 'submissions.php' ?>">Submissions &rarr;</a><?php endif; ?>
    </nav>
    <header class="activity-heading">
        <div>
            <h1>Team activities &amp; attempts</h1>
            <p>Review exam status, browser signals, and attempt resets.</p>
        </div>
        <?php if (!$unavailable): ?>
            <a class="activity-jump" href="#activity">Jump to browser activity &darr;</a>
        <?php endif; ?>
    </header>
    <?php if ($message !== ''): ?><p class="activity-feedback" role="status"><?= htmlspecialchars($message) ?></p><?php endif; ?>
    <form method="get" class="activity-filters" aria-label="Filter exam records">
        <?php if ($volunteerView): ?><input type="hidden" name="name" value="activities"><?php endif; ?>
        <label for="team">Team
            <select id="team" name="team">
                <option value="">All teams</option>
                <?php foreach ($teams as $team): ?>
                    <option value="<?= (int) $team['id'] ?>" <?= $teamId === (int) $team['id'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($team['team_name']) ?> (#<?= (int) $team['id'] ?>)
                    </option>
                <?php endforeach; ?>
            </select>
        </label>
        <label for="exam">Exam
            <select id="exam" name="exam">
                <option value="">All exams</option>
                <?php foreach ($exams as $exam): ?>
                    <option value="<?= (int) $exam['id'] ?>" <?= $examId === (int) $exam['id'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($exam['title']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </label>
        <div class="activity-filter-actions">
            <button type="submit">Apply filters</button>
            <?php if ($teamId || $examId): ?><a href="<?= $volunteerView ? '?name=activities' : 'exam_activity.php' ?>">Clear</a><?php endif; ?>
        </div>
    </form>

    <?php if ($unavailable): ?>
        <p class="activity-feedback" role="alert">Attempt and activity records are unavailable. Check that the exam monitoring migration has been applied.</p>
    <?php else: ?>
        <section class="activity-panel" aria-labelledby="attempts-heading">
            <header class="activity-panel-heading">
                <div>
                    <h2 id="attempts-heading">Exam attempts</h2>
                    <p><?= count($attempts) ?> shown<?= count($attempts) === 100 ? ' &middot; latest 100' : '' ?></p>
                </div>
                <?php if ($attempts): ?>
                    <ul class="activity-counts" aria-label="Status counts for attempts shown">
                        <li class="activity-badge active"><?= $statusCounts['Active'] ?? 0 ?> active</li>
                        <li class="activity-badge cancelled"><?= $statusCounts['Cancelled'] ?? 0 ?> cancelled</li>
                        <li class="activity-badge"><?= $statusCounts['Closed'] ?? 0 ?> closed</li>
                        <li class="activity-badge"><?= $statusCounts['Reset'] ?? 0 ?> reset</li>
                    </ul>
                <?php endif; ?>
            </header>
            <?php if (!$attempts): ?>
                <p class="activity-empty">No attempts found for these filters.</p>
            <?php else: ?>
                <div class="activity-scroll" role="region" aria-label="Exam attempts table" tabindex="0">
                    <table>
                        <thead><tr><th scope="col">Team / exam</th><th scope="col">Status</th><th scope="col">Deadline</th><th scope="col">Browser signals</th><th scope="col">Manage</th></tr></thead>
                        <tbody>
                            <?php foreach ($attempts as $attempt):
                                $stats = examMonitorSummary($attempt);
                                $viewQuery = http_build_query(['team' => $attempt['team_id'], 'exam' => $attempt['exam_id']]);
                            ?>
                            <tr>
                                <th scope="row">
                                    <?= htmlspecialchars($attempt['team_name'] ?? ('Team #' . $attempt['team_id'])) ?>
                                    <small><?= htmlspecialchars($attempt['exam_title'] ?? ('Exam #' . $attempt['exam_id'])) ?></small>
                                </th>
                                <td><span class="activity-badge <?= strtolower($attempt['attempt_status']) ?>"><?= htmlspecialchars($attempt['attempt_status']) ?></span>
                                    <?php if ($attempt['reset_at']): ?>
                                        <small><?= htmlspecialchars($attempt['reset_at']) ?></small>
                                        <?php if ($attempt['terminated_at']): ?><small>Cancelled before reset</small><?php endif; ?>
                                    <?php elseif ($attempt['terminated_at']): ?><small><?= htmlspecialchars($attempt['terminated_at']) ?></small><?php endif; ?>
                                </td>
                                <td><?= htmlspecialchars($attempt['deadline_at'] ?? 'Not set') ?></td>
                                <td>
                                    <span><?= $stats['tabIncidents'] ?> <?= $stats['tabIncidents'] === 1 ? 'tab incident' : 'tab incidents' ?></span>
                                    <small><?= $stats['warnings'] ?> <?= $stats['warnings'] === 1 ? 'warning' : 'warnings' ?> &middot;
                                        <?= $stats['screenshotSignals'] ?> screenshot <?= $stats['screenshotSignals'] === 1 ? 'signal' : 'signals' ?></small>
                                </td>
                                <td>
                                    <div class="activity-actions">
                                        <a href="?<?= htmlspecialchars(($volunteerView ? 'name=activities&' : '') . $viewQuery) ?>#activity">View activity &rarr;</a>
                                        <?php if (!$attempt['reset_at']): ?>
                                        <?php if (!$volunteerView): ?><form action="delete_attempt.php" method="post" onsubmit="return confirm('Give this team one fresh timed attempt? Browser activity and submissions will be kept.');">
                                            <input type="hidden" name="team_id" value="<?= (int) $attempt['team_id'] ?>">
                                            <input type="hidden" name="exam_id" value="<?= (int) $attempt['exam_id'] ?>">
                                            <input type="hidden" name="attempt_id" value="<?= (int) $attempt['id'] ?>">
                                            <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf) ?>">
                                            <button type="submit" class="secondary outline">Reset attempt</button>
                                        </form><?php endif; ?>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </section>

        <section class="activity-panel" id="activity" aria-labelledby="activity-heading">
            <header class="activity-panel-heading">
                <div>
                    <h2 id="activity-heading">Browser activity</h2>
                    <p><?= count($events) ?> events shown &middot; newest first</p>
                </div>
                <p>Screenshot shortcuts are signals, not confirmed captures.</p>
            </header>
            <?php if (!$events): ?>
                <p class="activity-empty">No browser activity recorded for these filters.</p>
            <?php else: ?>
                <ol class="activity-timeline" aria-label="Events in server time, newest first">
                    <?php foreach ($events as $event):
                        $time = str_replace(' ', 'T', $event['recorded_at']);
                    ?>
                        <li>
                            <div class="activity-event">
                                <strong><?= htmlspecialchars($eventNames[$event['event_type']] ?? $event['event_type']) ?></strong>
                                <small><?= htmlspecialchars($event['team_name'] ?? ('Team #' . $event['team_id'])) ?> &middot;
                                    <?= htmlspecialchars($event['exam_title'] ?? ('Exam #' . $event['exam_id'])) ?></small>
                            </div>
                            <time datetime="<?= htmlspecialchars($time) ?>"><?= htmlspecialchars($event['recorded_at']) ?></time>
                        </li>
                    <?php endforeach; ?>
                </ol>
            <?php endif; ?>
        </section>
    <?php endif; ?>
</main>
</body>
</html>
