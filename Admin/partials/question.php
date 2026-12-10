<?php
require dirname(__DIR__, 2) . '/app/Admin/require_admin.php';
require dirname(__DIR__) . '/config.php';

if ($_GET['id']) {
    $stmt = $pdo->prepare("SELECT * FROM questions WHERE id = :id");
    $stmt->execute(["id"=> $_GET["id"]]);
    $question = $stmt->fetch(PDO::FETCH_ASSOC);
    echo htmlspecialchars($question['title'] ?? '');
}
?>
