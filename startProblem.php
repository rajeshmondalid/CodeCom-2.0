<?php
session_start();
header('Content-Type: application/json');
header('Cache-Control: no-store');

require __DIR__ . '/app/Exam/access.php';
require __DIR__ . '/app/Exam/monitor.php';

function timingResponse(int $status, array $data): void
{
    http_response_code($status);
    echo json_encode($data);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST' ||
    !isset($_SESSION['team_id'], $_SESSION['exam_id']) ||
    !validExamCsrf($_SERVER['HTTP_X_EXAM_TOKEN'] ?? null)) {
    timingResponse(403, ['message' => 'Invalid exam session.']);
}

$input = json_decode(file_get_contents('php://input', false, null, 0, 1024), true);
$question = $input['question_id'] ?? null;
$statusOnly = ($input['status_only'] ?? false) === true;
if (!is_array($input) || !array_key_exists('question_id', $input)
    || ($question !== null && (!is_int($question) || $question < 1))) {
    timingResponse(400, ['message' => 'Invalid question.']);
}

require 'Admin/config.php';
try {
    $exam = (int) $_SESSION['exam_id'];
    $team = (int) $_SESSION['team_id'];
    $pdo->beginTransaction();
    lockExamAttempt($pdo, $exam, $team);
    if (!activeExamDeadline($pdo)) {
        if (boundExamAttemptWasReset($pdo)) {
            $pdo->rollBack();
            timingResponse(409, ['reset' => true, 'message' => 'This attempt was reset. Rejoin to start a new timer.']);
        }
        $state = examMonitorState($pdo, $exam, $team);
        $pdo->rollBack();
        timingResponse(403, examMonitorSummary($state) + ['message' => 'This exam attempt is closed.']);
    }
    $state = examMonitorState($pdo, $exam, $team);
    if ($statusOnly) {
        $pdo->commit();
        timingResponse(200, examMonitorSummary($state));
    }
    if ($question !== null) {
        $valid = $pdo->prepare('SELECT 1 FROM questions WHERE id = ? AND exam_id = ?');
        $valid->execute([$question, $exam]);
        if (!$valid->fetchColumn()) {
            $pdo->rollBack();
            timingResponse(404, ['message' => 'Question unavailable.']);
        }
    }
    updateExamWorkspace($pdo, $exam, $team, empty($state['tab_hidden']) ? $question : null, $state);
    $pdo->commit();
    timingResponse(200, examMonitorSummary($state));
} catch (Throwable $error) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    error_log('Problem timer start failed: ' . get_class($error));
    timingResponse(503, ['message' => 'Could not start the problem timer.']);
}
