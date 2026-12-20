<?php
require_once __DIR__ . '/Admin/config.php';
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
        ?>
        <!DOCTYPE html>
        <html lang="en">
        <head>
            <link rel="icon" type="image/webp" href="images/codecom-logo.webp">
            <meta charset="UTF-8">
            <meta name="viewport" content="width=device-width, initial-scale=1">
            <title>Exam attempt closed</title>
            <link rel="stylesheet" href="assets/css/theme.css?v=<?= substr(hash_file('sha256', __DIR__ . '/assets/css/theme.css'), 0, 12) ?>">
        </head>
        <body class="exam-cancelled">
            <main>
                <h1>Exam attempt closed</h1>
                <p>Your team has already started this exam, and the attempt can no longer be resumed.</p>
                <a href="index.php">Return to dashboard</a>
            </main>
            <?php require __DIR__ . '/app/Site/help_reply_notification.php'; ?>
        </body>
        </html>
        <?php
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
    $existingAttempt = $pdo->prepare('SELECT id FROM exam_attempts WHERE team_id = ? AND exam_id = ? LIMIT 1 FOR UPDATE');
    $existingAttempt->execute([$_SESSION['team_id'], $exam_id]);
    if ($existingAttempt->fetchColumn() !== false) {
        $pdo->rollBack();
        http_response_code(403);
        exit('This exam has already been attempted.');
    }
    // Freeze the balance at termination, or at reset if the attempt was still running.
    $retryQuery = $pdo->prepare('SELECT attempt_id, retry_used_at,
            COALESCE(GREATEST(0, TIMESTAMPDIFF(SECOND,
                LEAST(reset_at, COALESCE(terminated_at, reset_at)), deadline_at)), 0) AS remaining_seconds
        FROM exam_monitor_history WHERE team_id = ? AND exam_id = ?
        ORDER BY attempt_id DESC LIMIT 1 FOR UPDATE');
    $retryQuery->execute([$_SESSION['team_id'], $exam_id]);
    $resetAttempt = $retryQuery->fetch(PDO::FETCH_ASSOC);
    $remainingSeconds = $resetAttempt ? (int) $resetAttempt['remaining_seconds'] : null;
    if ($resetAttempt && ($resetAttempt['retry_used_at'] !== null || $remainingSeconds === 0)) {
        $pdo->rollBack();
        http_response_code(403);
        exit('This exam attempt has no remaining time to resume.');
    }
    $stmt = $pdo->prepare('INSERT INTO exam_attempts (exam_id, team_id, deadline_at)
        SELECT e.id, t.id, COALESCE(TIMESTAMPADD(SECOND, ?, NOW()),
            TIMESTAMPADD(MINUTE, GREATEST(1, COALESCE(e.duration_minutes, 60)), COALESCE(e.start_time, NOW())))
        FROM exams e JOIN teams t ON t.id = ?
        WHERE e.id = ? AND e.available = 1
          AND (e.start_time IS NULL OR (e.start_time <= NOW() AND (? = 1 OR
            TIMESTAMPADD(MINUTE, GREATEST(1, COALESCE(e.duration_minutes, 60)), e.start_time) > NOW())))');
    $stmt->execute([$remainingSeconds, $_SESSION['team_id'], $exam_id, (int) (bool) $resetAttempt]);
    $started = $stmt->rowCount() === 1;
    if ($started && $resetAttempt) {
        $pdo->prepare('UPDATE exam_monitor_history SET retry_used_at = NOW() WHERE attempt_id = ?')
            ->execute([$resetAttempt['attempt_id']]);
    }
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
    <link rel="icon" type="image/webp" href="images/codecom-logo.webp">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Before you start // <?= $siteName ?></title>
    <link rel="stylesheet" href="assets/css/theme.css?v=<?= substr(hash_file('sha256', __DIR__ . '/assets/css/theme.css'), 0, 12) ?>">
</head>
<body class="exam-start">
    <main class="exam-brief">
        <nav class="exam-brief-nav" aria-label="Exam navigation">
            <a href="index.php">&larr; Dashboard</a>
            <span>Exam #<?= (int) $exam_id ?></span>
        </nav>
        <header>
            <h1>Before you start</h1>
            <p>Read the rules before opening the editor.</p>
        </header>
        <section class="exam-brief-section" aria-labelledby="session-rules">
            <h2 id="session-rules">During the exam</h2>
            <ul>
                <li>Select <strong>Enter fullscreen</strong> after you start. Keep the exam tab visible and focused.</li>
                <li>Hiding the exam gives you one warning. A second incident ends the attempt. The exam timer keeps running if you leave.</li>
                <li>Each solved question earns 100 points. Each recorded tab switch deducts 100 points.</li>
                <li>Clipboard and drag-and-drop actions are blocked. A confirmed screenshot incident deducts 50 points, and a confirmed copy or paste incident deducts 20 points.</li>
            </ul>
        </section>
        <section class="exam-brief-section" aria-labelledby="submission-rules">
            <h2 id="submission-rules">Submitting your work</h2>
            <ul>
                <li>Choose a language in the editor. Starter code is provided, and drafts are saved in this browser.</li>
                <li>Read from standard input and print only the requested result to standard output. Leave out prompts like <code>Enter a number:</code>.</li>
                <li><strong>Run Code</strong> grades and saves your solution automatically. If the solution does not pass, fix it and try again before time runs out. Use <strong>Submit only</strong> to skip the preview run.</li>
            </ul>
        </section>
        <?php if ($canStart): ?>
            <form class="exam-brief-action" method="post">
                <input type="hidden" name="csrf" value="<?= examCsrfToken($exam_id) ?>">
                <label><input type="checkbox" name="agree" value="1" required>
                    <span>I accept the exam rules and will enter fullscreen when prompted.</span>
                </label>
                <button class="site-button" type="submit">Start exam</button>
            </form>
        <?php else: ?>
            <section class="exam-brief-action" aria-labelledby="judge-unavailable">
                <h2 id="judge-unavailable">Code judge unavailable</h2>
                <p>OnlineCompiler.io is unavailable. Your attempt has not started.</p>
                <a href="?exam_id=<?= (int) $exam_id ?>">Check again</a>
            </section>
        <?php endif; ?>
    </main>
    <?php require __DIR__ . '/app/Site/help_reply_notification.php'; ?>
</body>
</html>
