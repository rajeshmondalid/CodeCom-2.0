<?php
// update_score.php
require 'config.php';
session_start();
require __DIR__ . '/../app/Admin/form_token.php';

if (!isset($_SESSION['admin_email'])) {
    http_response_code(403);
    echo "Unauthorized";
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $team_id = intval($_POST['team_id']);
    $score = intval($_POST['manual_score']);

    // Validate score range
    if ($score < 0 || $score > 100) {
        echo "Score must be between 0 and 100";
        exit;
    }

    try {
        $stmt = $pdo->prepare("UPDATE teams SET manual_score = ? WHERE id = ?");
        if ($stmt->execute([$score, $team_id])) {
            echo "success";
        } else {
            echo "Failed to update database";
        }
    } catch (PDOException $e) {
        echo 'The database operation could not be completed.';
    }
}
?>
