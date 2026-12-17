<?php
session_start();
header('Cache-Control: no-store');
header('Content-Type: application/json');
require __DIR__ . '/app/Exam/access.php';
require __DIR__ . '/app/Exam/monitor.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit;
}
if (!isset($_SESSION['team_id'], $_SESSION['exam_id']) ||
    !validExamCsrf($_SERVER['HTTP_X_EXAM_TOKEN'] ?? null)) {
    http_response_code(403);
    exit;
}
$input = json_decode(file_get_contents('php://input', false, null, 0, 512), true);
$event = $input['event'] ?? null;
if (!in_array($event, ['fullscreen-enter', 'fullscreen-exit', 'tab-hidden', 'tab-visible', 'focus-lost', 'page-left', 'copy', 'cut', 'paste', 'drop', 'screenshot-shortcut'], true)) {
    http_response_code(400);
    exit;
}
require __DIR__ . '/Admin/config.php';
$exam = (int) $_SESSION['exam_id'];
$team = (int) $_SESSION['team_id'];
try {
    $pdo->beginTransaction();
    $examOpen = lockExamScoringWindow($pdo, $exam);
    lockExamAttempt($pdo, $exam, $team);
    $state = examMonitorState($pdo, $exam, $team);
    if ($examOpen && activeExamDeadline($pdo)) {
        $state = recordExamSignal($pdo, $exam, $team, $event, $state);
    } elseif (empty($state['terminated_at'])) {
        http_response_code(403);
    }
    $pdo->commit();
    echo json_encode(examMonitorSummary($state));
} catch (Throwable $error) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    error_log('CodeCom exam activity storage unavailable: ' . get_class($error));
    http_response_code(503);
    echo json_encode(['message' => 'Exam monitoring could not save this signal.']);
}
