<?php
session_start();
// Security Check
if (!isset($_SESSION['admin_email'])) {
    header('Location: login.php');
    exit;
}
include 'config.php';

// Handle Delete Request
$msg = "";
$error = "";
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_id'])) {
    $delete_id = intval($_POST['delete_id']);
    try {
        $del_stmt = $pdo->prepare("DELETE FROM teams WHERE id = ?");
        $del_stmt->execute([$delete_id]);
        $msg = "Team deleted successfully.";
    } catch (PDOException $e) {
        $error = "Error deleting team: " . $e->getMessage();
    }
}

// Fetch Teams
$stmt = $pdo->query("SELECT * FROM teams ORDER BY id DESC");
$teams = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Teams // Admin</title>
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
            --danger: #f85149;
            --accent: #58a6ff;
            --watch: #d29922; /* Color for Watch Button */
        }

        * { box-sizing: border-box; }

        body {
            background: var(--bg);
            color: var(--text);
            font-family: 'Inter', sans-serif;
            margin: 0;
            padding: 40px;
        }

        /* --- Header & Actions --- */
        .header {
            max-width: 1200px;
            margin: 0 auto 30px auto;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .header h1 { margin: 0; color: #fff; font-size: 1.8rem; }

        /* BACK BUTTON STYLE */
        .back-btn {
            width: 40px; height: 40px; border-radius: 50%; background: var(--card-bg);
            border: 1px solid var(--border); display: flex; align-items: center; justify-content: center;
            color: var(--text); text-decoration: none; transition: all 0.2s; margin-right: 15px;
        }
        .back-btn:hover { border-color: var(--accent); color: var(--accent); transform: translateX(-3px); }

        .add-btn {
            background: var(--primary);
            color: white;
            padding: 10px 20px;
            border-radius: 6px;
            text-decoration: none;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 8px;
            transition: 0.2s;
        }
        .add-btn:hover { background: #2ea043; }

        .search-container {
            max-width: 1200px;
            margin: 0 auto 20px auto;
            position: relative;
        }
        .search-input {
            width: 100%;
            background: var(--card-bg);
            border: 1px solid var(--border);
            padding: 12px 12px 12px 40px;
            color: white;
            border-radius: 8px;
            font-size: 1rem;
        }
        .search-input:focus { outline: 1px solid var(--accent); }
        .search-icon {
            position: absolute;
            left: 12px;
            top: 50%;
            transform: translateY(-50%);
            color: var(--text-muted);
        }

        /* --- Grid Layout --- */
        .grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
            gap: 20px;
            max-width: 1200px;
            margin: 0 auto;
        }

        /* --- Team Card --- */
        .team-card {
            background: var(--card-bg);
            border: 1px solid var(--border);
            border-radius: 10px;
            padding: 20px;
            transition: transform 0.2s;
            position: relative;
            display: flex;
            flex-direction: column;
        }
        .team-card:hover { border-color: var(--text-muted); transform: translateY(-2px); }

        .card-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 15px;
            padding-bottom: 15px;
            border-bottom: 1px solid var(--border);
        }

        .team-avatar {
            width: 40px;
            height: 40px;
            border-radius: 8px;
            background: linear-gradient(135deg, var(--primary), #1a7f37);
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            font-size: 1.2rem;
            margin-right: 12px;
        }

        .team-title h3 { margin: 0; color: #fff; font-size: 1.1rem; }
        .team-id { font-size: 0.8rem; color: var(--text-muted); font-family: monospace; }

        .info-row {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 8px;
            font-size: 0.9rem;
            color: var(--text);
        }
        .info-row i { color: var(--text-muted); }

        .members-list {
            background: rgba(255,255,255,0.03);
            padding: 10px;
            border-radius: 6px;
            margin-top: 15px;
            font-size: 0.85rem;
        }
        .member-badge {
            display: inline-block;
            background: #21262d;
            border: 1px solid var(--border);
            padding: 2px 8px;
            border-radius: 12px;
            margin: 2px;
            color: var(--text-muted);
        }

        .card-actions {
            margin-top: auto;
            padding-top: 20px;
            display: flex;
            justify-content: flex-end;
            gap: 10px;
        }

        .action-btn {
            background: transparent;
            border: 1px solid var(--border);
            padding: 6px 12px;
            border-radius: 6px;
            cursor: pointer;
            font-size: 0.85rem;
            display: flex;
            align-items: center;
            gap: 6px;
            text-decoration: none;
            color: var(--text);
            transition: 0.2s;
        }
        .edit-btn:hover { background: #21262d; border-color: var(--text-muted); }
        .delete-btn { color: var(--danger); border-color: rgba(248, 81, 73, 0.4); }
        .delete-btn:hover { background: rgba(248, 81, 73, 0.1); border-color: var(--danger); }
        
        /* WATCH BUTTON STYLE */
        .watch-btn { color: var(--watch); border-color: rgba(210, 153, 34, 0.4); }
        .watch-btn:hover { background: rgba(210, 153, 34, 0.1); border-color: var(--watch); }

        .alert {
            padding: 15px;
            margin: 0 auto 20px auto;
            max-width: 1200px;
            border-radius: 6px;
            background: rgba(56, 139, 253, 0.15);
            color: var(--accent);
            border: 1px solid rgba(56, 139, 253, 0.4);
        }
    </style>
    <link rel="stylesheet" href="../assets/css/theme.css">
</head>
<body>

    <div class="header">
        <div style="display:flex; align-items:center;">
            <a href="index.php" class="back-btn" title="Back to Dashboard">
                <i data-lucide="arrow-left" width="20"></i>
            </a>
            <h1>Registered Teams</h1>
        </div>
        
        <a href="add_team.php" class="add-btn">
            <i data-lucide="user-plus"></i> Add New Team
        </a>
    </div>

    <?php if($msg) echo "<div class='alert'>$msg</div>"; ?>
    <?php if($error) echo "<div class='alert' style='color:var(--danger); border-color:var(--danger);'>$error</div>"; ?>

    <div class="search-container">
        <i data-lucide="search" width="18" class="search-icon"></i>
        <input type="text" id="searchInput" class="search-input" placeholder="Search teams by name, email, or leader..." onkeyup="filterTeams()">
    </div>

    <div class="grid" id="teamGrid">
        <?php foreach ($teams as $team): ?>
        <div class="team-card">
            <div class="card-header">
                <div style="display:flex; align-items:center;">
                    <div class="team-avatar">
                        <?= strtoupper(substr($team['team_name'], 0, 1)) ?>
                    </div>
                    <div class="team-title">
                        <h3 class="t-name"><?= htmlspecialchars($team['team_name']) ?></h3>
                        <span class="team-id">ID: #<?= $team['id'] ?></span>
                    </div>
                </div>
            </div>

            <div class="info-row">
                <i data-lucide="crown" width="16"></i> 
                <strong style="color:#fff;">Leader:</strong> <?= htmlspecialchars($team['ld_name']) ?>
            </div>
            <div class="info-row t-email">
                <i data-lucide="mail" width="16"></i> 
                <?= htmlspecialchars($team['ld_em']) ?>
            </div>
            <div class="info-row">
                <i data-lucide="phone" width="16"></i> 
                <?= htmlspecialchars($team['ld_ph']) ?>
            </div>

            <div class="members-list">
                <div style="font-size:0.75rem; color:var(--text-muted); margin-bottom:5px; text-transform:uppercase; font-weight:700;">Team Members</div>
                <?php if($team['m1_name']) echo "<span class='member-badge'>".htmlspecialchars($team['m1_name'])."</span>"; ?>
                <?php if($team['m2_name']) echo "<span class='member-badge'>".htmlspecialchars($team['m2_name'])."</span>"; ?>
                <?php if($team['m3_name']) echo "<span class='member-badge'>".htmlspecialchars($team['m3_name'])."</span>"; ?>
                <?php if(!$team['m1_name'] && !$team['m2_name'] && !$team['m3_name']) echo "<span style='color:#666;'>No additional members</span>"; ?>
            </div>

            <div class="card-actions">
                <?php 
                    $project_id = "v85gjw0xvw"; 
                    $encoded_name = urlencode($team['team_name']);
                    // We must use 'v2' URL structure or include date range to prevent fallback
                    // This links to the standard recordings list with the filter applied in the URL fragment
                    $clarity_url = "https://clarity.microsoft.com/projects/view/$project_id/recordings?date=Last3Days&filter=%7B%22tags%22%3A%5B%22TeamName%3A$encoded_name%22%5D%7D";
                ?>
                <a href="<?= $clarity_url ?>" target="_blank" class="action-btn watch-btn" title="Watch Screen Recording">
                    <i data-lucide="play-circle" width="14"></i> Watch
                </a>

                <a href="edit_team.php?id=<?= $team['id'] ?>" class="action-btn edit-btn">
                    <i data-lucide="edit-2" width="14"></i> Edit
                </a>
                
                <form method="POST" onsubmit="return confirm('Are you sure you want to permanently delete this team?');" style="margin:0;">
                    <input type="hidden" name="delete_id" value="<?= $team['id'] ?>">
                    <button type="submit" class="action-btn delete-btn">
                        <i data-lucide="trash-2" width="14"></i> Delete
                    </button>
                </form>
            </div>
        </div>
        <?php endforeach; ?>

        <?php if(empty($teams)): ?>
            <div style="grid-column: 1/-1; text-align:center; padding: 40px; color: var(--text-muted);">
                No teams found. Click "Add New Team" to get started.
            </div>
        <?php endif; ?>
    </div>

    <script>
        lucide.createIcons();

        function filterTeams() {
            let input = document.getElementById('searchInput');
            let filter = input.value.toLowerCase();
            let grid = document.getElementById('teamGrid');
            let cards = grid.getElementsByClassName('team-card');

            for (let i = 0; i < cards.length; i++) {
                let name = cards[i].querySelector('.t-name').textContent;
                let email = cards[i].querySelector('.t-email').textContent;
                
                if (name.toLowerCase().includes(filter) || email.toLowerCase().includes(filter)) {
                    cards[i].style.display = "";
                } else {
                    cards[i].style.display = "none";
                }
            }
        }
    </script>
</body>
</html>
