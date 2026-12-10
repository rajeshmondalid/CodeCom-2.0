<?php
require dirname(__DIR__) . '/app/Admin/require_admin.php';
require_once __DIR__ . '/config.php';
header('Cache-Control: no-store');
require dirname(__DIR__) . '/app/Volunteer/access.php';

$_SESSION['volunteer_admin_csrf'] ??= bin2hex(random_bytes(32));
$csrf = $_SESSION['volunteer_admin_csrf'];
$catalog = volunteerFeatureCatalog();
$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!is_string($_POST['csrf'] ?? null) || !hash_equals($csrf, $_POST['csrf'])) {
        http_response_code(403);
        $error = 'The form expired. Refresh the page and try again.';
    } else {
        $volunteerId = filter_var($_POST['volunteer_id'] ?? null, FILTER_VALIDATE_INT);
        $status = is_string($_POST['portal_status'] ?? null) ? $_POST['portal_status'] : '';
        $roleName = is_string($_POST['role_name'] ?? null) ? trim($_POST['role_name']) : '';
        $selected = is_array($_POST['permissions'] ?? null) ? $_POST['permissions'] : [];
        $permissions = array_values(array_intersect(array_keys($catalog), $selected));
        if (!$volunteerId || !in_array($status, ['pending', 'active', 'suspended'], true)
            || $roleName === '' || strlen($roleName) > 80) {
            $error = 'Choose a valid status and role name.';
        } else {
            try {
                $update = $pdo->prepare('UPDATE volunteer_registrations
                    SET portal_status = ?, role_name = ?, permissions = ? WHERE id = ?');
                $update->execute([$status, $roleName, json_encode($permissions), $volunteerId]);
                $message = 'Volunteer access updated.';
            } catch (PDOException $exception) {
                error_log('Volunteer access update failed (SQLSTATE ' . $exception->getCode() . ').');
                $error = 'Access could not be updated. Confirm migration 009 has been applied.';
            }
        }
    }
}

$volunteers = [];
$loadError = false;
try {
    $statement = $pdo->query('SELECT id, full_name, department, roll_number, college_name,
        mobile_number, email, portal_status, role_name, permissions, last_login_at, created_at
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
            <p>Approve portal accounts and assign exactly which features each volunteer can use. Passwords are never shown.</p>
        </header>

        <?php if ($message): ?><p class="volunteers-message" role="status"><?= htmlspecialchars($message) ?></p><?php endif; ?>
        <?php if ($error): ?><p class="volunteers-message volunteers-error" role="alert"><?= htmlspecialchars($error) ?></p><?php endif; ?>

        <?php if ($loadError): ?>
            <p class="volunteers-message" role="alert">Applications are unavailable. Confirm that database migration 008 has been applied.</p>
        <?php elseif (!$volunteers): ?>
            <p class="volunteers-message">No volunteer applications have been submitted yet.</p>
        <?php else: ?>
            <p class="volunteers-count">Showing <?= count($volunteers) ?><?= count($volunteers) === 500 ? ' (latest 500)' : '' ?> applications.</p>
            <div class="volunteer-admin-list">
                <?php foreach ($volunteers as $volunteer): $assigned = volunteerPermissions($volunteer['permissions']); ?>
                    <article class="volunteer-admin-card">
                        <header>
                            <div><h2><?= htmlspecialchars($volunteer['full_name']) ?></h2><p><?= htmlspecialchars($volunteer['department']) ?> · <?= htmlspecialchars($volunteer['roll_number']) ?></p></div>
                            <span class="volunteer-status volunteer-status-<?= htmlspecialchars($volunteer['portal_status']) ?>"><?= htmlspecialchars(ucfirst($volunteer['portal_status'])) ?></span>
                        </header>
                        <div class="volunteer-meta">
                            <span><a href="mailto:<?= htmlspecialchars($volunteer['email']) ?>"><?= htmlspecialchars($volunteer['email']) ?></a></span>
                            <span><a href="tel:<?= htmlspecialchars($volunteer['mobile_number']) ?>"><?= htmlspecialchars($volunteer['mobile_number']) ?></a></span>
                            <span><?= htmlspecialchars($volunteer['college_name']) ?></span>
                        </div>
                        <form method="post" class="volunteer-access-form">
                            <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf) ?>">
                            <input type="hidden" name="volunteer_id" value="<?= (int) $volunteer['id'] ?>">
                            <div class="volunteer-access-basics">
                                <label>Portal status
                                    <select name="portal_status">
                                        <?php foreach (['pending', 'active', 'suspended'] as $status): ?>
                                            <option value="<?= $status ?>" <?= $volunteer['portal_status'] === $status ? 'selected' : '' ?>><?= ucfirst($status) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </label>
                                <label>Role name
                                    <input name="role_name" maxlength="80" value="<?= htmlspecialchars($volunteer['role_name']) ?>" required>
                                </label>
                            </div>
                            <fieldset><legend>Feature access</legend><div class="permission-grid">
                                <?php foreach ($catalog as $key => [$label, $description]): ?>
                                    <label><input type="checkbox" name="permissions[]" value="<?= htmlspecialchars($key) ?>" <?= in_array($key, $assigned, true) ? 'checked' : '' ?>> <span><strong><?= htmlspecialchars($label) ?></strong><small><?= htmlspecialchars($description) ?></small></span></label>
                                <?php endforeach; ?>
                            </div></fieldset>
                            <footer><small>Last login: <?= htmlspecialchars($volunteer['last_login_at'] ?: 'Never') ?></small><button type="submit">Save access</button></footer>
                        </form>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </main>
</body>
</html>
