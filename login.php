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
require __DIR__ . '/app/Site/signin_token.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = is_string($_POST['email'] ?? null) ? trim($_POST['email']) : '';
    $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';

    if ($email === '' || $password === '' || str_contains($password, "\0")) {
        header('Location: login.php?error=' . urlencode('Please fill in all fields'));
        exit;
    }
    
    // Fetch Team Leader
    require __DIR__ . '/app/Site/rate_limit.php';
    limitSignIn($pdo, $email, 'team');
    $stmt = $pdo->prepare("SELECT * FROM teams WHERE ld_em = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    
    // Validate Password
    $storedPassword = $user['psd'] ?? '';
    $legacyPassword = password_get_info($storedPassword)['algoName'] === 'unknown';
    $matches = $legacyPassword
        ? hash_equals($storedPassword, $password)
        : (strlen($password) <= 72 && password_verify($password, $storedPassword));
    // Older registration and reset forms stored passwords after trimming.
    $trimmedPassword = trim($password);
    if (!$matches && $trimmedPassword !== '' && $trimmedPassword !== $password) {
        $password = $trimmedPassword;
        $matches = $legacyPassword
            ? hash_equals($storedPassword, $password)
            : (strlen($password) <= 72 && password_verify($password, $storedPassword));
    }
    if ($user && $matches) {
        if ($legacyPassword && strlen($password) <= 72) {
            $upgrade = $pdo->prepare('UPDATE teams SET psd = ? WHERE id = ? AND BINARY psd = ?');
            $upgrade->execute([password_hash($password, PASSWORD_DEFAULT), $user['id'], $storedPassword]);
        }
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
$isStaff = false;
$assetPrefix = '';
require __DIR__ . '/app/Site/signin.php';
