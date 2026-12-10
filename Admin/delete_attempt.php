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
$team = filter_var($_POST['team_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if (!$team) {
    http_response_code(400);
    exit('Invalid team.');
}
require __DIR__ . '/config.php';
try {
    $pdo->beginTransaction();
    $pdo->prepare('DELETE FROM exam_attempts WHERE team_id = ?')->execute([$team]);
    $pdo->prepare('DELETE FROM exam_monitor WHERE team_id = ?')->execute([$team]);
    $pdo->prepare('DELETE FROM exam_problem_active_time WHERE team_id = ? AND solved_at IS NULL')->execute([$team]);
    $pdo->commit();
    header('Location: submissions.php?msg=Attempt+Reset+Successfully', true, 303);
} catch (PDOException $error) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    error_log('Exam attempt reset failed (SQLSTATE ' . $error->getCode() . ').');
    http_response_code(503);
    exit('Could not reset the exam attempts.');
}
