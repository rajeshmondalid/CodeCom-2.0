<?php
session_start();
require 'Admin/config.php';

// 1. Security Check
if (!isset($_SESSION['email'])) {
    header('Location: login.php');
    exit;
}

// 2. Fetch Team Data
$stmt = $pdo->prepare("SELECT * FROM teams WHERE ld_em = ?");
$stmt->execute([$_SESSION['email']]);
$team = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$team) {
    die("Team data not found.");
}

// 3. Define Team Members
$members = [
    'leader' => ['name' => $team['ld_name'], 'role' => 'Team Leader'],
    'm1'     => ['name' => $team['m1_name'], 'role' => 'Member 1'],
    'm2'     => ['name' => $team['m2_name'], 'role' => 'Member 2'],
    'm3'     => ['name' => $team['m3_name'], 'role' => 'Member 3']
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <link rel="icon" type="image/png" href="images/logo.png">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Download Certificates // CodeCom</title>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700&display=swap" rel="stylesheet">
    <script src="https://unpkg.com/lucide@latest"></script>
    <style>
        body { background: #0b0e14; color: #f8fafc; font-family: 'Plus Jakarta Sans', sans-serif; display: flex; flex-direction: column; align-items: center; justify-content: center; min-height: 100vh; margin: 0; }
        .container { max-width: 500px; width: 100%; padding: 20px; }
        
        .header { text-align: center; margin-bottom: 30px; }
        .header h1 { margin: 10px 0; font-size: 1.8rem; }
        .header p { color: #94a3b8; margin: 0; }
        
        .card { background: #13171f; border: 1px solid rgba(255,255,255,0.08); border-radius: 16px; overflow: hidden; }
        
        .member-item { display: flex; justify-content: space-between; align-items: center; padding: 20px; border-bottom: 1px solid rgba(255,255,255,0.05); transition: background 0.2s; }
        .member-item:last-child { border-bottom: none; }
        .member-item:hover { background: #1c212c; }
        
        .info h3 { margin: 0 0 4px 0; font-size: 1rem; }
        .info span { font-size: 0.8rem; color: #94a3b8; text-transform: uppercase; letter-spacing: 1px; }
        
        .download-btn { background: #6366f1; color: white; text-decoration: none; padding: 8px 16px; border-radius: 8px; font-weight: 600; font-size: 0.9rem; display: flex; align-items: center; gap: 6px; transition: 0.2s; }
        .download-btn:hover { background: #4f46e5; }
        
        .back-btn { margin-top: 20px; color: #94a3b8; text-decoration: none; display: flex; align-items: center; gap: 8px; font-weight: 600; }
        .back-btn:hover { color: white; }
    </style>
    <link rel="stylesheet" href="assets/css/theme.css?v=<?= substr(hash_file('sha256', __DIR__ . '/assets/css/theme.css'), 0, 12) ?>">
</head>
<body class="participant-certificates">

<div class="container">
    <div class="header">
        <h1>Team certificates</h1>
        <p>Select a member to view and download their certificate.</p>
    </div>

    <div class="card">
        <?php foreach($members as $role_key => $data): ?>
            <?php if(!empty($data['name'])): ?>
            <div class="member-item">
                <div class="info">
                    <h3><?= htmlspecialchars($data['name']) ?></h3>
                    <span><?= htmlspecialchars($data['role']) ?></span>
                </div>
                <a href="print_certificate.php?team_id=<?= $team['id'] ?>&role=<?= $role_key ?>" target="_blank" rel="noopener noreferrer" class="download-btn">
                    <i data-lucide="download" size="16"></i> Download
                </a>
            </div>
            <?php endif; ?>
        <?php endforeach; ?>
    </div>

    <a href="index.php" class="back-btn"><i data-lucide="arrow-left" size="18"></i> Back to Dashboard</a>
</div>

<?php require __DIR__ . '/app/Site/help_reply_notification.php'; ?>
<script>lucide.createIcons();</script>
</body>
</html>
