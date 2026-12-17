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
require __DIR__ . '/app/Site/rate_limit.php';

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
require_once __DIR__ . '/Admin/config.php';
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
    $time = $pdo->prepare('SELECT active_seconds FROM exam_problem_active_time
        WHERE exam_id = ? AND team_id = ? AND question_id = ? AND solved_at IS NULL');
    $time->execute([$exam, $team, $question]);
    $secondsAtSubmission = $time->fetchColumn();
    $pdo->commit();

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
    $wait = reserveRequest($pdo, 'judge-team:' . (int) $team, 5, 60);
    if ($wait) {
        header('Retry-After: ' . $wait);
        respond(429, ['message' => "Your team has used its five executions for this minute. Try again in $wait seconds."]);
    }
    set_time_limit(105);
    $verdict = judgeSubmission($language, $code, $cases);
    $passed = $verdict === 'accepted';
    $pdo->beginTransaction();
    $examOpen = lockExamScoringWindow($pdo, $exam);
    lockExamAttempt($pdo, $exam, $team);
    if (!$examOpen || !activeExamDeadline($pdo)) {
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
    if ($passed && empty($previous['pass'])) {
        $finish = $pdo->prepare('INSERT INTO exam_problem_active_time
            (exam_id, team_id, question_id, active_seconds, solved_at) VALUES (?, ?, ?, ?, NOW())
            ON DUPLICATE KEY UPDATE active_seconds = IF(solved_at IS NULL, ?, active_seconds),
                solved_at = COALESCE(solved_at, NOW())');
        $finish->execute([$exam, $team, $question, (int) $secondsAtSubmission, (int) $secondsAtSubmission]);
    }
    $pdo->commit();

    $response = ['passed' => $passed, 'solved' => $passed || !empty($previous['pass']), 'verdict' => $verdict];
    // Save the hidden verdict first. A preview failure must not undo the result.
    if ($action === 'run' && !$response['solved']) {
        try {
            $result = judgeCode($language, $code, $stdin);
            $stage = $result['stage'];
            $response['output'] = $stage['stdout'];
            $response['error'] = $stage['stderr'] ?: ($stage['message'] ?? ($result['ok'] ? '' : 'Preview execution failed.'));
            $sampleInput = (string) ($problem['ex_in'] ?? '');
            $sampleOutput = $problem['ex_out'] ?? null;
            if ($result['ok'] && is_string($sampleOutput) && ($sampleInput !== '' || $sampleOutput !== '')
                && str_replace(["\r\n", "\r"], "\n", $stdin) === str_replace(["\r\n", "\r"], "\n", $sampleInput)) {
                $response['sample'] = comparePublicSample($stage['stdout'], $sampleOutput);
            }
        } catch (Throwable $error) {
            $response['error'] = 'The preview could not run. Your hidden-test result was saved.';
        }
    }
    respond(200, $response);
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
