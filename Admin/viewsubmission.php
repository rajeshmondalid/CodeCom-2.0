<?php
// FIX: Changed path to match your other Admin files
require 'config.php'; 
session_start();

// Security: Ensure Admin is logged in
if (!isset($_SESSION['admin_email'])) {
    header('Location: login.php');
    exit;
}

// 1. Fetch Logic
$team_id = isset($_GET['team_id']) ? intval($_GET['team_id']) : 0;
if (!$team_id) {
    die("Invalid Team ID provided.");
}

// Fetch team info
$stmt = $pdo->prepare("SELECT team_name, ld_name FROM teams WHERE id = ?");
$stmt->execute([$team_id]);
$team = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$team) {
    die("Team not found.");
}

$reviewSecret = $_SESSION['submission_review_secret'] ??= bin2hex(random_bytes(32));
$reviewToken = static function (array $submission) use ($reviewSecret): string {
    return hash_hmac('sha256', serialize([
        $submission['id'], $submission['team_id'], $submission['language'], $submission['code'],
    ]), $reviewSecret);
};

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $submissionId = filter_var($_POST['submission_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $token = $_POST['review_token'] ?? null;
    if (!$submissionId || !is_string($token)) {
        http_response_code(400);
        exit('Invalid submission review.');
    }
    try {
        $lookup = $pdo->prepare('SELECT * FROM submissions WHERE id = ? AND team_id = ?');
        $lookup->execute([$submissionId, $team_id]);
        $reviewed = $lookup->fetch(PDO::FETCH_ASSOC);
        if (!$reviewed || !hash_equals($reviewToken($reviewed), $token)) {
            throw new DomainException('The submission changed or is unavailable. Review the current code before marking it correct.');
        }
        $pdo->beginTransaction();
        // Serialize with judge writes and publication for this exam.
        $lock = $pdo->prepare('SELECT id FROM exams WHERE id = ? FOR UPDATE');
        $lock->execute([$reviewed['exam_id']]);
        if ($lock->fetchColumn() === false) {
            throw new DomainException('This exam is unavailable.');
        }
        $published = $pdo->prepare('SELECT 1 FROM exam_published_standings WHERE exam_id = ?');
        $published->execute([$reviewed['exam_id']]);
        if ($published->fetchColumn()) {
            throw new DomainException('Official standings have already been published for this exam.');
        }
        $current = $pdo->prepare('SELECT * FROM submissions WHERE id = ? AND team_id = ? FOR UPDATE');
        $current->execute([$submissionId, $team_id]);
        $submission = $current->fetch(PDO::FETCH_ASSOC);
        if (!$submission || !hash_equals($reviewToken($submission), $token)) {
            throw new DomainException('The submission changed. Review the current code before marking it correct.');
        }
        $pdo->prepare('UPDATE submissions SET pass = 1 WHERE id = ? AND team_id = ?')
            ->execute([$submissionId, $team_id]);
        $pdo->commit();
        $message = 'Submission marked correct.';
    } catch (DomainException | PDOException $error) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $message = $error instanceof DomainException ? $error->getMessage() : 'Could not save the submission review.';
        if ($error instanceof PDOException) {
            error_log('Submission review failed (SQLSTATE ' . $error->getCode() . ').');
        }
    }
    $_SESSION['submission_review_message'] = $message;
    header('Location: viewsubmission.php?team_id=' . $team_id . '#submission-' . $submissionId, true, 303);
    exit;
}

$message = $_SESSION['submission_review_message'] ?? '';
unset($_SESSION['submission_review_message']);

// Fetch submissions for this team
$stmt = $pdo->prepare("SELECT * FROM submissions WHERE team_id = ? ORDER BY question_id");
$stmt->execute([$team_id]);
$submissions = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <link rel="icon" type="image/webp" href="../images/codecom-logo.webp">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>View Submissions // <?= htmlspecialchars($team['team_name']) ?></title>
    
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet">
    <script src="https://unpkg.com/lucide@latest"></script>

    <style>
        :root {
            --bg: #0d1117;
            --card-bg: #161b22;
            --border: #30363d;
            --text: #c9d1d9;
            --text-muted: #8b949e;
            --primary: #238636;
            --danger: #da3633;
            --accent: #58a6ff;
            --code-bg: #0d1117;
        }

        * { box-sizing: border-box; }

        body {
            background: var(--bg);
            color: var(--text);
            font-family: 'Inter', sans-serif;
            margin: 0;
            padding: 40px;
        }

        .container {
            max-width: 900px;
            margin: 0 auto;
        }

        /* --- Header Section --- */
        .header {
            margin-bottom: 30px;
        }
        
        .back-btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            color: var(--accent);
            text-decoration: none;
            font-size: 0.9rem;
            font-weight: 600;
            margin-bottom: 15px;
            transition: opacity 0.2s;
        }
        .back-btn:hover { opacity: 0.8; }

        .team-info {
            background: var(--card-bg);
            border: 1px solid var(--border);
            padding: 20px;
            border-radius: 8px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .team-title h1 { margin: 0; color: var(--theme-text); font-size: 1.5rem; }
        .team-leader { 
            color: var(--text-muted); 
            display: flex; 
            align-items: center; 
            gap: 6px; 
            margin-top: 5px; 
            font-size: 0.95rem;
        }

        /* --- Submission Cards --- */
        .submission-card {
            background: var(--card-bg);
            border: 1px solid var(--border);
            border-radius: 8px;
            margin-bottom: 24px;
            overflow: hidden;
        }

        .card-header {
            padding: 15px 20px;
            background: rgba(255,255,255,0.02);
            border-bottom: 1px solid var(--border);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .q-label { font-weight: 600; color: var(--theme-text); display: flex; align-items: center; gap: 8px; }
        
        .status-badge {
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 700;
            text-transform: uppercase;
        }
        .status-pass { background: rgba(35, 134, 54, 0.2); color: #22632c; border: 1px solid rgba(35, 134, 54, 0.4); }
        .status-fail { background: rgba(218, 54, 51, 0.2); color: var(--theme-error); border: 1px solid rgba(218, 54, 51, 0.4); }

        /* --- Code Block Styling --- */
        .code-wrapper {
            position: relative;
            background: var(--code-bg);
        }
        
        pre {
            margin: 0;
            padding: 20px;
            overflow-x: auto;
            font-family: 'JetBrains Mono', monospace;
            font-size: 0.9rem;
            line-height: 1.5;
            color: #e6edf3;
        }

        .copy-btn {
            position: absolute;
            top: 10px;
            right: 10px;
            background: var(--theme-raised);
            border: 1px solid var(--border);
            color: var(--text-muted);
            padding: 6px;
            border-radius: 6px;
            cursor: pointer;
            transition: 0.2s;
        }
        .copy-btn:hover { background: var(--theme-line); color: var(--theme-text); }

        .empty-state {
            text-align: center;
            padding: 50px;
            color: var(--text-muted);
            background: var(--card-bg);
            border-radius: 8px;
            border: 1px dashed var(--border);
        }
    </style>
    <link rel="stylesheet" href="../assets/css/theme.css?v=<?= substr(hash_file('sha256', dirname(__DIR__, 1) . '/assets/css/theme.css'), 0, 12) ?>">
</head>
<body>
    <?php require __DIR__ . '/partials/sidebar.php'; ?>

<div class="container">
    
    <div class="header">
        <a href="submissions.php" class="back-btn">
            <i data-lucide="arrow-left" width="16"></i> Back to All Submissions
        </a>
        
        <div class="team-info">
            <div class="team-title">
                <h1><?= htmlspecialchars($team['team_name']) ?></h1>
                <div class="team-leader">
                    <i data-lucide="user" width="16"></i> 
                    Leader: <?= htmlspecialchars($team['ld_name']) ?>
                </div>
            </div>
            <div style="text-align: right; color: var(--text-muted); font-size: 0.9rem;">
                Total Submissions: <strong style="color: var(--theme-text);"><?= count($submissions) ?></strong>
            </div>
        </div>
    </div>

    <?php if ($message !== ''): ?>
        <p role="status"><?= htmlspecialchars($message) ?></p>
    <?php endif; ?>

    <?php if ($submissions): ?>
        <?php foreach ($submissions as $index => $submission): ?>
            <div class="submission-card" id="submission-<?= (int) $submission['id'] ?>">
                <div class="card-header">
                    <div class="q-label">
                        <i data-lucide="file-code" width="16" color="var(--accent)"></i>
                        Question ID: <?= htmlspecialchars($submission['question_id']) ?>
                        · <?= htmlspecialchars($submission['language'] ?? 'c') ?>
                    </div>
                    
                    <?php if($submission['pass']): ?>
                        <span class="status-badge status-pass">
                            <i data-lucide="check-circle" width="12" style="vertical-align: middle;"></i> Passed
                        </span>
                    <?php else: ?>
                        <span class="status-badge status-fail">
                            <i data-lucide="x-circle" width="12" style="vertical-align: middle;"></i> Failed
                        </span>
                        <form method="post" action="?team_id=<?= $team_id ?>">
                            <input type="hidden" name="submission_id" value="<?= (int) $submission['id'] ?>">
                            <input type="hidden" name="review_token" value="<?= $reviewToken($submission) ?>">
                            <button type="submit">Mark correct</button>
                        </form>
                    <?php endif; ?>
                </div>

                <div class="code-wrapper">
                    <pre id="code-<?= $index ?>"><?= htmlspecialchars($submission['code']) ?></pre>
                    <button class="copy-btn" onclick="copyToClipboard('code-<?= $index ?>')" title="Copy Code">
                        <i data-lucide="copy" width="14"></i>
                    </button>
                </div>
            </div>
        <?php endforeach; ?>
    <?php else: ?>
        <div class="empty-state">
            <i data-lucide="inbox" width="48" style="opacity: 0.5; margin-bottom: 15px;"></i>
            <h3>No submissions found</h3>
            <p>This team has not submitted any code yet.</p>
        </div>
    <?php endif; ?>

</div>

<script>
    lucide.createIcons();

    function copyToClipboard(elementId) {
        const text = document.getElementById(elementId).innerText;
        navigator.clipboard.writeText(text).then(() => {
            alert("Code copied to clipboard!");
        }).catch(err => {
            console.error('Failed to copy: ', err);
        });
    }
</script>

</body>
</html>
