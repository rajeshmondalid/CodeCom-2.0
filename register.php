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
$maxTeammates = $settings['max_teammates'];
$success = !empty($_SESSION['team_registered']);
unset($_SESSION['team_registered']);
$_SESSION['registration_csrf'] ??= bin2hex(random_bytes(32));
$csrf = $_SESSION['registration_csrf'];
$error = '';
$errorField = '';
$fields = [
    'team_name' => ['Team name', 'text', 100],
    'ld_name' => ['Full name', 'text', 100],
    'ld_em' => ['Email address', 'email', 100],
    'ld_ph' => ['Phone number', 'tel', 10],
    'ld_dept' => ['Department', 'text', 50],
];
for ($number = 1; $number <= 3; $number++) {
    $fields["m{$number}_name"] = ['Full name', 'text', 100];
    $fields["m{$number}_ph"] = ['Phone number', 'tel', 10];
    $fields["m{$number}_dept"] = ['Department', 'text', 50];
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
        foreach ($fields as $key => [$label, $type, $length]) {
            $values[$key] = is_string($_POST[$key] ?? null) ? trim($_POST[$key]) : '';
            if ($error === '' && $values[$key] !== ''
                && !preg_match('/\A[^\p{Cc}]{1,' . $length . '}\z/u', $values[$key])) {
                $error = 'Check the length and characters of each entry.';
                $errorField = $key;
            }
        }
        $password = is_string($_POST['password'] ?? null) ? trim($_POST['password']) : '';
        if ($error === '') {
            if (in_array('', array_slice($values, 0, 5), true)) {
                $error = 'Enter the team name and all leader details.';
                $errorField = array_search('', array_slice($values, 0, 5), true);
            } elseif (!filter_var($values['ld_em'], FILTER_VALIDATE_EMAIL)) {
                $error = 'Enter a valid leader email address.';
                $errorField = 'ld_em';
            } elseif (!preg_match('/\A[0-9]{10}\z/', $values['ld_ph'])) {
                $error = 'Enter the leader’s 10-digit phone number.';
                $errorField = 'ld_ph';
            } elseif (strlen($password) < 8 || strlen($password) > 72 || strpos($password, "\0") !== false) {
                $error = 'Choose a password between 8 and 72 bytes.';
                $errorField = 'password';
            }
        }
        $highestMember = 0;
        for ($number = 1; $number <= 3 && $error === ''; $number++) {
            $name = $values["m{$number}_name"];
            $phone = $values["m{$number}_ph"];
            $department = $values["m{$number}_dept"];
            if ($name === '' && $phone === '' && $department === '') {
                continue;
            }
            $highestMember = $number;
            if ($number > $maxTeammates) {
                $error = 'The registration limit has changed. Review the teammates shown and submit again.';
            } elseif ($name === '' || $department === '' || !preg_match('/\A[0-9]{10}\z/', $phone)) {
                $error = "Enter all details and a 10-digit phone number for member {$number}, or leave that member blank.";
                $errorField = "m{$number}_name";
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
                    $maxTeammates = $settings['max_teammates'];
                    $registrationOpen = $settings['registration_open'];
                    if (!$registrationOpen) {
                        http_response_code(403);
                    } elseif ($highestMember > $maxTeammates) {
                        $error = 'The registration limit has changed. Review the teammates shown and submit again.';
                    } else {
                        $duplicate = $pdo->prepare('SELECT 1 FROM teams WHERE team_name = ? OR ld_em = ? LIMIT 1');
                        $duplicate->execute([$values['team_name'], $values['ld_em']]);
                        if ($duplicate->fetchColumn()) {
                            $error = 'That team name or leader email is already registered.';
                        } else {
                            $pdo->beginTransaction();
                            try {
                                $insert = $pdo->prepare('INSERT INTO teams
                                    (team_name, ld_name, ld_em, ld_ph, ld_dept,
                                     m1_name, m1_ph, m1_dept, m2_name, m2_ph, m2_dept,
                                     m3_name, m3_ph, m3_dept, psd)
                                    VALUES (:team_name, :ld_name, :ld_em, :ld_ph, :ld_dept,
                                            :m1_name, :m1_ph, :m1_dept, :m2_name, :m2_ph, :m2_dept,
                                            :m3_name, :m3_ph, :m3_dept, :psd)');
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

function registrationField(string $key, array $fields, array $values, string $errorField, string $error, bool $required = false): void
{
    [$label, $type, $length] = $fields[$key];
    $invalid = $errorField === $key;
    $autocomplete = [
        'team_name' => 'section-team organization',
        'ld_name' => 'section-leader name',
        'ld_em' => 'section-leader email',
        'ld_ph' => 'section-leader tel-national',
    ];
    ?>
    <div class="field">
        <label for="<?= $key ?>"><?= htmlspecialchars($label) ?><?= $required ? ' *' : '' ?></label>
        <input id="<?= $key ?>" name="<?= $key ?>" type="<?= $type ?>" maxlength="<?= $length ?>"
            autocomplete="<?= $autocomplete[$key] ?? 'off' ?>" value="<?= htmlspecialchars($values[$key]) ?>"
            <?= $type === 'tel' ? 'inputmode="numeric" pattern="[0-9]{10}" title="Enter 10 digits"' : '' ?>
            <?= $invalid ? 'aria-invalid="true" aria-describedby="' . $key . '-error" autofocus' : '' ?>
            <?= $required ? 'required' : '' ?>>
        <?php if ($invalid): ?><small class="field-error" id="<?= $key ?>-error"><?= htmlspecialchars($error) ?></small><?php endif; ?>
    </div>
    <?php
}
?>
<!DOCTYPE html>
<html lang="en" data-theme="light" class="registration-page">
<head>
    <link rel="icon" type="image/png" href="images/logo.png">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Team registration // <?= $siteName ?></title>
    <link rel="stylesheet" href="assets/css/theme.css?v=<?= substr(hash_file('sha256', __DIR__ . '/assets/css/theme.css'), 0, 12) ?>">
</head>
<body>
<main>
    <nav aria-label="Participant navigation">
        <a href="login.php">Team sign-in</a>
        <?php if ($settings['volunteer_registration_open']): ?>
            <a href="volunteer-register.php">Volunteer registration</a>
        <?php endif; ?>
    </nav>
    <header>
        <img class="codecom-logo" src="images/logo.png" alt="CodeCom" width="180" height="60">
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
        <form method="post">
            <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf) ?>">
            <section class="form-section" aria-labelledby="team-heading">
                <h2 id="team-heading">Team details</h2>
                <p class="form-note">Fields marked * are required.</p>
                <?php registrationField('team_name', $fields, $values, $errorField, $error, true); ?>
            </section>
            <section class="form-section" aria-labelledby="leader-heading">
                <h2 id="leader-heading">Team leader</h2>
                <div class="field-grid">
                    <?php foreach (['ld_name', 'ld_dept', 'ld_em', 'ld_ph'] as $key) {
                        registrationField($key, $fields, $values, $errorField, $error, true);
                    } ?>
                </div>
                <div class="field">
                    <label for="password">Leader password *</label>
                    <input id="password" name="password" type="password" autocomplete="new-password"
                        aria-describedby="password-help" <?= $errorField === 'password' ? 'aria-invalid="true" autofocus' : '' ?>
                        minlength="8" maxlength="72" required>
                    <small id="password-help"<?= $errorField === 'password' ? ' class="field-error"' : '' ?>>
                        <?= $errorField === 'password' ? htmlspecialchars($error) : 'Use at least 8 characters.' ?>
                    </small>
                </div>
            </section>
            <?php if ($maxTeammates > 0): ?>
            <section class="form-section" aria-labelledby="roster-heading">
                <h2 id="roster-heading">Teammates</h2>
                <p class="form-note">Optional. Add up to <?= $maxTeammates ?> <?= $maxTeammates === 1 ? 'teammate' : 'teammates' ?> and complete all fields for each person.</p>
                <?php for ($number = 1; $number <= $maxTeammates; $number++): ?>
                    <?php $prefix = "m{$number}_"; ?>
                    <details <?= $values[$prefix . 'name'] !== '' || $values[$prefix . 'ph'] !== ''
                        || $values[$prefix . 'dept'] !== '' || str_starts_with($errorField, $prefix) ? 'open' : '' ?>>
                        <summary>Teammate <?= $number ?></summary>
                        <fieldset class="field-grid" aria-label="Teammate <?= $number ?>">
                            <?php foreach (['name', 'ph', 'dept'] as $field) {
                                registrationField($prefix . $field, $fields, $values, $errorField, $error);
                            } ?>
                        </fieldset>
                    </details>
                <?php endfor; ?>
            </section>
            <?php endif; ?>
            <div class="registration-actions">
                <button type="submit">Register team</button>
                <a href="login.php">Already registered? Sign in</a>
            </div>
        </form>
    <?php endif; ?>
</main>
</body>
</html>
