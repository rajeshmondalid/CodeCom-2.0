<?php
require dirname(__DIR__) . '/app/Admin/require_admin.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit;
}
$token = $_POST['csrf'] ?? null;
if (!is_string($token) || !isset($_SESSION['attempt_reset_csrf'])
    || !hash_equals($_SESSION['attempt_reset_csrf'], $token)) {
    http_response_code(403);
    exit('Invalid attempt reset request.');
}
$idOptions = ['options' => ['min_range' => 1]];
$team = filter_var($_POST['team_id'] ?? null, FILTER_VALIDATE_INT, $idOptions);
$scoped = isset($_POST['exam_id']) || isset($_POST['attempt_id']);
$exam = $scoped ? filter_var($_POST['exam_id'] ?? null, FILTER_VALIDATE_INT, $idOptions) : null;
$attempt = $scoped ? filter_var($_POST['attempt_id'] ?? null, FILTER_VALIDATE_INT, $idOptions) : null;
if (!$team || ($scoped && (!$exam || !$attempt))) {
    http_response_code(400);
    exit('Invalid team or exam attempt.');
}
require_once __DIR__ . '/config.php';
require dirname(__DIR__) . '/app/Admin/attempts.php';
$destination = $scoped ? 'exam_activity.php?' . http_build_query(['team' => $team, 'exam' => $exam]) : 'submissions.php';
$lockName = 'codecom:judge:' . $team;
$acquired = false;
try {
    $lock = $pdo->prepare('SELECT GET_LOCK(?, 0)');
    $lock->execute([$lockName]);
    $acquired = (int) $lock->fetchColumn() === 1;
    if (!$acquired) {
        $message = 'A judge request is running for this team. Wait for it to finish and try again.';
    } else {
        $pdo->beginTransaction();
        $reset = resetTeamExamAttempts($pdo, $team, $exam, $attempt);
        $pdo->commit();
        $message = $reset ? 'Attempt reset. Previous browser activity and submissions were kept.'
            : 'No matching attempt was found. Refresh the page to check its current status.';
    }
} catch (PDOException $error) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    error_log('Exam attempt reset failed (SQLSTATE ' . $error->getCode() . ').');
    $message = 'Could not reset the exam attempt. Check the PHP error log.';
} finally {
    if ($acquired) {
        try {
            $pdo->prepare('SELECT RELEASE_LOCK(?)')->execute([$lockName]);
        } catch (PDOException $error) {
            error_log('Exam attempt reset lock release failed.');
        }
    }
}
$_SESSION['attempt_reset_message'] = $message;
header('Location: ' . $destination, true, 303);
