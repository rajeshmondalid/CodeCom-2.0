<?php
session_start();
require __DIR__ . '/../app/Admin/form_token.php';
if (!isset($_SESSION['admin_email'])) {
    header('Location: login.php');
    exit;
}
include 'config.php';

// Handle Form Submit
$msg = "";
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $sql = "UPDATE certificate_config SET 
                title_main = ?, title_sub = ?, event_name = ?, organizer_name = ?, 
                event_date = ?, event_place = ?, 
                sig1_name = ?, sig1_title = ?, sig1_image = ?,
                sig2_name = ?, sig2_title = ?, sig2_image = ?,
                sig3_name = ?, sig3_title = ?, sig3_image = ?,
                logo_left = ?, logo_center = ?, logo_right = ? 
                WHERE id = 1";
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            $_POST['title_main'], $_POST['title_sub'], $_POST['event_name'], $_POST['organizer_name'],
            $_POST['event_date'], $_POST['event_place'], 
            $_POST['sig1_name'], $_POST['sig1_title'], $_POST['sig1_image'],
            $_POST['sig2_name'], $_POST['sig2_title'], $_POST['sig2_image'],
            $_POST['sig3_name'], $_POST['sig3_title'], $_POST['sig3_image'],
            $_POST['logo_left'], $_POST['logo_center'], $_POST['logo_right']
        ]);
        
        $msg = "Certificate settings updated successfully!";
    } catch (PDOException $e) {
        $msg = 'The database operation could not be completed.';
    }
}

// Fetch Current Data
$cert = $pdo->query("SELECT * FROM certificate_config WHERE id = 1")->fetch(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <link rel="icon" type="image/webp" href="../images/codecom-logo.webp">
    <meta charset="UTF-8">
    <title>Certificate Settings // Admin</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://unpkg.com/lucide@latest"></script>
    <style>
        :root { --bg: #0d1117; --card: #161b22; --border: #30363d; --text: #c9d1d9; --primary: #238636; }
        body { background: var(--bg); color: var(--text); font-family: 'Inter', sans-serif; padding: 40px; margin: 0; }
        .container { max-width: 1000px; margin: 0 auto; }
        
        .header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; }
        .back-link { color: var(--theme-muted); text-decoration: none; display: flex; align-items: center; gap: 8px; font-weight: 600; }
        .back-link:hover { color: var(--theme-text); }

        .card { background: var(--card); border: 1px solid var(--border); padding: 30px; border-radius: 12px; margin-bottom: 20px; }
        h2 { margin-top: 0; border-bottom: 1px solid var(--border); padding-bottom: 15px; margin-bottom: 20px; color: var(--theme-text); font-size: 1.2rem; }
        
        .grid { display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 20px; }
        .grid-2 { grid-template-columns: 1fr 1fr; }
        .full { grid-column: 1 / -1; }
        
        .form-group { margin-bottom: 15px; }
        label { display: block; margin-bottom: 8px; font-weight: 600; color: var(--theme-text); font-size: 0.85rem; }
        input { width: 100%; background: var(--theme-panel); border: 1px solid var(--border); color: var(--theme-text); padding: 10px; border-radius: 6px; box-sizing: border-box; }
        input:focus { outline: 2px solid var(--primary); border-color: transparent; }
        
        .section-label { color: var(--primary); font-weight: 700; margin-bottom: 10px; grid-column: 1 / -1; font-size: 0.9rem; text-transform: uppercase; letter-spacing: 1px; border-bottom: 1px dashed var(--border); padding-bottom: 5px; margin-top: 10px;}

        .btn { background: var(--primary); color: white; border: none; padding: 14px; border-radius: 6px; font-weight: 700; cursor: pointer; width: 100%; font-size: 1rem; margin-top: 20px; }
        .btn:hover { background: var(--theme-button-hover); }
        .alert { background: rgba(16, 185, 129, 0.15); color: #22632c; padding: 15px; border-radius: 6px; margin-bottom: 20px; border: 1px solid rgba(16, 185, 129, 0.4); }
    </style>
    <link rel="stylesheet" href="../assets/css/theme.css?v=<?= substr(hash_file('sha256', dirname(__DIR__, 1) . '/assets/css/theme.css'), 0, 12) ?>">
</head>
<body>
    <?php require __DIR__ . '/partials/sidebar.php'; ?>

<div class="container">
    <div class="header">
        <a href="index.php" class="back-link"><i data-lucide="arrow-left" size="18"></i> Dashboard</a>
        <h1 style="margin:0; font-size:1.5rem; color:var(--theme-text);">Edit Certificate Template</h1>
    </div>

    <?php if($msg): ?>
        <div class="alert"><i data-lucide="check-circle" style="vertical-align:middle; margin-right:8px;"></i> <?= $msg ?></div>
    <?php endif; ?>

    <form method="POST">
        <input type="hidden" name="admin_token" value="<?= $_SESSION['admin_form_token'] ?>">
        
        <div class="card">
            <h2><i data-lucide="type" style="vertical-align:middle;"></i> Main Content</h2>
            <div class="grid grid-2">
                <div class="form-group">
                    <label>Main Title</label>
                    <input type="text" name="title_main" value="<?= htmlspecialchars($cert['title_main']) ?>">
                </div>
                <div class="form-group">
                    <label>Subtitle</label>
                    <input type="text" name="title_sub" value="<?= htmlspecialchars($cert['title_sub']) ?>">
                </div>
                <div class="form-group">
                    <label>Event Name</label>
                    <input type="text" name="event_name" value="<?= htmlspecialchars($cert['event_name']) ?>">
                </div>
                <div class="form-group">
                    <label>Organizer</label>
                    <input type="text" name="organizer_name" value="<?= htmlspecialchars($cert['organizer_name']) ?>">
                </div>
                <div class="form-group">
                    <label>Date Text</label>
                    <input type="text" name="event_date" value="<?= htmlspecialchars($cert['event_date']) ?>">
                </div>
                <div class="form-group">
                    <label>Location</label>
                    <input type="text" name="event_place" value="<?= htmlspecialchars($cert['event_place']) ?>">
                </div>
            </div>
        </div>

        <div class="card">
            <h2><i data-lucide="pen-tool" style="vertical-align:middle;"></i> Signatures</h2>
            <div class="grid">
                <div class="section-label">Left Signature (HOD / Chair)</div>
                <div class="form-group">
                    <label>Name</label>
                    <input type="text" name="sig1_name" value="<?= htmlspecialchars($cert['sig1_name']) ?>">
                </div>
                <div class="form-group">
                    <label>Designation</label>
                    <input type="text" name="sig1_title" value="<?= htmlspecialchars($cert['sig1_title']) ?>">
                </div>
                <div class="form-group">
                    <label>Signature Image URL</label>
                    <input type="text" name="sig1_image" placeholder="http://..." value="<?= htmlspecialchars($cert['sig1_image']) ?>">
                </div>

                <div class="section-label">Center Signature (Teacher / Mentor)</div>
                <div class="form-group">
                    <label>Name (Leave empty to hide)</label>
                    <input type="text" name="sig3_name" value="<?= htmlspecialchars($cert['sig3_name']) ?>">
                </div>
                <div class="form-group">
                    <label>Designation</label>
                    <input type="text" name="sig3_title" value="<?= htmlspecialchars($cert['sig3_title']) ?>">
                </div>
                <div class="form-group">
                    <label>Signature Image URL</label>
                    <input type="text" name="sig3_image" placeholder="http://..." value="<?= htmlspecialchars($cert['sig3_image']) ?>">
                </div>

                <div class="section-label">Right Signature (Principal / Convener)</div>
                <div class="form-group">
                    <label>Name</label>
                    <input type="text" name="sig2_name" value="<?= htmlspecialchars($cert['sig2_name']) ?>">
                </div>
                <div class="form-group">
                    <label>Designation</label>
                    <input type="text" name="sig2_title" value="<?= htmlspecialchars($cert['sig2_title']) ?>">
                </div>
                <div class="form-group">
                    <label>Signature Image URL</label>
                    <input type="text" name="sig2_image" placeholder="http://..." value="<?= htmlspecialchars($cert['sig2_image']) ?>">
                </div>
            </div>
        </div>

        <div class="card">
            <h2><i data-lucide="image" style="vertical-align:middle;"></i> Logos (URLs)</h2>
            <div class="grid grid-3">
                <div class="form-group">
                    <label>Left Logo</label>
                    <input type="text" name="logo_left" value="<?= htmlspecialchars($cert['logo_left']) ?>">
                </div>
                <div class="form-group">
                    <label>Center Logo</label>
                    <input type="text" name="logo_center" value="<?= htmlspecialchars($cert['logo_center']) ?>">
                </div>
                <div class="form-group">
                    <label>Right Logo</label>
                    <input type="text" name="logo_right" value="<?= htmlspecialchars($cert['logo_right']) ?>">
                </div>
            </div>
        </div>

        <button type="submit" class="btn">Save Configuration</button>
    </form>
</div>

<script>lucide.createIcons();</script>
</body>
</html>
