<?php
session_start();
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function helpDeskRespond(int $status, array $response): void
{
    http_response_code($status);
    echo json_encode($response, JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    helpDeskRespond(405, ['message' => 'Submit the help form to send a report.']);
}
$teamId = (int) ($_SESSION['team_id'] ?? 0);
$email = $_SESSION['email'] ?? null;
$token = $_POST['csrf'] ?? null;
if ($teamId < 1 || !is_string($email) || $email === '' || !is_string($token)
    || !isset($_SESSION['help_desk_csrf']) || !hash_equals($_SESSION['help_desk_csrf'], $token)) {
    helpDeskRespond(403, ['message' => 'Your session could not be verified. Reload the page and try again.']);
}
$description = is_string($_POST['description'] ?? null) ? trim($_POST['description']) : '';
$source = $_POST['source'] ?? null;
$validDescription = preg_match('/\A.{10,2000}\z/su', $description) === 1
    && preg_match('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F\x{80}-\x{9F}]/u', $description) !== 1;
if (!in_array($source, ['dashboard', 'exam'], true)
    || !$validDescription) {
    helpDeskRespond(422, ['message' => 'Describe the issue in 10 to 2,000 characters.']);
}
$examId = $source === 'exam' ? (int) ($_SESSION['exam_id'] ?? 0) : 0;
session_write_close();

require_once __DIR__ . '/Admin/config.php';
try {
    $save = $pdo->prepare('INSERT INTO help_desk_queries
        (team_id, team_name, leader_name, leader_email, leader_phone, exam_id, description)
        SELECT t.id, t.team_name, t.ld_name, t.ld_em, COALESCE(t.ld_ph, \'\'), e.id, ?
        FROM teams t LEFT JOIN exams e ON e.id = ?
        WHERE t.id = ? AND t.ld_em = ?');
    $save->execute([$description, $examId, $teamId, $email]);
    if ($save->rowCount() !== 1) {
        helpDeskRespond(403, ['message' => 'The signed-in team could not be verified.']);
    }
    helpDeskRespond(201, ['id' => (int) $pdo->lastInsertId()]);
} catch (PDOException $error) {
    error_log('Help desk report save failed (SQLSTATE ' . $error->getCode() . ').');
    helpDeskRespond(503, ['message' => 'The help desk is temporarily unavailable. Your message is still in the form.']);
}
