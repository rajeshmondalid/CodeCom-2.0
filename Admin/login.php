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
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = is_string($_POST['email'] ?? null) ? trim($_POST['email']) : '';
    $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';

    if ($email === '' || $password === '' || strlen($password) > 72 || str_contains($password, "\0")) {
        header('Location: login.php?error=' . urlencode('Please fill in all fields'));
        exit;
    }

    // Hardcoded Admin Credentials (from your snippet)
    // Password: admin
    $user = [
        'em' => 'codecom@hyprdevs.com',
        'hash' => '$2a$12$4ByUOu2yczSsxvOHBinSVOhxvqPMm2wBecdpeRNWktx5eAKecCLXe'
    ];

    if ($email === $user['em'] && password_verify(trim($password), $user['hash'])) {
        session_regenerate_id(true);
        $_SESSION['admin_email'] = $user['em'];
        header('Location: index.php');
        exit;
    }

    try {
        require_once __DIR__ . '/config.php';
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
        error_log('Volunteer sign-in failed (SQLSTATE ' . $exception->getCode() . ').');
    }

    header('Location: login.php?error=' . urlencode('Invalid email or password'));
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <link rel="icon" type="image/png" href="../images/logo.png">
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Admin sign-in // CodeCom</title>
    
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://unpkg.com/lucide@latest"></script>

    <style>
        :root {
            --bg: #0d1117;
            --card-bg: #161b22;
            --border: #30363d;
            --text: #c9d1d9;
            --text-muted: #8b949e;
            --primary: #238636; /* Admin Green */
            --primary-hover: #2ea043;
            --input-bg: #010409;
            --accent: #58a6ff;
            --danger: #da3633;
        }

        * { box-sizing: border-box; }

        body {
            margin: 0;
            padding: 0;
            background-color: var(--bg);
            color: var(--text);
            font-family: 'Inter', sans-serif;
            height: 100vh;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
        }

        /* --- Card Styles --- */
        .login-card {
            background: var(--card-bg);
            border: 1px solid var(--border);
            border-radius: 12px;
            padding: 40px;
            width: 100%;
            max-width: 400px;
            box-shadow: 0 8px 24px rgba(0,0,0,0.2);
            text-align: center;
        }

        .logo-container { margin-bottom: 20px; }
        .logo-img { max-height: 80px; width: auto; border-radius: 8px; }

        .brand { margin-bottom: 30px; }
        .brand h1 { 
            margin: 0; font-size: 1.8rem; color: #fff; 
            display: flex; align-items: center; justify-content: center; gap: 10px; 
        }
        .signin-subtitle { margin: 8px 0 0; color: var(--text-muted); font-size: .86rem; }
        .brand-badge {
            display: inline-block;
            background: rgba(218, 54, 51, 0.15); /* Red/Orange Tint for Admin */
            color: #ff7b72;
            font-size: 0.75rem;
            font-weight: 700;
            padding: 4px 10px;
            border-radius: 20px;
            margin-top: 5px;
            border: 1px solid rgba(218, 54, 51, 0.3);
        }

        /* --- Form Styles --- */
        .form-group { margin-bottom: 20px; text-align: left; }
        .form-label { display: block; margin-bottom: 8px; font-size: 0.9rem; font-weight: 500; color: var(--text); }

        .input-wrapper { position: relative; }
        .input-icon { 
            position: absolute; left: 12px; top: 50%; transform: translateY(-50%); 
            color: var(--text-muted); pointer-events: none; 
        }

        .form-input {
            width: 100%;
            background: var(--input-bg);
            border: 1px solid var(--border);
            color: #fff;
            padding: 12px 12px 12px 40px; /* Space for icon */
            border-radius: 6px;
            font-size: 0.95rem;
            font-family: inherit;
            transition: border-color 0.2s;
        }
        .form-input:focus { outline: none; border-color: var(--accent); }

        .submit-btn {
            width: 100%;
            background: var(--primary);
            color: #fff;
            border: none;
            padding: 12px;
            border-radius: 6px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: background 0.2s;
            margin-top: 10px;
        }
        .submit-btn:hover { background: var(--primary-hover); }

        /* --- Alert --- */
        .alert {
            background: rgba(218, 54, 51, 0.15);
            border: 1px solid rgba(218, 54, 51, 0.4);
            color: #ff7b72;
            padding: 12px;
            border-radius: 6px;
            font-size: 0.9rem;
            text-align: left;
            margin-bottom: 20px;
            display: flex; align-items: center; gap: 8px;
        }

        .footer-credits { 
            margin-top: 30px; font-size: 0.8rem; color: var(--text-muted); opacity: 0.6; 
        }
    </style>
    <link rel="stylesheet" href="../assets/css/theme.css">
</head>
<body class="admin-login">

    <div class="login-card">
        <div class="logo-container">
            <img src="../images/logo.png" alt="CodeCom" class="codecom-logo" width="240" height="80">
        </div>

        <div class="brand">
            <h1>Portal sign-in</h1>
            <p class="signin-subtitle">For administrators and approved volunteers</p>
        </div>

        <?php if (is_string($_GET['error'] ?? null)): ?>
            <div class="alert" role="alert">
                <i data-lucide="alert-circle" width="18"></i>
                <?= htmlspecialchars($_GET['error']) ?>
            </div>
        <?php endif; ?>

        <form action="" method="post">
            <div class="form-group">
                <label class="form-label" for="admin-email">Email address</label>
                <div class="input-wrapper">
                    <i data-lucide="user-cog" width="18" class="input-icon"></i>
                    <input required id="admin-email" name="email" class="form-input" type="email" autocomplete="username">
                </div>
            </div>

            <div class="form-group">
                <label class="form-label" for="admin-password">Password</label>
                <div class="input-wrapper">
                    <i data-lucide="lock" width="18" class="input-icon"></i>
                    <input required id="admin-password" name="password" class="form-input" type="password" autocomplete="current-password">
                </div>
            </div>

            <button class="submit-btn" type="submit">Continue to portal</button>
        </form>
    </div>

    <div class="footer-credits">
        Developed By HyprDevs Software Solutions
    </div>

    <script>
        lucide.createIcons();
    </script>
</body>
</html>
