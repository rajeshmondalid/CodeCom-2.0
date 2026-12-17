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
$fieldErrors = [];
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
        ? 'Apply database/migrations/001_site_settings.sql and 004_site_preferences.sql to enable website settings.'
        : 'Site settings could not be loaded. Check the PHP error log.';
    error_log('Site settings read failed (SQLSTATE ' . $exception->getCode() . ').');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? null;
    if ($action === 'save' && $settings !== null) {
        $textFields = [
            'site_name' => ['Site name', 80, true],
            'site_subtitle' => ['Portal subtitle', 80, false],
            'support_whatsapp' => ['WhatsApp number', 15, false],
            'support_email' => ['Support email', 254, false],
            'registration_intro' => ['Registration instructions', 240, false],
            'registration_closed_message' => ['Registration closed message', 240, false],
        ];
        foreach ($textFields as $key => [$label, $limit, $required]) {
            $value = $_POST[$key] ?? null;
            $settings[$key] = is_string($value) ? trim($value) : '';
            if (!is_string($value) || !preg_match('/\A[^\p{Cc}]{' . (int) $required . ',' . $limit . '}\z/u', $settings[$key])) {
                $fieldErrors[$key] = "$label must be " . ($required ? "1 to $limit characters." : "at most $limit characters.");
            }
        }
        if ($settings['support_whatsapp'] !== '' && !preg_match('/\A[1-9][0-9]{7,14}\z/', $settings['support_whatsapp'])) {
            $fieldErrors['support_whatsapp'] = 'Enter a WhatsApp number with country code and digits only.';
        }
        if ($settings['support_email'] !== '' && !filter_var($settings['support_email'], FILTER_VALIDATE_EMAIL)) {
            $fieldErrors['support_email'] = 'Enter a valid support email address.';
        }
        $deadline = $_POST['volunteer_registration_deadline'] ?? '';
        if (!is_string($deadline) || ($deadline !== '' && volunteerRegistrationDeadline($deadline) === null)) {
            $fieldErrors['volunteer_registration_deadline'] = 'Enter a valid deadline in India Standard Time.';
        } else {
            $settings['volunteer_registration_deadline'] = $deadline;
        }
        $collegeText = $_POST['volunteer_registration_colleges'] ?? '';
        if (!is_string($collegeText) || strlen($collegeText) > 10000) {
            $fieldErrors['volunteer_registration_colleges'] = 'Enter a college list of at most 10,000 bytes.';
        } else {
            $colleges = array_values(array_unique(array_filter(array_map('trim', preg_split('/\R/', $collegeText)), 'strlen')));
            $settings['volunteer_registration_colleges'] = $colleges;
            foreach ($colleges as $college) {
                if (!preg_match('/\A[^\p{Cc}]{1,160}\z/u', $college)) {
                    $fieldErrors['volunteer_registration_colleges'] = 'Use at most 160 characters per college name.';
                    break;
                }
            }
        }
        foreach (['leaderboard_refresh' => ['15', '30', '60', '120']] as $key => $options) {
            $value = $_POST[$key] ?? null;
            if (!in_array($value, $options, true)) {
                $fieldErrors[$key] = 'Choose one of the available values.';
            } else {
                $settings[$key] = (int) $value;
            }
        }
        foreach (['registration_open', 'leaderboard_enabled', 'show_leaderboard_signals',
            'show_question_verdicts', 'show_certificate_shortcut', 'volunteer_registration_open'] as $key) {
            $settings[$key] = ($_POST[$key] ?? null) === '1';
        }
        if (!$fieldErrors) {
            try {
                saveSiteSettings($pdo, $settings);
                $_SESSION['site_settings_message'] = 'Settings saved.';
                header('Location: settings.php', true, 303);
                exit;
            } catch (PDOException $exception) {
                error_log('Site settings save failed (SQLSTATE ' . $exception->getCode() . ').');
                $error = 'Settings could not be saved. Check the PHP error log.';
            }
        }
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
<body class="settings-page">
    <?php require __DIR__ . '/partials/sidebar.php'; ?>
<main class="container settings-admin">
    <nav class="settings-nav" aria-label="Admin navigation"><a href="index.php">&larr; Admin dashboard</a><a href="../index.php">Open participant portal &rarr;</a></nav>
    <header>
        <h1>Website settings</h1>
        <p>Manage what participants see and how they use the portal.</p>
    </header>

    <nav class="settings-sections" aria-label="Settings sections">
        <?php if ($settings !== null): ?>
            <a href="#portal">Portal</a><a href="#registration">Registration</a><a href="#volunteers">Volunteers</a><a href="#leaderboard">Leaderboard</a>
        <?php endif; ?>
        <a href="about_settings.php">About page</a><a href="#compiler">Code judge</a><a href="#management">Management</a>
    </nav>
    <?php if ($message !== ''): ?><p class="settings-feedback" role="status"><?= htmlspecialchars($message) ?></p><?php endif; ?>
    <?php if ($error !== ''): ?><p class="settings-feedback settings-error" role="alert"><?= htmlspecialchars($error) ?></p><?php endif; ?>
    <?php if ($fieldErrors): ?>
        <div class="settings-feedback settings-error" role="alert">
            <strong>Check these settings before saving.</strong>
            <ul><?php foreach ($fieldErrors as $field => $reason): ?>
                <li><a href="#<?= htmlspecialchars($field) ?>"><?= htmlspecialchars($reason) ?></a></li>
            <?php endforeach; ?></ul>
        </div>
    <?php endif; ?>

    <?php if ($settings !== null): ?>
        <form method="post" class="settings-form">
                <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf) ?>">
            <article id="portal" class="settings-card">
                <h2>Portal and support</h2>
                <div class="settings-grid">
                    <label for="site_name">Site display name
                        <input id="site_name" name="site_name" maxlength="80" required value="<?= htmlspecialchars($settings['site_name']) ?>">
                    </label>
                    <label for="site_subtitle">Portal subtitle
                        <input id="site_subtitle" name="site_subtitle" maxlength="80" value="<?= htmlspecialchars($settings['site_subtitle']) ?>">
                    </label>
                    <label for="support_whatsapp">Help-desk WhatsApp number
                        <input id="support_whatsapp" name="support_whatsapp" type="tel" inputmode="tel" maxlength="15"
                            placeholder="Country code and number" value="<?= htmlspecialchars($settings['support_whatsapp']) ?>">
                    </label>
                    <label for="support_email">Help-desk email
                        <input id="support_email" name="support_email" type="email" maxlength="254" value="<?= htmlspecialchars($settings['support_email']) ?>">
                    </label>
                </div>
                <p class="settings-hint">Leave either help-desk field blank to hide that contact method.</p>
                <label class="settings-toggle"><input type="checkbox" name="show_certificate_shortcut" value="1"
                    <?= $settings['show_certificate_shortcut'] ? 'checked' : '' ?>> Show the Certificates shortcut on the dashboard</label>
            </article>

            <article id="registration" class="settings-card">
                <h2>Team registration</h2>
                <label class="settings-toggle"><input type="checkbox" name="registration_open" value="1"
                    <?= $settings['registration_open'] ? 'checked' : '' ?>> Allow public team registration</label>
                <p class="settings-hint">Existing teams can still sign in when registration is closed.</p>
                <p class="settings-hint">Public registration allows one leader and up to two teammates.</p>
                <div class="settings-grid">
                    <label for="registration_intro">Instructions on the registration form
                        <input id="registration_intro" name="registration_intro" maxlength="240" value="<?= htmlspecialchars($settings['registration_intro']) ?>">
                    </label>
                    <label for="registration_closed_message">Message when registration is closed
                        <input id="registration_closed_message" name="registration_closed_message" maxlength="240" value="<?= htmlspecialchars($settings['registration_closed_message']) ?>">
                    </label>
                </div>
                <p class="settings-links"><a href="../register.php">View registration page</a><a href="teams.php">Manage registered teams</a></p>
            </article>

            <article id="volunteers" class="settings-card">
                <h2>Volunteer registration</h2>
                <label class="settings-toggle"><input type="checkbox" name="volunteer_registration_open" value="1"
                    <?= $settings['volunteer_registration_open'] ? 'checked' : '' ?>> Accept volunteer applications</label>
                <p class="settings-hint">Turn this off to stop new applications. A deadline closes the form automatically.</p>
                <div class="settings-grid">
                    <label for="volunteer_registration_deadline">Application deadline (IST, optional)
                        <input type="datetime-local" id="volunteer_registration_deadline" name="volunteer_registration_deadline"
                            value="<?= htmlspecialchars($settings['volunteer_registration_deadline']) ?>">
                    </label>
                    <label for="volunteer_registration_colleges">Allowed colleges (one per line)
                        <textarea id="volunteer_registration_colleges" name="volunteer_registration_colleges" rows="3"
                            maxlength="10000"><?= htmlspecialchars(implode("\n", $settings['volunteer_registration_colleges'])) ?></textarea>
                        <small>Leave blank to let applicants enter their college.</small>
                    </label>
                </div>
                <p class="settings-links"><a href="volunteers.php">Review volunteer applications</a><a href="../volunteer-register.php">View public form</a></p>
            </article>

            <article id="leaderboard" class="settings-card">
                <h2>Leaderboard</h2>
                <label class="settings-toggle"><input type="checkbox" name="leaderboard_enabled" value="1"
                    <?= $settings['leaderboard_enabled'] ? 'checked' : '' ?>> Show the leaderboard to participants</label>
                <div class="settings-grid">
                    <label for="leaderboard_refresh">Refresh interval
                        <select id="leaderboard_refresh" name="leaderboard_refresh">
                            <?php foreach ([15, 30, 60, 120] as $seconds): ?>
                                <option value="<?= $seconds ?>" <?= $settings['leaderboard_refresh'] === $seconds ? 'selected' : '' ?>><?= $seconds ?> seconds</option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                </div>
                <label class="settings-toggle"><input type="checkbox" name="show_leaderboard_signals" value="1"
                    <?= $settings['show_leaderboard_signals'] ? 'checked' : '' ?>> Show each team its own screenshot signal count</label>
                <label class="settings-toggle"><input type="checkbox" name="show_question_verdicts" value="1"
                    <?= $settings['show_question_verdicts'] ? 'checked' : '' ?>> Show attempted question titles and verdicts</label>
                <p class="settings-hint">Admins can still review activity and submissions from the admin panel.</p>
            </article>
            <div class="settings-save"><button name="action" value="save">Save website settings</button></div>
        </form>
    <?php endif; ?>

    <article id="compiler" class="settings-card">
        <h2>OnlineCompiler.io</h2>
        <p>API key <?= examJudgeApiKey() !== '' ? 'configured' : 'missing' ?>. Manage the key in <code>Admin/config.php</code>.</p>
        <?php if ($judgeMessage !== ''): ?><p role="status"><?= htmlspecialchars($judgeMessage) ?></p><?php endif; ?>
        <form method="post">
            <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf) ?>">
            <button name="action" value="test_judge" class="secondary">Test hosted compiler</button>
        </form>
    </article>

    <article id="management" class="settings-card">
        <h2>Manage website</h2>
        <div class="grid">
            <div><a href="teams.php">Teams</a><br><a href="manage_notices.php">Notices</a><br><a href="exams.php">Exams</a><br><a href="volunteers.php">Volunteer applications</a></div>
            <div><a href="questions.php">Questions</a><br><a href="submissions.php">Submissions</a><br><a href="exam_activity.php">Team activities &amp; attempts</a></div>
            <div><a href="results.php">Results</a><br><a href="certificate_settings.php">Certificate settings</a><br><a href="manage_certificates.php">Manage certificates</a></div>
        </div>
    </article>
</main>
</body>
</html>
