<?php
session_start();

// 1. Config Loader
if (file_exists('config.php')) {
    require 'config.php';
} elseif (file_exists('../config.php')) {
    require '../config.php';
} else {
    die("Error: config.php not found.");
}

// 2. Security Check
if (!isset($_SESSION['admin_email'])) {
    header('Location: login.php');
    exit;
}

// 3. Data Fetching
require dirname(__DIR__) . '/app/Site/settings.php';
try {
    $siteName = htmlspecialchars(readSiteSettings($pdo)['site_name']);
    $stats = [];
    
    // Basic Counters
    $stats['exams'] = $pdo->query("SELECT COUNT(*) FROM exams")->fetchColumn();
    $stats['teams'] = $pdo->query("SELECT COUNT(*) FROM teams")->fetchColumn();
    $stats['questions'] = $pdo->query("SELECT COUNT(*) FROM questions")->fetchColumn();
    $stats['submissions'] = $pdo->query("SELECT COUNT(*) FROM submissions")->fetchColumn();

    // --- Team Performance Leaderboard ---
    $stmt = $pdo->query("
        SELECT 
            t.id, t.team_name, t.ld_name,
            COUNT(s.id) as total_attempts,
            COUNT(DISTINCT CASE WHEN s.pass = 1 THEN s.question_id END) as solved_count
        FROM teams t
        LEFT JOIN submissions s ON t.id = s.team_id
        GROUP BY t.id
        ORDER BY solved_count DESC, total_attempts ASC
        LIMIT 5
    ");
    $team_performance = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    die("Database Error: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Command Center</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://unpkg.com/lucide@latest"></script>
    <style>
        :root {
            --bg-body: #09090b;
            --bg-card: #18181b;
            --bg-hover: #27272a;
            --border: #3f3f46;
            --text-main: #e4e4e7;
            --text-muted: #a1a1aa;
            --primary: #6366f1; /* Indigo */
            --primary-hover: #4f46e5;
            --success: #10b981;
            --danger: #ef4444;
            --warning: #f59e0b;
        }

        * { box-sizing: border-box; }

        body {
            background-color: var(--bg-body);
            color: var(--text-main);
            font-family: 'Inter', sans-serif;
            margin: 0;
            display: flex;
            min-height: 100vh;
        }

        /* SIDEBAR */
        .sidebar {
            width: 260px;
            background: #000;
            border-right: 1px solid var(--border);
            padding: 24px;
            display: flex; flex-direction: column;
            position: fixed; height: 100%; z-index: 10;
        }

        .brand {
            font-size: 1.2rem; font-weight: 800; color: #fff;
            margin-bottom: 40px; display: flex; align-items: center; gap: 12px;
        }

        .nav-section {
            font-size: 0.75rem; color: var(--text-muted); text-transform: uppercase;
            letter-spacing: 1px; margin-bottom: 10px; margin-top: 20px; font-weight: 700;
        }

        .nav-item {
            display: flex; align-items: center; gap: 12px;
            padding: 10px 12px; color: var(--text-muted); text-decoration: none;
            border-radius: 8px; font-weight: 500; margin-bottom: 4px; transition: 0.2s;
        }
        .nav-item:hover, .nav-item.active { background: var(--bg-hover); color: #fff; }
        .nav-item.active { background: rgba(99, 102, 241, 0.1); color: var(--primary); }

        /* MAIN CONTENT */
        .main { margin-left: 260px; flex: 1; padding: 40px; }

        .header {
            display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px;
        }
        .header h1 { margin: 0; font-size: 1.8rem; font-weight: 700; }
        
        /* GRID LAYOUTS */
        .bento-grid {
            display: grid; grid-template-columns: repeat(4, 1fr); gap: 20px; margin-bottom: 30px;
        }
        .col-span-2 { grid-column: span 2; }
        .col-span-4 { grid-column: span 4; }

        .card {
            background: var(--bg-card); border: 1px solid var(--border);
            border-radius: 12px; padding: 24px; display: flex; flex-direction: column;
            justify-content: center; position: relative; overflow: hidden;
            transition: transform 0.2s, border-color 0.2s;
        }
        .card:hover { border-color: var(--text-muted); }

        /* Quick Actions Cards */
        .action-card {
            text-decoration: none; color: white; cursor: pointer;
            background: linear-gradient(145deg, var(--bg-card), var(--bg-hover));
        }
        .action-card:hover { transform: translateY(-2px); border-color: var(--primary); }
        .action-icon {
            width: 40px; height: 40px; border-radius: 8px; background: var(--bg-body);
            display: flex; align-items: center; justify-content: center; margin-bottom: 15px;
            color: var(--primary); border: 1px solid var(--border);
        }
        .action-title { font-weight: 600; font-size: 1rem; margin-bottom: 5px; }
        .action-desc { font-size: 0.8rem; color: var(--text-muted); }

        /* Stats */
        .stat-val { font-size: 2.2rem; font-weight: 800; line-height: 1; margin-bottom: 5px; }
        .stat-lbl { color: var(--text-muted); font-size: 0.9rem; font-weight: 500; }

        /* Clarity Card */
        .clarity-card {
            background: linear-gradient(135deg, #1c212c 0%, #0b0e14 100%);
            border-color: #30363d;
        }
        .clarity-logo { display: flex; align-items: center; gap: 10px; margin-bottom: 15px; }
        .clarity-btn {
            display: inline-flex; align-items: center; gap: 8px;
            background: #fff; color: #000; padding: 8px 16px; border-radius: 6px;
            text-decoration: none; font-weight: 700; font-size: 0.9rem; margin-top: auto;
            width: fit-content; transition: 0.2s;
        }
        .clarity-btn:hover { background: #e4e4e7; }

        /* Table */
        .table-container { background: var(--bg-card); border: 1px solid var(--border); border-radius: 12px; overflow: hidden; }
        .table-header { padding: 20px; border-bottom: 1px solid var(--border); display: flex; justify-content: space-between; align-items: center; }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 16px 20px; text-align: left; border-bottom: 1px solid var(--border); }
        th { color: var(--text-muted); font-size: 0.8rem; text-transform: uppercase; font-weight: 600; }
        td { color: var(--text-main); font-size: 0.95rem; }
        tr:last-child td { border-bottom: none; }
        
        @media (max-width: 1024px) {
            .bento-grid { grid-template-columns: 1fr; }
            .col-span-2, .col-span-4 { grid-column: auto; }
            .sidebar { width: 70px; padding: 20px 10px; }
            .brand span, .nav-item span, .nav-section { display: none; }
            .main { margin-left: 70px; }
        }
    </style>
    <link rel="stylesheet" href="../assets/css/theme.css">
</head>
<body class="admin-dashboard">

    <nav class="sidebar">
        <div class="brand">
            <div style="background:var(--primary); padding:6px; border-radius:8px;"><i data-lucide="layout-grid" color="white" size="20"></i></div>
            <span>Admin Panel</span>
        </div>

        <div class="nav-section">Overview</div>
        <a href="index.php" class="nav-item active"><i data-lucide="home" size="20"></i> <span>Dashboard</span></a>
        
        <div class="nav-section">Management</div>
        <a href="teams.php" class="nav-item"><i data-lucide="users" size="20"></i> <span>Teams</span></a>
        <a href="manage_notices.php" class="nav-item"><i data-lucide="bell" size="20"></i> <span>Notices</span></a>
        <a href="exams.php" class="nav-item"><i data-lucide="file-text" size="20"></i> <span>Exams</span></a>
        <a href="questions.php" class="nav-item"><i data-lucide="help-circle" size="20"></i> <span>Questions</span></a>
        <a href="submissions.php" class="nav-item"><i data-lucide="code" size="20"></i> <span>Submissions</span></a>
        <a href="exam_activity.php" class="nav-item"><i data-lucide="shield" size="20"></i> <span>Exam Activity</span></a>

        <div class="nav-section">Configuration</div>
        <a href="settings.php" class="nav-item"><i data-lucide="settings" size="20"></i> <span>Website Settings</span></a>
        <a href="certificate_settings.php" class="nav-item"><i data-lucide="award" size="20"></i> <span>Certificates</span></a>

        <div class="sidebar-account" style="margin-top:auto; border-top:1px solid var(--border); padding-top:20px;">
            <a href="logout.php" class="nav-item" style="color:var(--danger);"><i data-lucide="log-out" size="20"></i> <span>Logout</span></a>
        </div>
    </nav>

    <main class="main">
        <header class="header">
            <div>
                <h1 style="margin-bottom: 5px;">Command Center</h1>
                <span style="color:var(--text-muted)">Overview for <?= $siteName ?></span>
            </div>
        </header>

        <div class="bento-grid">
            <div class="card">
                <div class="stat-val"><?= $stats['teams'] ?></div>
                <div class="stat-lbl">Registered Teams</div>
            </div>
            <div class="card">
                <div class="stat-val"><?= $stats['submissions'] ?></div>
                <div class="stat-lbl">Total Submissions</div>
            </div>
            <div class="card">
                <div class="stat-val"><?= $stats['questions'] ?></div>
                <div class="stat-lbl">Question Bank</div>
            </div>
            <div class="card">
                <div class="stat-val" style="color:var(--success);"><?= $stats['exams'] ?></div>
                <div class="stat-lbl">Active Exams</div>
            </div>
        </div>

        <div class="bento-grid">
            <a href="manage_notices.php" class="card action-card">
                <div class="action-icon"><i data-lucide="bell" size="20"></i></div>
                <div class="action-title">Notice Board</div>
                <div class="action-desc">Post Announcements & Updates</div>
            </a>

            <a href="print_bulk.php" class="card action-card">
                <div class="action-icon"><i data-lucide="printer" size="20"></i></div>
                <div class="action-title">Bulk Printing</div>
                <div class="action-desc">Generate All Certificates at once</div>
            </a>

            <a href="add_team.php" class="card action-card">
                <div class="action-icon"><i data-lucide="user-plus" size="20"></i></div>
                <div class="action-title">Add New Team</div>
                <div class="action-desc">Register a new team manually</div>
            </a>

            <div class="card clarity-card">
                <div class="clarity-logo">
                    <img src="https://claritystatic.azureedge.net/images/logo.ico" width="20" alt="">
                    <span style="font-weight:700; color:#fff;">Microsoft Clarity</span>
                </div>
                <div style="color:#a1a1aa; font-size:0.85rem; margin-bottom:15px;">
                    Watch live user sessions and screen recordings.
                </div>
                <a href="https://clarity.microsoft.com/projects/view/v85gjw0xvw/recordings" target="_blank" class="clarity-btn">
                    Watch Live <i data-lucide="external-link" size="16"></i>
                </a>
            </div>
        </div>

        <div class="table-container">
            <div class="table-header">
                <h3 style="margin:0;">Top Performing Teams</h3>
                <a href="submissions.php" style="color:var(--primary); text-decoration:none; font-size:0.9rem; font-weight:600;">View All Activity &rarr;</a>
            </div>
            <table>
                <thead>
                    <tr>
                        <th>Rank</th>
                        <th>Team Name</th>
                        <th>Leader</th>
                        <th>Solved</th>
                        <th>Attempts</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    if(count($team_performance) > 0): 
                        $rank = 1;
                        foreach($team_performance as $row):
                    ?>
                    <tr>
                        <td style="font-weight:700; color:var(--text-muted);">#<?= $rank++ ?></td>
                        <td style="font-weight:600; color:#fff;"><?= htmlspecialchars($row['team_name']) ?></td>
                        <td><?= htmlspecialchars($row['ld_name']) ?></td>
                        <td style="color:var(--success); font-weight:700;"><?= $row['solved_count'] ?></td>
                        <td><?= $row['total_attempts'] ?></td>
                    </tr>
                    <?php endforeach; else: ?>
                    <tr>
                        <td colspan="5" style="text-align:center; padding:30px; color:var(--text-muted);">No data available yet.</td>
                    </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

    </main>

    <script>
        lucide.createIcons();
    </script>
</body>
</html>
