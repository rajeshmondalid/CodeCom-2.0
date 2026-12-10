<?php
require dirname(__DIR__) . '/app/Admin/require_admin.php';
require_once __DIR__ . '/config.php';
require dirname(__DIR__) . '/app/Site/settings.php';
require dirname(__DIR__) . '/app/Exam/judge.php';

header('Cache-Control: no-store');
$_SESSION['site_settings_csrf'] ??= bin2hex(random_bytes(32));
$csrf = $_SESSION['site_settings_csrf'];
$message = $_SESSION['site_settings_message'] ?? '';
unset($_SESSION['site_settings_message']);
$error = '';
$settings = null;
$judgeMessage = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $submittedToken = $_POST['csrf'] ?? null;
    if (!is_string($submittedToken) || !hash_equals($csrf, $submittedToken)) {
        http_response_code(403);
        exit('Invalid settings request.');
    }
}

try {
    $settings = readSiteSettings($pdo, true);
} catch (PDOException $exception) {
    $error = (int) ($exception->errorInfo[1] ?? 0) === 1146
        ? 'Import database/migrations/001_site_settings.sql into the site database to enable these settings.'
        : 'Site settings could not be loaded. Check the PHP error log.';
    error_log('Site settings read failed (SQLSTATE ' . $exception->getCode() . ').');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? null;
    if ($action === 'save' && $settings !== null) {
        $name = is_string($_POST['site_name'] ?? null) ? trim($_POST['site_name']) : '';
        $registrationOpen = ($_POST['registration_open'] ?? null) === '1';
        if (!preg_match('/\A[^\p{Cc}]{1,80}\z/u', $name)) {
            $error = 'Enter a site name between 1 and 80 characters.';
        } else {
            try {
                $statement = $pdo->prepare('INSERT INTO site_settings (id, site_name, registration_open)
                    VALUES (1, ?, ?) ON DUPLICATE KEY UPDATE site_name = ?, registration_open = ?');
                $statement->execute([$name, (int) $registrationOpen, $name, (int) $registrationOpen]);
                $_SESSION['site_settings_message'] = 'Settings saved.';
                header('Location: settings.php', true, 303);
                exit;
            } catch (PDOException $exception) {
                error_log('Site settings save failed (SQLSTATE ' . $exception->getCode() . ').');
                $error = 'Settings could not be saved. Check the PHP error log.';
            }
        }
        $settings = ['site_name' => $name, 'registration_open' => $registrationOpen];
    } elseif ($action === 'test_judge') {
        if (!function_exists('curl_init')) {
            $judgeMessage = 'Enable PHP cURL for this website.';
        } elseif (examJudgeApiKey() === '') {
            $judgeMessage = 'Set ONLINECOMPILER_API_KEY in Admin/config.php.';
        } else {
            try {
                $probe = judgeCode('python', 'print("ready")', '');
                $judgeMessage = $probe['ok'] && normalizeExamOutput($probe['stage']['stdout']) === 'ready'
                    ? 'OnlineCompiler.io executed the test successfully.'
                    : 'OnlineCompiler.io did not return the expected test output.';
            } catch (RuntimeException $exception) {
                $judgeMessage = $exception->getMessage();
            } catch (JsonException $exception) {
                $judgeMessage = 'OnlineCompiler.io returned an invalid response.';
            }
        }
    } elseif ($action !== 'save') {
        http_response_code(400);
        exit('Unknown settings action.');
    }
}

$title = 'Website Settings // Admin';
require __DIR__ . '/partials/common.php';
?>
<body>
<main class="container">
    <nav aria-label="Admin navigation"><a href="index.php">← Admin dashboard</a></nav>
    <h1>Website settings</h1>

    <?php if ($message !== ''): ?><p role="status"><?= htmlspecialchars($message) ?></p><?php endif; ?>
    <?php if ($error !== ''): ?><p role="alert"><?= htmlspecialchars($error) ?></p><?php endif; ?>

    <article>
        <h2>Branding and registration</h2>
        <?php if ($settings !== null): ?>
            <form method="post">
                <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf) ?>">
                <label for="site-name">Site display name</label>
                <input id="site-name" name="site_name" maxlength="80" required value="<?= htmlspecialchars($settings['site_name']) ?>">
                <label><input type="checkbox" name="registration_open" value="1" <?= $settings['registration_open'] ? 'checked' : '' ?>>
                    Allow public team registration
                </label>
                <p><small>Existing teams can still sign in when public registration is closed.</small></p>
                <button name="action" value="save">Save settings</button>
            </form>
            <p><a href="../register.php">Open team registration page</a> · <a href="teams.php">Manage registered teams</a></p>
        <?php endif; ?>
    </article>

    <article>
        <h2>OnlineCompiler.io</h2>
        <p>API key <?= examJudgeApiKey() !== '' ? 'configured' : 'missing' ?>. Manage the key in <code>Admin/config.php</code>.</p>
        <?php if ($judgeMessage !== ''): ?><p role="status"><?= htmlspecialchars($judgeMessage) ?></p><?php endif; ?>
        <form method="post">
            <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf) ?>">
            <button name="action" value="test_judge" class="secondary">Test hosted compiler</button>
        </form>
    </article>

    <article>
        <h2>Manage website</h2>
        <div class="grid">
            <div><a href="teams.php">Teams</a><br><a href="manage_notices.php">Notices</a><br><a href="exams.php">Exams</a></div>
            <div><a href="questions.php">Questions</a><br><a href="submissions.php">Submissions</a><br><a href="exam_activity.php">Exam activity</a></div>
            <div><a href="results.php">Results</a><br><a href="certificate_settings.php">Certificate settings</a><br><a href="manage_certificates.php">Manage certificates</a></div>
        </div>
    </article>
</main>
</body>
</html>
