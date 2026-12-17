<?php
session_start();

// 1. Redirect if already logged in
if (isset($_SESSION['admin_email'])) {
    header('Location: index.php');
    exit;
}
if (isset($_SESSION['volunteer_id'])) {
    header('Location: ../Volunteer/index.php');
    exit;
}

// 2. Handle Login Logic
require dirname(__DIR__) . '/app/Site/signin_token.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = is_string($_POST['email'] ?? null) ? trim($_POST['email']) : '';
    $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';

    if ($email === '' || $password === '' || strlen($password) > 72 || str_contains($password, "\0")) {
        header('Location: login.php?error=' . urlencode('Please fill in all fields'));
        exit;
    }

    try {
        require_once __DIR__ . '/config.php';
        require dirname(__DIR__) . '/app/Site/rate_limit.php';
        limitSignIn($pdo, $email, 'staff');
        $adminStatement = $pdo->prepare('SELECT id, email, password_hash FROM admin_users WHERE email = ? LIMIT 1');
        $adminStatement->execute([strtolower($email)]);
        $admin = $adminStatement->fetch(PDO::FETCH_ASSOC);
        if ($admin && password_verify($password, $admin['password_hash'])) {
            $pdo->prepare('UPDATE admin_users SET last_login_at = NOW() WHERE id = ?')
                ->execute([(int) $admin['id']]);
            session_regenerate_id(true);
            $_SESSION['admin_id'] = (int) $admin['id'];
            $_SESSION['admin_email'] = $admin['email'];
            header('Location: index.php');
            exit;
        }

        $statement = $pdo->prepare('SELECT id, password_hash, portal_status FROM volunteer_registrations WHERE email = ? LIMIT 1');
        $statement->execute([strtolower($email)]);
        $volunteer = $statement->fetch(PDO::FETCH_ASSOC);
        if ($volunteer && password_verify($password, $volunteer['password_hash'])) {
            if ($volunteer['portal_status'] !== 'active') {
                $message = $volunteer['portal_status'] === 'suspended'
                    ? 'Your volunteer portal access is suspended.'
                    : 'Your volunteer application is awaiting portal approval.';
                header('Location: login.php?error=' . urlencode($message));
                exit;
            }
            session_regenerate_id(true);
            $_SESSION['volunteer_id'] = (int) $volunteer['id'];
            $_SESSION['volunteer_credential'] = hash('sha256', $volunteer['password_hash']);
            $pdo->prepare('UPDATE volunteer_registrations SET last_login_at = NOW() WHERE id = ?')
                ->execute([(int) $volunteer['id']]);
            header('Location: ../Volunteer/index.php');
            exit;
        }
    } catch (PDOException $exception) {
        error_log('Staff sign-in failed (SQLSTATE ' . $exception->getCode() . ').');
    }

    header('Location: login.php?error=' . urlencode('Invalid email or password'));
    exit;
}
$isStaff = true;
$assetPrefix = '../';
require dirname(__DIR__) . '/app/Site/signin.php';
