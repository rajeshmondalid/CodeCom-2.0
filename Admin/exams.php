<?php
$volunteerView = isset($volunteer, $feature);
if (!$volunteerView) {
    session_start();
    require __DIR__ . '/../app/Admin/form_token.php';
    if (!isset($_SESSION['admin_email'])) {
        header('Location: login.php');
        exit;
    }
}
require_once __DIR__ . '/config.php';

// 1. Handle Delete Request
$msg = "";
if (!$volunteerView && $_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_id'])) {
    $delete_id = intval($_POST['delete_id']);
    try {
        // Delete related questions first (optional, depends on your FK constraints)
        // $pdo->prepare("DELETE FROM questions WHERE exam_id = ?")->execute([$delete_id]);
        
        $stmt = $pdo->prepare("DELETE FROM exams WHERE id = ?");
        $stmt->execute([$delete_id]);
        $msg = "Exam deleted successfully.";
    } catch (PDOException $e) {
        $msg = 'The database operation could not be completed.';
    }
}

// 2. Fetch Exams
$stmt = $pdo->query("SELECT * FROM exams ORDER BY id DESC");
$exams = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <link rel="icon" type="image/webp" href="../images/codecom-logo.webp">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Exams // Admin</title>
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
            --danger: #da3633;
            --accent: #58a6ff;
        }

        * { box-sizing: border-box; }

        body {
            background: var(--bg);
            color: var(--text);
            font-family: 'Inter', sans-serif;
            margin: 0;
            padding: 40px;
        }

        /* Header */
        .header {
            max-width: 1000px;
            margin: 0 auto 30px auto;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .header h1 { margin: 0; color: var(--theme-text); font-size: 1.8rem; }

        .add-btn {
            background: var(--primary);
            color: white;
            padding: 10px 20px;
            border-radius: 6px;
            text-decoration: none;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 8px;
            transition: 0.2s;
        }
        .add-btn:hover { background: var(--theme-button-hover); }

        /* Search */
        .search-container {
            max-width: 1000px;
            margin: 0 auto 20px auto;
            position: relative;
        }
        .search-input {
            width: 100%;
            background: var(--card-bg);
            border: 1px solid var(--border);
            padding: 12px 12px 12px 40px;
            color: var(--theme-text);
            border-radius: 8px;
            font-size: 1rem;
        }
        .search-input:focus { outline: 1px solid var(--accent); }
        .search-icon {
            position: absolute;
            left: 12px;
            top: 50%;
            transform: translateY(-50%);
            color: var(--text-muted);
        }

        /* Grid */
        .grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 20px;
            max-width: 1000px;
            margin: 0 auto;
        }

        /* Exam Card */
        .exam-card {
            background: var(--card-bg);
            border: 1px solid var(--border);
            border-radius: 10px;
            padding: 20px;
            transition: transform 0.2s;
            position: relative;
            display: flex;
            flex-direction: column;
        }
        .exam-card:hover { border-color: var(--text-muted); transform: translateY(-2px); }

        .card-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 15px;
        }

        .exam-title { font-size: 1.1rem; font-weight: 700; color: var(--theme-text); margin: 0; }
        
        .id-badge {
            font-family: monospace;
            font-size: 0.8rem;
            background: rgb(70 135 62 / 0.1);
            color: var(--accent);
            padding: 2px 6px;
            border-radius: 4px;
        }

        .status-badge {
            font-size: 0.75rem;
            font-weight: 700;
            padding: 4px 10px;
            border-radius: 12px;
            text-transform: uppercase;
            display: inline-block;
        }
        .active { background: rgba(35, 134, 54, 0.2); color: #22632c; border: 1px solid rgba(35, 134, 54, 0.4); }
        .inactive { background: rgba(139, 148, 158, 0.2); color: var(--theme-muted); border: 1px solid rgba(139, 148, 158, 0.4); }

        .info-row {
            display: flex;
            align-items: center;
            gap: 8px;
            color: var(--text-muted);
            font-size: 0.9rem;
            margin-bottom: 8px;
        }

        .actions {
            margin-top: auto;
            padding-top: 15px;
            border-top: 1px solid var(--border);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .action-link {
            text-decoration: none;
            font-size: 0.9rem;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 6px;
            padding: 6px 10px;
            border-radius: 6px;
            transition: 0.2s;
        }
        .edit-link { color: var(--text); background: var(--theme-raised); border: 1px solid var(--border); }
        .edit-link:hover { background: var(--theme-line); border-color: var(--text-muted); }
        
        .delete-btn {
            background: transparent;
            color: var(--danger);
            border: none;
            cursor: pointer;
            font-size: 0.9rem;
            display: flex;
            align-items: center;
            gap: 6px;
            padding: 6px 10px;
            border-radius: 6px;
        }
        .delete-btn:hover { background: rgba(218, 54, 51, 0.1); }

        .alert {
            max-width: 1000px;
            margin: 0 auto 20px auto;
            padding: 10px 15px;
            border-radius: 6px;
            background: rgb(70 135 62 / 0.1);
            color: var(--accent);
            border: 1px solid rgb(70 135 62 / 0.3);
        }
    </style>
    <link rel="stylesheet" href="../assets/css/theme.css?v=<?= substr(hash_file('sha256', dirname(__DIR__, 1) . '/assets/css/theme.css'), 0, 12) ?>">
</head>
<body>
    <?php if ($volunteerView): ?>
        <?php require dirname(__DIR__) . '/Volunteer/partials/navigation.php'; ?>
    <?php else: ?>
        <?php require __DIR__ . '/partials/sidebar.php'; ?>
    <?php endif; ?>

    <div class="header">
        <h1>Exams</h1>
        <?php if (!$volunteerView): ?><a href="add_exam.php" class="add-btn">
            <i data-lucide="plus-circle"></i> Add New Exam
        </a><?php endif; ?>
    </div>

    <?php if ($msg): ?>
        <div class="alert"><?= htmlspecialchars($msg) ?></div>
    <?php endif; ?>

    <div class="search-container">
        <i data-lucide="search" width="18" class="search-icon"></i>
        <input type="text" id="searchInput" class="search-input" placeholder="Search exams by title..." onkeyup="filterExams()">
    </div>

    <div class="grid" id="examGrid">
        <?php foreach ($exams as $exam): ?>
        <div class="exam-card">
            <div class="card-header">
                <div>
                    <h3 class="exam-title"><?= htmlspecialchars($exam['title']) ?></h3>
                    <span class="id-badge">SKF<?= sprintf('%03d', $exam['id']) ?></span>
                </div>
                <div>
                    <?php if ($exam['available']): ?>
                        <span class="status-badge active">Active</span>
                    <?php else: ?>
                        <span class="status-badge inactive">Inactive</span>
                    <?php endif; ?>
                </div>
            </div>

            <div class="info-row">
                <i data-lucide="calendar" width="16"></i> 
                Date: <?= htmlspecialchars($exam['date']) ?>
            </div>
            <div class="info-row">
                <i data-lucide="award" width="16"></i> 
                Total Marks: <strong style="color:var(--theme-text)"><?= htmlspecialchars($exam['total_marks']) ?></strong>
            </div>

            <div class="actions">
                <?php if ($volunteerView): ?>
                    <?php $recordId = (int) $exam['id']; require dirname(__DIR__) . '/Volunteer/partials/record-actions.php'; ?>
                <?php else: ?><a href="edit_exam.php?id=<?= $exam['id'] ?>" class="action-link edit-link">
                    <i data-lucide="edit-2" width="14"></i> Edit
                </a>
                
                <form method="POST" onsubmit="return confirm('Are you sure you want to delete this exam?');" style="margin:0;">
                    <input type="hidden" name="admin_token" value="<?= $_SESSION['admin_form_token'] ?>">
                    <input type="hidden" name="delete_id" value="<?= $exam['id'] ?>">
                    <button type="submit" class="delete-btn">
                        <i data-lucide="trash" width="14"></i> Delete
                    </button>
                </form><?php endif; ?>
            </div>
        </div>
        <?php endforeach; ?>

        <?php if(empty($exams)): ?>
            <div style="grid-column: 1/-1; text-align:center; padding: 40px; color: var(--text-muted);">
                No exams found. Click "Add New Exam" to create one.
            </div>
        <?php endif; ?>
    </div>

    <script>
        lucide.createIcons();

        function filterExams() {
            let input = document.getElementById('searchInput');
            let filter = input.value.toLowerCase();
            let grid = document.getElementById('examGrid');
            let cards = grid.getElementsByClassName('exam-card');

            for (let i = 0; i < cards.length; i++) {
                let title = cards[i].querySelector('.exam-title').textContent;
                if (title.toLowerCase().includes(filter)) {
                    cards[i].style.display = "";
                } else {
                    cards[i].style.display = "none";
                }
            }
        }
    </script>
</body>
</html>
