<?php
$volunteerTeamEditor = ($volunteerTeamEditor ?? false) === true;
if (!$volunteerTeamEditor) {
    session_start();
    if (empty($_SESSION['admin_email'])) {
        header('Location: login.php');
        exit;
    }
}
require_once __DIR__ . '/config.php';
header('Cache-Control: no-store');
$back = $volunteerTeamEditor ? 'feature.php?name=teams' : 'teams.php';
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if (!$id) {
    header('Location: ' . $back);
    exit;
}

$message = "";
$msg_type = "";

// 1. Fetch Existing Data
$stmt = $pdo->prepare('SELECT id, team_name, ld_name, ld_em, ld_ph, ld_dept,
    m1_name, m1_ph, m1_dept, m2_name, m2_ph, m2_dept, m3_name, m3_ph, m3_dept
    FROM teams WHERE id = ?');
$stmt->execute([$id]);
$team = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$team) {
    http_response_code(404);
    die("Team not found.");
}
$_SESSION['team_edit_csrf'] ??= bin2hex(random_bytes(32));
$csrf = $_SESSION['team_edit_csrf'];

// 2. Handle Update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!is_string($_POST['csrf'] ?? null) || !hash_equals($csrf, $_POST['csrf'])) {
        http_response_code(403);
        exit('The form expired. Reload it and try again.');
    }
    try {
        $limits = ['team_name' => 100, 'ld_name' => 100, 'ld_em' => 100, 'ld_ph' => 15, 'ld_dept' => 50];
        for ($number = 1; $number <= 3; $number++) {
            $limits += ["m{$number}_name" => 100, "m{$number}_ph" => 15, "m{$number}_dept" => 50];
        }
        $values = [];
        foreach ($limits as $field => $limit) {
            $value = $volunteerTeamEditor && $field === 'ld_em' ? $team['ld_em'] : ($_POST[$field] ?? null);
            if (!is_string($value) || !preg_match('/\A[^\p{Cc}]{0,' . $limit . '}\z/u', trim($value))) {
                throw new InvalidArgumentException('Check the length and characters of the team details.');
            }
            $values[$field] = trim($value);
        }
        if ($values['team_name'] === '' || $values['ld_name'] === '' || $values['ld_ph'] === ''
            || !filter_var($values['ld_em'], FILTER_VALIDATE_EMAIL)) {
            throw new InvalidArgumentException('Enter a team name, leader name, valid email, and phone.');
        }
        $password = $volunteerTeamEditor ? '' : ($_POST['psd'] ?? '');
        if (!is_string($password) || str_contains($password, "\0") || strlen($password) > 72
            || ($password !== '' && strlen(trim($password)) < 8)) {
            throw new InvalidArgumentException('Use a new password between 8 and 72 bytes, or leave it blank.');
        }
        if ($values['ld_em'] !== $team['ld_em']) {
            $duplicate = $pdo->prepare('SELECT 1 FROM teams WHERE id <> ? AND ld_em = ? LIMIT 1');
            $duplicate->execute([$id, $values['ld_em']]);
            if ($duplicate->fetchColumn()) {
                throw new InvalidArgumentException('That leader email is already used by another team.');
            }
        }
        // Updated Query to include Departments
        $sql = "UPDATE teams SET 
                team_name = ?, psd = COALESCE(?, psd),
                ld_name = ?, ld_em = ?, ld_ph = ?, ld_dept = ?,
                m1_name = ?, m1_ph = ?, m1_dept = ?,
                m2_name = ?, m2_ph = ?, m2_dept = ?,
                m3_name = ?, m3_ph = ?, m3_dept = ?
                WHERE id = ?";
        
        $stmt = $pdo->prepare($sql);
        $passwordHash = $password === '' ? null : password_hash($password, PASSWORD_DEFAULT);
        $pdo->beginTransaction();
        try {
            $stmt->execute([
                $values['team_name'], $passwordHash,
                $values['ld_name'], $values['ld_em'], $values['ld_ph'], $values['ld_dept'],
                $values['m1_name'], $values['m1_ph'], $values['m1_dept'],
                $values['m2_name'], $values['m2_ph'], $values['m2_dept'],
                $values['m3_name'], $values['m3_ph'], $values['m3_dept'],
                $id
            ]);
            if ($passwordHash !== null) {
                $check = $pdo->prepare('SELECT psd FROM teams WHERE id = ?');
                $check->execute([$id]);
                if ($check->fetchColumn() !== $passwordHash) {
                    throw new InvalidArgumentException('The database could not store the new password intact. Check the team password migration.');
                }
            }
            $pdo->commit();
        } catch (Throwable $error) {
            $pdo->rollBack();
            throw $error;
        }

        $message = $password === '' ? 'Team updated successfully!' : 'Team updated and participant password reset.';
        $msg_type = "success";
        
        // Refresh data to show updated values immediately
        $team = array_replace($team, $values);

    } catch (InvalidArgumentException $e) {
        $message = $e->getMessage();
        $msg_type = "error";
    } catch (PDOException $e) {
        error_log('Team update failed: ' . $e->getCode());
        $message = (int) ($e->errorInfo[1] ?? 0) === 1406 && str_contains($e->getMessage(), "'psd'")
            ? 'The database password column is too short. Apply the team password migration and retry.'
            : 'Could not save the team.';
        $msg_type = "error";
    }
}
if ($volunteerTeamEditor):
    $pageTitle = 'Edit team';
    require dirname(__DIR__) . '/Volunteer/partials/header.php';
else:
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <link rel="icon" type="image/webp" href="../images/codecom-logo.webp">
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
        .header h1 { margin: 0; font-size: 1.8rem; color: var(--theme-text); }
        .back-link { color: var(--accent); text-decoration: none; display: flex; align-items: center; gap: 8px; font-weight: 600; }

        /* Alerts */
        .alert { padding: 15px; border-radius: 8px; margin-bottom: 20px; font-weight: 500; }
        .success { background: rgba(35, 134, 54, 0.2); color: #22632c; border: 1px solid rgba(35, 134, 54, 0.4); }
        .error { background: rgba(248, 81, 73, 0.2); color: var(--theme-error); border: 1px solid rgba(248, 81, 73, 0.4); }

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
            color: var(--theme-text);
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
            color: var(--theme-text);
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
        .submit-btn:hover { background: var(--theme-button-hover); }
        
        @media (max-width: 768px) { .grid-3, .grid-2 { grid-template-columns: 1fr; } }
    </style>
    <link rel="stylesheet" href="../assets/css/theme.css?v=<?= substr(hash_file('sha256', dirname(__DIR__, 1) . '/assets/css/theme.css'), 0, 12) ?>">
</head>
<body>
    <?php require __DIR__ . '/partials/sidebar.php'; ?>
<?php endif; ?>

<div class="container team-editor">
    <div class="header portal-heading portal-heading-row">
        <h1>Edit Team #<?= htmlspecialchars($team['id']) ?></h1>
        <a href="<?= htmlspecialchars($back) ?>" class="back-link">Back to Teams</a>
    </div>

    <?php if ($message): ?>
        <div class="alert portal-alert <?= $msg_type ?>" role="<?= $msg_type === 'error' ? 'alert' : 'status' ?>"><?= htmlspecialchars($message) ?></div>
    <?php endif; ?>

    <form method="POST">
        <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf) ?>">
        
        <div class="card">
            <div class="section-title"><i data-lucide="shield"></i> Team details</div>
            <div class="grid-2">
                <div>
                    <label>Team Name</label>
                    <input type="text" name="team_name" value="<?= htmlspecialchars($team['team_name']) ?>" required>
                </div>
                <?php if (!$volunteerTeamEditor): ?><div>
                    <label>Password</label>
                    <input type="password" name="psd" autocomplete="new-password" minlength="8" maxlength="72" placeholder="Leave blank to keep current password">
                </div><?php endif; ?>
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
                    <input type="email" name="ld_em" value="<?= htmlspecialchars($team['ld_em']) ?>" <?= $volunteerTeamEditor ? 'readonly' : 'required' ?>>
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

<?php if ($volunteerTeamEditor): ?>
    <?php require dirname(__DIR__) . '/Volunteer/partials/footer.php'; ?>
<?php else: ?>
<script>
    lucide.createIcons();
</script>
</body>
</html>
<?php endif; ?>
