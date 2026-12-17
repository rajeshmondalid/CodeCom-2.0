<?php
require_once __DIR__ . '/Admin/config.php';
require __DIR__ . '/app/Site/settings.php';
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}
header('Cache-Control: no-store');

$settings = readSiteSettings($pdo);
$registrationOpen = volunteerRegistrationIsOpen($settings);
$success = !empty($_SESSION['volunteer_registration_success']);
unset($_SESSION['volunteer_registration_success']);
$_SESSION['volunteer_registration_csrf'] ??= bin2hex(random_bytes(32));
$csrf = $_SESSION['volunteer_registration_csrf'];
$colleges = $settings['volunteer_registration_colleges'];
$values = [
    'full_name' => '',
    'department' => '',
    'roll_number' => '',
    'college_name' => '',
    'mobile_number' => '',
    'email' => '',
];
$error = '';
$errorField = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $success = false;
    if (!$registrationOpen) {
        http_response_code(403);
        $error = 'Volunteer registration is closed.';
    } elseif (!is_string($_POST['csrf'] ?? null) || !hash_equals($csrf, $_POST['csrf'])) {
        http_response_code(403);
        $error = 'The form expired. Please try again.';
    } else {
        $textFields = [
            'full_name' => ['Full name', 120],
            'department' => ['Department', 120],
            'roll_number' => ['Roll number', 80],
            'college_name' => ['College name', 160],
        ];
        foreach ($textFields as $key => [$label, $limit]) {
            $value = $_POST[$key] ?? null;
            $values[$key] = is_string($value) ? trim($value) : '';
            if ($values[$key] === '' || !preg_match('/\A[^\p{Cc}]{1,' . $limit . '}\z/u', $values[$key])) {
                $error = "$label is required and must be at most $limit characters.";
                $errorField = $key;
                break;
            }
        }

        if ($error === '' && $colleges && !in_array($values['college_name'], $colleges, true)) {
            $error = 'Choose one of the listed colleges.';
            $errorField = 'college_name';
        }

        $values['mobile_number'] = is_string($_POST['mobile_number'] ?? null)
            ? trim($_POST['mobile_number']) : '';
        $mobileDigits = preg_replace('/\D+/', '', $values['mobile_number']);
        if ($error === '' && (!preg_match('/\A\+?[0-9][0-9 .()\-]{7,22}\z/', $values['mobile_number'])
            || !is_string($mobileDigits) || !preg_match('/\A[1-9][0-9]{7,14}\z/', $mobileDigits))) {
            $error = 'Enter a valid mobile number with 8 to 15 digits.';
            $errorField = 'mobile_number';
        }

        $values['email'] = is_string($_POST['email'] ?? null)
            ? strtolower(trim($_POST['email'])) : '';
        if ($error === '' && (strlen($values['email']) > 254 || !filter_var($values['email'], FILTER_VALIDATE_EMAIL))) {
            $error = 'Enter a valid email address.';
            $errorField = 'email';
        }

        $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
        if ($error === '' && (strlen($password) < 8 || strlen($password) > 72 || strpos($password, "\0") !== false)) {
            $error = 'Choose a password between 8 and 72 bytes.';
            $errorField = 'password';
        }

        if ($error === '') {
            $settings = readSiteSettings($pdo);
            $registrationOpen = volunteerRegistrationIsOpen($settings);
            $colleges = $settings['volunteer_registration_colleges'];
            if (!$registrationOpen) {
                http_response_code(403);
                $error = 'Volunteer registration is closed.';
            } elseif ($colleges && !in_array($values['college_name'], $colleges, true)) {
                $error = 'Choose one of the listed colleges.';
                $errorField = 'college_name';
            } else {
                $passwordHash = password_hash($password, PASSWORD_DEFAULT);
                if (!is_string($passwordHash)) {
                    error_log('Volunteer registration password hashing failed.');
                    $error = 'Your response could not be saved. Please try again later.';
                } else {
                    try {
                        $insert = $pdo->prepare('INSERT INTO volunteer_registrations
                            (full_name, department, roll_number, college_name, mobile_number, email, password_hash)
                            VALUES (?, ?, ?, ?, ?, ?, ?)');
                        $insert->execute([
                            $values['full_name'],
                            $values['department'],
                            $values['roll_number'],
                            $values['college_name'],
                            $mobileDigits,
                            $values['email'],
                            $passwordHash,
                        ]);
                        $_SESSION['volunteer_registration_success'] = true;
                        unset($_SESSION['volunteer_registration_csrf']);
                        header('Location: volunteer-register.php', true, 303);
                        exit;
                    } catch (PDOException $exception) {
                        if (($exception->errorInfo[0] ?? '') === '23000') {
                            $error = 'An application with this email address has already been submitted.';
                            $errorField = 'email';
                        } else {
                            error_log('Volunteer registration save failed (SQLSTATE ' . $exception->getCode() . ').');
                            $error = 'Your response could not be saved. Please try again later.';
                        }
                    }
                }
            }
        }
    }
}

$siteName = htmlspecialchars($settings['site_name']);
$deadline = volunteerRegistrationDeadline($settings['volunteer_registration_deadline']);
$deadlineLabel = $deadline?->format('j F Y, g:i A') . ' IST';
?>
<!DOCTYPE html>
<html lang="en" data-theme="light" class="registration-page volunteer-registration-page">
<head>
    <link rel="icon" type="image/webp" href="images/codecom-logo.webp">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Volunteer registration // <?= $siteName ?></title>
    <link rel="stylesheet" href="assets/css/theme.css?v=<?= substr(hash_file('sha256', __DIR__ . '/assets/css/theme.css'), 0, 12) ?>">
</head>
<body>
<main>
    <nav aria-label="Participant navigation">
        <a href="Admin/login.php">Staff sign-in</a>
        <a href="register.php">Team registration</a>
    </nav>
    <header>
        <img class="codecom-logo" src="images/codecom-logo.webp" alt="CodeCom" width="180" height="60">
        <h1>Volunteer registration</h1>
        <p>Join the CodeCom volunteer team.</p>
        <?php if ($registrationOpen && !$success && $deadline): ?>
            <p class="volunteer-deadline"><strong>Registration closes on <?= htmlspecialchars($deadlineLabel) ?>.</strong></p>
        <?php endif; ?>
    </header>

    <?php if ($success): ?>
        <section class="form-section" role="status">
            <h2>Response saved</h2>
            <p>Your response has been saved. The organizers will contact selected volunteers.</p>
            <a href="Admin/login.php">Sign in once approved</a>
        </section>
    <?php elseif (!$registrationOpen): ?>
        <section class="form-section">
            <h2>Volunteer registration is closed</h2>
            <p>We are not accepting volunteer applications right now.</p>
        </section>
    <?php else: ?>
        <?php if ($error !== ''): ?>
            <p class="form-alert" role="alert"><?= htmlspecialchars($error) ?></p>
        <?php endif; ?>
        <form method="post">
            <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf) ?>">
            <section class="form-section" aria-labelledby="volunteer-details-heading">
                <h2 id="volunteer-details-heading">Your details</h2>
                <p class="form-note">All fields are required.</p>
                <div class="field-grid">
                    <label class="field" for="full_name">Name
                        <input id="full_name" name="full_name" maxlength="120" autocomplete="name"
                            value="<?= htmlspecialchars($values['full_name']) ?>" required
                            <?= $errorField === 'full_name' ? 'aria-invalid="true" autofocus' : '' ?>>
                    </label>
                    <label class="field" for="department">Department
                        <input id="department" name="department" maxlength="120"
                            value="<?= htmlspecialchars($values['department']) ?>" required
                            <?= $errorField === 'department' ? 'aria-invalid="true" autofocus' : '' ?>>
                    </label>
                    <label class="field" for="roll_number">Roll number
                        <input id="roll_number" name="roll_number" maxlength="80"
                            value="<?= htmlspecialchars($values['roll_number']) ?>" required
                            <?= $errorField === 'roll_number' ? 'aria-invalid="true" autofocus' : '' ?>>
                    </label>
                    <label class="field" for="college_name">College
                        <?php if (!$colleges): ?>
                        <input id="college_name" name="college_name" maxlength="160"
                            value="<?= htmlspecialchars($values['college_name']) ?>" required
                            <?= $errorField === 'college_name' ? 'aria-invalid="true" autofocus' : '' ?>>
                        <?php else: ?>
                        <select id="college_name" name="college_name" required
                            <?= $errorField === 'college_name' ? 'aria-invalid="true" autofocus' : '' ?>>
                            <option value="">Choose your college</option>
                            <?php foreach ($colleges as $college): ?>
                                <option value="<?= htmlspecialchars($college) ?>"
                                    <?= $values['college_name'] === $college ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($college) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <?php endif; ?>
                    </label>
                    <label class="field" for="mobile_number">Mobile number
                        <input id="mobile_number" name="mobile_number" type="tel" inputmode="tel"
                            maxlength="24" autocomplete="tel" placeholder="+91 9876543210"
                            value="<?= htmlspecialchars($values['mobile_number']) ?>" required
                            <?= $errorField === 'mobile_number' ? 'aria-invalid="true" autofocus' : '' ?>>
                    </label>
                    <label class="field" for="email">Email address
                        <input id="email" name="email" type="email" maxlength="254" autocomplete="email"
                            value="<?= htmlspecialchars($values['email']) ?>" required
                            <?= $errorField === 'email' ? 'aria-invalid="true" autofocus' : '' ?>>
                    </label>
                </div>
                <div class="field">
                    <label for="password">Password for volunteer portal</label>
                    <input id="password" name="password" type="password" autocomplete="new-password"
                        minlength="8" maxlength="72" aria-describedby="password-help" required
                        <?= $errorField === 'password' ? 'aria-invalid="true" autofocus' : '' ?>>
                    <small id="password-help">Use at least 8 characters. Your password is stored securely.</small>
                </div>
            </section>
            <div class="registration-actions">
                <button type="submit">Submit volunteer application</button>
            </div>
        </form>
    <?php endif; ?>
</main>
</body>
</html>
