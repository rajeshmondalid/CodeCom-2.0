<?php
require dirname(__DIR__) . '/app/Admin/require_admin.php';
require __DIR__ . '/config.php';
require dirname(__DIR__) . '/app/Site/certificate_attendance.php';
header('Cache-Control: no-store');

$csrf = $_SESSION['attendance_csrf'] ??= bin2hex(random_bytes(32));
$message = $_SESSION['attendance_message'] ?? '';
unset($_SESSION['attendance_message']);
$error = '';
$available = false;
$teams = [];
$attendance = [];

try {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $token = $_POST['csrf'] ?? null;
        if (!is_string($token) || !hash_equals($csrf, $token)) {
            http_response_code(403);
            exit('Invalid attendance request.');
        }
        $teamId = filter_input(INPUT_POST, 'team_id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $version = $_POST['roster_version'] ?? null;
        $action = $_POST['action'] ?? 'save';
        $statuses = $_POST['attendance'] ?? [];
        if (!$teamId || !is_string($version) || !is_array($statuses)
            || !in_array($action, ['save', 'present', 'absent'], true)) {
            throw new DomainException('Invalid attendance request.');
        }

        $pdo->beginTransaction();
        $select = $pdo->prepare('SELECT * FROM teams WHERE id = ? FOR UPDATE');
        $select->execute([$teamId]);
        $team = $select->fetch(PDO::FETCH_ASSOC);
        $members = $team ? certificateRoster($team) : [];
        if (!$members || !hash_equals(certificateRosterVersion($members), $version)) {
            throw new DomainException('The roster changed. Review the current participants and try again.');
        }

        $save = $pdo->prepare('INSERT INTO certificate_attendance
            (team_id, member_role, member_identity, attendance_status, verified_by) VALUES (?, ?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE member_identity = ?, attendance_status = ?, verified_by = ?, verified_at = CURRENT_TIMESTAMP');
        $clear = $pdo->prepare('DELETE FROM certificate_attendance WHERE team_id = ? AND member_role = ?');
        $admin = $_SESSION['admin_email'];
        foreach ($members as $role => $member) {
            $status = $action === 'save' ? ($statuses[$role] ?? null) : $action;
            if (!is_string($status) || !isset(CERTIFICATE_ATTENDANCE_LABELS[$status])) {
                throw new DomainException('Choose an attendance status for every participant.');
            }
            if ($status === 'unverified') {
                $clear->execute([$teamId, $role]);
            } else {
                $identity = $member['identity'];
                $save->execute([$teamId, $role, $identity, $status, $admin, $identity, $status, $admin]);
            }
        }
        $pdo->commit();
        $_SESSION['attendance_message'] = 'Attendance saved for ' . $team['team_name'] . '.';
        header('Location: manage_certificates.php#team-' . $teamId, true, 303);
        exit;
    }
} catch (DomainException $exception) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    $error = $exception->getMessage();
} catch (PDOException $exception) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    error_log('Certificate attendance save failed: ' . $exception->getCode());
    $error = 'Attendance could not be saved.';
}

try {
    $attendance = loadCertificateAttendance($pdo);
    $teams = $pdo->query('SELECT * FROM teams ORDER BY team_name, id')->fetchAll(PDO::FETCH_ASSOC);
    $available = true;
} catch (PDOException $exception) {
    error_log('Certificate attendance load failed: ' . $exception->getCode());
    $error = 'Attendance is unavailable. Apply the certificate attendance migration to enable verification.';
}

$title = 'Certificates and attendance';
require __DIR__ . '/partials/common.php';
?>
<body>
<?php require __DIR__ . '/partials/sidebar.php'; ?>
<main class="container">
    <h1>Certificates and attendance</h1>
    <p>Mark each participant present or absent. Verified present participants can download their certificates.</p>
    <p><a href="volunteer_attendance.php">Verify organizer attendance</a></p>
    <?php if ($message !== ''): ?><p role="status"><?= htmlspecialchars($message) ?></p><?php endif; ?>
    <?php if ($error !== ''): ?><p role="alert"><?= htmlspecialchars($error) ?></p><?php endif; ?>
    <?php if ($available): ?>
        <p><a class="site-button" href="print_bulk.php" target="_blank" rel="noopener noreferrer">Print verified certificates</a></p>
        <?php if (!$teams): ?><p>No teams are registered.</p><?php endif; ?>
        <?php foreach ($teams as $team): ?>
            <?php
            $id = (int) $team['id'];
            $members = certificateRoster($team, $attendance[$id] ?? []);
            $counts = array_count_values(array_column($members, 'status'));
            ?>
            <article id="team-<?= $id ?>">
                <header>
                    <strong><?= htmlspecialchars($team['team_name']) ?></strong>
                    <small> · <?= $counts['present'] ?? 0 ?> present · <?= $counts['absent'] ?? 0 ?> absent · <?= $counts['unverified'] ?? 0 ?> awaiting verification</small>
                </header>
                <?php if (!$members): ?><p>No participants are listed.</p><?php else: ?>
                <form method="post">
                    <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf) ?>">
                    <input type="hidden" name="team_id" value="<?= $id ?>">
                    <input type="hidden" name="roster_version" value="<?= certificateRosterVersion($members) ?>">
                    <div class="portal-table-wrap" role="region" aria-label="Participant attendance" tabindex="0">
                        <table>
                            <thead><tr><th>Participant</th><th>Attendance</th><th>Certificate</th></tr></thead>
                            <tbody>
                            <?php foreach ($members as $role => $member): ?>
                                <tr>
                                    <td><label for="attendance-<?= $id ?>-<?= $role ?>">
                                        <?= htmlspecialchars($member['name']) ?> <small>(<?= $member['role'] ?>)</small>
                                    </label></td>
                                    <td><select id="attendance-<?= $id ?>-<?= $role ?>" name="attendance[<?= $role ?>]">
                                        <?php foreach (CERTIFICATE_ATTENDANCE_LABELS as $value => $label): ?>
                                            <option value="<?= $value ?>" <?= $member['status'] === $value ? 'selected' : '' ?>><?= $label ?></option>
                                        <?php endforeach; ?>
                                    </select></td>
                                    <td>
                                        <?php if ($member['status'] === 'present'): ?>
                                            <a href="../print_certificate.php?team_id=<?= $id ?>&amp;role=<?= $role ?>" target="_blank" rel="noopener noreferrer">Open certificate</a>
                                        <?php else: ?>
                                            <?= CERTIFICATE_ATTENDANCE_LABELS[$member['status']] ?>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <div class="help-actions">
                        <button type="submit" name="action" value="present" class="help-secondary">Mark all present</button>
                        <button type="submit" name="action" value="absent" class="help-secondary">Mark all absent</button>
                        <button type="submit" name="action" value="save" class="site-button">Save attendance</button>
                    </div>
                </form>
                <?php endif; ?>
            </article>
        <?php endforeach; ?>
    <?php endif; ?>
</main>
</body>
</html>
