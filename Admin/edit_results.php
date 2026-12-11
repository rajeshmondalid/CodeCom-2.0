<?php
session_start();
require __DIR__ . '/../app/Admin/form_token.php';
if (!isset($_SESSION['admin_email'])) {
  header('Location: login.php');
    exit;
}
include 'config.php';

$id = $_GET['id'] ?? null;
$result = null;

if ($id) {
    $stmt = $pdo->prepare("SELECT * FROM results WHERE id = ?");
    $stmt->execute([$id]);
    $result = $stmt->fetch();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $team_id = $_POST['team_id'];
    $exam_id = $_POST['exam_id'];
    $result_value = $_POST['result'];

    if ($result) {
        $stmt = $pdo->prepare("UPDATE results SET team_id = ?, exam_id = ?, result = ? WHERE id = ?");
        $stmt->execute([$team_id, $exam_id, $result_value, $id]);
    } else {
        $stmt = $pdo->prepare("INSERT INTO results (team_id, exam_id, result) VALUES (?, ?, ?)");
        $stmt->execute([$team_id, $exam_id, $result_value]);
    }

    header("Location: results.php");
    exit;
}
$title = $result ? 'Edit Result' : 'Add Result';
include __DIR__ . '/partials/common.php';
?>
<body>
    <?php require __DIR__ . '/partials/sidebar.php'; ?>
    <h1><?= $result ? 'Edit Result' : 'Add Result' ?></h1>
    <form method="POST">
        <input type="hidden" name="admin_token" value="<?= $_SESSION['admin_form_token'] ?>">
        <label for="team_id">Team ID:</label>
        <input type="number" id="team_id" name="team_id" value="<?= htmlspecialchars($result['team_id'] ?? '') ?>" required>
        <br>
        <label for="exam_id">Exam ID:</label>
        <input type="number" id="exam_id" name="exam_id" value="<?= htmlspecialchars($result['exam_id'] ?? '') ?>" required>
        <br>
        <label for="result">Result:</label>
        <input type="number" id="result" step="0.01" name="result" value="<?= htmlspecialchars($result['result'] ?? '') ?>" required>
        <br>
        <input type="submit" value="<?= $result ? 'Update' : 'Add' ?>">
    </form>
</body>
</html>
