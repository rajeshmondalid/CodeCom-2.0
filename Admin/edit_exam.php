<?php
$volunteerExamEditor = isset($volunteer, $feature) && $feature === 'exams';
if (!$volunteerExamEditor) {
    require dirname(__DIR__) . '/app/Admin/require_admin.php';
}
require __DIR__ . '/../app/Admin/form_token.php';
require_once __DIR__ . '/config.php';
$back = $volunteerExamEditor ? 'feature.php?name=exams' : 'exams.php';

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$exam = null;

if ($id) {
    $stmt = $pdo->prepare("SELECT * FROM exams WHERE id = ?");
    $stmt->execute([$id]);
    $exam = $stmt->fetch();
}

if ($volunteerExamEditor && !$exam) {
    http_response_code(404);
    exit('Exam not found.');
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = is_string($_POST['title'] ?? null) ? trim($_POST['title']) : '';
    $date = $_POST['date'] ?? null;
    $available = isset($_POST['available']) ? 1 : 0;
    $total_marks = filter_input(INPUT_POST, 'total_marks', FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);
    $validDate = is_string($date) && preg_match('/^(\d{4})-(\d{2})-(\d{2})$/D', $date, $dateParts)
        && checkdate((int) $dateParts[2], (int) $dateParts[3], (int) $dateParts[1]);
    if ($title === '' || !$validDate || $total_marks === false || $total_marks === null) {
        http_response_code(422);
        exit('Enter a title, a valid date, and nonnegative total marks.');
    }

    if ($exam) {
        $stmt = $pdo->prepare("UPDATE exams SET title = ?, date = ?, available = ?, total_marks = ? WHERE id = ?");
        $stmt->execute([$title, $date, $available, $total_marks, $id]);
    } else {
        $stmt = $pdo->prepare("INSERT INTO exams (title, date, available, total_marks) VALUES (?, ?, ?, ?)");
        $stmt->execute([$title, $date, $available, $total_marks]);
    }

    header('Location: ' . $back, true, 303);
    exit;
}
$title = $exam ? 'Edit Exam' : 'Add Exam';
include __DIR__ . '/partials/common.php';
?>
<body>
    <?php if ($volunteerExamEditor): ?>
        <?php require dirname(__DIR__) . '/Volunteer/partials/navigation.php'; ?>
    <?php else: ?>
        <?php require __DIR__ . '/partials/sidebar.php'; ?>
    <?php endif; ?>
    <h1><?= $exam ? 'Edit Exam' : 'Add Exam' ?></h1>
    <form method="POST">
        <input type="hidden" name="admin_token" value="<?= $_SESSION['admin_form_token'] ?>">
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
    <a href="<?= htmlspecialchars($back) ?>">Back to Exams</a>
</body>
</html>
