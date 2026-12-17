<?php
require dirname(__DIR__) . '/app/Admin/require_admin.php';
require_once __DIR__ . '/config.php';
header('Cache-Control: no-store');

$volunteers = [];
$loadError = false;
try {
    $volunteers = $pdo->query('SELECT id, full_name, email, department, role_name, portal_status
        FROM volunteer_registrations ORDER BY created_at DESC, id DESC')->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $exception) {
    $loadError = true;
    error_log('Volunteer list failed: ' . $exception->getCode());
}
$title = 'Volunteers // Admin';
require __DIR__ . '/partials/common.php';
?>
<body class="volunteers-page">
<?php require __DIR__ . '/partials/sidebar.php'; ?>
<main class="volunteers-content">
    <header class="volunteers-heading portal-heading-row">
        <div><h1>Volunteers</h1><p>Manage volunteer profiles and feature permissions.</p></div>
        <div><a href="volunteer_attendance.php">Organizer attendance</a> · <a href="settings.php#volunteers">Registration settings</a></div>
    </header>
    <?php if (!empty($_SESSION['volunteer_saved'])): unset($_SESSION['volunteer_saved']); ?>
        <p class="volunteers-message" role="status">Volunteer saved.</p>
    <?php endif; ?>
    <?php if ($loadError): ?>
        <p role="alert">Volunteer records are unavailable. Check migrations 008 and 009.</p>
    <?php elseif (!$volunteers): ?>
        <p>No volunteers have registered yet.</p>
    <?php else: ?>
        <p class="volunteers-count"><?= count($volunteers) ?> registered</p>
        <div class="portal-table-wrap">
            <table class="volunteers-table">
                <thead><tr><th scope="col">Volunteer</th><th scope="col">Department</th><th scope="col">Role</th><th scope="col">Status</th><th scope="col">Actions</th></tr></thead>
                <tbody>
                <?php foreach ($volunteers as $volunteer): ?>
                    <tr>
                        <td><strong><?= htmlspecialchars($volunteer['full_name']) ?></strong><br><?= htmlspecialchars($volunteer['email']) ?></td>
                        <td><?= htmlspecialchars($volunteer['department']) ?></td>
                        <td><?= htmlspecialchars($volunteer['role_name']) ?></td>
                        <td><span class="volunteer-status volunteer-status-<?= htmlspecialchars($volunteer['portal_status']) ?>"><?= htmlspecialchars(ucfirst($volunteer['portal_status'])) ?></span></td>
                        <td><a class="site-button" href="edit_volunteer.php?id=<?= (int) $volunteer['id'] ?>" aria-label="Edit <?= htmlspecialchars($volunteer['full_name']) ?>">Edit</a></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</main>
</body>
</html>
