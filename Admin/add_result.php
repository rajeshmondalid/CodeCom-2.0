<?php
session_start();
require __DIR__ . '/../app/Admin/form_token.php';
if (!isset($_SESSION['admin_email'])) {
  header('Location: login.php');
    exit;
}
include 'config.php';

// Handle form submission for adding a new result
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $team_id = $_POST['team_id'];
    $exam_id = $_POST['exam_id'];
    $result_value = $_POST['result'];

    try {
        // Insert new result into the database
        $stmt = $pdo->prepare("INSERT INTO results (team_id, exam_id, result) VALUES (?, ?, ?)");
        $stmt->execute([$team_id, $exam_id, $result_value]);

        // Redirect to the results page after submission
        header(header: "Location: results.php");
        exit;
    } catch (PDOException $e) {
        echo 'The database operation could not be completed.';
    }
}
$title = "Add Result";
include __DIR__ . '/partials/common.php';
?>
<body>
    <?php require __DIR__ . '/partials/sidebar.php'; ?>
    <h1>Add Result</h1>
    <form method="POST">
        <input type="hidden" name="admin_token" value="<?= $_SESSION['admin_form_token'] ?>">
        <label for="team_id">Team ID:</label>
        <input type="number" id="team_id" name="team_id" required>
        <br>
        <label for="exam_id">Exam ID:</label>
        <input type="number" id="exam_id" name="exam_id" required>
        <br>
        <label for="result">Result:</label>
        <input type="number" id="result" step="0.01" name="result" required>
        <br>
        <input type="submit" value="Add">
    </form>
    <br>
    <a href="results.php">Back to Results</a>
</body>
</html>
