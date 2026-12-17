<?php
$volunteerView = isset($volunteer, $feature);
if (!$volunteerView) {
    require dirname(__DIR__) . '/app/Admin/require_admin.php';
}
if (!$volunteerView) { require __DIR__ . '/../app/Admin/form_token.php'; }
require_once __DIR__ . '/config.php';
$_SESSION['attempt_reset_csrf'] ??= bin2hex(random_bytes(32));
$attemptResetMessage = $_SESSION['attempt_reset_message'] ?? '';
unset($_SESSION['attempt_reset_message']);

// 1. Fetch Data
try {
    $stmt = $pdo->query("
        SELECT s.*, t.team_name, t.ld_name, t.manual_score
        FROM submissions s
        JOIN teams t ON s.team_id = t.id
        ORDER BY s.team_id
    ");
    $submissions = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    http_response_code(503);
    exit('Submission records are temporarily unavailable.');
}

// 2. Aggregate Stats
$teamStats = [];
foreach ($submissions as $submission) {
    $tid = $submission['team_id'];
    if (!isset($teamStats[$tid])) {
        $teamStats[$tid] = [
            'id' => $tid,
            'team_name' => $submission['team_name'],
            'ld_name' => $submission['ld_name'],
            'manual_score' => $submission['manual_score'] ?? 0,
            'total' => 0,
            'correct' => 0
        ];
    }
    $teamStats[$tid]['total']++;
    if ($submission['pass'] == 1) {
        $teamStats[$tid]['correct']++;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <link rel="icon" type="image/webp" href="../images/codecom-logo.webp">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Submissions // Admin</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://unpkg.com/lucide@latest"></script>
    <style>
        :root { --bg: #0d1117; --card-bg: #161b22; --border: #30363d; --text: #c9d1d9; --text-muted: #8b949e; --primary: #238636; --accent: #58a6ff; --success-bg: rgba(35, 134, 54, 0.2); --success-fg: #3fb950; }
        * { box-sizing: border-box; }
        body { background: var(--bg); color: var(--text); font-family: 'Inter', sans-serif; margin: 0; padding: 40px; }
        
        .header { max-width: 1000px; margin: 0 auto 30px auto; display: flex; justify-content: space-between; align-items: center; }
        .header h1 { margin: 0; color: var(--theme-text); font-size: 1.8rem; }
        
        /* BACK BUTTON STYLE */
        .back-btn {
            width: 40px; height: 40px; border-radius: 50%; background: var(--card-bg);
            border: 1px solid var(--border); display: flex; align-items: center; justify-content: center;
            color: var(--text); text-decoration: none; transition: all 0.2s;
        }
        .back-btn:hover { border-color: var(--accent); color: var(--accent); transform: translateX(-3px); }

        /* EXPORT DROPDOWN STYLES */
        .export-dropdown { position: relative; display: inline-block; }
        .export-btn { background: var(--card-bg); border: 1px solid var(--border); color: var(--theme-text); padding: 10px 20px; border-radius: 8px; font-weight: 600; cursor: pointer; display: flex; align-items: center; gap: 8px; transition: 0.2s; }
        .export-btn:hover { border-color: var(--text-muted); background: var(--theme-raised); }
        .dropdown-content { display: none; position: absolute; right: 0; top: 110%; background: var(--card-bg); min-width: 160px; box-shadow: 0 8px 24px rgba(0,0,0,0.5); border: 1px solid var(--border); border-radius: 8px; z-index: 100; overflow: hidden; }
        .dropdown-content a { color: var(--text); padding: 12px 16px; text-decoration: none; display: flex; align-items: center; gap: 10px; font-size: 0.9rem; transition: background 0.2s; }
        .dropdown-content a:hover { background: var(--primary); color: white; }
        .export-dropdown:hover .dropdown-content { display: block; }

        /* Grid Styles */
        .search-container { position: relative; max-width: 1000px; margin: 0 auto 20px auto; }
        .search-input { width: 100%; background: var(--card-bg); border: 1px solid var(--border); padding: 12px 12px 12px 40px; color: var(--theme-text); border-radius: 8px; font-size: 1rem; }
        .search-input:focus { outline: 1px solid var(--accent); }
        .search-icon { position: absolute; left: 12px; top: 50%; transform: translateY(-50%); color: var(--text-muted); }
        .grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(320px, 1fr)); gap: 16px; max-width: 1000px; margin: 0 auto; }
        .team-card { background: var(--card-bg); border: 1px solid var(--border); border-radius: 8px; padding: 20px; display: flex; flex-direction: column; gap: 15px; }
        .card-header { display: flex; justify-content: space-between; align-items: flex-start; }
        .team-name { font-weight: 700; color: var(--theme-text); font-size: 1.1rem; margin: 0; }
        .team-leader { color: var(--text-muted); font-size: 0.85rem; display: flex; align-items: center; gap: 6px; margin-top: 4px; }
        .stat-row { display: flex; justify-content: space-between; align-items: center; font-size: 0.9rem; margin-bottom: 5px; }
        .progress-track { height: 6px; background: var(--theme-line); border-radius: 3px; overflow: hidden; width: 100%; }
        .progress-fill { height: 100%; background: var(--primary); border-radius: 3px; }
        .score-badge { background: var(--success-bg); color: var(--success-fg); padding: 4px 10px; border-radius: 12px; font-weight: 600; font-size: 0.85rem; }
        .manual-score-box { background: rgb(70 135 62 / 0.05); border: 1px solid var(--border); padding: 10px; border-radius: 6px; display: flex; align-items: center; gap: 8px; }
        .score-input { width: 60px; background: var(--theme-panel); border: 1px solid var(--border); color: var(--theme-text); padding: 5px; border-radius: 4px; text-align: center; font-weight: 600; }
        .save-score-btn { background: var(--accent); color: white; border: none; padding: 6px 12px; border-radius: 4px; cursor: pointer; font-size: 0.8rem; font-weight: 600; }
        .action-row { display: flex; gap: 10px; margin-top: auto; }
        .btn { padding: 10px; border-radius: 6px; text-align: center; text-decoration: none; font-weight: 600; font-size: 0.9rem; border: 1px solid var(--border); display: flex; justify-content: center; align-items: center; gap: 6px; cursor: pointer; }
        .view-btn { background: var(--theme-raised); color: var(--text); flex: 2; }
        .delete-btn { background: rgba(218, 54, 51, 0.1); color: #da3633; flex: 1; border-color: transparent; }
    </style>
    <link rel="stylesheet" href="../assets/css/theme.css?v=<?= substr(hash_file('sha256', dirname(__DIR__, 1) . '/assets/css/theme.css'), 0, 12) ?>">
</head>
<body class="submission-review">
    <?php if ($volunteerView): ?>
        <?php require dirname(__DIR__) . '/Volunteer/partials/navigation.php'; ?>
    <?php else: ?>
        <?php require __DIR__ . '/partials/sidebar.php'; ?>
    <?php endif; ?>

    <?php if ($volunteerView && array_intersect(['edit', 'delete'], $volunteer['grants'][$feature])): ?>
        <p><a class="site-button" href="?name=<?= urlencode($feature) ?>&amp;records=1">Manage individual records</a></p>
    <?php endif; ?>
    <?php if ($attemptResetMessage !== ''): ?>
        <p role="status"><?= htmlspecialchars($attemptResetMessage) ?></p>
    <?php endif; ?>
    <div class="header">
        <div style="display:flex; align-items:center; gap:20px;">
            <a href="index.php" class="back-btn" title="Back to Dashboard">
                <i data-lucide="arrow-left" width="20"></i>
            </a>
            
            <div>
                <h1>Submissions</h1>
                <div style="font-size:0.9rem; color:var(--text-muted)">
                    Teams listed: <?= count($teamStats) ?>
                </div>
            </div>
        </div>
        
        <?php if (!$volunteerView): ?><div class="export-dropdown">
            <button class="export-btn">
                <i data-lucide="download" width="18"></i> Export Data
                <i data-lucide="chevron-down" width="16" style="margin-left:5px;"></i>
            </button>
            <div class="dropdown-content">
                <a href="export_data.php?format=csv" target="_blank">
                    <i data-lucide="file-spreadsheet" width="16"></i> Export as Excel (CSV)
                </a>
                <a href="#" onclick="window.print(); return false;">
                    <i data-lucide="printer" width="16"></i> Save as PDF
                </a>
            </div>
        </div><?php endif; ?>
    </div>

    <div class="search-container">
        <i data-lucide="search" width="18" class="search-icon"></i>
        <input type="text" id="searchInput" class="search-input" placeholder="Search by team name or leader..." aria-label="Search submissions by team or leader" oninput="filterTeams()">
    </div>

    <?php if (!$teamStats): ?><p class="portal-empty">No teams to review yet.</p><?php endif; ?>
    <div class="grid" id="teamGrid">
        <?php foreach ($teamStats as $tid => $team): 
            $percentage = ($team['total'] > 0) ? ($team['correct'] / $team['total']) * 100 : 0;
        ?>
        <div class="team-card">
            <div class="card-header">
                <div>
                    <h3 class="team-name"><?= htmlspecialchars($team['team_name']) ?></h3>
                    <div class="team-leader">
                        <i data-lucide="user" width="14"></i> <?= htmlspecialchars($team['ld_name']) ?>
                    </div>
                </div>
                <div class="score-badge">
                    <?= $team['correct'] ?> / <?= $team['total'] ?>
                </div>
            </div>

            <div>
                <div class="stat-row">
                    <span style="font-size:0.8rem; color:var(--text-muted)">Acceptance rate</span>
                    <span style="font-size:0.8rem; font-weight:700"><?= round($percentage) ?>%</span>
                </div>
                <div class="progress-track">
                    <div class="progress-fill" style="width: <?= $percentage ?>%;"></div>
                </div>
            </div>

            <div class="manual-score-box">
                <span style="font-size:0.8rem; color:var(--text-muted); flex:1;">Bonus Score:</span>
                <?php if ($volunteerView): ?>
                    <strong><?= htmlspecialchars((string) $team['manual_score']) ?></strong>
                <?php else: ?>
                <input type="number" id="score-<?= $tid ?>" class="score-input" aria-label="Bonus score for <?= htmlspecialchars($team['team_name']) ?>" value="<?= htmlspecialchars($team['manual_score']) ?>" min="0" max="100">
                <button class="save-score-btn" onclick="updateScore(<?= $tid ?>)">Save</button>
                <?php endif; ?>
            </div>

            <?php if (!$volunteerView): ?><div class="action-row">
                <form action="viewsubmission.php" method="get" style="flex:2; margin:0;">
                    <input type="hidden" name="team_id" value="<?= $tid ?>">
                    <button type="submit" class="btn view-btn" style="width:100%">Review code</button>
                </form>
                <form action="delete_attempt.php" method="post" onsubmit="return confirm('Reset all attempts for this team? Browser activity and submissions will be kept.');">
                    <input type="hidden" name="team_id" value="<?= (int) $tid ?>">
                    <input type="hidden" name="csrf" value="<?= htmlspecialchars($_SESSION['attempt_reset_csrf']) ?>">
                    <button type="submit" class="btn delete-btn" aria-label="Reset team attempts">
                        <i data-lucide="rotate-ccw" width="16" aria-hidden="true"></i>
                    </button>
                </form>
            </div><?php endif; ?>
        </div>
        <?php endforeach; ?>
    </div>

    <script>
        lucide.createIcons();

        // 1. Search Function
        function filterTeams() {
            let input = document.getElementById('searchInput');
            let filter = input.value.toLowerCase();
            let grid = document.getElementById('teamGrid');
            let cards = grid.getElementsByClassName('team-card');

            for (let i = 0; i < cards.length; i++) {
                let name = cards[i].getElementsByClassName('team-name')[0].textContent;
                let leader = cards[i].getElementsByClassName('team-leader')[0].textContent;
                
                if (name.toLowerCase().includes(filter) || leader.toLowerCase().includes(filter)) {
                    cards[i].style.display = "";
                } else {
                    cards[i].style.display = "none";
                }
            }
        }

        // 2. Score Update
        function updateScore(teamId) {
            const input = document.getElementById('score-' + teamId);
            const score = input.value;
            const btn = input.nextElementSibling;
            
            btn.innerText = "..."; btn.disabled = true;

            const formData = new FormData();
            formData.append('team_id', teamId);
            formData.append('manual_score', score);

            formData.append('admin_token', <?= json_encode($_SESSION['admin_form_token'] ?? '') ?>);
            fetch('update_score.php', { method: 'POST', body: formData })
            .then(res => res.text())
            .then(data => {
                if (data.trim() === 'success') {
                    btn.style.backgroundColor = '#238636'; btn.innerText = "Saved";
                    setTimeout(() => { btn.style.backgroundColor = ''; btn.innerText = "Save"; btn.disabled = false; }, 2000);
                } else {
                    alert('Error: ' + data); btn.innerText = "Save"; btn.disabled = false;
                }
            })
            .catch(() => { alert('Network Error'); btn.innerText = "Save"; btn.disabled = false; });
        }
    </script>
</body>
</html>
