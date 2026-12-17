<?php
$heading = $isStaff ? 'Staff sign-in' : 'Team sign-in';
$eventName = $isStaff ? 'CodeCom' : $siteName;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= $heading ?> · <?= $eventName ?></title>
    <link rel="icon" type="image/webp" href="<?= $assetPrefix ?>images/codecom-logo.webp">
    <link rel="stylesheet" href="<?= $assetPrefix ?>assets/css/theme.css?v=<?= substr(hash_file('sha256', dirname(__DIR__, 2) . '/assets/css/theme.css'), 0, 12) ?>">
    <link rel="stylesheet" href="<?= $assetPrefix ?>assets/css/signin.css?v=<?= substr(hash_file('sha256', dirname(__DIR__, 2) . '/assets/css/signin.css'), 0, 12) ?>">
</head>
<body class="access-page">
    <header class="access-mast">
        <a href="<?= $assetPrefix ?>login.php"><img src="<?= $assetPrefix ?>images/codecom-logo.webp" width="144" height="48" alt="CodeCom"></a>
        <a href="<?= $assetPrefix ?>about.php">About CodeCom <span aria-hidden="true">↗</span></a>
    </header>
    <main class="access-layout">
        <section class="event-cover" aria-label="Competition">
            <img class="event-art" src="<?= $assetPrefix ?>images/dashboard-terminal.webp" alt="" width="1200" height="800">
            <div class="event-title">
                <span class="event-label"><?= $isStaff ? 'Event operations' : htmlspecialchars($siteSettings['site_subtitle'] ?: 'Participant portal') ?></span>
                <h2><?= $eventName ?></h2>
            </div>
        </section>
        <section class="access-form" aria-labelledby="signin-title">
            <nav class="access-roles" aria-label="Select sign-in portal">
                <a href="<?= $assetPrefix ?>login.php" <?= !$isStaff ? 'aria-current="page"' : '' ?>>Participant</a>
                <a href="<?= $assetPrefix ?>Admin/login.php" <?= $isStaff ? 'aria-current="page"' : '' ?>>Staff</a>
            </nav>
            <h1 id="signin-title"><?= $heading ?></h1>
            <p class="access-intro"><?= $isStaff ? 'For administrators and approved volunteers.' : 'Use the email address registered by your team leader.' ?></p>
            <?php if (is_string($_GET['error'] ?? null)): ?>
                <p class="access-error" role="alert"><?= htmlspecialchars($_GET['error']) ?></p>
            <?php endif; ?>
            <form method="post">
                <input type="hidden" name="signin_token" value="<?= $_SESSION['signin_token'] ?>">
                <label for="signin-email"><?= $isStaff ? 'Email address' : 'Team leader email' ?></label>
                <input id="signin-email" name="email" type="email" value="<?= htmlspecialchars($registeredEmail ?? '') ?>" autocomplete="username" required>
                <label for="signin-password">Password</label>
                <input id="signin-password" name="password" type="password" autocomplete="current-password" required>
                <button class="site-button" type="submit">Sign in <span aria-hidden="true">→</span></button>
            </form>
            <?php if (!$isStaff && ($siteSettings['registration_open'] || volunteerRegistrationIsOpen($siteSettings))): ?>
                <nav class="access-register" aria-label="Registration">
                    <?php if ($siteSettings['registration_open']): ?><a href="register.php">Register a team</a><?php endif; ?>
                    <?php if (volunteerRegistrationIsOpen($siteSettings)): ?><a href="volunteer-register.php">Register as a volunteer</a><?php endif; ?>
                </nav>
            <?php endif; ?>
        </section>
    </main>
    <footer class="access-footer">
        <a href="https://hyprdevs.com/" class="maker"><span>Built by</span><img src="<?= $assetPrefix ?>images/hyprdevs.svg" width="98" height="32" alt="HyprDevs Software Solutions"></a>
        <?php if (!$isStaff): ?><div><?php require __DIR__ . '/support_links.php'; ?></div><?php endif; ?>
    </footer>
</body>
</html>
