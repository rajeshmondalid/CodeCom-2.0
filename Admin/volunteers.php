<?php
require dirname(__DIR__) . '/app/Admin/require_admin.php';
require_once __DIR__ . '/config.php';
header('Cache-Control: no-store');

$volunteers = [];
$loadError = false;
try {
    $statement = $pdo->query('SELECT id, full_name, department, roll_number, college_name,
        mobile_number, email, created_at
        FROM volunteer_registrations ORDER BY created_at DESC, id DESC LIMIT 500');
    $volunteers = $statement->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $exception) {
    $loadError = true;
    error_log('Volunteer applications page load failed (SQLSTATE ' . $exception->getCode() . ').');
}

$title = 'Volunteer applications // Admin';
require __DIR__ . '/partials/common.php';
?>
<body class="volunteers-page">
    <?php require __DIR__ . '/partials/sidebar.php'; ?>
    <main class="volunteers-content">
        <nav class="volunteers-nav" aria-label="Admin navigation">
            <a href="index.php">&larr; Admin dashboard</a>
            <a href="settings.php#volunteers">Volunteer settings</a>
        </nav>
        <header class="volunteers-heading">
            <h1>Volunteer applications</h1>
            <p>Review submitted contact and college details. Passwords are never shown.</p>
        </header>

        <?php if ($loadError): ?>
            <p class="volunteers-message" role="alert">Applications are unavailable. Confirm that database migration 008 has been applied.</p>
        <?php elseif (!$volunteers): ?>
            <p class="volunteers-message">No volunteer applications have been submitted yet.</p>
        <?php else: ?>
            <p class="volunteers-count">Showing <?= count($volunteers) ?><?= count($volunteers) === 500 ? ' (latest 500)' : '' ?> applications.</p>
            <div class="volunteers-table-wrap">
                <table class="volunteers-table">
                    <thead>
                        <tr>
                            <th scope="col">Name</th>
                            <th scope="col">Department</th>
                            <th scope="col">Roll</th>
                            <th scope="col">College</th>
                            <th scope="col">Mobile</th>
                            <th scope="col">Email</th>
                            <th scope="col">Submitted</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($volunteers as $volunteer): ?>
                            <tr>
                                <td><?= htmlspecialchars($volunteer['full_name']) ?></td>
                                <td><?= htmlspecialchars($volunteer['department']) ?></td>
                                <td><?= htmlspecialchars($volunteer['roll_number']) ?></td>
                                <td><?= htmlspecialchars($volunteer['college_name']) ?></td>
                                <td><a href="tel:<?= htmlspecialchars($volunteer['mobile_number']) ?>"><?= htmlspecialchars($volunteer['mobile_number']) ?></a></td>
                                <td><a href="mailto:<?= htmlspecialchars($volunteer['email']) ?>"><?= htmlspecialchars($volunteer['email']) ?></a></td>
                                <td><time><?= htmlspecialchars($volunteer['created_at']) ?></time></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </main>
</body>
</html>
