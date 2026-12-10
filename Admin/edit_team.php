<?php
session_start();
// Security Check
if (!isset($_SESSION['admin_email'])) {
    header('Location: login.php');
    exit;
}
include 'config.php';

$id = $_GET['id'] ?? null;
if (!$id) {
    header("Location: teams.php");
    exit;
}

$message = "";
$msg_type = "";

// 1. Fetch Existing Data
$stmt = $pdo->prepare("SELECT * FROM teams WHERE id = ?");
$stmt->execute([$id]);
$team = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$team) {
    die("Team not found.");
}

// 2. Handle Update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        // Updated Query to include Departments
        $sql = "UPDATE teams SET 
                team_name = ?, psd = COALESCE(?, psd),
                ld_name = ?, ld_em = ?, ld_ph = ?, ld_dept = ?,
                m1_name = ?, m1_ph = ?, m1_dept = ?,
                m2_name = ?, m2_ph = ?, m2_dept = ?,
                m3_name = ?, m3_ph = ?, m3_dept = ?
                WHERE id = ?";
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            $_POST['team_name'], ($_POST['psd'] ?? '') !== '' ? $_POST['psd'] : null,
            $_POST['ld_name'], $_POST['ld_em'], $_POST['ld_ph'], $_POST['ld_dept'],
            $_POST['m1_name'], $_POST['m1_ph'], $_POST['m1_dept'],
            $_POST['m2_name'], $_POST['m2_ph'], $_POST['m2_dept'],
            $_POST['m3_name'], $_POST['m3_ph'], $_POST['m3_dept'],
            $id
        ]);

        $message = "Team updated successfully!";
        $msg_type = "success";
        
        // Refresh data to show updated values immediately
        $stmt = $pdo->prepare("SELECT * FROM teams WHERE id = ?");
        $stmt->execute([$id]);
        $team = $stmt->fetch(PDO::FETCH_ASSOC);

    } catch (PDOException $e) {
        $message = "Error: " . $e->getMessage();
        $msg_type = "error";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Team // Admin</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://unpkg.com/lucide@latest"></script>
    <style>
        :root {
            --bg: #0d1117;
            --card-bg: #161b22;
            --border: #30363d;
            --text: #c9d1d9;
            --text-muted: #8b949e;
            --primary: #238636;
            --accent: #58a6ff;
            --input-bg: #0d1117;
        }

        * { box-sizing: border-box; }

        body {
            background: var(--bg);
            color: var(--text);
            font-family: 'Inter', sans-serif;
            margin: 0;
            padding: 40px 20px;
        }

        .container { max-width: 900px; margin: 0 auto; }

        /* Header */
        .header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px; }
        .header h1 { margin: 0; font-size: 1.8rem; color: #fff; }
        .back-link { color: var(--accent); text-decoration: none; display: flex; align-items: center; gap: 8px; font-weight: 600; }

        /* Alerts */
        .alert { padding: 15px; border-radius: 8px; margin-bottom: 20px; font-weight: 500; }
        .success { background: rgba(35, 134, 54, 0.2); color: #3fb950; border: 1px solid rgba(35, 134, 54, 0.4); }
        .error { background: rgba(248, 81, 73, 0.2); color: #f85149; border: 1px solid rgba(248, 81, 73, 0.4); }

        /* Cards */
        .card {
            background: var(--card-bg);
            border: 1px solid var(--border);
            border-radius: 12px;
            padding: 24px;
            margin-bottom: 24px;
        }

        .section-title { 
            font-size: 1.1rem; 
            font-weight: 700; 
            color: #fff; 
            margin-bottom: 20px; 
            display: flex; 
            align-items: center; 
            gap: 10px; 
            border-bottom: 1px solid var(--border); 
            padding-bottom: 10px; 
        }

        /* Grid Layouts */
        .grid-3 { display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 15px; }
        .grid-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; }
        .full { grid-column: 1 / -1; }

        label { display: block; margin-bottom: 8px; font-size: 0.85rem; color: var(--text-muted); font-weight: 500; }
        
        input {
            width: 100%;
            background: var(--input-bg);
            border: 1px solid var(--border);
            color: #fff;
            padding: 10px;
            border-radius: 6px;
            font-family: 'Inter', sans-serif;
            font-size: 0.95rem;
        }
        input:focus { outline: 1px solid var(--accent); }

        .submit-btn {
            background: var(--primary);
            color: #fff;
            border: none;
            padding: 14px;
            border-radius: 8px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            width: 100%;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
        }
        .submit-btn:hover { background: #2ea043; }
        
        @media (max-width: 768px) { .grid-3, .grid-2 { grid-template-columns: 1fr; } }
    </style>
    <link rel="stylesheet" href="../assets/css/theme.css">
</head>
<body>
    <?php require __DIR__ . '/partials/sidebar.php'; ?>

<div class="container">
    <div class="header">
        <h1>Edit Team #<?= htmlspecialchars($team['id']) ?></h1>
        <a href="teams.php" class="back-link"><i data-lucide="arrow-left"></i> Back to Teams</a>
    </div>

    <?php if ($message): ?>
        <div class="alert <?= $msg_type ?>"><?= htmlspecialchars($message) ?></div>
    <?php endif; ?>

    <form method="POST">
        
        <div class="card">
            <div class="section-title"><i data-lucide="shield"></i> Credentials</div>
            <div class="grid-2">
                <div>
                    <label>Team Name</label>
                    <input type="text" name="team_name" value="<?= htmlspecialchars($team['team_name']) ?>" required>
                </div>
                <div>
                    <label>Password</label>
                    <input type="password" name="psd" autocomplete="new-password" placeholder="Leave blank to keep current password">
                </div>
            </div>
        </div>

        <div class="card">
            <div class="section-title"><i data-lucide="crown"></i> Team Leader</div>
            <div class="grid-3">
                <div>
                    <label>Full Name</label>
                    <input type="text" name="ld_name" value="<?= htmlspecialchars($team['ld_name']) ?>" required>
                </div>
                <div>
                    <label>Department</label>
                    <input type="text" name="ld_dept" value="<?= htmlspecialchars($team['ld_dept'] ?? '') ?>" placeholder="e.g. BCA">
                </div>
                <div>
                    <label>Phone</label>
                    <input type="tel" name="ld_ph" value="<?= htmlspecialchars($team['ld_ph']) ?>" required>
                </div>
                <div class="full">
                    <label>Email (Login ID)</label>
                    <input type="email" name="ld_em" value="<?= htmlspecialchars($team['ld_em']) ?>" required>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="section-title"><i data-lucide="users"></i> Members</div>
            
            <div style="margin-bottom: 20px; padding-bottom: 20px; border-bottom: 1px solid var(--border);">
                <div style="font-size:0.9rem; color:var(--accent); font-weight:600; margin-bottom:10px;">Member 1</div>
                <div class="grid-3">
                    <div><label>Name</label><input type="text" name="m1_name" value="<?= htmlspecialchars($team['m1_name'] ?? '') ?>"></div>
                    <div><label>Department</label><input type="text" name="m1_dept" value="<?= htmlspecialchars($team['m1_dept'] ?? '') ?>"></div>
                    <div><label>Phone</label><input type="tel" name="m1_ph" value="<?= htmlspecialchars($team['m1_ph'] ?? '') ?>"></div>
                </div>
            </div>

            <div style="margin-bottom: 20px; padding-bottom: 20px; border-bottom: 1px solid var(--border);">
                <div style="font-size:0.9rem; color:var(--accent); font-weight:600; margin-bottom:10px;">Member 2</div>
                <div class="grid-3">
                    <div><label>Name</label><input type="text" name="m2_name" value="<?= htmlspecialchars($team['m2_name'] ?? '') ?>"></div>
                    <div><label>Department</label><input type="text" name="m2_dept" value="<?= htmlspecialchars($team['m2_dept'] ?? '') ?>"></div>
                    <div><label>Phone</label><input type="tel" name="m2_ph" value="<?= htmlspecialchars($team['m2_ph'] ?? '') ?>"></div>
                </div>
            </div>

            <div>
                <div style="font-size:0.9rem; color:var(--accent); font-weight:600; margin-bottom:10px;">Member 3</div>
                <div class="grid-3">
                    <div><label>Name</label><input type="text" name="m3_name" value="<?= htmlspecialchars($team['m3_name'] ?? '') ?>"></div>
                    <div><label>Department</label><input type="text" name="m3_dept" value="<?= htmlspecialchars($team['m3_dept'] ?? '') ?>"></div>
                    <div><label>Phone</label><input type="tel" name="m3_ph" value="<?= htmlspecialchars($team['m3_ph'] ?? '') ?>"></div>
                </div>
            </div>
        </div>

        <button type="submit" class="submit-btn"><i data-lucide="save"></i> Save Changes</button>
    </form>
</div>

<script>
    lucide.createIcons();
</script>
</body>
</html>
