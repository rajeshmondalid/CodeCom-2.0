<?php
require_once __DIR__ . '/Admin/config.php';
require __DIR__ . '/app/Site/settings.php';
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

// 1. Redirect if already logged in
if (isset($_SESSION['email']) || isset($_SESSION['team_id'])) {
    header('Location: index.php');
    exit;
}

// 2. Handle Login Logic
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = is_string($_POST['email'] ?? null) ? trim($_POST['email']) : '';
    $password = is_string($_POST['password'] ?? null) ? trim($_POST['password']) : '';

    if (empty($email) || empty($password)) {
        header('Location: login.php?error=' . urlencode('Please fill in all fields'));
        exit;
    }
    
    // Fetch Team Leader
    $stmt = $pdo->prepare("SELECT * FROM teams WHERE ld_em = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    
    // Validate Password
    $storedPassword = $user['psd'] ?? '';
    $matches = password_get_info($storedPassword)['algoName'] === 'unknown'
        ? hash_equals($storedPassword, $password)
        : (strlen($password) <= 72 && password_verify($password, $storedPassword));
    if ($user && $matches) {
        session_regenerate_id(true);
        $_SESSION['email'] = $user['ld_em'];
        $_SESSION['team_id'] = $user['id'];
        $_SESSION['team_name'] = $user['team_name'];
        
        // Fetch active exam
        $stmtExam = $pdo->query("SELECT id FROM exams WHERE available = 1 ORDER BY id DESC LIMIT 1");
        $exam = $stmtExam->fetch(PDO::FETCH_ASSOC);
        if ($exam) {
            $_SESSION['exam_id'] = $exam['id'];
        }

        header('Location: index.php');
        exit;
    } else {
        header('Location: login.php?error=' . urlencode('Invalid email or password'));
        exit;
    }
}
$siteSettings = readSiteSettings($pdo);
$siteName = htmlspecialchars($siteSettings['site_name']);
$registeredEmail = $_SESSION['registered_team_email'] ?? '';
unset($_SESSION['registered_team_email']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <link rel="icon" type="image/png" href="images/logo.png">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Team sign-in // <?= $siteName ?></title>
    <link rel="stylesheet" href="assets/css/theme.css">
</head>
<body class="participant-login">
    <main class="signin-layout">
        <header class="signin-brand">
            <img class="codecom-logo" src="images/logo.png" alt="" width="144" height="48">
            <div>
                <p class="signin-site"><?= $siteName ?></p>
                <?php if ($siteSettings['site_subtitle'] !== ''): ?>
                    <p><?= htmlspecialchars($siteSettings['site_subtitle']) ?></p>
                <?php endif; ?>
            </div>
        </header>
        <section class="signin-form-panel" aria-labelledby="signin-title">
            <h1 id="signin-title">Team sign-in</h1>
            <p>Use the email address registered by your team leader.</p>
            <?php if (is_string($_GET['error'] ?? null)): ?>
                <p class="signin-error" role="alert"><?= htmlspecialchars($_GET['error']) ?></p>
            <?php endif; ?>
            <form method="post">
                <label for="leader-email">Leader email</label>
                <input required id="leader-email" name="email" type="email" autocomplete="username"
                       value="<?= htmlspecialchars($registeredEmail) ?>">
                <label for="leader-password">Password</label>
                <input required id="leader-password" name="password" type="password" autocomplete="current-password">
                <button class="site-button" type="submit">Sign in</button>
            </form>
            <?php if ($siteSettings['registration_open']): ?>
                <p class="signup-link"><a href="register.php">Register a team</a></p>
            <?php endif; ?>
            <?php if ($siteSettings['volunteer_registration_open']): ?>
                <p class="signup-link"><a href="volunteer-register.php">Register as a volunteer</a></p>
            <?php endif; ?>
        </section>
        <footer class="signin-footer">
            <?php require __DIR__ . '/app/Site/support_links.php'; ?>
            <a href="about.php">About CodeCom</a>
        </footer>
    </main>
</body>
</html>
