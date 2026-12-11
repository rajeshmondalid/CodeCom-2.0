<?php
session_start();
include 'config.php';

// --- 1. SECURITY CHECK ---
// Checks for any valid admin session variable
$is_logged_in = false;
if (isset($_SESSION['admin_email']) || isset($_SESSION['username']) || isset($_SESSION['login']) || isset($_SESSION['id'])) {
    $is_logged_in = true;
}

if (!$is_logged_in) {
    die("<div style='text-align:center; padding:50px; font-family:sans-serif;'>
            <h2>Access Denied</h2>
            <p>You are not logged in as an Administrator.</p>
            <p><a href='login.php'>Click here to Login</a></p>
         </div>");
}

// --- 2. FETCH TEAMS & ATTENDANCE ---
// We use a subquery to count submissions. If count > 0, they attended.
$sql = "SELECT t.*, 
        (SELECT COUNT(*) FROM submissions s WHERE s.team_id = t.id) as attempt_count 
        FROM teams t ORDER BY t.id ASC";
$stmt = $pdo->query($sql);
$teams = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <link rel="icon" type="image/png" href="../images/logo.png">
    <meta charset="UTF-8">
    <title>Manage Certificates // Admin</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://unpkg.com/lucide@latest"></script>
    <style>
        :root { --bg: #0d1117; --card: #161b22; --border: #30363d; --text: #c9d1d9; }
        body { background: var(--bg); color: var(--text); font-family: 'Inter', sans-serif; padding: 30px; margin: 0; }
        .container { max-width: 1200px; margin: 0 auto; }
        
        h1 { margin-bottom: 20px; color: var(--theme-text); display: flex; align-items: center; gap: 10px; }
        
        /* Table Styling */
        .table-wrapper { overflow-x: auto; background: var(--card); border: 1px solid var(--border); border-radius: 8px; box-shadow: 0 4px 12px rgba(0,0,0,0.2); }
        table { width: 100%; border-collapse: collapse; min-width: 800px; }
        th, td { padding: 14px 20px; text-align: left; border-bottom: 1px solid var(--border); }
        th { background: var(--theme-raised); color: var(--theme-muted); font-size: 0.85rem; text-transform: uppercase; letter-spacing: 0.5px; }
        tr:hover { background: var(--theme-raised); }
        
        /* Badges */
        .badge { padding: 4px 10px; border-radius: 12px; font-size: 0.75rem; font-weight: 700; display: inline-block; }
        .attended { background: rgba(35, 134, 54, 0.2); color: #22632c; border: 1px solid rgba(35, 134, 54, 0.4); }
        .absent { background: rgba(248, 81, 73, 0.2); color: var(--theme-error); border: 1px solid rgba(248, 81, 73, 0.4); }

        /* Action Buttons */
        .cert-btn {
            text-decoration: none; display: inline-flex; align-items: center; gap: 6px;
            padding: 6px 12px; border-radius: 6px; font-size: 0.8rem; font-weight: 600;
            background: var(--theme-button); color: white; margin-right: 6px; margin-bottom: 6px; transition: 0.2s;
        }
        .cert-btn:hover { background: var(--theme-button-hover); }
        .cert-btn.disabled { opacity: 0.5; pointer-events: none; background: var(--theme-line); color: var(--theme-muted); }
        
        /* Header Buttons */
        .btn-back { color: var(--theme-link); text-decoration: none; display: flex; align-items: center; gap: 6px; font-weight: 600; }
        .btn-back:hover { text-decoration: underline; }

        .btn-bulk {
            background: var(--theme-button); color: white; text-decoration: none;
            padding: 10px 20px; border-radius: 6px; font-weight: 700; font-size: 0.9rem;
            display: flex; align-items: center; gap: 8px; border: 1px solid rgba(255,255,255,0.1);
            transition: all 0.2s;
        }
        .btn-bulk:hover { background: var(--theme-button-hover); transform: translateY(-2px); }
    </style>
    <link rel="stylesheet" href="../assets/css/theme.css">
</head>
<body>
    <?php require __DIR__ . '/partials/sidebar.php'; ?>

<div class="container">
    <header class="header">
        <h1>Certificates</h1>
        
        <div style="display:flex; flex-wrap:wrap; gap:15px; align-items:center;">
            <a href="print_bulk.php" target="_blank" class="btn-bulk">
                <i data-lucide="printer" size="18"></i> Print certificates
            </a>
            <a href="index.php" class="btn-back"><i data-lucide="arrow-left" size="16"></i> Back to Dashboard</a>
        </div>
    </header>

    <div class="table-wrapper">
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Team Name</th>
                    <th>Status</th>
                    <th>Individual Downloads</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach($teams as $team): ?>
                <?php $attended = $team['attempt_count'] > 0; ?>
                <tr>
                    <td style="font-family:'monospace'; color:var(--theme-muted);">#<?= $team['id'] ?></td>
                    <td><strong style="color:var(--theme-text);"><?= htmlspecialchars($team['team_name']) ?></strong></td>
                    <td>
                        <?php if($attended): ?>
                            <span class="badge attended">ATTENDED</span>
                        <?php else: ?>
                            <span class="badge absent">ABSENT</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <a href="../print_certificate.php?role=leader&team_id=<?= $team['id'] ?>" target="_blank" class="cert-btn <?= !$attended ? 'disabled' : '' ?>">
                            <i data-lucide="crown" size="12"></i> Leader
                        </a>

                        <?php if(!empty($team['m1_name'])): ?>
                        <a href="../print_certificate.php?role=m1&team_id=<?= $team['id'] ?>" target="_blank" class="cert-btn <?= !$attended ? 'disabled' : '' ?>">
                            <i data-lucide="user" size="12"></i> M1
                        </a>
                        <?php endif; ?>

                        <?php if(!empty($team['m2_name'])): ?>
                        <a href="../print_certificate.php?role=m2&team_id=<?= $team['id'] ?>" target="_blank" class="cert-btn <?= !$attended ? 'disabled' : '' ?>">
                            <i data-lucide="user" size="12"></i> M2
                        </a>
                        <?php endif; ?>

                        <?php if(!empty($team['m3_name'])): ?>
                        <a href="../print_certificate.php?role=m3&team_id=<?= $team['id'] ?>" target="_blank" class="cert-btn <?= !$attended ? 'disabled' : '' ?>">
                            <i data-lucide="user" size="12"></i> M3
                        </a>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<script>lucide.createIcons();</script>
</body>
</html>
