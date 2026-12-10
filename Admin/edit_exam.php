<?php
session_start();
if (!isset($_SESSION['admin_email'])) {
  header('Location: login.php');
}
include 'config.php';

$id = $_GET['id'] ?? null;
$exam = null;

if ($id) {
    $stmt = $pdo->prepare("SELECT * FROM exams WHERE id = ?");
    $stmt->execute([$id]);
    $exam = $stmt->fetch();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = $_POST['title'];
    $date = $_POST['date'];
    $available = isset($_POST['available']) ? 1 : 0;
    $total_marks = $_POST['total_marks'];

    if ($exam) {
        $stmt = $pdo->prepare("UPDATE exams SET title = ?, date = ?, available = ?, total_marks = ? WHERE id = ?");
        $stmt->execute([$title, $date, $available, $total_marks, $id]);
    } else {
        $stmt = $pdo->prepare("INSERT INTO exams (title, date, available, total_marks) VALUES (?, ?, ?, ?)");
        $stmt->execute([$title, $date, $available, $total_marks]);
    }

    header("Location: exams.php");
    exit;
}
$title = $exam ? 'Edit Exam' : 'Add Exam';
include __DIR__ . '/partials/common.php';
?>
<body>
    <?php require __DIR__ . '/partials/sidebar.php'; ?>
    <h1><?= $exam ? 'Edit Exam' : 'Add Exam' ?></h1>
    <form method="POST">
        <label for="title">Title:</label>
        <input type="text" id="title" name="title" value="<?= htmlspecialchars($exam['title'] ?? '') ?>" required>
        <br>
        <label for="date">Date:</label>
        <input type="date" id="date" name="date" value="<?= htmlspecialchars($exam['date'] ?? '') ?>" required>
        <br>
        <label for="available">Available:</label>
        <input type="checkbox" id="available" name="available" <?= $exam && $exam['available'] ? 'checked' : '' ?>>
        <br>
        <label for="total_marks">Total Marks:</label>
        <input type="number" id="total_marks" name="total_marks" value="<?= htmlspecialchars($exam['total_marks'] ?? '') ?>" required>
        <br>
        <input type="submit" value="<?= $exam ? 'Update' : 'Add' ?>">
    </form>
    <br>
    <a href="exams.php">Back to Exams</a>
</body>
</html>
