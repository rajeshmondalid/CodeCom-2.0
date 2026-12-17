<?php
require dirname(__DIR__) . '/app/Admin/require_admin.php';
require dirname(__DIR__) . '/app/Admin/form_token.php';
require_once __DIR__ . '/config.php';
require dirname(__DIR__) . '/app/Site/certificate_attendance.php';
header('Cache-Control: no-store');

$message = $_SESSION['volunteer_attendance_saved'] ?? false;
unset($_SESSION['volunteer_attendance_saved']);
$error = '';
$volunteers = [];

try {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $id = filter_input(INPUT_POST, 'volunteer_id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $status = $_POST['attendance'] ?? null;
        if (!$id || !is_string($status) || !isset(CERTIFICATE_ATTENDANCE_LABELS[$status])) {
            http_response_code(400);
            exit('Invalid attendance request.');
        }
        $admin = $_SESSION['admin_email'];
        $save = $pdo->prepare(
            'INSERT INTO volunteer_certificate_attendance (volunteer_id, attendance_status, verified_by)
             SELECT id, ?, ? FROM volunteer_registrations WHERE id = ?
             ON DUPLICATE KEY UPDATE attendance_status = ?, verified_by = ?, verified_at = CURRENT_TIMESTAMP'
        );
        $save->execute([$status, $admin, $id, $status, $admin]);
        $_SESSION['volunteer_attendance_saved'] = true;
        header('Location: volunteer_attendance.php#volunteer-' . $id, true, 303);
        exit;
    }
    $volunteers = $pdo->query(
        "SELECT v.id, v.full_name, v.email, v.role_name,
                COALESCE(a.attendance_status, 'unverified') AS attendance_status
         FROM volunteer_registrations v
         LEFT JOIN volunteer_certificate_attendance a ON a.volunteer_id = v.id
         ORDER BY v.full_name, v.id"
    )->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $exception) {
    error_log('Volunteer attendance unavailable: ' . $exception->getCode());
    http_response_code(503);
    $error = 'Volunteer attendance is unavailable. Check that migration 014 has been applied.';
}

$title = 'Organizer attendance';
require __DIR__ . '/partials/common.php';
?>
<body>
<?php require __DIR__ . '/partials/sidebar.php'; ?>
<main class="container">
    <h1>Organizer attendance</h1>
    <p>Mark a volunteer present to unlock their organizer certificate in the volunteer portal.</p>
    <?php if ($message): ?><p role="status">Attendance saved.</p><?php endif; ?>
    <?php if ($error !== ''): ?>
        <p role="alert"><?= htmlspecialchars($error) ?></p>
    <?php elseif (!$volunteers): ?>
        <p>No volunteers have registered yet.</p>
    <?php else: ?>
        <div class="portal-table-wrap">
            <table>
                <thead><tr><th scope="col">Volunteer</th><th scope="col">Role</th><th scope="col">Attendance</th></tr></thead>
                <tbody>
                <?php foreach ($volunteers as $volunteer): ?>
                    <?php $id = (int) $volunteer['id']; ?>
                    <tr id="volunteer-<?= $id ?>">
                        <th scope="row"><?= htmlspecialchars($volunteer['full_name']) ?><br><small><?= htmlspecialchars($volunteer['email']) ?></small></th>
                        <td><?= htmlspecialchars($volunteer['role_name']) ?></td>
                        <td>
                            <form method="post">
                                <input type="hidden" name="admin_token" value="<?= htmlspecialchars($_SESSION['admin_form_token']) ?>">
                                <input type="hidden" name="volunteer_id" value="<?= $id ?>">
                                <select name="attendance" aria-label="Attendance for <?= htmlspecialchars($volunteer['full_name']) ?>">
                                    <?php foreach (CERTIFICATE_ATTENDANCE_LABELS as $value => $label): ?>
                                        <option value="<?= $value ?>" <?= $volunteer['attendance_status'] === $value ? 'selected' : '' ?>><?= $label ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <button type="submit" class="site-button">Save attendance</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</main>
</body>
</html>
