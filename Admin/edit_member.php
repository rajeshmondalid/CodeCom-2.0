<?php
session_start();
require __DIR__ . '/../app/Admin/form_token.php';
if (!isset($_SESSION['admin_email'])) {
  header('Location: login.php');
    exit;
}
include 'config.php';

$id = $_GET['id'] ?? null;
$member = null;

if ($id) {
    $stmt = $pdo->prepare("SELECT * FROM members WHERE id = ?");
    $stmt->execute([$id]);
    $member = $stmt->fetch();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = $_POST['name'];
    $leader = isset($_POST['leader']) ? 1 : 0;
    $phone = $_POST['phone'];
    $email = $_POST['email'];

    if ($member) {
        $stmt = $pdo->prepare("UPDATE members SET name = ?, leader = ?, phone = ?, email = ? WHERE id = ?");
        $stmt->execute([$name, $leader, $phone, $email, $id]);
    } else {
        $stmt = $pdo->prepare("INSERT INTO members (name, leader, phone, email) VALUES (?, ?, ?, ?)");
        $stmt->execute([$name, $leader, $phone, $email]);
    }

    header("Location: members.php");
    exit;
}
$title = $exam ? 'Edit Member' : 'Add Member';
include __DIR__ . '/partials/common.php';
?>
<body>
    <?php require __DIR__ . '/partials/sidebar.php'; ?>
    <h1><?= $member ? 'Edit Member' : 'Add Member' ?></h1>
    <form method="POST">
        <input type="hidden" name="admin_token" value="<?= $_SESSION['admin_form_token'] ?>">
        <label for="name">Name:</label>
        <input type="text" id="name" name="name" value="<?= htmlspecialchars($member['name'] ?? '') ?>" required>
        <br>
        <label for="leader">Leader:</label>
        <input type="checkbox" id="leader" name="leader" <?= $member && $member['leader'] ? 'checked' : '' ?>>
        <br>
        <label for="phone">Phone:</label>
        <input type="text" id="phone" name="phone" value="<?= htmlspecialchars($member['phone'] ?? '') ?>">
        <br>
        <label for="email">Email:</label>
        <input type="email" id="email" name="email" value="<?= htmlspecialchars($member['email'] ?? '') ?>">
        <br>
        <input type="submit" value="<?= $member ? 'Update' : 'Add' ?>">
    </form>
    <br>
    <a href="members.php">Back to Members</a>
</body>
</html>
