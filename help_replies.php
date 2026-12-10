<?php
session_start();
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function helpRepliesRespond(int $status, array $response): void
{
    http_response_code($status);
    echo json_encode($response, JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    header('Allow: GET');
    helpRepliesRespond(405, ['message' => 'Use GET to check for team replies.']);
}

$teamId = (int) ($_SESSION['team_id'] ?? 0);
$email = $_SESSION['email'] ?? null;
if ($teamId < 1 || !is_string($email) || $email === '') {
    helpRepliesRespond(403, ['message' => 'Team sign-in required.']);
}
session_write_close();

require_once __DIR__ . '/Admin/config.php';
try {
    $find = $pdo->prepare('SELECT id, description, admin_reply, status, admin_replied_at
        FROM help_desk_queries
        WHERE team_id = ? AND leader_email = ? AND admin_reply IS NOT NULL AND admin_reply <> \'\'
        ORDER BY admin_replied_at DESC, id DESC LIMIT 100');
    $find->execute([$teamId, $email]);
    $rows = $find->fetchAll(PDO::FETCH_ASSOC);
    $replies = [];
    foreach ($rows as $reply) {
        $replies[] = [
            'id' => (int) $reply['id'],
            'description' => $reply['description'],
            'message' => $reply['admin_reply'],
            'status' => $reply['status'],
            'replied_at' => $reply['admin_replied_at'],
        ];
    }
    helpRepliesRespond(200, ['replies' => $replies]);
} catch (PDOException $error) {
    error_log('Help reply feed failed (SQLSTATE ' . $error->getCode() . ').');
    helpRepliesRespond(503, ['message' => 'Help desk replies are temporarily unavailable.']);
}
