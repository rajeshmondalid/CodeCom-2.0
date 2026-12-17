<?php
$volunteerView = isset($volunteer, $feature) && $feature === 'notices';
if (!$volunteerView) {
    require dirname(__DIR__) . '/app/Admin/require_admin.php';
}
require __DIR__ . '/../app/Admin/form_token.php';
require_once __DIR__ . '/config.php';
$noticeGrants = $volunteerView ? $volunteer['grants']['notices'] : ['create', 'edit', 'delete'];
$canCreateNotice = in_array('create', $noticeGrants, true);
$canToggleNotice = in_array('edit', $noticeGrants, true);
$canDeleteNotice = in_array('delete', $noticeGrants, true);

// 2. Handle Form Submissions
$msg = "";
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $allowed = match ($_POST['action'] ?? null) {
        'add' => $canCreateNotice,
        'toggle' => $canToggleNotice,
        'delete' => $canDeleteNotice,
        default => false,
    };
    if (!$allowed) {
        http_response_code(403);
        exit('You do not have permission for this notice action.');
    }
    
    // --- ADD NOTICE ---
    if (isset($_POST['action']) && $_POST['action'] === 'add') {
        $title = trim($_POST['title']);
        $message = trim($_POST['message']);
        $type = $_POST['type'];
        // Optional Button Fields
        $link_text = !empty($_POST['link_text']) ? trim($_POST['link_text']) : NULL;
        $link_url = !empty($_POST['link_url']) ? trim($_POST['link_url']) : NULL;
        
        $is_active = isset($_POST['is_active']) ? 1 : 0;

        if (!empty($title) && !empty($message)) {
            $stmt = $pdo->prepare("INSERT INTO notices (title, message, type, link_text, link_url, is_active) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->execute([$title, $message, $type, $link_text, $link_url, $is_active]);
            $msg = "Notice published successfully.";
        }
    }

    // --- DELETE NOTICE ---
    if (isset($_POST['action']) && $_POST['action'] === 'delete') {
        $id = intval($_POST['id']);
        $stmt = $pdo->prepare("DELETE FROM notices WHERE id = ?");
        $stmt->execute([$id]);
        $msg = "Notice deleted.";
    }

    // --- TOGGLE STATUS ---
    if (isset($_POST['action']) && $_POST['action'] === 'toggle') {
        $id = intval($_POST['id']);
        $stmt = $pdo->prepare("UPDATE notices SET is_active = NOT is_active WHERE id = ?");
        $stmt->execute([$id]);
        header('Location: ' . ($volunteerView ? 'feature.php?name=notices' : 'manage_notices.php'), true, 303);
        exit;
    }
}

// 3. Fetch All Notices
$stmt = $pdo->query("SELECT * FROM notices ORDER BY created_at DESC");
$notices = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <link rel="icon" type="image/webp" href="../images/codecom-logo.webp">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Notices // Admin</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://unpkg.com/lucide@latest"></script>
    <style>
        :root {
            --bg-body: #09090b; --bg-card: #18181b; --bg-input: #27272a; --border: #3f3f46;
            --text-main: #e4e4e7; --text-muted: #a1a1aa; --primary: #6366f1;
            --danger: #ef4444; --success: #10b981; --warning: #f59e0b; --info: #3b82f6;
        }
        * { box-sizing: border-box; }
        body { background-color: var(--bg-body); color: var(--text-main); font-family: 'Inter', sans-serif; margin: 0; display: flex; min-height: 100vh; }
        
        .main { margin-left: 0; flex: 1; padding: 40px; }
        .header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px; }
        
        .card { background: var(--bg-card); border: 1px solid var(--border); border-radius: 12px; padding: 24px; margin-bottom: 30px; }
        .form-group { margin-bottom: 15px; }
        label { display: block; margin-bottom: 8px; font-weight: 600; font-size: 0.9rem; }
        input, select, textarea { width: 100%; background: var(--bg-input); border: 1px solid var(--border); color: var(--theme-text); padding: 10px; border-radius: 6px; }
        
        .btn { background: var(--primary); color: white; border: none; padding: 10px 20px; border-radius: 6px; cursor: pointer; font-weight: 600; display: inline-flex; align-items: center; gap: 8px; }
        
        /* Table Styles */
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 16px; text-align: left; border-bottom: 1px solid var(--border); }
        th { color: var(--text-muted); font-size: 0.85rem; text-transform: uppercase; }
        
        .badge { padding: 4px 10px; border-radius: 50px; font-size: 0.75rem; font-weight: 700; text-transform: uppercase; }
        .badge-info { background: rgba(59, 130, 246, 0.15); color: var(--info); }
        .badge-warning { background: rgba(245, 158, 11, 0.15); color: var(--warning); }
        .badge-danger { background: rgba(239, 68, 68, 0.15); color: var(--danger); }
        .badge-success { background: rgba(16, 185, 129, 0.15); color: var(--success); }

        .switch-btn { background: none; border: none; cursor: pointer; padding: 0; }
        .status-dot { height: 10px; width: 10px; border-radius: 50%; display: inline-block; margin-right: 6px; }
        .active-dot { background: var(--success); box-shadow: 0 0 8px var(--success); }
        .inactive-dot { background: var(--border); }
        
        .btn-icon { background: transparent; border: 1px solid var(--border); color: var(--text-muted); padding: 6px; border-radius: 4px; cursor: pointer; }
        .btn-icon:hover { color: var(--danger); border-color: var(--danger); }
    </style>
    <link rel="stylesheet" href="../assets/css/theme.css?v=<?= substr(hash_file('sha256', dirname(__DIR__, 1) . '/assets/css/theme.css'), 0, 12) ?>">
</head>
<body>

    <?php if ($volunteerView): ?>
        <?php require dirname(__DIR__) . '/Volunteer/partials/navigation.php'; ?>
    <?php else: ?>
        <?php require __DIR__ . '/partials/sidebar.php'; ?>
    <?php endif; ?>

    <main class="main">
        <div class="header"><h1>Notice Board Manager</h1></div>

        <?php if($msg): ?>
            <div style="background:rgba(16, 185, 129, 0.1); color:var(--success); padding:15px; border-radius:8px; margin-bottom:20px; border:1px solid rgba(16, 185, 129, 0.2);">
                <?= htmlspecialchars($msg) ?>
            </div>
        <?php endif; ?>

        <?php if ($canCreateNotice): ?><div class="card">
            <h3 style="margin-top:0; margin-bottom:20px;">Create New Notice</h3>
            <form method="POST">
                <input type="hidden" name="admin_token" value="<?= $_SESSION['admin_form_token'] ?>">
                <input type="hidden" name="action" value="add">
                
                <div class="form-group">
                    <label>Title</label>
                    <input type="text" name="title" placeholder="e.g. Leaderboard Live!" required>
                </div>

                <div class="form-group">
                    <label>Message</label>
                    <textarea name="message" placeholder="Details..." required style="min-height:80px; resize:vertical;"></textarea>
                </div>

                <div class="notice-fields">
                    <div class="form-group">
                        <label>Button Label (Optional)</label>
                        <input type="text" name="link_text" placeholder="e.g. Check Leaderboard">
                    </div>
                    <div class="form-group">
                        <label>Button Link (Optional)</label>
                        <input type="text" name="link_url" placeholder="e.g. rankings.php">
                    </div>
                </div>

                <div class="notice-fields">
                    <div class="form-group">
                        <label>Type</label>
                        <select name="type">
                            <option value="info">Info (Blue)</option>
                            <option value="success">Success (Green)</option>
                            <option value="warning">Warning (Yellow)</option>
                            <option value="danger">Urgent (Red)</option>
                        </select>
                    </div>
                    <div class="form-group" style="display:flex; align-items:center; gap:10px; padding-top:30px;">
                        <input type="checkbox" name="is_active" id="isActive" checked style="width:20px; height:20px; accent-color:var(--primary);">
                        <label for="isActive" style="margin:0; cursor:pointer;">Publish Immediately</label>
                    </div>
                </div>

                <button type="submit" class="btn"><i data-lucide="send" size="18"></i> Post Notice</button>
            </form>
        </div><?php endif; ?>

        <div class="card" style="padding:0; overflow-x:auto;">
            <table>
                <thead>
                    <tr>
                        <th>Title</th>
                        <th>Button</th>
                        <th>Status</th>
                        <?php if ($canDeleteNotice): ?><th>Action</th><?php endif; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($notices as $row): ?>
                    <tr>
                        <td>
                            <div style="font-weight:600; color:var(--theme-text);"><?= htmlspecialchars($row['title']) ?></div>
                            <div style="font-size:0.85rem; color:var(--text-muted);"><?= htmlspecialchars(substr($row['message'], 0, 40)) ?>...</div>
                        </td>
                        <td>
                            <?php if($row['link_text']): ?>
                                <span style="font-size:0.75rem; border:1px solid var(--border); padding:2px 6px; border-radius:4px;">
                                    <?= htmlspecialchars($row['link_text']) ?>
                                </span>
                            <?php else: ?>
                                <span style="color:var(--text-muted); font-size:0.8rem;">None</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if ($canToggleNotice): ?>
                            <form method="POST" style="display:inline;">
                                <input type="hidden" name="admin_token" value="<?= $_SESSION['admin_form_token'] ?>">
                                <input type="hidden" name="action" value="toggle">
                                <input type="hidden" name="id" value="<?= $row['id'] ?>">
                                <button type="submit" class="switch-btn">
                                    <?php if($row['is_active']): ?>
                                        <span style="color:var(--success); font-weight:700; font-size:0.85rem;"><span class="status-dot active-dot"></span> Active</span>
                                    <?php else: ?>
                                        <span style="color:var(--text-muted); font-size:0.85rem;"><span class="status-dot inactive-dot"></span> Hidden</span>
                                    <?php endif; ?>
                                </button>
                            </form>
                            <?php else: ?>
                                <?= $row['is_active'] ? 'Active' : 'Hidden' ?>
                            <?php endif; ?>
                        </td>
                        <?php if ($canDeleteNotice): ?><td>
                            <form method="POST" onsubmit="return confirm('Delete this?');">
                                <input type="hidden" name="admin_token" value="<?= $_SESSION['admin_form_token'] ?>">
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="id" value="<?= $row['id'] ?>">
                                <button type="submit" class="btn-icon" aria-label="Delete notice"><i data-lucide="trash-2" size="16"></i></button>
                            </form>
                        </td><?php endif; ?>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </main>
    <script>lucide.createIcons();</script>
</body>
</html>
