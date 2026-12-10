<?php
session_start();
header('Content-Type: application/json');
header('Cache-Control: no-store');

function respond(int $status, array $data): void
{
    http_response_code($status);
    echo json_encode($data, JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

require __DIR__ . '/app/Exam/access.php';
require __DIR__ . '/app/Exam/monitor.php';
require __DIR__ . '/app/Exam/judge.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    respond(405, ['message' => 'Use POST.']);
}
if (!isset($_SESSION['team_id'], $_SESSION['exam_id']) ||
    !validExamCsrf($_SERVER['HTTP_X_EXAM_TOKEN'] ?? null)) {
    respond(403, ['message' => 'Invalid exam session.']);
}
$raw = file_get_contents('php://input', false, null, 0, 524289);
$input = json_decode($raw, true);
$language = $input['language'] ?? null;
$code = $input['code'] ?? null;
$stdin = $input['stdin'] ?? '';
$action = $input['action'] ?? null;
$question = $input['question_id'] ?? null;
if (strlen($raw) > 524288 || !is_string($language) || !isset(examLanguages()[$language]) ||
    !is_string($code) || trim($code) === '' || strlen($code) > 60000 ||
    !is_string($stdin) || strlen($stdin) > 8192 ||
    !is_int($question) || $question < 1 || !in_array($action, ['run', 'submit'], true)) {
    respond(400, ['message' => 'Invalid source, language, question, or input.']);
}
require 'Admin/config.php';
try {
    if (!activeExamDeadline($pdo)) {
        respond(403, ['message' => 'This exam attempt is closed.']);
    }
    $team = $_SESSION['team_id'];
    $exam = $_SESSION['exam_id'];
    $stmt = $pdo->prepare('SELECT * FROM questions WHERE id = ? AND exam_id = ?');
    $stmt->execute([$question, $exam]);
    $problem = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$problem) {
        respond(404, ['message' => 'Question unavailable.']);
    }
    if (!examJudgeConfigured()) {
        error_log('CodeCom judge setup incomplete: check PHP cURL and the server-side judge configuration.');
        respond(503, ['message' => 'Code execution is not configured. Contact the exam administrator. Your draft is still in the editor.']);
    }

    // Serialize judge requests across browser sessions for this team.
    $lock = $pdo->prepare('SELECT GET_LOCK(?, 0)');
    $lock->execute(['codecom:judge:' . $team]);
    if ((int) $lock->fetchColumn() !== 1) {
        respond(429, ['message' => 'A judge request is already running.']);
    }
    session_write_close();

    $pdo->beginTransaction();
    lockExamAttempt($pdo, $exam, $team);
    if (!activeExamDeadline($pdo)) {
        $pdo->rollBack();
        respond(403, ['message' => 'This exam attempt is closed.']);
    }
    $state = examMonitorState($pdo, $exam, $team);
    if ((int) ($state['active_question_id'] ?? 0) === $question) {
        updateExamWorkspace($pdo, $exam, $team, null, $state);
    }
    $secondsAtSubmission = false;
    if ($action === 'submit') {
        $time = $pdo->prepare('SELECT active_seconds FROM exam_problem_active_time
            WHERE exam_id = ? AND team_id = ? AND question_id = ? AND solved_at IS NULL');
        $time->execute([$exam, $team, $question]);
        $secondsAtSubmission = $time->fetchColumn();
    }
    $pdo->commit();

    if ($action === 'run') {
        $result = judgeCode($language, $code, $stdin);
        respond(200, ['output' => $result['stage']['stdout'], 'error' =>
            $result['stage']['stderr'] ?: ($result['stage']['message'] ?? '')]);
    }

    $cases = [];
    for ($i = 1; $i <= 4; $i++) {
        $expected = $problem['tc_out' . $i] ?? null;
        $testInput = $problem['tc' . $i] ?? null;
        if ($expected !== null && ($expected !== '' || ($testInput !== null && $testInput !== ''))) {
            $cases[] = [(string) $testInput, $expected];
        }
    }
    if (!$cases) {
        respond(503, ['message' => 'No hidden tests are configured for this question.']);
    }
    set_time_limit(75);
    $passed = judgeSubmission($language, $code, $cases);
    $pdo->beginTransaction();
    lockExamAttempt($pdo, $exam, $team);
    if (!activeExamDeadline($pdo)) {
        $pdo->rollBack();
        respond(403, ['message' => 'The exam closed before grading finished.']);
    }
    $existing = $pdo->prepare('SELECT id, pass FROM submissions WHERE exam_id = ? AND team_id = ? AND question_id = ? ORDER BY pass DESC, id LIMIT 1');
    $existing->execute([$exam, $team, $question]);
    $previous = $existing->fetch(PDO::FETCH_ASSOC);
    if (!$previous) {
        $save = $pdo->prepare('INSERT INTO submissions (exam_id, team_id, question_id, code, language, pass) VALUES (?, ?, ?, ?, ?, ?)');
        $save->execute([$exam, $team, $question, $code, $language, (int) $passed]);
    } elseif (!$previous['pass']) {
        $save = $pdo->prepare('UPDATE submissions SET code = ?, language = ?, pass = ? WHERE id = ?');
        $save->execute([$code, $language, (int) $passed, $previous['id']]);
    }
    if ($passed && empty($previous['pass']) && $secondsAtSubmission !== false) {
        $finish = $pdo->prepare('UPDATE exam_problem_active_time
            SET solved_at = NOW(), active_seconds = ?
            WHERE exam_id = ? AND team_id = ? AND question_id = ? AND solved_at IS NULL');
        $finish->execute([(int) $secondsAtSubmission, $exam, $team, $question]);
    }
    $pdo->commit();
    respond(200, ['passed' => $passed, 'solved' => $passed || !empty($previous['pass'])]);
} catch (ExamJudgeBusy $error) {
    respond(503, ['message' => 'The code judge is busy or has reached its usage limit. Please retry shortly. Your draft is still in the editor.']);
} catch (ExamJudgeOffline $error) {
    respond(503, ['message' => 'The code judge did not respond. Please retry shortly. Your draft is still in the editor.']);
} catch (Throwable $error) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('Exam judge request failed: ' . get_class($error));
    respond(503, ['message' => 'The code judge could not process this request. Your draft is still in the editor. Please retry.']);
}
