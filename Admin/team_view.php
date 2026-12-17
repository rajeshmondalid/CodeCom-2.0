
<?php
require dirname(__DIR__) . '/app/Admin/require_admin.php';
require __DIR__ . '/../app/Admin/form_token.php';
require 'config.php';

// Handle delete
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_team'])) {
    $team_id = intval($_POST['team_id']);
    $pdo->prepare('DELETE FROM teams WHERE id = ?')->execute([$team_id]);
}

// Handle edit
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_team'])) {
    $team_id = intval($_POST['team_id']);
    $team_name = $_POST['team_name'];
    $ld_name = $_POST['ld_name'];
    $ld_ph = $_POST['ld_ph'];
    $ld_em = $_POST['ld_em'];
    $m1_name = $_POST['m1_name'];
    $m1_ph = $_POST['m1_ph'];
    $m2_name = $_POST['m2_name'];
    $m2_ph = $_POST['m2_ph'];
    $m3_name = $_POST['m3_name'];
    $m3_ph = $_POST['m3_ph'];

    $stmt = $pdo->prepare("UPDATE teams SET team_name=?, ld_name=?, ld_ph=?, ld_em=?, m1_name=?, m1_ph=?, m2_name=?, m2_ph=?, m3_name=?, m3_ph=? WHERE id=?");
    $stmt->execute([$team_name, $ld_name, $ld_ph, $ld_em, $m1_name, $m1_ph, $m2_name, $m2_ph, $m3_name, $m3_ph, $team_id]);
}

// Fetch teams data
$sql = "SELECT * FROM teams";
$teamRows = $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);

// For editing
$edit_id = isset($_GET['edit']) ? intval($_GET['edit']) : 0;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <link rel="icon" type="image/webp" href="../images/codecom-logo.webp">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Teams</title>
    <style>
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 10px; border: 1px solid #ddd; text-align: left; }
        th { background-color: #f4f4f4; }
        .action-btn { padding: 6px 12px; border-radius: 4px; border: none; cursor: pointer; margin-right: 4px; }
        .edit-btn { background: #17a2b8; color: #fff; }
        .delete-btn { background: #dc3545; color: #fff; }
        .save-btn { background: #28a745; color: #fff; }
        .cancel-btn { background: #6c757d; color: #fff; }
    </style>
    <link rel="stylesheet" href="../assets/css/theme.css?v=<?= substr(hash_file('sha256', dirname(__DIR__, 1) . '/assets/css/theme.css'), 0, 12) ?>">
</head>
<body>
    <?php require __DIR__ . '/partials/sidebar.php'; ?>
    <h1>Teams</h1>
    <a href="add_team.php" class="site-button">Add New Team</a>
    <br><br>
    <div class="portal-table-wrap">
    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>Team Name</th>
                <th>Leader Name</th>
                <th>Leader Phone</th>
                <th>Leader Email</th>
                <th>Member 1 Name</th>
                <th>Member 1 Phone</th>
                <th>Member 2 Name</th>
                <th>Member 2 Phone</th>
                <th>Member 3 Name</th>
                <th>Member 3 Phone</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php if ($teamRows): ?>
                <?php foreach ($teamRows as $row): ?>
                    <?php if ($edit_id === intval($row['id'])): ?>
                        <!-- Edit Form Row -->
                        <tr>
                        <form method="POST" action="team_view.php">
                            <input type="hidden" name="admin_token" value="<?= $_SESSION['admin_form_token'] ?>">
                            <td><?php echo $row['id']; ?><input type="hidden" name="team_id" value="<?php echo $row['id']; ?>"></td>
                            <td><input type="text" name="team_name" value="<?php echo htmlspecialchars($row['team_name']); ?>"></td>
                            <td><input type="text" name="ld_name" value="<?php echo htmlspecialchars($row['ld_name']); ?>"></td>
                            <td><input type="text" name="ld_ph" value="<?php echo htmlspecialchars($row['ld_ph']); ?>"></td>
                            <td><input type="text" name="ld_em" value="<?php echo htmlspecialchars($row['ld_em']); ?>"></td>
                            <td><input type="text" name="m1_name" value="<?php echo htmlspecialchars($row['m1_name']); ?>"></td>
                            <td><input type="text" name="m1_ph" value="<?php echo htmlspecialchars($row['m1_ph']); ?>"></td>
                            <td><input type="text" name="m2_name" value="<?php echo htmlspecialchars($row['m2_name']); ?>"></td>
                            <td><input type="text" name="m2_ph" value="<?php echo htmlspecialchars($row['m2_ph']); ?>"></td>
                            <td><input type="text" name="m3_name" value="<?php echo htmlspecialchars($row['m3_name']); ?>"></td>
                            <td><input type="text" name="m3_ph" value="<?php echo htmlspecialchars($row['m3_ph']); ?>"></td>
                            <td>
                                <button type="submit" name="edit_team" class="action-btn save-btn">Save</button>
                                <a href="team_view.php" class="action-btn cancel-btn">Cancel</a>
                            </td>
                        </form>
                        </tr>
                    <?php else: ?>
                        <!-- Normal Row -->
                        <tr>
                            <td><?php echo $row['id']; ?></td>
                            <td><?php echo htmlspecialchars((string) $row['team_name']); ?></td>
                            <td><?php echo htmlspecialchars((string) $row['ld_name']); ?></td>
                            <td><?php echo htmlspecialchars((string) $row['ld_ph']); ?></td>
                            <td><?php echo htmlspecialchars((string) $row['ld_em']); ?></td>
                            <td><?php echo htmlspecialchars((string) $row['m1_name']); ?></td>
                            <td><?php echo htmlspecialchars((string) $row['m1_ph']); ?></td>
                            <td><?php echo htmlspecialchars((string) $row['m2_name']); ?></td>
                            <td><?php echo htmlspecialchars((string) $row['m2_ph']); ?></td>
                            <td><?php echo htmlspecialchars((string) $row['m3_name']); ?></td>
                            <td><?php echo htmlspecialchars((string) $row['m3_ph']); ?></td>
                            <td>
                                <a href="team_view.php?edit=<?php echo $row['id']; ?>" class="action-btn edit-btn">Edit</a>
                                <form method="POST" action="team_view.php" style="display:inline;" onsubmit="return confirm('Delete this team?');">
                                    <input type="hidden" name="admin_token" value="<?= $_SESSION['admin_form_token'] ?>">
                                    <input type="hidden" name="team_id" value="<?php echo $row['id']; ?>">
                                    <button type="submit" name="delete_team" class="action-btn delete-btn">Delete</button>
                                </form>
                            </td>
                        </tr>
                    <?php endif; ?>
                <?php endforeach; ?>
            <?php else: ?>
                <tr>
                    <td colspan="12">No teams found</td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
    </div>
</body>
</html>
