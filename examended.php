<?php
session_start();
$_SESSION['end'] = true; // Mark exam as ended in session
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <link rel="icon" type="image/webp" href="images/codecom-logo.webp">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Exam Ended // CodeCom</title>
    
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700&display=swap" rel="stylesheet">
    <script src="https://unpkg.com/lucide@latest"></script>

    <style>
        :root {
            --bg: #0b0e14;
            --surface: #13171f;
            --border: #30363d;
            --text: #f8fafc;
            --text-dim: #94a3b8;
            --primary: #6366f1;
        }

        body {
            background-color: var(--bg);
            color: var(--text);
            font-family: 'Plus Jakarta Sans', sans-serif;
            margin: 0;
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 100vh;
        }

        .container {
            text-align: center;
            background: var(--surface);
            border: 1px solid var(--border);
            padding: 40px 50px;
            border-radius: 20px;
            box-shadow: 0 20px 50px rgba(0,0,0,0.5);
            max-width: 450px;
            width: 90%;
            animation: fadeIn 0.5s ease-out;
        }

        .icon-circle {
            width: 80px; height: 80px;
            background: rgba(99, 102, 241, 0.1);
            color: var(--primary);
            border-radius: 50%;
            display: flex; align-items: center; justify-content: center;
            margin: 0 auto 20px auto;
            border: 1px solid rgba(99, 102, 241, 0.2);
        }

        h1 {
            margin: 0 0 10px 0;
            font-size: 1.8rem;
            font-weight: 800;
        }

        p {
            color: var(--text-dim);
            margin-bottom: 30px;
            line-height: 1.5;
        }

        /* CENTERED BUTTON STYLE */
        .btn-home {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            background: var(--primary);
            color: #fff;
            text-decoration: none;
            padding: 12px 30px;
            border-radius: 8px;
            font-weight: 700;
            font-size: 1rem;
            transition: all 0.2s ease;
            border: 1px solid transparent;
        }

        .btn-home:hover {
            background: #4f46e5;
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(99, 102, 241, 0.3);
        }

        @keyframes fadeIn { from { opacity: 0; transform: scale(0.9); } to { opacity: 1; transform: scale(1); } }
    </style>
    <link rel="stylesheet" href="assets/css/theme.css?v=<?= substr(hash_file('sha256', __DIR__ . '/assets/css/theme.css'), 0, 12) ?>">
</head>
<body class="exam-closed">

    <div class="container">
        <h1>Exam ended</h1>
        <p>You can review your recent submissions from the dashboard.</p>

        <a href="index.php" class="btn-home">
            <i data-lucide="layout-dashboard" size="18"></i>
            Return to Dashboard
        </a>
    </div>

    <?php require __DIR__ . '/app/Site/help_reply_notification.php'; ?>

    <script>
        lucide.createIcons();
        // Clear exam storage to prevent re-entry
        localStorage.removeItem('examEndTime');
    </script>
</body>
</html>
