<?php
require 'Admin/config.php';
require __DIR__ . '/app/Site/settings.php';
session_start();

// 1. Security Check
if (!isset($_SESSION['email'])) {
    header('Location: login.php');
    exit;
}

// 2. Fetch Team Details
$siteName = htmlspecialchars(readSiteSettings($pdo)['site_name']);
$stmt = $pdo->prepare("SELECT * FROM teams WHERE ld_em = ?");
$stmt->execute([$_SESSION['email']]);
$teams = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$teams) {
    die("Team data not found.");
}

$team_id = $teams['id'];

// 3. Fetch Active Exams
$stmt = $pdo->prepare("SELECT * FROM exams WHERE available = 1");
$stmt->execute();
$exams = $stmt->fetchAll(PDO::FETCH_ASSOC);

// 4. Fetch Recent Submissions
$stmtSub = $pdo->prepare("
    SELECT s.pass, q.title 
    FROM submissions s
    JOIN questions q ON s.question_id = q.id
    WHERE s.team_id = ?
    ORDER BY s.id DESC LIMIT 5
");
$stmtSub->execute([$team_id]);
$submissions = $stmtSub->fetchAll(PDO::FETCH_ASSOC);

// 5. Fetch Latest Active Notice
$noticeStmt = $pdo->query("SELECT * FROM notices WHERE is_active = 1 ORDER BY id DESC LIMIT 1");
$active_notice = $noticeStmt->fetch(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Dashboard // <?= $siteName ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <script src="https://unpkg.com/lucide@latest"></script>
    
    <script type="text/javascript">
    (function(c,l,a,r,i,t,y){
        c[a]=c[a]||function(){(c[a].q=c[a].q||[]).push(arguments)};
        t=l.createElement(r);t.async=1;t.src="https://www.clarity.ms/tag/"+i;
        y=l.getElementsByTagName(r)[0];y.parentNode.insertBefore(t,y);
    })(window, document, "clarity", "script", "v85gjw0xvw");
    </script>

    <script>
    window.clarity("identify", "<?= $teams['id'] ?>", "<?= $teams['id'] ?>", "<?= htmlspecialchars($teams['team_name']) ?>", "<?= $teams['ld_em'] ?>");
    </script>

    <style>
        :root {
            --bg: #0b0e14;
            --surface: #13171f;
            --surface-accent: #1c212c;
            --primary: #6366f1;
            --primary-glow: rgba(99, 102, 241, 0.15);
            --text-main: #f8fafc;
            --text-dim: #94a3b8;
            --border: rgba(255, 255, 255, 0.06);
            --radius-lg: 16px;
            --radius-md: 12px;
            --success: #10b981;
            --danger: #ef4444;
            --warning: #f59e0b;
            --info: #3b82f6;
        }

        * { box-sizing: border-box; }

        body {
            background-color: var(--bg);
            background-image: 
                radial-gradient(at 0% 0%, rgba(99, 102, 241, 0.05) 0px, transparent 50%),
                radial-gradient(at 100% 0%, rgba(139, 92, 246, 0.05) 0px, transparent 50%);
            font-family: 'Plus Jakarta Sans', sans-serif;
            margin: 0; color: var(--text-main); min-height: 100vh;
            display: flex; flex-direction: column;
        }

        /* --- Navbar --- */
        .navbar {
            backdrop-filter: blur(12px); background: rgba(11, 14, 20, 0.8);
            border-bottom: 1px solid var(--border); padding: 1rem 2rem;
            display: flex; justify-content: space-between; align-items: center;
            position: sticky; top: 0; z-index: 100;
        }
        .nav-left { display: flex; align-items: center; gap: 30px; }
        .brand { display: flex; align-items: center; gap: 12px; text-decoration: none; }
        .nav-logo { height: 40px; width: auto; border-radius: 6px; }
        .brand-text { display: flex; flex-direction: column; line-height: 1.1; }
        .brand-title { font-weight: 800; font-size: 1.1rem; letter-spacing: -0.5px; color: #fff; }
        .brand-subtitle { font-size: 0.75rem; color: var(--text-dim); font-weight: 500; }
        
        .nav-link { color: var(--text-dim); text-decoration: none; font-size: 0.9rem; font-weight: 600; transition: color 0.2s; display: flex; align-items: center; gap: 6px; }
        .nav-link:hover { color: #fff; }
        
        .logout-btn { color: var(--text-dim); text-decoration: none; font-size: 0.9rem; font-weight: 600; transition: color 0.2s; display: flex; align-items: center; gap: 8px; background: var(--surface-accent); padding: 8px 16px; border-radius: 8px; border: 1px solid var(--border); }
        .logout-btn:hover { background: rgba(239, 68, 68, 0.1); color: var(--danger); border-color: rgba(239, 68, 68, 0.3); }

        /* --- Main Content --- */
        .main-content { max-width: 1200px; margin: 40px auto; padding: 0 24px; flex: 1; width: 100%; }
        
        .hero { margin-bottom: 40px; }
        .hero span { color: var(--primary); font-weight: 700; font-size: 0.85rem; text-transform: uppercase; letter-spacing: 1px; display: flex; align-items: center; gap: 8px; }
        .hero h1 { font-size: clamp(1.8rem, 4vw, 3rem); margin: 10px 0 0 0; font-weight: 800; letter-spacing: -1px; }

        /* --- Bento Grid --- */
        .bento-grid { display: grid; grid-template-columns: 1.6fr 1fr; gap: 24px; }
        .bento-card { background: var(--surface); border: 1px solid var(--border); border-radius: var(--radius-lg); padding: 24px; position: relative; transition: transform 0.2s ease, border-color 0.2s ease; }
        .bento-card:hover { border-color: rgba(99, 102, 241, 0.3); }
        .full-width { grid-column: 1 / -1; }
        .card-label { display: flex; align-items: center; gap: 8px; color: var(--text-dim); font-size: 0.85rem; font-weight: 600; margin-bottom: 20px; }

        /* --- Lists & Details --- */
        .member-row { display: grid; grid-template-columns: auto 1fr auto; align-items: center; padding: 12px; gap: 14px; border-radius: var(--radius-md); margin-bottom: 6px; transition: background 0.2s; }
        .member-row:hover { background: var(--surface-accent); }
        .avatar-circle { width: 36px; height: 36px; background: var(--surface-accent); border: 1px solid var(--border); border-radius: 50%; display: flex; align-items: center; justify-content: center; color: var(--primary); font-weight: 700; font-size: 0.9rem; }
        .member-name { font-weight: 600; display: block; font-size: 0.95rem; }
        .member-meta { color: var(--text-dim); font-size: 0.8rem; }
        .badge { font-size: 0.7rem; padding: 4px 10px; border-radius: 20px; font-weight: 700; background: var(--primary-glow); color: var(--primary); border: 1px solid var(--primary-glow); }

        .exam-tile { background: var(--surface-accent); padding: 18px; border-radius: var(--radius-md); margin-bottom: 14px; border: 1px solid transparent; display: flex; justify-content: space-between; align-items: center; transition: all 0.2s; }
        .exam-tile:hover { border-color: var(--primary); box-shadow: 0 0 20px var(--primary-glow); }
        .btn-action { background: var(--text-main); color: var(--bg); padding: 8px 18px; border-radius: 8px; text-decoration: none; font-weight: 700; font-size: 0.85rem; transition: opacity 0.2s; }
        .btn-action:hover { opacity: 0.9; }

        .sub-table { width: 100%; border-collapse: collapse; }
        .sub-table th, .sub-table td { text-align: left; padding: 14px; border-bottom: 1px solid var(--border); }
        .sub-table th { color: var(--text-dim); font-size: 0.8rem; font-weight: 600; text-transform: uppercase; }
        .sub-table tr:last-child td { border-bottom: none; }
        .status-badge { padding: 4px 10px; border-radius: 20px; font-size: 0.75rem; font-weight: 700; display: inline-block; }
        .status-pass { background: rgba(16, 185, 129, 0.15); color: var(--success); border: 1px solid rgba(16, 185, 129, 0.2); }
        .status-fail { background: rgba(239, 68, 68, 0.15); color: var(--danger); border: 1px solid rgba(239, 68, 68, 0.2); }

        .footer { text-align: center; padding: 30px; border-top: 1px solid var(--border); color: var(--text-dim); font-size: 0.85rem; margin-top: auto; }
        .footer strong { color: var(--text-main); }

        /* --- NOTICE MODAL --- */
        .modal-overlay { position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0, 0, 0, 0.7); backdrop-filter: blur(5px); z-index: 1000; display: none; opacity: 0; transition: opacity 0.3s ease; align-items: center; justify-content: center; }
        .modal-overlay.active { display: flex; opacity: 1; }
        .modal-content { background: #1f2937; border: 1px solid var(--border); border-radius: 16px; width: 90%; max-width: 500px; padding: 0; overflow: hidden; box-shadow: 0 20px 50px rgba(0,0,0,0.5); transform: scale(0.9); transition: transform 0.3s ease; }
        .modal-overlay.active .modal-content { transform: scale(1); }
        .modal-header { padding: 20px; display: flex; align-items: center; gap: 12px; border-bottom: 1px solid var(--border); }
        .modal-body { padding: 24px; color: #e5e7eb; line-height: 1.6; font-size: 1rem; }
        .modal-footer { padding: 16px 24px; background: rgba(0,0,0,0.2); text-align: right; display: flex; justify-content: flex-end; gap: 10px; }
        .btn-close { background: var(--surface-accent); color: var(--text-dim); border: 1px solid var(--border); padding: 10px 24px; border-radius: 8px; font-weight: 700; cursor: pointer; font-size: 0.9rem; transition: 0.2s; }
        .btn-close:hover { background: var(--border); color: #fff; }

        /* Notice Colors */
        .notice-info .modal-header { background: rgba(59, 130, 246, 0.15); color: #60a5fa; }
        .notice-warning .modal-header { background: rgba(245, 158, 11, 0.15); color: #fbbf24; }
        .notice-danger .modal-header { background: rgba(239, 68, 68, 0.15); color: #f87171; }
        .notice-success .modal-header { background: rgba(16, 185, 129, 0.15); color: #34d399; }

        /* Notice Button */
        .notice-cta { display: inline-block; padding: 10px 20px; border-radius: 8px; text-decoration: none; font-weight: 700; font-size: 0.9rem; transition: transform 0.2s; }
        .notice-cta:hover { transform: translateY(-2px); }
        .notice-btn-info { background: #3b82f6; color: white; }
        .notice-btn-success { background: #10b981; color: white; }
        .notice-btn-warning { background: #f59e0b; color: black; }
        .notice-btn-danger { background: #ef4444; color: white; }

        @media (max-width: 900px) {
            .bento-grid { grid-template-columns: 1fr; }
            .hero h1 { font-size: 2.2rem; }
            .nav-left { gap: 15px; } 
        }
    </style>
    <link rel="stylesheet" href="assets/css/theme.css">
</head>
<body class="participant-dashboard">

<?php if ($active_notice): 
    $noticeType = $active_notice['type'] ?? 'info';
    $iconMap = ['info'=>'info', 'warning'=>'alert-triangle', 'danger'=>'alert-octagon', 'success'=>'check-circle'];
    $icon = $iconMap[$noticeType] ?? 'info';
    $btnClass = "notice-btn-$noticeType";
?>
<div class="modal-overlay" id="noticeModal">
    <div class="modal-content notice-<?= $noticeType ?>">
        <div class="modal-header">
            <i data-lucide="<?= $icon ?>" size="24"></i>
            <h3 style="margin:0; font-size:1.2rem;"><?= htmlspecialchars($active_notice['title']) ?></h3>
        </div>
        <div class="modal-body">
            <?= nl2br(htmlspecialchars($active_notice['message'])) ?>
        </div>
        <div class="modal-footer">
            <?php if (!empty($active_notice['link_text']) && !empty($active_notice['link_url'])): ?>
                <a href="<?= htmlspecialchars($active_notice['link_url']) ?>" class="notice-cta <?= $btnClass ?>">
                    <?= htmlspecialchars($active_notice['link_text']) ?>
                </a>
            <?php endif; ?>
            <button class="btn-close" onclick="closeModal()">Close</button>
        </div>
    </div>
</div>
<script>
    window.addEventListener('DOMContentLoaded', () => {
        setTimeout(() => document.getElementById('noticeModal').classList.add('active'), 500);
    });
    function closeModal() {
        document.getElementById('noticeModal').classList.remove('active');
    }
</script>
<?php endif; ?>

<nav class="navbar">
    <div class="nav-left">
        <a href="index.php" class="brand">
            <img src="https://skf.edu.in/images/skf-newlogo-new1.jpg?v=3" alt="Logo" class="nav-logo">
            <div class="brand-text">
                <span class="brand-title"><?= $siteName ?></span>
                <span class="brand-subtitle">Student Portal</span>
            </div>
        </a>
        <a href="about.php" class="nav-link"><i data-lucide="info" size="16"></i> About Us</a>
    </div>
    <a href="logout.php" class="logout-btn"><i data-lucide="log-out" size="16"></i> <span>Sign Out</span></a>
</nav>

<div class="main-content">
    
    <header class="hero">
        <div>
            <p class="portal-label">Team dashboard</p>
            <h1><?= htmlspecialchars($teams['team_name']) ?></h1>
        </div>
        <nav class="dashboard-actions" aria-label="Event resources">
            <a href="rankings.php"><i data-lucide="trophy" size="18" aria-hidden="true"></i> Leaderboard</a>
            <a href="get_certificate.php"><i data-lucide="award" size="18" aria-hidden="true"></i> Certificates</a>
        </nav>
    </header>

    <div class="bento-grid">
        
        <div class="bento-card">
            <div class="card-label"><i data-lucide="users" size="16"></i> Team Details</div>
            
            <div class="member-row">
                <div class="avatar-circle">L</div>
                <div>
                    <span class="member-name"><?= htmlspecialchars($teams['ld_name']) ?></span>
                    <span class="member-meta"><?= htmlspecialchars($teams['ld_em']) ?></span>
                </div>
                <span class="badge">LEADER</span>
            </div>

            <?php foreach (['m1', 'm2', 'm3'] as $m): ?>
                <?php if (!empty($teams[$m.'_name'])): ?>
                <div class="member-row">
                    <div class="avatar-circle"><?= substr($teams[$m.'_name'], 0, 1) ?></div>
                    <div>
                        <span class="member-name"><?= htmlspecialchars($teams[$m.'_name']) ?></span>
                        <span class="member-meta">+91 <?= htmlspecialchars($teams[$m.'_ph']) ?></span>
                    </div>
                    <span class="badge" style="opacity: 0.6; background:var(--surface-accent); border-color:var(--border); color:var(--text-dim);">MEMBER</span>
                </div>
                <?php endif; ?>
            <?php endforeach; ?>
        </div>

        <div class="bento-card">
            <div class="card-label"><i data-lucide="cpu" size="16"></i> Exams</div>

            <?php if (count($exams) > 0): ?>
                <?php foreach ($exams as $exam): ?>
                    <div class="exam-tile">
                        <div>
                            <div style="font-weight: 700; margin-bottom: 4px;"><?= htmlspecialchars($exam['title']) ?></div>
                        </div>
                        <a href="startexam.php?exam_id=<?= htmlspecialchars($exam['id']) ?>" class="btn-action"
                           onclick="const examWindow = window.open('about:blank', '_blank', 'popup'); if (examWindow) { examWindow.opener = null; examWindow.location.replace(this.href); return false; }">Open Exam</a>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div style="padding: 30px; text-align: center; color: var(--text-dim); border: 1px dashed var(--border); border-radius: 12px;">
                    No exams currently available.
                </div>
            <?php endif; ?>

            <div style="margin-top: 20px; padding: 12px; background: var(--theme-raised); border: 1px solid var(--border); border-radius: 8px; font-size: 0.8rem; color: var(--theme-link);">
                <i data-lucide="fingerprint" size="14" style="vertical-align: middle; margin-right: 5px;"></i>
                Team ID: <strong>#SKF<?= str_pad(htmlspecialchars($teams['id']), 3, '0', STR_PAD_LEFT) ?></strong>
            </div>
        </div>

        <div class="bento-card full-width">
            <div class="card-label"><i data-lucide="history" size="16"></i> Recent Activity</div>
            <?php if (count($submissions) > 0): ?>
                <div class="sub-table-scroll">
                <table class="sub-table">
                    <thead>
                        <tr><th>Question Title</th><th style="text-align: right;">Status</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach($submissions as $sub): ?>
                        <tr>
                            <td style="font-weight: 600; color: #fff;"><?= htmlspecialchars($sub['title']) ?></td>
                            <td style="text-align: right;">
                                <?php if($sub['pass']): ?><span class="status-badge status-pass">PASS</span><?php else: ?><span class="status-badge status-fail">FAIL</span><?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                </div>
            <?php else: ?>
                <div style="text-align: center; padding: 40px; color: var(--text-dim);">
                    <i data-lucide="terminal-square" size="32" style="opacity:0.3; margin-bottom:10px;"></i>
                    <p>No code submitted yet.</p>
                </div>
            <?php endif; ?>
        </div>

    </div>
    <aside class="portal-help">
        <i data-lucide="life-buoy" size="18" aria-hidden="true"></i>
        <p><strong>Need help?</strong> Contact the help desk on <a href="https://wa.me/917908971324">WhatsApp</a>.</p>
    </aside>
</div>

<footer class="footer">Developed By <strong>HyprDevs Software Solutions</strong></footer>
<script>lucide.createIcons();</script>
</body>
</html>
