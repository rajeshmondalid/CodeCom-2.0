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
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Login // <?= $siteName ?></title>
    
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://unpkg.com/lucide@latest"></script>

    <style>
        :root {
            --bg: #0d1117;
            --card-bg: #161b22;
            --border: #30363d;
            --text: #c9d1d9;
            --text-muted: #8b949e;
            --primary: #238636;
            --primary-hover: #2ea043;
            --input-bg: #010409;
            --accent: #58a6ff;
            --danger: #f85149;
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

        .login-card {
            background: var(--card-bg);
            border: 1px solid var(--border);
            border-radius: 12px;
            padding: 40px;
            width: 100%;
            max-width: 400px;
            box-shadow: 0 8px 24px rgba(0,0,0,0.2);
            text-align: center;
            position: relative;
            z-index: 1;
        }

        .logo-container { margin-bottom: 20px; }
        .logo-img { max-height: 80px; width: auto; border-radius: 8px; }

        .brand { margin-bottom: 30px; }
        .brand h1 { margin: 0; font-size: 1.8rem; color: #fff; display: flex; align-items: center; justify-content: center; gap: 10px; }
        .brand p { color: var(--text-muted); margin: 5px 0 0 0; font-size: 0.9rem; }

        .form-group { margin-bottom: 20px; text-align: left; }
        .form-label { display: block; margin-bottom: 8px; font-size: 0.9rem; font-weight: 500; color: var(--text); }

        .input-wrapper { position: relative; }
        .input-icon { position: absolute; left: 12px; top: 50%; transform: translateY(-50%); color: var(--text-muted); pointer-events: none; }

        .form-input {
            width: 100%;
            background: var(--input-bg);
            border: 1px solid var(--border);
            color: #fff;
            padding: 12px 12px 12px 40px;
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

        .alert {
            background: rgba(248, 81, 73, 0.15);
            border: 1px solid rgba(248, 81, 73, 0.4);
            color: var(--danger);
            padding: 12px;
            border-radius: 6px;
            font-size: 0.9rem;
            text-align: left;
            margin-bottom: 20px;
        }

        .footer-credits { margin-top: 20px; font-size: 0.8rem; color: var(--text-muted); opacity: 0.7; }
        
        .help-link {
            color: var(--text-muted);
            cursor: pointer;
            text-decoration: underline;
            transition: color 0.2s;
        }
        .help-link:hover { color: var(--accent); }

        /* --- MODAL STYLES --- */
        .modal-overlay {
            display: none;
            position: fixed;
            top: 0; left: 0; width: 100%; height: 100%;
            background: rgba(0, 0, 0, 0.7);
            z-index: 100;
            backdrop-filter: blur(4px);
            align-items: center;
            justify-content: center;
        }
        
        .modal {
            background: var(--card-bg);
            border: 1px solid var(--border);
            padding: 30px;
            border-radius: 12px;
            max-width: 350px;
            width: 90%;
            text-align: center;
            box-shadow: 0 20px 50px rgba(0,0,0,0.5);
            animation: fadeIn 0.3s ease;
        }

        @keyframes fadeIn { from { opacity: 0; transform: translateY(-10px); } to { opacity: 1; transform: translateY(0); } }

        .close-modal {
            margin-top: 20px;
            background: var(--input-bg);
            color: var(--text);
            border: 1px solid var(--border);
            padding: 8px 16px;
            border-radius: 6px;
            cursor: pointer;
            font-size: 0.9rem;
        }
        .close-modal:hover { background: #1f2428; }
        
        .contact-box {
            margin-top: 15px;
            padding: 15px;
            background: rgba(88, 166, 255, 0.1);
            border: 1px solid rgba(88, 166, 255, 0.2);
            border-radius: 8px;
            color: var(--accent);
        }
    </style>
    <link rel="stylesheet" href="assets/css/theme.css">
</head>
<body class="participant-login">

    <div class="login-card">
        <div class="logo-container">
            <img src="https://skf.edu.in/images/skf-newlogo-new1.jpg?v=3" alt="SKF Logo" class="logo-img">
        </div>

        <div class="brand">
            <h1><i data-lucide="terminal-square" color="#58a6ff"></i> <?= $siteName ?></h1>
            <p>Team Access Portal</p>
        </div>

        <?php if (isset($_GET['error'])): ?>
            <div class="alert">
                <?= htmlspecialchars($_GET['error']) ?>
            </div>
        <?php endif; ?>

        <form action="" method="post">
            <div class="form-group">
                <label class="form-label">Team Leader Email</label>
                <div class="input-wrapper">
                    <i data-lucide="mail" width="18" class="input-icon"></i>
                    <input required name="email" class="form-input" type="email" placeholder="leader@example.com" />
                </div>
            </div>

            <div class="form-group">
                <label class="form-label">Password</label>
                <div class="input-wrapper">
                    <i data-lucide="lock" width="18" class="input-icon"></i>
                    <input required name="password" class="form-input" type="password" placeholder="••••••••" />
                </div>
            </div>

            <button class="submit-btn" type="submit">Sign In</button>
        </form>
        <?php if ($siteSettings['registration_open']): ?>
            <p class="signup-link"><a href="register.php">Register a team</a></p>
        <?php endif; ?>
        
        <div style="text-align:center; margin-top:20px; font-size:0.85rem; color:var(--text-muted);">
            Need help? <span class="help-link" onclick="openModal()">Contact Support</span>
        </div>
    </div>

    <div class="footer-credits">
        Developed By HyprDevs Software Solutions
    </div>

    <div id="helpModal" class="modal-overlay">
        <div class="modal">
            <i data-lucide="headset" size="40" color="#58a6ff" style="margin-bottom:15px"></i>
            <h2 style="margin:0 0 10px 0; color:#fff;">Support Contact</h2>
            <p style="color:var(--text-muted); margin-bottom:15px;">Please contact the administrator for login issues.</p>
            
            <div class="contact-box">
                <div style="font-weight:700; font-size:1.1rem; margin-bottom:5px;">Rajesh Mondal</div>
                <div style="font-family:monospace; font-size:1rem;">+91 7908971324</div>
            </div>

            <button class="close-modal" onclick="closeModal()">Close</button>
        </div>
    </div>

    <script>
        lucide.createIcons();

        function openModal() {
            document.getElementById('helpModal').style.display = 'flex';
        }

        function closeModal() {
            document.getElementById('helpModal').style.display = 'none';
        }

        // Close on outside click
        document.getElementById('helpModal').addEventListener('click', function(e) {
            if (e.target === this) closeModal();
        });
    </script>
</body>
</html>
