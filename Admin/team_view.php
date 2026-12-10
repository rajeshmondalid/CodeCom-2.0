
<?php
require dirname(__DIR__) . '/app/Admin/require_admin.php';
require 'config.php';

// Handle delete
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_team'])) {
    $team_id = intval($_POST['team_id']);
    $conn->query("DELETE FROM teams WHERE id = $team_id");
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

    $stmt = $conn->prepare("UPDATE teams SET team_name=?, ld_name=?, ld_ph=?, ld_em=?, m1_name=?, m1_ph=?, m2_name=?, m2_ph=?, m3_name=?, m3_ph=? WHERE id=?");
    $stmt->bind_param("ssssssssssi", $team_name, $ld_name, $ld_ph, $ld_em, $m1_name, $m1_ph, $m2_name, $m2_ph, $m3_name, $m3_ph, $team_id);
    $stmt->execute();
    $stmt->close();
}

// Fetch teams data
$sql = "SELECT * FROM teams";
$result = $conn->query($sql);

// For editing
$edit_id = isset($_GET['edit']) ? intval($_GET['edit']) : 0;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <link rel="icon" type="image/png" href="../images/logo.png">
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
    <link rel="stylesheet" href="../assets/css/theme.css">
</head>
<body>
    <?php require __DIR__ . '/partials/sidebar.php'; ?>
    <h1>Teams</h1>
    <a href="add_team.php" style="text-decoration: none; padding: 10px; background: #007BFF; color: white; border-radius: 5px;">Add New Team</a>
    <br><br>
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
            <?php if ($result->num_rows > 0): ?>
                <?php while ($row = $result->fetch_assoc()): ?>
                    <?php if ($edit_id === intval($row['id'])): ?>
                        <!-- Edit Form Row -->
                        <tr>
                        <form method="POST" action="team_view.php">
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
                            <td><?php echo $row['team_name']; ?></td>
                            <td><?php echo $row['ld_name']; ?></td>
                            <td><?php echo $row['ld_ph']; ?></td>
                            <td><?php echo $row['ld_em']; ?></td>
                            <td><?php echo $row['m1_name']; ?></td>
                            <td><?php echo $row['m1_ph']; ?></td>
                            <td><?php echo $row['m2_name']; ?></td>
                            <td><?php echo $row['m2_ph']; ?></td>
                            <td><?php echo $row['m3_name']; ?></td>
                            <td><?php echo $row['m3_ph']; ?></td>
                            <td>
                                <a href="team_view.php?edit=<?php echo $row['id']; ?>" class="action-btn edit-btn">Edit</a>
                                <form method="POST" action="team_view.php" style="display:inline;" onsubmit="return confirm('Delete this team?');">
                                    <input type="hidden" name="team_id" value="<?php echo $row['id']; ?>">
                                    <button type="submit" name="delete_team" class="action-btn delete-btn">Delete</button>
                                </form>
                            </td>
                        </tr>
                    <?php endif; ?>
                <?php endwhile; ?>
            <?php else: ?>
                <tr>
                    <td colspan="12">No teams found</td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
</body>
</html>

<?php $conn->close(); ?>
