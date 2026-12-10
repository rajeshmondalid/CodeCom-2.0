<?php
session_start();
if (!isset($_SESSION['admin_email'])) {
  header('Location: login.php');
}
include 'config.php';

$stmt = $pdo->query("SELECT * FROM members");
$members = $stmt->fetchAll();

$title = "Members";
include __DIR__ . '/partials/common.php';
?>
<!DOCTYPE html>
<html>
<head>
    <title>Members</title>
    <link rel="stylesheet" href="../assets/css/theme.css">
</head>
<body>
    <?php require __DIR__ . '/partials/sidebar.php'; ?>
    <h1>Members</h1>
    <table border="1">
        <tr>
            <th>ID</th>
            <th>Name</th>
            <th>Leader</th>
            <th>Phone</th>
            <th>Email</th>
            <th>Actions</th>
        </tr>
        <?php foreach ($members as $member): ?>
        <tr>
            <td><?= $member['id'] ?></td>
            <td><?= $member['name'] ?></td>
            <td><?= $member['leader'] ? 'Yes' : 'No' ?></td>
            <td><?= $member['phone'] ?></td>
            <td><?= $member['email'] ?></td>
            <td>
                <a href="edit_member.php?id=<?= $member['id'] ?>">Edit</a>
                <a href="delete.php?type=member&id=<?= $member['id'] ?>">Delete</a>
            </td>
        </tr>
        <?php endforeach; ?>
    </table>
    <a href="edit_member.php">Add New Member</a>
</body>
</html>
