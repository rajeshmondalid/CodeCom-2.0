<?php
session_start();
require __DIR__ . '/../app/Admin/form_token.php';
if (!isset($_SESSION['admin_email'])) {
  header('Location: login.php');
    exit;
}
include 'config.php';

// Handle deletion of an exam
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['exam_id'])) {
    // Sanitize input
    $exam_id = filter_input(INPUT_POST, 'exam_id', FILTER_VALIDATE_INT);

    if ($exam_id) {
        // Delete the exam from the database
        $stmt = $pdo->prepare("DELETE FROM exams WHERE id = ?");
        if ($stmt->execute([$exam_id])) {
            header("Location: index.php"); // Redirect to the exams list page
            exit;
        } else {
            $error_message = "Failed to delete the exam. Please try again.";
        }
    } else {
        $error_message = "Invalid exam ID.";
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
    
    <form method="POST">
        <input type="hidden" name="admin_token" value="<?= $_SESSION['admin_form_token'] ?>">
        <label for="exam_id">Exam ID:</label>
        <input type="number" name="exam_id" required>
        <br>
        <input type="submit" class="workspace-danger" value="Delete">
    </form>
    <br>
    <a href="exams.php">Back to Exams</a>
</body>
</html>
