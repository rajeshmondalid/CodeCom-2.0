<?php
require 'Admin/config.php';
session_start();
require __DIR__ . '/app/Exam/access.php';
require __DIR__ . '/app/Exam/monitor.php';
require __DIR__ . '/app/Exam/judge.php';
require __DIR__ . '/app/Site/settings.php';

// Ensure session exists
if (!isset($_SESSION['team_id'])) {
    header('Location: login.php');
    exit;
}

if (isset($_GET['exam_id'])) {
    $exam_id = filter_var($_GET['exam_id'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if (!$exam_id) {
        http_response_code(400);
        exit('Invalid exam.');
    }
    $stmt = $pdo->prepare("SELECT * FROM exam_attempts WHERE exam_id = :exam_id AND team_id = :team_id");
    $stmt->execute(["exam_id"=> $exam_id, "team_id" => $_SESSION['team_id']]);
    $exam_attempt = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($exam_attempt) {
        if (examMonitorSummary(examMonitorState($pdo, $exam_id, (int) $_SESSION['team_id']))['terminated']) {
            header('Location: examlocked.php');
            exit;
        }
        $resume = $pdo->prepare('SELECT 1 FROM exam_attempts a JOIN exams e ON e.id = a.exam_id
            LEFT JOIN exam_monitor m ON m.exam_id = a.exam_id AND m.team_id = a.team_id
            WHERE a.team_id = ? AND a.exam_id = ? AND a.deadline_at > NOW() AND e.available = 1
              AND m.terminated_at IS NULL');
        $resume->execute([$_SESSION['team_id'], $exam_id]);
        if ($resume->fetchColumn()) {
            $_SESSION['exam_id'] = $exam_id;
            header('Location: code.php');
            exit;
        }
        // Modern Error UI (Styled to match the theme)
        echo "
        <head>
            <title>Access Denied</title>
            <link href='https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700&display=swap' rel='stylesheet'>
        </head>
        <body style='background:#0b0e14; display:flex; align-items:center; justify-content:center; height:100vh; margin:0; font-family:\"Plus Jakarta Sans\", sans-serif; color:#f8fafc;'>
            <div style='text-align:center; background:#13171f; padding:40px; border-radius:16px; border:1px solid rgba(239, 68, 68, 0.2); max-width:400px; box-shadow: 0 10px 30px rgba(0,0,0,0.3);'>
                <div style='margin-bottom:20px; color:#ef4444;'>
                    <svg xmlns='http://www.w3.org/2000/svg' width='48' height='48' viewBox='0 0 24 24' fill='none' stroke='currentColor' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'><circle cx='12' cy='12' r='10'/><line x1='15' y1='9' x2='9' y2='15'/><line x1='9' y1='9' x2='15' y2='15'/></svg>
                </div>
                <h2 style='color:#ef4444; margin:0 0 10px 0; font-size:1.5rem;'>Session Terminated</h2>
                <p style='color:#94a3b8; line-height:1.6; margin-bottom:30px;'>This exam module has already been attempted. Multiple entries are strictly prohibited.</p>
                <a href='index.php' style='display:inline-block; padding:12px 24px; background:#1c212c; color:#fff; border:1px solid rgba(255,255,255,0.1); border-radius:8px; text-decoration:none; font-weight:600; transition:0.2s;'>Return to Dashboard</a>
            </div>
        </body>";
        exit;
    }
} else {
    header("Location: index.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (!validExamCsrf($_POST['csrf'] ?? null, $exam_id) || ($_POST['agree'] ?? null) !== '1') {
        http_response_code(403);
        exit('Invalid exam request.');
    }
    if (!examJudgeReady()) {
        http_response_code(503);
        exit('The code judge is unavailable. Your exam attempt has not started.');
    }
    $pdo->beginTransaction();
    $lock = $pdo->prepare('SELECT id FROM teams WHERE id = ? FOR UPDATE');
    $lock->execute([$_SESSION['team_id']]);
    $stmt = $pdo->prepare('INSERT INTO exam_attempts (exam_id, team_id, deadline_at)
        SELECT e.id, t.id, TIMESTAMPADD(MINUTE, GREATEST(1, COALESCE(e.duration_minutes, 60)),
            COALESCE(e.start_time, NOW()))
        FROM exams e JOIN teams t ON t.id = ?
        WHERE e.id = ? AND e.available = 1
          AND (e.start_time IS NULL OR (e.start_time <= NOW() AND
            TIMESTAMPADD(MINUTE, GREATEST(1, COALESCE(e.duration_minutes, 60)), e.start_time) > NOW()))
          AND NOT EXISTS (SELECT 1 FROM exam_attempts a WHERE a.exam_id = e.id AND a.team_id = t.id)');
    $stmt->execute([$_SESSION['team_id'], $exam_id]);
    $started = $stmt->rowCount() === 1;
    $pdo->commit();
    if (!$started) {
        http_response_code(403);
        exit('This exam is unavailable or has already been attempted.');
    }
    $_SESSION['exam_id'] = $exam_id;
    header("Location: code.php?id=0");
    exit;
}

$canStart = examJudgeReady();
$siteName = htmlspecialchars(readSiteSettings($pdo)['site_name']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Protocol Start // <?= $siteName ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700;800&display=swap" rel="stylesheet">
    <script src="https://unpkg.com/lucide@latest"></script>
    <style>
        :root {
            --bg: #0b0e14;
            --surface: #13171f;
            --surface-hover: #1c212c;
            --primary: #6366f1;
            --primary-hover: #4f46e5;
            --text-main: #f8fafc;
            --text-dim: #94a3b8;
            --border: rgba(255, 255, 255, 0.08);
            --danger: #ef4444;
            --success: #10b981;
            --warning: #f59e0b;
        }

        * { box-sizing: border-box; }

        body {
            background-color: var(--bg);
            background-image: radial-gradient(at top center, #13171f 0%, #0b0e14 60%);
            font-family: 'Plus Jakarta Sans', sans-serif;
            color: var(--text-main);
            margin: 0;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }

        .nav {
            padding: 24px 40px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 1px solid var(--border);
            backdrop-filter: blur(10px);
        }

        .back-link {
            color: var(--text-dim);
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 8px;
            font-weight: 600;
            font-size: 0.9rem;
            transition: color 0.2s;
        }
        .back-link:hover { color: var(--text-main); }

        .container {
            max-width: 1000px;
            margin: 40px auto;
            padding: 0 24px;
            flex: 1;
        }

        .header {
            text-align: center;
            margin-bottom: 48px;
        }

        .status-badge {
            display: inline-flex; align-items: center; gap: 8px;
            background: rgba(34, 197, 94, 0.1); color: var(--success);
            padding: 6px 14px; border-radius: 99px;
            font-size: 0.75rem; font-weight: 700; text-transform: uppercase; letter-spacing: 1px;
            border: 1px solid rgba(34, 197, 94, 0.2);
            margin-bottom: 16px;
        }

        .header h1 {
            font-size: 2.5rem;
            font-weight: 800;
            letter-spacing: -1px;
            margin: 0 0 10px 0;
            background: linear-gradient(to right, #fff, #94a3b8);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        /* --- Rule Cards Grid --- */
        .rules-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 20px;
            margin-bottom: 40px;
        }

        .card {
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: 16px;
            padding: 24px;
            transition: transform 0.2s, border-color 0.2s;
        }
        .card:hover { border-color: rgba(99, 102, 241, 0.3); transform: translateY(-2px); }

        .card-title {
            display: flex; align-items: center; gap: 10px;
            font-weight: 700; font-size: 1rem; margin-bottom: 16px;
            color: var(--text-main);
            padding-bottom: 12px;
            border-bottom: 1px solid var(--border);
        }

        .card ul { margin: 0; padding: 0; list-style: none; }
        .card li {
            color: var(--text-dim); font-size: 0.9rem; line-height: 1.6;
            margin-bottom: 12px; display: flex; gap: 10px; align-items: flex-start;
        }
        .card li:last-child { margin-bottom: 0; }
        .card li i { min-width: 16px; margin-top: 4px; }

        /* --- Alert Box --- */
        .alert-box {
            background: rgba(239, 68, 68, 0.1);
            border: 1px solid rgba(239, 68, 68, 0.3);
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 30px;
            display: flex;
            gap: 15px;
            align-items: flex-start;
        }
        .alert-box i { color: var(--danger); flex-shrink: 0; margin-top: 2px; }
        .alert-box h4 { margin: 0 0 5px 0; color: #fff; font-size: 1rem; }
        .alert-box p { margin: 0; color: var(--text-dim); font-size: 0.9rem; line-height: 1.5; }

        /* --- Action Area --- */
        .action-area {
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: 16px;
            padding: 30px;
            text-align: center;
            max-width: 600px;
            margin: 0 auto;
            position: relative;
            overflow: hidden;
        }
        
        .action-area::before {
            content: ''; position: absolute; top: 50%; left: 50%;
            width: 200px; height: 200px; background: var(--primary);
            filter: blur(80px); opacity: 0.1; transform: translate(-50%, -50%);
            pointer-events: none;
        }

        .checkbox-wrapper {
            display: flex; align-items: center; justify-content: center; gap: 12px;
            margin-bottom: 24px; cursor: pointer; user-select: none;
        }

        input[type="checkbox"] {
            width: 18px; height: 18px; accent-color: var(--primary);
            cursor: pointer;
        }

        .start-btn {
            background: var(--text-main); color: var(--bg);
            border: none; padding: 16px 48px; border-radius: 10px;
            font-size: 1.1rem; font-weight: 800;
            cursor: pointer; transition: all 0.2s;
            display: inline-flex; align-items: center; gap: 10px;
            opacity: 0.5; pointer-events: none; /* Disabled state */
        }

        .start-btn.active {
            opacity: 1; pointer-events: auto;
            background: var(--primary); color: white;
            box-shadow: 0 0 25px rgba(99, 102, 241, 0.4);
        }
        .start-btn.active:hover { background: var(--primary-hover); transform: scale(1.02); }

        /* Code Block Example */
        .code-block {
            background: #000;
            border: 1px solid var(--border);
            border-radius: 8px;
            padding: 10px;
            font-family: 'Courier New', monospace;
            font-size: 0.85rem;
            color: #d4d4d4;
            margin-top: 8px;
            display: block;
        }
        .code-bad { color: #f87171; text-decoration: line-through; }
        .code-good { color: #4ade80; }

        @media (max-width: 768px) {
            .rules-grid { grid-template-columns: 1fr; }
            .header h1 { font-size: 2rem; }
        }
    </style>
    <link rel="stylesheet" href="assets/css/theme.css">
</head>
<body class="exam-start">

    <nav class="nav">
        <a href="index.php" class="back-link"><i data-lucide="arrow-left" size="18"></i> Abort Session</a>
        <div style="font-family:'Courier New', monospace; opacity:0.5; font-size:0.85rem;">SESSION_ID: <?= $exam_id ?></div>
    </nav>

    <div class="container">
        <header class="header">
            <?php if ($canStart): ?>
            <div class="status-badge">
                <i data-lucide="wifi" size="14"></i> Environment Ready
            </div>
            <?php endif; ?>
            <h1>System Environment Protocols</h1>
            <p style="color: var(--text-dim); font-size:1.1rem;">Review the technical parameters before initializing the sequence.</p>
        </header>

        <div class="alert-box">
            <i data-lucide="video" size="24"></i>
            <div>
                <h4>Exam browser monitoring</h4>
                <p>Switching tabs or otherwise hiding the exam gives one warning. A second incident ends the attempt. The portal logs screenshot shortcuts received by the browser as signals for review.</p>
            </div>
        </div>

        <div class="alert-box" style="background: rgba(245, 158, 11, 0.1); border-color: rgba(245, 158, 11, 0.3);">
            <i data-lucide="monitor" size="24" style="color: var(--warning);"></i>
            <div>
                <h4 style="color: #fff;">Fullscreen required</h4>
                <p>After you start, select <strong>Enter fullscreen</strong> on the exam page. Keep the exam visible and focused until you finish.</p>
            </div>
        </div>

        <div class="rules-grid">
            
            <div class="card" style="border-color: rgba(239, 68, 68, 0.3);">
                <div class="card-title" style="color: var(--danger);">
                    <i data-lucide="shield-alert" size="20"></i> Anti-Cheat Protocols
                </div>
                <ul>
                    <li>
                        <i data-lucide="alert-octagon" size="16" color="#ef4444"></i>
                        <span>Stay in fullscreen and keep the exam tab focused. Fullscreen changes, loss of focus, page exits, and blocked clipboard or drag-and-drop actions are logged for staff review.</span>
                    </li>
                    <li>
                        <i data-lucide="mouse-pointer-2" size="16" color="#ef4444"></i>
                        <span>The timer continues while the exam is out of focus.</span>
                    </li>
                    <li>
                        <i data-lucide="clipboard-x" size="16" color="#ef4444"></i>
                        <span><strong>Clipboard:</strong> Copy/Paste functionality is disabled. You must type your own code.</span>
                    </li>
                    <li>
                        <i data-lucide="timer" size="16" color="#ef4444"></i>
                        <span>Use Submit Code before the timer expires. Drafts are saved in this browser as you type.</span>
                    </li>
                </ul>
            </div>

            <div class="card">
                <div class="card-title">
                    <i data-lucide="terminal" size="20" color="#6366f1"></i> Coding Standards
                </div>
                <ul>
                    <li>
                        <i data-lucide="chevron-right" size="16" color="#6366f1"></i>
                        <span>Read from standard input and write your answer to standard output.</span>
                    </li>
                    <li>
                        <i data-lucide="alert-triangle" size="16" color="#f59e0b"></i>
                        <span><strong>NO Prompt Text:</strong> Do NOT print "Enter a number:". The automated grader reads ALL output. If you print extra text, your answer will be marked WRONG.</span>
                    </li>
                    <li>
                        <div class="code-block">
                            <span>Print only the output requested by the problem.</span>
                        </div>
                    </li>
                    <li>
                        <i data-lucide="chevron-right" size="16" color="#6366f1"></i>
                        <span>Use Run Code to try a sample or your own input before submitting.</span>
                    </li>
                </ul>
            </div>

            <div class="card">
                <div class="card-title">
                    <i data-lucide="cpu" size="20" color="#10b981"></i> Environment Specs
                </div>
                <ul>
                    <li>
                        <i data-lucide="check" size="16" color="#10b981"></i>
                        <span>Choose your language in the editor. The portal is configured for <?= count(examLanguages()) ?> languages.</span>
                    </li>
                    <li>
                        <i data-lucide="check" size="16" color="#10b981"></i>
                        <span>The editor provides a starter template for each language.</span>
                    </li>
                    <li>
                        <i data-lucide="check" size="16" color="#10b981"></i>
                        <span><strong>Evaluation:</strong> Your code is tested against hidden test cases. Ensure your logic covers edge cases.</span>
                    </li>
                </ul>
            </div>
        </div>

        <?php if($canStart): ?>
        <form class="action-area" method="post">
            <input type="hidden" name="csrf" value="<?= examCsrfToken($exam_id) ?>">
            
            <label class="checkbox-wrapper">
                <input type="checkbox" id="agreeCheck" name="agree" value="1" onchange="toggleStart()" required>
                <span style="color: var(--text-dim); font-size: 0.95rem;">
                    I accept the exam rules and will enter fullscreen when prompted.
                </span>
            </label>

            <button type="submit" id="startBtn" class="start-btn">
                <span>START EXAM</span>
                <i data-lucide="arrow-right" size="20"></i>
            </button>
        </form>
        <?php else: ?>
            <div class="action-area" style="border-color: var(--danger);">
                <i data-lucide="lock" size="32" style="color: var(--danger); margin-bottom: 10px;"></i>
                <h2 style="margin: 0; color: #fff;">Code judge unavailable</h2>
                <p style="color: var(--text-dim);">OnlineCompiler.io is unavailable. Your exam attempt has not started. If the issue persists, contact the exam administrator.</p>
                <a href="?exam_id=<?= (int) $exam_id ?>">Check again</a>
            </div>
        <?php endif; ?>
    </div>

    <script>
        lucide.createIcons();

        function toggleStart() {
            const checkbox = document.getElementById('agreeCheck');
            const btn = document.getElementById('startBtn');
            
            if (checkbox.checked) {
                btn.classList.add('active');
            } else {
                btn.classList.remove('active');
            }
        }
    </script>
</body>
</html>
