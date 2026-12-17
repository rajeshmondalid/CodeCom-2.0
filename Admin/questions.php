<?php
$volunteerView = isset($volunteer, $feature);
if (!$volunteerView) {
    session_start();
    if (!isset($_SESSION['admin_email'])) {
        header('Location: login.php');
        exit;
    }
}
require_once __DIR__ . '/config.php';

// Fetch questions joined with Exam Title for better context
$stmt = $pdo->query("
    SELECT q.*, e.title as exam_title 
    FROM questions q 
    LEFT JOIN exams e ON q.exam_id = e.id 
    ORDER BY q.id DESC
");
$questions = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <link rel="icon" type="image/webp" href="../images/codecom-logo.webp">
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Manage Questions // Admin</title>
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

        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
            max-width: 1000px;
            margin-left: auto;
            margin-right: auto;
        }

        .header h1 { margin: 0; font-size: 1.8rem; color: var(--theme-text); }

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

        .search-bar {
            width: 100%;
            max-width: 1000px;
            margin: 0 auto 20px auto;
        }
        .search-input {
            width: 100%;
            padding: 12px;
            background: var(--card-bg);
            border: 1px solid var(--border);
            color: var(--theme-text);
            border-radius: 8px;
            font-size: 1rem;
        }
        .search-input:focus { outline: 1px solid var(--accent); }

        .grid {
            display: grid;
            grid-template-columns: 1fr;
            gap: 16px;
            max-width: 1000px;
            margin: 0 auto;
        }

        .question-card {
            background: var(--card-bg);
            border: 1px solid var(--border);
            border-radius: 8px;
            padding: 20px;
            transition: transform 0.2s;
        }
        .question-card:hover { border-color: var(--text-muted); }

        .card-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 12px;
        }

        .q-title {
            font-size: 1.1rem;
            font-weight: 700;
            color: var(--theme-text);
            margin: 0;
        }

        .badge {
            background: rgb(70 135 62 / 0.15);
            color: var(--accent);
            padding: 4px 8px;
            border-radius: 12px;
            font-size: 0.75rem;
            font-weight: 600;
            white-space: nowrap;
        }

        .q-desc {
            color: var(--text-muted);
            font-size: 0.9rem;
            line-height: 1.5;
            margin-bottom: 20px;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }

        .card-actions {
            display: flex;
            gap: 10px;
            border-top: 1px solid var(--border);
            padding-top: 15px;
        }

        .action-btn {
            padding: 6px 12px;
            border-radius: 4px;
            text-decoration: none;
            font-size: 0.85rem;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 6px;
        }

        .btn-edit { background: var(--theme-raised); color: var(--text); border: 1px solid var(--border); }
        .btn-edit:hover { background: var(--theme-line); }

        .btn-delete { background: rgba(218, 54, 51, 0.1); color: var(--danger); border: 1px solid transparent; }
        .btn-delete:hover { background: rgba(218, 54, 51, 0.2); }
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
        <a href="index.php" class="back-btn" title="Back to Dashboard">
                <i data-lucide="arrow-left" width="20"></i>
            </a>
        <h1>Question Bank</h1>
        <?php if (!$volunteerView): ?><a href="add_question.php" class="add-btn">
            <i data-lucide="plus-circle"></i> Add Question
        </a><?php endif; ?>
    </div>

    <div class="search-bar">
        <input type="text" id="searchInput" class="search-input" placeholder="Search questions by title..." onkeyup="filterQuestions()">
    </div>

    <div class="grid" id="questionGrid">
        <?php foreach ($questions as $q): ?>
        <div class="question-card">
            <div class="card-header">
                <div>
                    <h3 class="q-title"><?= htmlspecialchars($q['title']) ?></h3>
                    <div style="margin-top:5px; display:flex; gap:10px; align-items:center">
                        <span class="badge">ID: <?= $q['id'] ?></span>
                        <span style="font-size:0.8rem; color:var(--theme-muted)">
                            Exam: <?= htmlspecialchars($q['exam_title'] ?? 'N/A') ?>
                        </span>
                    </div>
                </div>
                </div>
            
            <div class="q-desc">
                <?= htmlspecialchars($q['description']) ?>
            </div>

            <div class="card-actions">
                <?php if ($volunteerView): ?>
                    <?php $recordId = (int) $q['id']; require dirname(__DIR__) . '/Volunteer/partials/record-actions.php'; ?>
                <?php else: ?><a href="edit_question.php?id=<?= $q['id'] ?>" class="action-btn btn-edit">
                    <i data-lucide="edit-2" size="14"></i> Edit
                </a>
                <a href="delete_questions.php?type=question&id=<?= $q['id'] ?>" class="action-btn btn-delete" onclick="return confirm('Are you sure?');">
                    <i data-lucide="trash" size="14"></i> Delete
                </a><?php endif; ?>
            </div>
        </div>
        <?php endforeach; ?>
        
        <?php if(empty($questions)): ?>
            <div style="text-align:center; padding:40px; color:var(--theme-muted);">No questions found. Add one to get started.</div>
        <?php endif; ?>
    </div>

    <script>
        lucide.createIcons();

        function filterQuestions() {
            let input = document.getElementById('searchInput');
            let filter = input.value.toLowerCase();
            let grid = document.getElementById('questionGrid');
            let cards = grid.getElementsByClassName('question-card');

            for (let i = 0; i < cards.length; i++) {
                let title = cards[i].getElementsByClassName('q-title')[0];
                let txtValue = title.textContent || title.innerText;
                if (txtValue.toLowerCase().indexOf(filter) > -1) {
                    cards[i].style.display = "";
                } else {
                    cards[i].style.display = "none";
                }
            }
        }
    </script>
</body>
</html>
