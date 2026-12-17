<?php
require 'Admin/config.php';
session_start();
require __DIR__ . '/app/Exam/access.php';
require __DIR__ . '/app/Exam/monitor.php';
require __DIR__ . '/app/Exam/judge.php';
require __DIR__ . '/app/Site/settings.php';
header('Cache-Control: no-store');
header('X-Frame-Options: DENY');
header('Permissions-Policy: fullscreen=(self), camera=(), microphone=(), display-capture=()');

// 1. Security Check
if (!isset($_SESSION['email'])) {
    header('Location: login.php');
    exit;
}

// 2. Get Exam ID
$exam_id = $_SESSION['exam_id'] ?? null;
if (!$exam_id) {
    die("Error: No Exam Session Found.");
}

$activeAttempt = findActiveExamAttempt($pdo);
$deadline = (int) ($activeAttempt['deadline'] ?? 0);
$monitorSummary = examMonitorSummary(examMonitorState($pdo, (int) $exam_id, (int) $_SESSION['team_id']));
if (!$deadline) {
    if (boundExamAttemptWasReset($pdo) && !$monitorSummary['terminated']) {
        header('Location: startexam.php?exam_id=' . (int) $exam_id);
        exit;
    }
    header('Location: ' . ($monitorSummary['terminated'] ? 'examlocked.php' : 'examended.php'));
    exit;
}
$_SESSION['exam_attempt_id'] = (int) $activeAttempt['id'];
$availableLanguages = availableExamLanguages();
$siteName = htmlspecialchars(readSiteSettings($pdo)['site_name']);

// 3. Fetch Team Details
$stmt = $pdo->prepare("SELECT * FROM teams WHERE ld_em = ?");
$stmt->execute([$_SESSION['email']]);
$team_data = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$team_data) {
    die("Team data not found.");
}
$helpTeam = $team_data;
$helpSource = 'exam';

// 4. Fetch All Questions & Randomize
try {
    // A. Fetch ALL questions sorted by ID (Must be sorted first for consistent shuffling)
    $stmt = $pdo->prepare("SELECT id, title, description, ex_in, ex_out FROM questions WHERE exam_id = :exam_id ORDER BY id ASC");
    $stmt->execute(["exam_id" => $exam_id]);
    $all_questions = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $count = count($all_questions);
    if ($count === 0) {
        exit('No questions are available.');
    }

    if ($count > 0) {
        // B. Seeded Shuffle Logic
        // We use the Team ID + Exam ID to create a unique seed number.
        // This ensures the shuffle is RANDOM but CONSISTENT for this specific team.
        $seed_string = (string)$team_data['id'] . '_' . (string)$exam_id;
        $seed = crc32($seed_string); 
        
        mt_srand($seed); // Initialize random generator with team's seed

        // Perform Fisher-Yates Shuffle
        for ($i = $count - 1; $i > 0; $i--) {
            $j = mt_rand(0, $i);
            $temp = $all_questions[$i];
            $all_questions[$i] = $all_questions[$j];
            $all_questions[$j] = $temp;
        }
    }

    // 5. Validate ID (This acts as the index in the SHUFFLED array)
    $qnid = isset($_GET['id']) ? (int)$_GET['id'] : 0;
    
    // Bounds check
    if ($qnid < 0) $qnid = 0;
    if ($qnid >= $count) $qnid = $count - 1;

    $stmt = $pdo->prepare("SELECT DISTINCT question_id FROM submissions WHERE exam_id = ? AND team_id = ? AND pass = 1");
    $stmt->execute([$exam_id, $_SESSION['team_id']]);
    $solvedQuestions = array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));

} catch (Exception $e) {
    die("System Error: Could not load questions.");
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <link rel="icon" type="image/webp" href="images/codecom-logo.webp">
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Exam Editor // <?= $siteName ?></title>
  
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/ace-builds@1.36.5/css/ace.min.css" rel="stylesheet" />
  <script src="https://unpkg.com/lucide@latest"></script>




  <style>
    :root {
      --bg-dark: #0d1117;
      --bg-sidebar: #010409;
      --bg-panel: #161b22;
      --border: #30363d;
      --text-main: #c9d1d9;
      --text-muted: #8b949e;
      --accent: #58a6ff;
      --primary: #238636;
      --primary-hover: #2ea043;
      --danger: #f85149;
    }

    * { box-sizing: border-box; }

    body {
      margin: 0;
      padding: 0;
      background-color: var(--bg-dark);
      color: var(--text-main);
      font-family: 'Inter', sans-serif;
      height: 100dvh;
      overflow: hidden;
      display: flex;
      flex-direction: column;
    }

    /* TOAST NOTIFICATION */
    #toast-container {
        position: fixed; top: 20px; right: 20px; z-index: 9999;
    }
    .toast {
        background: var(--bg-panel); border: 1px solid var(--border);
        color: var(--text-main); padding: 15px 20px; border-radius: 8px;
        margin-bottom: 10px; min-width: 250px;
        box-shadow: 0 4px 12px rgba(0,0,0,0.3);
        display: flex; align-items: center; gap: 10px;
        animation: slideIn 0.3s ease-out;
    }
    .toast.success { border-left: 4px solid var(--primary); }
    .toast.error { border-left: 4px solid var(--danger); }
    @keyframes slideIn { from { transform: translateX(100%); opacity: 0; } to { transform: translateX(0); opacity: 1; } }

    /* LAYOUT GRID */
    .container {
      display: grid;
      grid-template-columns: 260px 1fr 1fr;
      height: 100dvh;
      width: 100vw;
    }

    /* SIDEBAR */
    .sidebar {
      background: var(--bg-sidebar);
      border-right: 1px solid var(--border);
      padding: 20px;
      display: flex;
      flex-direction: column;
      gap: 20px;
    }

    .team-card {
        padding-bottom: 15px; border-bottom: 1px solid var(--border); margin-bottom: 5px;
    }
    .team-name {
        font-weight: 700; color: var(--text-main); font-size: 1.1rem; margin: 0 0 5px 0;
        white-space: nowrap; overflow: hidden; text-overflow: ellipsis;
    }
    .team-id-badge {
        display: inline-flex; align-items: center; background: var(--theme-raised);
        color: var(--accent); border: 1px solid var(--border);
        padding: 2px 8px; border-radius: 12px; font-size: 0.8rem; font-weight: 500; font-family: 'JetBrains Mono', monospace;
    }

    #timer-wrapper {
      background: var(--theme-raised); border: 1px solid var(--border);
      padding: 15px; border-radius: 8px; text-align: center;
    }
    
    #timer {
      margin: 0; font-family: 'JetBrains Mono', monospace; font-size: 1.5rem;
      color: var(--accent); font-weight: 700;
    }
    
    .sidebar button {
      width: 100%; background: var(--bg-panel); border: 1px solid var(--border);
      color: var(--text-main); padding: 10px; border-radius: 6px; cursor: pointer;
      margin-top: 10px; font-weight: 600; transition: 0.2s;
    }
    .sidebar button:hover:not(:disabled) { border-color: var(--accent); color: var(--accent); }
    .sidebar button:disabled { opacity: 0.5; cursor: not-allowed; }

    /* LEFT PANEL */
    .left-panel {
      padding: 30px; overflow-y: auto; border-right: 1px solid var(--border); background: var(--bg-dark);
    }
    .left-panel h1 { margin-top: 0; font-size: 1.8rem; color: var(--text-main); text-wrap: balance; }
    .left-panel p { line-height: 1.6; color: var(--text-muted); margin-bottom: 1.5rem; white-space: pre-wrap; }
    .left-panel code {
      background: var(--theme-panel); padding: 4px 8px; border-radius: 4px;
      font-family: 'JetBrains Mono', monospace; color: var(--accent); display: block;
      margin-top: 8px; border: 1px solid var(--border); white-space: pre-wrap;
    }

    /* RIGHT PANEL */
    .right-panel {
      display: flex; flex-direction: column; height: 100vh; background: #0d1117;
    }
    #editor { flex: 1; font-size: 14px; }
    #fullscreen-gate { position: fixed; inset: 0; z-index: 10000; display: grid;
      place-items: center; background: #0d1117; padding: 24px; }
    #fullscreen-gate[hidden] { display: none; }
    #fullscreen-gate section { max-width: 440px; text-align: center; }
    #output-tab {
      height: 35%; background: #121a14; border-top: 1px solid var(--border);
      padding: 15px; overflow-y: auto; font-family: 'JetBrains Mono', monospace; font-size: 13px;
    }
    #output-text { color: #f0f6ef; white-space: pre-wrap; }
    #error-text { color: #ffbcb4; font-weight: 600; white-space: pre-wrap; }
    #success-text { color: #9edf93; font-weight: 600; white-space: pre-wrap; }
    #loading-svg { margin: 20px auto; display: block; }

    /* CONTROLS */
    .controls-bar {
      padding: 12px 20px; background: var(--bg-panel); border-top: 1px solid var(--border);
      display: flex; align-items: center; gap: 10px;
    }
    #custom-input {
      background: var(--bg-dark); border: 1px solid var(--border); color: var(--text-main);
      padding: 8px 12px; border-radius: 4px; flex-grow: 1; min-height: 38px; max-height: 110px;
      resize: vertical; font-family: 'JetBrains Mono', monospace;
    }
    #custom-input:focus { outline: 1px solid var(--accent); }
    .btn-tab { display: none; }
    .btn-effects {
      padding: 8px 20px; border-radius: 6px; border: none; font-weight: 600;
      cursor: pointer; display: flex; align-items: center; gap: 8px; transition: 0.2s;
    }
    .runcode { background: #30363d; color: white; }
    .runcode:hover { background: #484f58; }
    .submitcode { background: var(--primary); color: white; }
    .submitcode:hover { background: var(--primary-hover); }

    .container { grid-template-columns: 190px minmax(0, 2fr) minmax(0, 3fr); height: 100dvh; }
    .right-panel { height: auto; min-height: 0; min-width: 0; }
    .editor-toolbar, .workspace-actions {
      display: flex; align-items: center; flex-wrap: wrap; gap: 10px;
    }
    .editor-toolbar { padding: 12px 16px; background: var(--bg-panel); border-bottom: 1px solid var(--border); }
    #language { color: var(--text-main); background: var(--bg-dark); border: 1px solid var(--border); border-radius: 6px; padding: 8px 12px; }
    #editor, #output-tab { min-height: 0; flex: 1; }
    .btn-tab { display: inline-flex; background: var(--bg-dark); color: var(--text-main); border: 1px solid var(--border); }
    .btn-tab.active { border-color: var(--accent); color: var(--accent); }
    .btn-effects:disabled { opacity: .55; cursor: not-allowed; }
    .controls-bar { display: grid; gap: 10px; }
    #custom-input { width: 100%; }
    .container.is-complete > :not(#completion) { display: none; }
    #completion[hidden] { display: none; }
    #completion {
      position: fixed; inset: 0; display: grid; place-items: center; overflow: auto;
      padding: max(24px, env(safe-area-inset-top)) max(24px, env(safe-area-inset-right))
        max(24px, env(safe-area-inset-bottom)) max(24px, env(safe-area-inset-left));
      background: #1347a6; color: #f0f6fc;
    }
    .completion-card {
      width: min(100%, 620px); padding: clamp(24px, 6vw, 56px);
      background: #0b2c6a; border: 1px solid #608cd7; border-radius: 18px;
      text-align: center; box-shadow: 0 16px 40px #061b433b;
    }
    .completion-mark {
      display: grid; place-items: center; width: 64px; height: 64px; margin: 0 auto 20px;
      border-radius: 50%; background: #dbeaff; color: #0b2c6a; font-size: 2rem; font-weight: 700;
    }
    #completion-title { margin: 0; font-size: clamp(2rem, 5vw, 3.25rem); text-wrap: balance; }
    #completion-problem { font-size: 1.2rem; font-weight: 600; overflow-wrap: anywhere; }
    .completion-card p { line-height: 1.5; text-wrap: pretty; }
    #completion-progress { color: #dbeaff; font-variant-numeric: tabular-nums; }
    .completion-actions { display: flex; flex-wrap: wrap; justify-content: center; gap: 12px; margin-top: 24px; }
    .completion-actions button { min-height: 44px; background: #dbeaff; color: #0b2c6a; }
    .completion-actions button[hidden] { display: none; }
    #question-progress { font-variant-numeric: tabular-nums; color: var(--text-muted); font-size: .875rem; }
    #fullscreen-gate section { background: var(--bg-panel); border: 1px solid var(--border); border-radius: 16px; padding: 32px; }
    #fullscreen-gate h1 { margin: 0 0 12px; text-wrap: balance; }
    #fullscreen-status { line-height: 1.5; text-wrap: pretty; }
    #enter-fullscreen { padding: 10px 16px; border: 0; border-radius: 6px; background: var(--primary); color: white; font-weight: 700; cursor: pointer; }
    #enter-fullscreen:disabled { opacity: .6; cursor: wait; }
    :focus-visible { outline: 2px solid var(--accent); outline-offset: 3px; }

    @media (max-width: 900px) {
      body { height: auto; min-height: 100dvh; overflow: auto; }
      .container { width: 100%; height: auto; grid-template-columns: minmax(0, 1fr); }
      .sidebar { min-width: 0; flex-direction: row; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: 8px; padding: 10px; }
      .sidebar > div:last-child { width: 100%; display: flex; flex-wrap: wrap; gap: 8px; }
      .sidebar > div:last-child button { flex: 1 1 8rem; width: auto; margin-top: 0; }
      .team-card { border-bottom: none; margin-bottom: 0; padding-bottom: 0; }
      .left-panel { padding: 1rem; border-right: 0; }
      .left-panel code { overflow-wrap: anywhere; }
      #editor, #output-tab { flex: none; min-height: 19rem; height: 50dvh; }
      .controls-bar, .editor-toolbar { padding-inline: .75rem; }
      .workspace-actions button { min-height: 44px; }
      #toast-container { inset-inline: .75rem; }
      .toast { min-width: 0; overflow-wrap: anywhere; }
      #fullscreen-gate { overflow: auto; }
    }
  </style>
    <link rel="stylesheet" href="assets/css/theme.css?v=<?= substr(hash_file('sha256', __DIR__ . '/assets/css/theme.css'), 0, 12) ?>">
</head>

<body id="htmx-container">
  <div id="fullscreen-gate" role="dialog" aria-modal="true" aria-labelledby="fullscreen-title">
    <section>
      <h1 id="fullscreen-title">Fullscreen required</h1>
      <p id="fullscreen-status" aria-live="polite">Loading the exam controls. The exam timer keeps running.</p>
      <p class="exam-monitor-status" data-monitor-status role="status"></p>
      <p class="exam-monitor-connection" data-monitor-connection role="status"></p>
      <button type="button" id="enter-fullscreen" disabled>Enter fullscreen</button>
      <a class="site-button" id="rejoin-exam" href="startexam.php?exam_id=<?= (int) $exam_id ?>" hidden>Rejoin exam</a>
      <noscript>Enable JavaScript and reload to open the exam workspace.</noscript>
    </section>
  </div>
  
  <div id="toast-container"></div>

  <div id="code-container" class="container" inert>
    
    <div class="sidebar">
      <div class="team-card">
          <h3 class="team-name"><?= htmlspecialchars($team_data['team_name']) ?></h3>
          <span class="team-id-badge">ID: <?= htmlspecialchars($team_data['id']) ?></span>
      </div>

      <div id="timer-wrapper">
        <i data-lucide="clock" style="color:#8b949e; margin-bottom: 5px;"></i>
        <div>Time remaining</div>
        <h2 id="timer">--:--:--</h2>
      </div>
      
      <div style="text-align: center; color: var(--text-main);">
        <div style="font-size: 0.8rem; color: var(--text-muted); margin-bottom: 4px;">QUESTION</div>
        <h2 id="question-position" style="margin:0; font-size: 1.5rem;"></h2>
        <p id="question-progress"></p>
      </div>
      
      <div style="margin-top: auto;">
        <button type="button" data-open-help>Help / report a technical issue</button>
        <button id="previous-question" type="button">Previous problem</button>
        <button id="next-question" type="button">Next problem</button>
      </div>
    </div>

    <div class="left-panel">
      <p class="exam-monitor-status" data-monitor-status role="status"></p>
      <p class="exam-monitor-connection" data-monitor-connection role="status"></p>
      <div id="warning" role="status"></div>
      <h1 id="problem-title" tabindex="-1"></h1>
      <p id="problem-description"></p>
      
      <div style="margin-top: 30px;">
        <strong style="color: var(--text-muted); font-size: 0.85rem;">EXAMPLE INPUT</strong>
        <code id="example-input"></code>
      </div>
      
      <div style="margin-top: 20px;">
        <strong style="color: var(--text-muted); font-size: 0.85rem;">EXAMPLE OUTPUT</strong>
        <code id="example-output"></code>
      </div>
    </div>

    <div class="right-panel">
      <div class="editor-toolbar">
      <label for="language">Language</label>
      <select id="language" aria-label="Programming language">
        <?php foreach (examLanguages() as $key => [$label]): ?>
          <option value="<?= htmlspecialchars($key) ?>" <?= isset($availableLanguages[$key]) ? '' : 'disabled' ?>><?= htmlspecialchars($label) ?><?= isset($availableLanguages[$key]) ? '' : ' (unavailable)' ?></option>
        <?php endforeach; ?>
      </select>
      <button id="editor-tab-button" type="button" class="btn-tab btn-effects active" aria-pressed="true">Editor</button>
      <button id="output-tab-button" type="button" class="btn-tab btn-effects" aria-pressed="false">Output</button>
      </div>
      <div id="editor"></div>
      
      <div id="output-tab" aria-live="polite">
        <div style="color: var(--text-muted); font-size: 0.75rem; margin-bottom: 10px; border-bottom: 1px solid var(--border); padding-bottom: 5px;">TERMINAL OUTPUT</div>
        
        <svg id="loading-svg" style="display: none;" xmlns="http://www.w3.org/2000/svg" width="3em" height="3em" viewBox="0 0 24 24">
          <g fill="none" stroke="var(--accent)" stroke-linecap="round" stroke-linejoin="round" stroke-width="2">
            <path stroke-dasharray="16" stroke-dashoffset="16" d="M12 3c4.97 0 9 4.03 9 9">
              <animate fill="freeze" attributeName="stroke-dashoffset" dur="0.3s" values="16;0" />
              <animateTransform attributeName="transform" dur="1.5s" repeatCount="indefinite" type="rotate" values="0 12 12;360 12 12" />
            </path>
            <path stroke-dasharray="64" stroke-dashoffset="64" stroke-opacity="0.3" d="M12 3c4.97 0 9 4.03 9 9c0 4.97 -4.03 9 -9 9c-4.97 0 -9 -4.03 -9 -9c0 -4.97 4.03 -9 9 -9Z">
              <animate fill="freeze" attributeName="stroke-dashoffset" dur="1.2s" values="64;0" />
            </path>
          </g>
        </svg>

        <div id="output-text"></div>
        <div id="error-text" role="status"></div>
        <div id="success-text" role="status"></div>
      </div>

      <div class="controls-bar">
        <label for="custom-input">Input for the preview run</label>
        <textarea id="custom-input" rows="2" spellcheck="false" aria-describedby="sample-run-hint" placeholder="Enter input or use the example"></textarea>
        <small id="sample-run-hint">Run Code saves a hidden-test verdict and can show output for the input here. You can retry until the solution passes.</small>
        <div class="workspace-actions">
          <button id="sample-input-btn" type="button" class="btn-effects runcode">Use example input</button>
          <button id="runcode-btn" type="button" class="btn-effects submitcode">Run Code</button>
          <button id="submitcode-btn" type="button" class="btn-effects runcode">Submit only</button>
        </div>
      </div>
    </div>
    <section id="completion" aria-labelledby="completion-title" hidden>
      <div class="completion-card">
        <span class="completion-mark" aria-hidden="true">✓</span>
        <h1 id="completion-title" tabindex="-1">Problem completed</h1>
        <p id="completion-problem"></p>
        <p>Your solution was submitted and saved. All hidden tests passed.</p>
        <p id="completion-progress"></p>
        <div class="completion-actions">
          <button id="completion-previous" type="button" class="btn-effects">Previous problem</button>
          <button id="completion-next" type="button" class="btn-effects">Next problem</button>
          <button id="completion-exit" type="button" class="btn-effects" hidden>Exit to Home</button>
        </div>
      </div>
    </section>
  </div>

  <?php require __DIR__ . '/app/Site/help_dialog.php'; ?>
  <?php require __DIR__ . '/app/Site/help_reply_notification.php'; ?>

  <script src="https://cdn.jsdelivr.net/npm/ace-builds@1.36.5/src-noconflict/ace.js"></script>
  <script src="assets/js/help-desk.js" defer></script>
  
  <script>
    const examQuestions = <?= json_encode($all_questions, JSON_HEX_TAG | JSON_INVALID_UTF8_SUBSTITUTE) ?>;
    const acceptedQuestions = new Set(<?= json_encode($solvedQuestions) ?>);
    const initialQuestion = <?= $qnid ?>;
    
    const examDeadline = <?= $deadline * 1000 ?>;
    const examClockOffset = <?= (int) (microtime(true) * 1000) ?> - Date.now();
    const examToken = <?= json_encode(examCsrfToken()) ?>;
    const initialMonitor = <?= json_encode($monitorSummary) ?>;
    const examLanguages = <?= json_encode(examLanguages(), JSON_HEX_TAG) ?>;
    const availableLanguages = <?= json_encode(array_keys($availableLanguages)) ?>;
    const examDraftPrefix = <?= json_encode("codecom:{$team_data['id']}:{$exam_id}:") ?>;
    
    window.lucide?.createIcons();
    
    // SAFE TOAST NOTIFICATION
    function showToast(message, type = 'success') {
        const container = document.getElementById('toast-container');
        const toast = document.createElement('div');
        toast.className = `toast ${type}`;
        const icon = document.createElement('i');
        icon.dataset.lucide = type === 'success' ? 'check-circle' : 'alert-circle';
        icon.setAttribute('width', '18');
        toast.append(icon, document.createTextNode(' ' + String(message)));
        
        container.appendChild(toast);
        window.lucide?.createIcons();

        setTimeout(() => {
            toast.style.opacity = '0';
            setTimeout(() => toast.remove(), 300);
        }, 3000);
    }

    window.alert = function(msg) {
        showToast(msg, 'error');
    };


  </script>
  
  <script src="assets/js/exam-editor.js?v=<?= hash_file('sha256', __DIR__ . '/assets/js/exam-editor.js') ?>" defer
    onerror="document.getElementById('fullscreen-status').textContent = 'The exam controls failed to load. Reload this page to try again.'"></script>
 
</body>
</html>
