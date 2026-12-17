<?php
require dirname(__DIR__) . '/app/Admin/require_admin.php';
require_once __DIR__ . '/config.php';
require dirname(__DIR__) . '/app/Volunteer/access.php';
header('Cache-Control: no-store');

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$fields = [
    'full_name' => ['Full name', 120, 'text'],
    'email' => ['Email address', 254, 'email'],
    'department' => ['Department', 120, 'text'],
    'roll_number' => ['Roll number', 80, 'text'],
    'college_name' => ['College name', 160, 'text'],
    'mobile_number' => ['Mobile number', 24, 'tel'],
    'role_name' => ['Role name', 80, 'text'],
];
$statuses = ['pending', 'active', 'suspended'];
try {
    $statement = $pdo->prepare('SELECT full_name, email, department, roll_number, college_name,
        mobile_number, role_name, portal_status, permissions, last_login_at, created_at
        FROM volunteer_registrations WHERE id = ?');
    $statement->execute([$id]);
    $volunteer = $statement->fetch(PDO::FETCH_ASSOC);
} catch (PDOException $exception) {
    error_log('Volunteer edit load failed: ' . $exception->getCode());
    http_response_code(503);
    exit('Volunteer records are unavailable.');
}
if (!$volunteer) {
    http_response_code(404);
    exit('Volunteer not found.');
}

$_SESSION['volunteer_admin_csrf'] ??= bin2hex(random_bytes(32));
$csrf = $_SESSION['volunteer_admin_csrf'];
$grants = volunteerGrants(json_decode($volunteer['permissions'] ?? '[]', true));
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!is_string($_POST['csrf'] ?? null) || !hash_equals($csrf, $_POST['csrf'])) {
        http_response_code(403);
        exit('The form expired. Reload it and try again.');
    }

    $values = [];
    foreach ($fields as $key => [$label, $limit]) {
        $value = $_POST[$key] ?? null;
        $values[$key] = is_string($value) ? trim($value) : '';
        if (!preg_match('/\A[^\p{Cc}]{1,' . $limit . '}\z/u', $values[$key])) {
            $error = $error ?: "$label is required and must be at most $limit characters.";
        }
    }
    $values['email'] = strtolower($values['email']);
    if (!filter_var($values['email'], FILTER_VALIDATE_EMAIL) || strlen($values['email']) > 254) {
        $error = $error ?: 'Enter a valid email address.';
    }
    $digits = preg_replace('/\D+/', '', $values['mobile_number']);
    if (!preg_match('/\A\+?[0-9][0-9 .()\-]*\z/', $values['mobile_number'])
        || !preg_match('/\A[1-9][0-9]{7,14}\z/', $digits)) {
        $error = $error ?: 'Enter a valid mobile number with 8 to 15 digits.';
    }
    $status = $_POST['portal_status'] ?? null;
    if (!in_array($status, $statuses, true)) {
        $error = $error ?: 'Choose a valid portal status.';
        $status = $volunteer['portal_status'];
    }
    $grants = volunteerGrants($_POST['permissions'] ?? []);
    $password = $_POST['password'] ?? '';
    if (!is_string($password) || ($password !== '' && (strlen($password) < 8 || strlen($password) > 72 || str_contains($password, "\0")))) {
        $error = $error ?: 'Use a new password between 8 and 72 bytes.';
    }
    $volunteer = array_replace($volunteer, $values, ['portal_status' => $status]);
    if ($error === '') {
        $values['mobile_number'] = $digits;
        $values['portal_status'] = $status;
        $values['permissions'] = json_encode($grants);
        if ($password !== '') {
            $values['password_hash'] = password_hash($password, PASSWORD_DEFAULT);
        }
        $assignments = implode(', ', array_map(static fn ($key) => "$key = :$key", array_keys($values)));
        try {
            $pdo->prepare("UPDATE volunteer_registrations SET $assignments WHERE id = :id")
                ->execute($values + ['id' => $id]);
            $_SESSION['volunteer_saved'] = true;
            header('Location: volunteers.php', true, 303);
            exit;
        } catch (PDOException $exception) {
            error_log('Volunteer edit save failed: ' . $exception->getCode());
            $error = ($exception->errorInfo[1] ?? null) === 1062
                ? 'That email address is already registered.'
                : 'The volunteer could not be saved. Try again.';
        }
    }
}

$title = 'Edit volunteer // Admin';
require __DIR__ . '/partials/common.php';
?>
<body class="volunteers-page">
<?php require __DIR__ . '/partials/sidebar.php'; ?>
<main class="volunteers-content">
    <header class="portal-heading portal-heading-row">
        <div><h1>Edit volunteer</h1><p><?= htmlspecialchars($volunteer['full_name']) ?></p></div>
        <a href="volunteers.php">Back to volunteers</a>
    </header>
    <?php if ($error): ?><p class="volunteers-message volunteers-error" role="alert"><?= htmlspecialchars($error) ?></p><?php endif; ?>
    <form method="post" class="volunteer-admin-card">
        <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf) ?>">
        <fieldset><legend>Volunteer profile</legend>
        <div class="volunteer-access-basics">
            <?php foreach (array_diff_key($fields, ['role_name' => true]) as $key => [$label, $limit, $type]): ?>
                <label><?= htmlspecialchars($label) ?>
                    <input name="<?= $key ?>" type="<?= $type ?>" maxlength="<?= $limit ?>" value="<?= htmlspecialchars($volunteer[$key]) ?>" required>
                </label>
            <?php endforeach; ?>
        </div>
        </fieldset>
        <fieldset><legend>Portal access</legend>
        <div class="volunteer-access-basics">
            <label>Role name
                <input name="role_name" maxlength="<?= $fields['role_name'][1] ?>" value="<?= htmlspecialchars($volunteer['role_name']) ?>" required>
            </label>
            <label>Portal status
                <select name="portal_status">
                    <?php foreach ($statuses as $status): ?>
                        <option value="<?= $status ?>" <?= $volunteer['portal_status'] === $status ? 'selected' : '' ?>><?= ucfirst($status) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label>New password
                <input type="password" name="password" autocomplete="new-password" minlength="8" maxlength="72" aria-describedby="password-note">
                <small id="password-note">Leave blank to keep the current password.</small>
            </label>
        </div>
        </fieldset>
        <h2>Feature permissions</h2>
        <p>Check the pages and actions this volunteer needs. Any checked action also grants View. Clear all boxes in a row to remove the page and deny direct access. The account must be Active.</p>
        <div class="portal-table-wrap">
            <table class="volunteer-permissions">
                <thead><tr><th scope="col">Feature</th><th scope="col">View</th><th scope="col">Edit</th><th scope="col">Delete</th><th scope="col">Create</th><th scope="col">Reply</th></tr></thead>
                <tbody>
                <?php foreach (volunteerFeatureCatalog() as $feature => [$label]): ?>
                    <tr><th scope="row"><?= htmlspecialchars($label) ?></th>
                        <?php foreach (['view', 'edit', 'delete', 'create', 'reply'] as $action): ?>
                            <td><?php if (in_array($action, volunteerFeatureActions($feature), true)): ?><input type="checkbox" name="permissions[<?= $feature ?>][]" value="<?= $action ?>"
                                aria-label="<?= htmlspecialchars(ucfirst($action) . ' ' . $label) ?>"
                                <?= in_array($action, $grants[$feature] ?? [], true) ? 'checked' : '' ?>><?php else: ?>&mdash;<?php endif; ?></td>
                        <?php endforeach; ?>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <p class="volunteers-count">Registered <?= htmlspecialchars($volunteer['created_at']) ?> · Last sign-in <?= htmlspecialchars($volunteer['last_login_at'] ?: 'Never') ?></p>
        <button type="submit">Save volunteer</button>
    </form>
</main>
</body>
</html>
