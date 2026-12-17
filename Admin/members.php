<?php
session_start();
if (!isset($_SESSION['admin_email'])) {
  header('Location: login.php');
    exit;
}
include 'config.php';

$stmt = $pdo->query("SELECT * FROM members");
$members = $stmt->fetchAll();

$title = "Members";
include __DIR__ . '/partials/common.php';
?>
<body>
    <?php require __DIR__ . '/partials/sidebar.php'; ?>
    <h1>Members</h1>
    <div class="portal-table-wrap" tabindex="0" role="region" aria-label="Members table">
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
            <td><?= htmlspecialchars($member['name']) ?></td>
            <td><?= $member['leader'] ? 'Yes' : 'No' ?></td>
            <td><?= htmlspecialchars((string) $member['phone']) ?></td>
            <td><?= htmlspecialchars((string) $member['email']) ?></td>
            <td>
                <a href="edit_member.php?id=<?= $member['id'] ?>">Edit</a>
                <a href="delete.php?type=member&id=<?= $member['id'] ?>">Delete</a>
            </td>
        </tr>
        <?php endforeach; ?>
    </table>
    </div>
    <a href="edit_member.php">Add New Member</a>
</body>
</html>
