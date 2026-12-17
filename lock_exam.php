<?php
require 'Admin/config.php';
session_start();
require_once __DIR__ . '/app/Exam/access.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !validExamCsrf($_SERVER['HTTP_X_EXAM_TOKEN'] ?? null)) {
    http_response_code(403);
    exit('Invalid exam request.');
}

if (!isset($_SESSION['email']) || !isset($_SESSION['exam_id'])) {
    exit("Unauthorized");
}

$exam_id = $_SESSION['exam_id'];
$team_id = $_SESSION['team_id'];

// Mark exam as locked in database
$stmt = $pdo->prepare("UPDATE submissions SET locked = 1 WHERE team_id = :team_id AND exam_id = :exam_id");
$stmt->execute([
    "team_id" => $team_id,
    "exam_id" => $exam_id
]);

// Store lock in session
$_SESSION['exam_locked'] = true;

echo "locked";
