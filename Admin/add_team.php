<?php
session_start();
require __DIR__ . '/../app/Admin/form_token.php';
if (!isset($_SESSION['admin_email'])) {
    header('Location: login.php');
    exit;
}
include 'config.php';

$message = "";
$msg_type = ""; // 'success' or 'error'

function validateNewTeamRoster(array $leaderAndTeammates, array $extraFields): void
{
    foreach ($leaderAndTeammates as $value) {
        if (!is_string($value) || trim($value) === '') {
            throw new RuntimeException('Enter all details for the leader and both teammates.');
        }
    }
    foreach ($extraFields as $value) {
        if ($value !== null && (!is_string($value) || trim($value) !== '')) {
            throw new RuntimeException('Each team must have one leader and two teammates.');
        }
    }
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    
    // --- 1. CSV UPLOAD HANDLER ---
    if (isset($_FILES['csv_file']) && $_FILES['csv_file']['error'] === UPLOAD_ERR_OK) {
        $csvFile = $_FILES['csv_file']['tmp_name'];
        if (($handle = fopen($csvFile, 'r')) !== false) {
            fgetcsv($handle); // Skip header row
            $count = 0;
            
            try {
                $pdo->beginTransaction();
                
                // Updated Query to include Departments & Manual Score
                $sql = "INSERT INTO teams (
                    team_name, psd, manual_score,
                    ld_name, ld_ph, ld_em, ld_dept,
                    m1_name, m1_ph, m1_dept,
                    m2_name, m2_ph, m2_dept,
                    m3_name, m3_ph, m3_dept
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
                
                $stmt = $pdo->prepare($sql);
                
                while (($row = fgetcsv($handle)) !== false) {
                    $row = array_pad($row, 13, null);
                    validateNewTeamRoster(array_slice($row, 3, 10), array_slice($row, 13));
                    if (!is_string($row[1] ?? null) || $row[1] === '' || strlen($row[1]) > 72 || str_contains($row[1], "\0")) {
                        throw new RuntimeException('Invalid password in CSV.');
                    }
                    $row[1] = password_hash($row[1], PASSWORD_DEFAULT);
                    $row = array_pad($row, 16, null);
                    $stmt->execute(array_slice($row, 0, 16));
                    $count++;
                }
                
                $pdo->commit();
                fclose($handle);
                $message = "Successfully imported $count teams from CSV.";
                $msg_type = "success";
                
            } catch (Exception $e) {
                $pdo->rollBack();
                $message = 'Import failed. Check the CSV fields and passwords. Each team needs one leader and two teammates.';
                $msg_type = "error";
            }
        } else {
            $message = "Could not open CSV file.";
            $msg_type = "error";
        }
    } 
    
    // --- 2. SINGLE TEAM HANDLER ---
    elseif (isset($_POST['team_name'])) {
        try {
            $roster = [];
            foreach (['ld_name', 'ld_ph', 'ld_em', 'ld_dept', 'm1_name', 'm1_ph', 'm1_dept', 'm2_name', 'm2_ph', 'm2_dept'] as $field) {
                $roster[] = $_POST[$field] ?? null;
            }
            validateNewTeamRoster($roster, [$_POST['m3_name'] ?? null, $_POST['m3_ph'] ?? null, $_POST['m3_dept'] ?? null]);
            if (!is_string($_POST['psd'] ?? null) || $_POST['psd'] === '' || strlen($_POST['psd']) > 72 || str_contains($_POST['psd'], "\0")) {
                throw new RuntimeException('Invalid team password.');
            }
            $sql = "INSERT INTO teams (
                team_name, psd, manual_score,
                ld_name, ld_ph, ld_em, ld_dept,
                m1_name, m1_ph, m1_dept,
                m2_name, m2_ph, m2_dept,
                m3_name, m3_ph, m3_dept
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                $_POST['team_name'], 
                password_hash($_POST['psd'], PASSWORD_DEFAULT),
                0, // Default manual score is 0
                ...$roster,
                '', '', ''
            ]);
            
            $message = "Team '" . htmlspecialchars($_POST['team_name']) . "' added successfully.";
            $msg_type = "success";
        } catch (Exception $e) {
            $message = 'Team creation failed. Check the password and complete all details for one leader and two teammates.';
            $msg_type = "error";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <link rel="icon" type="image/webp" href="../images/codecom-logo.webp">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Team // Admin</title>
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
        .header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; }
        .header h1 { margin: 0; font-size: 1.8rem; color: var(--theme-text); }
        .back-link { color: var(--accent); text-decoration: none; display: flex; align-items: center; gap: 8px; font-weight: 600; }

        /* Alerts */
        .alert { padding: 15px; border-radius: 8px; margin-bottom: 20px; font-weight: 500; }
        .success { background: rgba(35, 134, 54, 0.2); color: #22632c; border: 1px solid rgba(35, 134, 54, 0.4); }
        .error { background: rgba(248, 81, 73, 0.2); color: var(--theme-error); border: 1px solid rgba(248, 81, 73, 0.4); }

        /* Tabs */
        .tabs { display: flex; gap: 10px; margin-bottom: 20px; border-bottom: 1px solid var(--border); }
        .tab-btn {
            background: transparent;
            border: none;
            color: var(--text-muted);
            padding: 10px 20px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            border-bottom: 2px solid transparent;
            transition: 0.2s;
        }
        .tab-btn:hover { color: var(--theme-text); }
        .tab-btn.active { color: var(--accent); border-bottom-color: var(--accent); }

        /* Forms */
        .form-section { display: none; }
        .form-section.active { display: block; }

        .card {
            background: var(--card-bg);
            border: 1px solid var(--border);
            border-radius: 12px;
            padding: 24px;
            margin-bottom: 20px;
        }

        .card-title { font-size: 1.1rem; font-weight: 700; color: var(--theme-text); margin-bottom: 15px; display: flex; align-items: center; gap: 10px; }
        
        /* Grid Layout for Inputs */
        .grid-3 { display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 15px; }
        .grid-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 15px; }
        .full { grid-column: 1 / -1; }

        label { display: block; margin-bottom: 6px; font-size: 0.85rem; color: var(--text-muted); }
        input, select {
            width: 100%;
            background: var(--input-bg);
            border: 1px solid var(--border);
            color: var(--theme-text);
            padding: 10px;
            border-radius: 6px;
            font-size: 0.95rem;
        }
        input:focus, select:focus { outline: 1px solid var(--accent); }

        /* CSV Upload */
        .upload-area {
            border: 2px dashed var(--border);
            border-radius: 12px;
            padding: 40px;
            text-align: center;
            cursor: pointer;
            transition: 0.2s;
        }
        .upload-area:hover { border-color: var(--accent); background: rgb(70 135 62 / 0.05); }
        .file-input { display: none; }

        .submit-btn {
            background: var(--primary);
            color: #fff;
            border: none;
            padding: 12px 24px;
            border-radius: 6px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            width: 100%;
            margin-top: 10px;
        }
        .submit-btn:hover { background: var(--theme-button-hover); }

        @media (max-width: 768px) { .grid-3, .grid-2 { grid-template-columns: 1fr; } }
    </style>
    <link rel="stylesheet" href="../assets/css/theme.css?v=<?= substr(hash_file('sha256', dirname(__DIR__, 1) . '/assets/css/theme.css'), 0, 12) ?>">
</head>
<body>
    <?php require __DIR__ . '/partials/sidebar.php'; ?>

<div class="container">
    <div class="header">
        <h1>Register New Team</h1>
        <a href="teams.php" class="back-link"><i data-lucide="arrow-left"></i> Back to Teams</a>
    </div>

    <?php if ($message): ?>
        <div class="alert <?= $msg_type ?>"><?= htmlspecialchars($message) ?></div>
    <?php endif; ?>

    <div class="tabs">
        <button class="tab-btn active" onclick="switchTab('single')">Single Entry</button>
        <button class="tab-btn" onclick="switchTab('bulk')">Bulk Upload (CSV)</button>
    </div>

    <div id="single" class="form-section active">
        <form method="POST">
            <input type="hidden" name="admin_token" value="<?= $_SESSION['admin_form_token'] ?>">
            
            <div class="card">
                <div class="card-title"><i data-lucide="users"></i> Team Credentials</div>
                <div class="grid-2">
                    <div>
                        <label>Team Name</label>
                        <input type="text" name="team_name" required placeholder="e.g. Code Warriors">
                    </div>
                    <div>
                        <label>Password</label>
                        <input type="password" name="psd" autocomplete="new-password" required placeholder="Set a login password">
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-title"><i data-lucide="crown"></i> Team Leader</div>
                <div class="grid-3">
                    <div>
                        <label>Full Name</label>
                        <input type="text" name="ld_name" required>
                    </div>
                    <!--<div>-->
                    <!--    <label>Department</label>-->
                    <!--    <select name="ld_dept">-->
                    <!--        <option value="BCA">BCA</option>-->
                    <!--        <option value="CSE">CSE</option>-->
                    <!--        <option value="CSBS">CSBS</option>-->
                    <!--        <option value="MCA">MCA</option>-->
                    <!--        <option value="IT">IT</option>-->
                    <!--    </select>-->
                    <!--</div>-->
                    <div><label>Department</label><input type="text" name="ld_dept" placeholder="e.g. BCA" required></div>

                    <div>
                        <label>Phone</label>
                        <input type="tel" name="ld_ph" required>
                    </div>
                    <div class="full">
                        <label>Email (Login ID)</label>
                        <input type="email" name="ld_em" required>
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-title"><i data-lucide="user-plus"></i> Additional Members</div>
                <p>Each team has one leader and two teammates.</p>
                
                <div style="margin-bottom: 20px; padding-bottom: 20px; border-bottom: 1px solid var(--border);">
                    <div style="font-size:0.9rem; color:var(--accent); font-weight:600; margin-bottom:10px;">Member 1</div>
                    <div class="grid-3">
                        <div><label>Name</label><input type="text" name="m1_name" required></div>
                        <div><label>Department</label><input type="text" name="m1_dept" placeholder="e.g. BCA" required></div>
                        <div><label>Phone</label><input type="tel" name="m1_ph" required></div>
                    </div>
                </div>

                <div style="margin-bottom: 20px; padding-bottom: 20px; border-bottom: 1px solid var(--border);">
                    <div style="font-size:0.9rem; color:var(--accent); font-weight:600; margin-bottom:10px;">Member 2</div>
                    <div class="grid-3">
                        <div><label>Name</label><input type="text" name="m2_name" required></div>
                        <div><label>Department</label><input type="text" name="m2_dept" placeholder="e.g. BCA" required></div>
                        <div><label>Phone</label><input type="tel" name="m2_ph" required></div>
                    </div>
                </div>
            </div>

            <button type="submit" class="submit-btn">Register Team</button>
        </form>
    </div>

    <div id="bulk" class="form-section">
        <div class="card">
            <div class="card-title"><i data-lucide="upload-cloud"></i> Upload CSV File</div>
            <p style="color:var(--text-muted); font-size:0.9rem; margin-bottom:20px; line-height:1.6;">
                <strong>Required CSV Column Order (13 Columns):</strong><br>
                <code>TeamName, Password, ManualScore, 
                LeaderName, LdPh, LdEmail, LdDept, 
                M1Name, M1Ph, M1Dept, 
                M2Name, M2Ph, M2Dept</code>
            </p>

            <form method="POST" enctype="multipart/form-data">
                <input type="hidden" name="admin_token" value="<?= $_SESSION['admin_form_token'] ?>">
                <label class="upload-area">
                    <input type="file" name="csv_file" class="file-input" accept=".csv" required onchange="document.getElementById('fileName').innerText = this.files[0].name">
                    <i data-lucide="file-spreadsheet" width="48" color="#58a6ff"></i>
                    <h3 style="margin:10px 0; color:var(--theme-text);">Click to Upload CSV</h3>
                    <div id="fileName" style="color:var(--text-muted);">No file selected</div>
                </label>
                <button type="submit" class="submit-btn">Import Teams</button>
            </form>
        </div>
    </div>

</div>

<script>
    lucide.createIcons();

    function switchTab(tabId) {
        document.querySelectorAll('.form-section').forEach(el => el.classList.remove('active'));
        document.querySelectorAll('.tab-btn').forEach(el => el.classList.remove('active'));
        document.getElementById(tabId).classList.add('active');
        event.target.classList.add('active');
    }
</script>

</body>
</html>
