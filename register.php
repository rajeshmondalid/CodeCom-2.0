<?php
require_once __DIR__ . '/Admin/config.php';
require __DIR__ . '/app/Site/settings.php';
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}
header('Cache-Control: no-store');

$settings = readSiteSettings($pdo);
$siteName = htmlspecialchars($settings['site_name']);
$registrationOpen = $settings['registration_open'];
$success = !empty($_SESSION['team_registered']);
unset($_SESSION['team_registered']);
$_SESSION['registration_csrf'] ??= bin2hex(random_bytes(32));
$csrf = $_SESSION['registration_csrf'];
$error = '';
$errorField = '';
$requiredErrors = [];
$fields = [
    'team_name' => ['Team name', 'text', 100],
    'ld_name' => ['Full name', 'text', 100],
    'ld_em' => ['Email address', 'email', 100],
    'ld_ph' => ['Phone number', 'tel', 10],
    'ld_dept' => ['Department', 'text', 50],
];
$teammates = ['m1' => false, 'm2' => false];
foreach (array_keys($teammates) as $member) {
    $fields[$member . '_name'] = ['Full name', 'text', 100];
    $fields[$member . '_ph'] = ['Phone number', 'tel', 10];
    $fields[$member . '_dept'] = ['Department', 'text', 50];
}
$values = array_fill_keys(array_keys($fields), '');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $success = false;
    if (!$registrationOpen) {
        http_response_code(403);
    } elseif (!is_string($_POST['csrf'] ?? null) || !hash_equals($csrf, $_POST['csrf'])) {
        http_response_code(403);
        $error = 'The form expired. Please try again.';
    } else {
        foreach (array_keys($teammates) as $member) {
            $teammates[$member] = ($_POST[$member . '_enabled'] ?? null) === '1';
        }
        foreach ($fields as $key => [$label, $type, $length]) {
            if (($teammates[substr($key, 0, 2)] ?? true) === false) {
                continue;
            }
            $values[$key] = is_string($_POST[$key] ?? null) ? trim($_POST[$key]) : '';
            if ($values[$key] === '') {
                $requiredErrors[$key] = "{$label} is required.";
            } elseif ($error === '' && !preg_match('/\A[^\p{Cc}]{1,' . $length . '}\z/u', $values[$key])) {
                $error = 'Check the length and characters of each entry.';
                $errorField = $key;
            }
        }
        $password = is_string($_POST['password'] ?? null) ? trim($_POST['password']) : '';
        if ($password === '') {
            $requiredErrors['password'] = 'Leader password is required.';
        }
        if ($error === '') {
            if ($requiredErrors) {
                $errorField = array_key_first($requiredErrors);
                $error = $requiredErrors[$errorField];
            } elseif (!filter_var($values['ld_em'], FILTER_VALIDATE_EMAIL)) {
                $error = 'Enter a valid leader email address.';
                $errorField = 'ld_em';
            } elseif (strlen($password) < 8 || strlen($password) > 72 || strpos($password, "\0") !== false) {
                $error = 'Choose a password between 8 and 72 bytes.';
                $errorField = 'password';
            }
        }
        $participantPhones = ['ld_ph' => $values['ld_ph']];
        foreach ($teammates as $member => $enabled) {
            if ($enabled) {
                $participantPhones[$member . '_ph'] = $values[$member . '_ph'];
            }
        }
        if ($error === '') {
            $seenPhones = [];
            foreach ($participantPhones as $field => $phone) {
                if (!preg_match('/\A[0-9]{10}\z/', $phone)) {
                    $error = 'Enter a 10-digit phone number.';
                } elseif (isset($seenPhones[$phone])) {
                    $error = 'Use a different phone number for each participant.';
                }
                if ($error !== '') {
                    $errorField = $field;
                    break;
                }
                $seenPhones[$phone] = true;
            }
        }
        if ($error === '') {
            try {
                // Serialize public registrations so simultaneous submissions cannot pass the same duplicate check.
                $lock = 'codecom-registration-' . sha1((string) $pdo->query('SELECT DATABASE()')->fetchColumn());
                $acquire = $pdo->prepare('SELECT GET_LOCK(?, 5)');
                $acquire->execute([$lock]);
                if ((int) $acquire->fetchColumn() !== 1) {
                    throw new RuntimeException('Registration lock unavailable.');
                }
                try {
                    $settings = readSiteSettings($pdo);
                    $registrationOpen = $settings['registration_open'];
                    if (!$registrationOpen) {
                        http_response_code(403);
                    } else {
                        $duplicates = $pdo->prepare('SELECT
                            EXISTS(SELECT 1 FROM teams WHERE LOWER(TRIM(team_name)) = LOWER(?)) AS team_taken,
                            EXISTS(SELECT 1 FROM teams WHERE LOWER(TRIM(ld_em)) = LOWER(?)) AS email_taken');
                        $duplicates->execute([$values['team_name'], $values['ld_em']]);
                        $taken = $duplicates->fetch(PDO::FETCH_ASSOC);
                        if ($taken['team_taken']) {
                            $error = 'That team name is already registered.';
                            $errorField = 'team_name';
                        } elseif ($taken['email_taken']) {
                            $error = 'That leader email is already registered.';
                            $errorField = 'ld_em';
                        } else {
                            // Check every roster slot, including the third teammate on older teams.
                            $registeredPhone = $pdo->prepare("SELECT 1 FROM teams WHERE ? IN (
                                REGEXP_REPLACE(ld_ph, '[^0-9]', ''),
                                REGEXP_REPLACE(m1_ph, '[^0-9]', ''),
                                REGEXP_REPLACE(m2_ph, '[^0-9]', ''),
                                REGEXP_REPLACE(m3_ph, '[^0-9]', '')
                            ) LIMIT 1");
                            foreach ($participantPhones as $field => $phone) {
                                $registeredPhone->execute([$phone]);
                                if ($registeredPhone->fetchColumn()) {
                                    $error = 'This phone number is already registered to a participant.';
                                    $errorField = $field;
                                    break;
                                }
                            }
                        }
                        if ($error === '') {
                            $pdo->beginTransaction();
                            try {
                                $insert = $pdo->prepare("INSERT INTO teams
                                    (team_name, ld_name, ld_em, ld_ph, ld_dept,
                                     m1_name, m1_ph, m1_dept, m2_name, m2_ph, m2_dept,
                                     m3_name, m3_ph, m3_dept, psd)
                                    VALUES (:team_name, :ld_name, :ld_em, :ld_ph, :ld_dept,
                                            :m1_name, :m1_ph, :m1_dept, :m2_name, :m2_ph, :m2_dept,
                                            '', '', '', :psd)");
                                $insert->execute($values + ['psd' => $password]);
                                $check = $pdo->prepare('SELECT psd FROM teams WHERE id = ?');
                                $check->execute([$pdo->lastInsertId()]);
                                if ($check->fetchColumn() !== $password) {
                                    throw new RuntimeException('The team password could not be stored intact.');
                                }
                                $pdo->commit();
                                $success = true;
                            } finally {
                                if ($pdo->inTransaction()) {
                                    $pdo->rollBack();
                                }
                            }
                        }
                    }
                } finally {
                    $pdo->prepare('SELECT RELEASE_LOCK(?)')->execute([$lock]);
                }
            } catch (RuntimeException $exception) {
                error_log('Public registration failed (code ' . $exception->getCode() . ').');
                $error = 'Registration is temporarily unavailable. Please try again.';
            }
            if ($success) {
                $_SESSION['team_registered'] = true;
                $_SESSION['registered_team_email'] = $values['ld_em'];
                unset($_SESSION['registration_csrf']);
                header('Location: register.php', true, 303);
                exit;
            }
        }
    }
}

if ($errorField !== '') {
    $requiredErrors[$errorField] = $error;
}

function registrationField(string $key, array $fields, array $values, array $fieldErrors, string $focusField): void
{
    [$label, $type, $length] = $fields[$key];
    $invalid = isset($fieldErrors[$key]);
    $autocomplete = [
        'team_name' => 'section-team organization',
        'ld_name' => 'section-leader name',
        'ld_em' => 'section-leader email',
        'ld_ph' => 'section-leader tel-national',
    ];
    ?>
    <div class="field">
        <label for="<?= $key ?>"><?= htmlspecialchars($label) ?> *</label>
        <input id="<?= $key ?>" name="<?= $key ?>" type="<?= $type ?>" maxlength="<?= $length ?>"
            autocomplete="<?= $autocomplete[$key] ?? 'off' ?>" value="<?= htmlspecialchars($values[$key]) ?>"
            <?= $type === 'tel' ? 'inputmode="numeric" pattern="[0-9]{10}" title="Enter 10 digits"' : '' ?>
            <?= $invalid ? 'aria-invalid="true" aria-describedby="' . $key . '-error"' : '' ?>
            <?= $focusField === $key ? 'autofocus' : '' ?> required>
        <?php if ($invalid): ?><small class="field-error" id="<?= $key ?>-error"><?= htmlspecialchars($fieldErrors[$key]) ?></small><?php endif; ?>
    </div>
    <?php
}
?>
<!DOCTYPE html>
<html lang="en" data-theme="light" class="registration-page">
<head>
    <link rel="icon" type="image/webp" href="images/codecom-logo.webp">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Team registration // <?= $siteName ?></title>
    <link rel="stylesheet" href="assets/css/theme.css?v=<?= substr(hash_file('sha256', __DIR__ . '/assets/css/theme.css'), 0, 12) ?>">
</head>
<body>
<main>
    <nav aria-label="Participant navigation">
        <a href="login.php">Team sign-in</a>
        <?php if (volunteerRegistrationIsOpen($settings)): ?>
            <a href="volunteer-register.php">Volunteer registration</a>
        <?php endif; ?>
    </nav>
    <header>
        <img class="codecom-logo" src="images/codecom-logo.webp" alt="CodeCom" width="180" height="60">
        <h1>Team registration</h1>
        <?php if (!$success && $registrationOpen && $settings['registration_intro'] !== ''): ?>
            <p><?= htmlspecialchars($settings['registration_intro']) ?></p>
        <?php endif; ?>
    </header>
    <?php if ($success): ?>
        <section class="form-section">
            <h2>Team registered</h2>
            <p role="status">Sign in with the leader’s email and the password you just created.</p>
            <a href="login.php" role="button">Sign in as team leader</a>
        </section>
    <?php elseif (!$registrationOpen): ?>
        <section class="form-section">
            <h2>Registration is closed</h2>
            <?php if ($settings['registration_closed_message'] !== ''): ?>
                <p><?= htmlspecialchars($settings['registration_closed_message']) ?></p>
            <?php endif; ?>
            <a href="login.php">Sign in to your team</a>
        </section>
    <?php else: ?>
        <?php if ($error !== '' && $errorField === ''): ?>
            <p class="form-alert" role="alert"><?= htmlspecialchars($error) ?></p>
        <?php endif; ?>
        <form method="post" novalidate>
            <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf) ?>">
            <section class="form-section" aria-labelledby="team-heading">
                <h2 id="team-heading">Team details</h2>
                <p class="form-note">Fields marked * are required.</p>
                <?php registrationField('team_name', $fields, $values, $requiredErrors, $errorField); ?>
            </section>
            <section class="form-section" aria-labelledby="leader-heading">
                <h2 id="leader-heading">Team leader</h2>
                <div class="field-grid">
                    <?php foreach (['ld_name', 'ld_dept', 'ld_em', 'ld_ph'] as $key) {
                        registrationField($key, $fields, $values, $requiredErrors, $errorField);
                    } ?>
                </div>
                <div class="field">
                    <label for="password">Leader password *</label>
                    <input id="password" name="password" type="password" autocomplete="new-password"
                        aria-describedby="password-help" <?= isset($requiredErrors['password']) ? 'aria-invalid="true"' : '' ?>
                        <?= $errorField === 'password' ? 'autofocus' : '' ?>
                        minlength="8" maxlength="72" required>
                    <small id="password-help"<?= isset($requiredErrors['password']) ? ' class="field-error"' : '' ?>>
                        <?= htmlspecialchars($requiredErrors['password'] ?? 'Use at least 8 characters.') ?>
                    </small>
                </div>
            </section>
            <section class="form-section" aria-labelledby="roster-heading">
                <h2 id="roster-heading">Teammates</h2>
                <p class="form-note">You can add up to two teammates. Complete all fields for each teammate you add.</p>
                <?php foreach ($teammates as $member => $enabled): ?>
                    <div class="teammate-option">
                        <input type="checkbox" id="<?= $member ?>_enabled" name="<?= $member ?>_enabled" value="1"
                            aria-controls="<?= $member ?>_fields" <?= $enabled ? 'checked' : '' ?>>
                        <label for="<?= $member ?>_enabled">Add teammate <?= substr($member, 1) ?></label>
                        <fieldset id="<?= $member ?>_fields" class="field-grid" aria-label="Teammate <?= substr($member, 1) ?>">
                            <?php foreach (['name', 'ph', 'dept'] as $suffix) {
                                registrationField($member . '_' . $suffix, $fields, $values, $requiredErrors, $errorField);
                            } ?>
                        </fieldset>
                    </div>
                <?php endforeach; ?>
            </section>
            <div class="registration-actions">
                <button type="submit">Register team</button>
                <a href="login.php">Already registered? Sign in</a>
            </div>
        </form>
    <?php endif; ?>
</main>
</body>
</html>
