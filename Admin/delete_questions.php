<?php
session_start();
if (!isset($_SESSION['admin_email'])) {
  header('Location: login.php');
}
include 'config.php';

// Handle deletion of an exam
if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['id'])) {
    // Sanitize input
    $exam_id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

    if ($exam_id) {
        // Delete the exam from the database
        $stmt = $pdo->prepare("DELETE FROM questions WHERE id = ?");
        if ($stmt->execute([$exam_id])) {
            header("Location: index.php"); // Redirect to the exams list page
            exit;
        } else {
            $error_message = "Failed to delete the question. Please try again.";
        }
    } else {
        $error_message = "Invalid question ID.";
    }
}

$title = "Delete Exam";
include __DIR__ . '/partials/common.php';
?>
<body>
    <?php require __DIR__ . '/partials/sidebar.php'; ?>
    <h1>Delete Exam</h1>
    <?php if (isset($error_message)): ?>
        <p style="color: red;"><?php echo htmlspecialchars($error_message); ?></p>
    <?php endif; ?>
    
    <form method="GET">
        <label for="question">Question ID:</label>
        <input type="number" name="question" required>
        <br>
        <input type="submit" class="workspace-danger" value="Delete">
    </form>
    <br>
    <a href="exams.php">Back to Exams</a>
</body>
</html>
