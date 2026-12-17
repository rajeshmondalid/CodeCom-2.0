<?php
session_start();
require __DIR__ . '/../app/Admin/form_token.php';
if (!isset($_SESSION['admin_email'])) {
    header('Location: login.php');
    exit;
}
include 'config.php';

$id = $_GET['id'] ?? null;
if (!$id) {
    header("Location: questions.php");
    exit;
}

$message = "";
$msg_type = "";

// 1. Fetch Question Details
$stmt = $pdo->prepare("SELECT * FROM questions WHERE id = ?");
$stmt->execute([$id]);
$question = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$question) {
    die("Question not found.");
}

// 2. Fetch Exams for Dropdown
$exams = $pdo->query("SELECT id, title FROM exams")->fetchAll(PDO::FETCH_ASSOC);

// 3. Handle Update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $sql = "UPDATE questions SET 
                title = ?, description = ?, exam_id = ?, 
                ex_in = ?, ex_out = ?, 
                tc1 = ?, tc_out1 = ?, 
                tc2 = ?, tc_out2 = ?, 
                tc3 = ?, tc_out3 = ?, 
                tc4 = ?, tc_out4 = ? 
                WHERE id = ?";
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            $_POST['title'], $_POST['description'], $_POST['exam_id'],
            $_POST['ex_in'], $_POST['ex_out'],
            $_POST['tc1'], $_POST['tc_out1'],
            $_POST['tc2'], $_POST['tc_out2'],
            $_POST['tc3'], $_POST['tc_out3'],
            $_POST['tc4'], $_POST['tc_out4'],
            $id
        ]);

        $message = "Question updated successfully!";
        $msg_type = "success";
        
        // Refresh data
        $stmt = $pdo->prepare("SELECT * FROM questions WHERE id = ?");
        $stmt->execute([$id]);
        $question = $stmt->fetch(PDO::FETCH_ASSOC);

    } catch (PDOException $e) {
        $message = 'The question could not be saved. Please try again.';
        $msg_type = "error";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <link rel="icon" type="image/webp" href="../images/codecom-logo.webp">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Question // Admin</title>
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

        /* Cards & Forms */
        .card {
            background: var(--card-bg);
            border: 1px solid var(--border);
            border-radius: 12px;
            padding: 24px;
            margin-bottom: 24px;
        }

        .section-title { font-size: 1.1rem; font-weight: 700; color: var(--theme-text); margin-bottom: 20px; display: flex; align-items: center; gap: 10px; border-bottom: 1px solid var(--border); padding-bottom: 10px; }

        .grid { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; }
        .full { grid-column: 1 / -1; }

        label { display: block; margin-bottom: 8px; font-size: 0.9rem; color: var(--text-muted); font-weight: 500; }
        
        input, select, textarea {
            width: 100%;
            background: var(--input-bg);
            border: 1px solid var(--border);
            color: var(--theme-text);
            padding: 10px;
            border-radius: 6px;
            font-family: 'Inter', sans-serif; /* Default font */
            font-size: 0.95rem;
        }
        
        textarea { 
            font-family: 'Courier New', monospace; /* Monospace for code/data */
            min-height: 80px;
            resize: vertical;
        }

        input:focus, select:focus, textarea:focus { outline: none; border-color: var(--accent); }

        /* Test Case Group */
        .tc-box {
            background: rgba(255,255,255,0.02);
            padding: 15px;
            border-radius: 8px;
            border: 1px solid var(--border);
        }
        .tc-header { font-weight: 700; color: var(--accent); margin-bottom: 10px; display: block; }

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
    </style>
    <link rel="stylesheet" href="../assets/css/theme.css?v=<?= substr(hash_file('sha256', dirname(__DIR__, 1) . '/assets/css/theme.css'), 0, 12) ?>">
</head>
<body class="question-editor">
    <?php require __DIR__ . '/partials/sidebar.php'; ?>

<div class="container">
    <div class="header">
        <h1>Edit Question #<?= htmlspecialchars($question['id']) ?></h1>
        <a href="questions.php" class="back-link"><i data-lucide="arrow-left"></i> Question bank</a>
    </div>

    <?php if ($message): ?>
        <div class="alert <?= $msg_type ?>"><?= htmlspecialchars($message) ?></div>
    <?php endif; ?>

    <form method="POST">
        <input type="hidden" name="admin_token" value="<?= $_SESSION['admin_form_token'] ?>">
        
        <div class="card">
            <h2 class="section-title"><i data-lucide="file-text"></i> Basic Details</h2>
            <div class="grid">
                <div class="full">
                    <label for="field-title">Title</label>
                    <input type="text" id="field-title" name="title" value="<?= htmlspecialchars($question['title'] ?? '') ?>" required>
                </div>
                <div class="full">
                    <label for="field-exam_id">Assigned Exam</label>
                    <select id="field-exam_id" name="exam_id" required>
                        <?php foreach($exams as $ex): ?>
                            <option value="<?= $ex['id'] ?>" <?= ($ex['id'] == $question['exam_id']) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($ex['title']) ?> (ID: <?= $ex['id'] ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="full">
                    <label for="field-description">Description</label>
                    <textarea id="field-description" name="description" rows="5" required><?= htmlspecialchars($question['description'] ?? '') ?></textarea>
                </div>
            </div>
        </div>

        <div class="card">
            <h2 class="section-title"><i data-lucide="eye"></i> Visible Example</h2>
            <div class="grid">
                <div>
                    <label for="field-ex_in">Example Input</label>
                    <textarea id="field-ex_in" name="ex_in"><?= htmlspecialchars($question['ex_in'] ?? '') ?></textarea>
                </div>
                <div>
                    <label for="field-ex_out">Example Output</label>
                    <textarea id="field-ex_out" name="ex_out"><?= htmlspecialchars($question['ex_out'] ?? '') ?></textarea>
                </div>
            </div>
        </div>

        <div class="card">
            <h2 class="section-title"><i data-lucide="lock"></i> Hidden Test Cases</h2>
            <div class="grid">
                <div class="tc-box">
                    <span class="tc-header">Test Case 1</span>
                    <label for="field-tc1">Input</label>
                    <textarea id="field-tc1" name="tc1"><?= htmlspecialchars($question['tc1'] ?? '') ?></textarea>
                    <label style="margin-top:10px;" for="field-tc_out1">Output</label>
                    <textarea id="field-tc_out1" name="tc_out1"><?= htmlspecialchars($question['tc_out1'] ?? '') ?></textarea>
                </div>

                <div class="tc-box">
                    <span class="tc-header">Test Case 2</span>
                    <label for="field-tc2">Input</label>
                    <textarea id="field-tc2" name="tc2"><?= htmlspecialchars($question['tc2'] ?? '') ?></textarea>
                    <label style="margin-top:10px;" for="field-tc_out2">Output</label>
                    <textarea id="field-tc_out2" name="tc_out2"><?= htmlspecialchars($question['tc_out2'] ?? '') ?></textarea>
                </div>

                <div class="tc-box">
                    <span class="tc-header">Test Case 3</span>
                    <label for="field-tc3">Input</label>
                    <textarea id="field-tc3" name="tc3"><?= htmlspecialchars($question['tc3'] ?? '') ?></textarea>
                    <label style="margin-top:10px;" for="field-tc_out3">Output</label>
                    <textarea id="field-tc_out3" name="tc_out3"><?= htmlspecialchars($question['tc_out3'] ?? '') ?></textarea>
                </div>

                <div class="tc-box">
                    <span class="tc-header">Test Case 4</span>
                    <label for="field-tc4">Input</label>
                    <textarea id="field-tc4" name="tc4"><?= htmlspecialchars($question['tc4'] ?? '') ?></textarea>
                    <label style="margin-top:10px;" for="field-tc_out4">Output</label>
                    <textarea id="field-tc_out4" name="tc_out4"><?= htmlspecialchars($question['tc_out4'] ?? '') ?></textarea>
                </div>
            </div>
        </div>

        <button type="submit" class="submit-btn"><i data-lucide="save"></i> Update Question</button>
    </form>
</div>

<script>
    lucide.createIcons();
</script>
</body>
</html>
