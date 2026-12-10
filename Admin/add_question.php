<?php
session_start();
if (!isset($_SESSION['admin_email'])) {
    header('Location: login.php');
    exit;
}
include 'config.php';

$error_message = "";
$success_message = "";

// 1. Fetch Exams for the Dropdown
try {
    $examStmt = $pdo->query("SELECT id, title FROM exams ORDER BY id DESC");
    $exams = $examStmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $error_message = "Error fetching exams: " . $e->getMessage();
}

// 2. Handle Form Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        // Basic inputs
        $title = trim($_POST['title']);
        $description = trim($_POST['description']);
        $exam_id = (int)$_POST['exam_id'];
        
        // Examples
        $ex_in = trim($_POST['ex_in']);
        $ex_out = trim($_POST['ex_out']);
        
        // Test Cases (Looping would be cleaner, but keeping your structure for simplicity)
        $tc1 = trim($_POST['tc1']); $tc_out1 = trim($_POST['tc_out1']);
        $tc2 = trim($_POST['tc2']); $tc_out2 = trim($_POST['tc_out2']);
        $tc3 = trim($_POST['tc3']); $tc_out3 = trim($_POST['tc_out3']);
        $tc4 = trim($_POST['tc4']); $tc_out4 = trim($_POST['tc_out4']);

        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        
        $sql = "INSERT INTO questions 
                (title, description, exam_id, ex_in, ex_out, tc1, tc2, tc3, tc4, tc_out1, tc_out2, tc_out3, tc_out4) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        
        $stmt = $pdo->prepare($sql);
        
        if($stmt->execute([
            $title, $description, $exam_id, 
            $ex_in, $ex_out, 
            $tc1, $tc2, $tc3, $tc4, 
            $tc_out1, $tc_out2, $tc_out3, $tc_out4
        ])) {
            $success_message = "Question added successfully to Exam #$exam_id";
        }
    } catch(PDOException $e) {
        $error_message = "Database Error: " . $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <link rel="icon" type="image/png" href="../images/logo.png">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Question // Admin</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://unpkg.com/lucide@latest"></script>
    <style>
        :root {
            --bg: #0d1117;
            --card-bg: #161b22;
            --border: #30363d;
            --text: #c9d1d9;
            --primary: #238636;
            --input-bg: #0d1117;
            --accent: #58a6ff;
        }
        
        * { box-sizing: border-box; }
        
        body {
            background: var(--bg);
            color: var(--text);
            font-family: 'Inter', sans-serif;
            margin: 0;
            padding: 40px 20px;
        }

        .container {
            max-width: 900px;
            margin: 0 auto;
        }

        /* Header */
        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
        }
        .header h1 { margin: 0; font-size: 1.8rem; }
        .back-btn {
            color: var(--accent);
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 8px;
            font-weight: 600;
        }

        /* Messages */
        .alert { padding: 15px; border-radius: 6px; margin-bottom: 20px; font-weight: 500; }
        .error { background: rgba(218, 54, 51, 0.15); color: #f85149; border: 1px solid rgba(218, 54, 51, 0.4); }
        .success { background: rgba(35, 134, 54, 0.15); color: #3fb950; border: 1px solid rgba(35, 134, 54, 0.4); }

        /* Form Layout */
        .card {
            background: var(--card-bg);
            border: 1px solid var(--border);
            border-radius: 12px;
            padding: 25px;
            margin-bottom: 24px;
        }

        .section-title {
            font-size: 1.1rem;
            font-weight: 700;
            color: #fff;
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 1px solid var(--border);
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .form-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }

        .full-width { grid-column: span 2; }

        label {
            display: block;
            margin-bottom: 8px;
            font-size: 0.9rem;
            color: #8b949e;
            font-weight: 500;
        }

        input[type="text"], input[type="number"], select, textarea {
            width: 100%;
            background: var(--input-bg);
            border: 1px solid var(--border);
            color: #fff;
            padding: 10px;
            border-radius: 6px;
            font-family: 'Inter', sans-serif;
            font-size: 0.95rem;
            transition: border-color 0.2s;
        }
        
        textarea {
            resize: vertical;
            min-height: 80px;
            font-family: 'Courier New', monospace; /* Monospace for code/inputs */
        }

        input:focus, select:focus, textarea:focus {
            outline: none;
            border-color: var(--accent);
        }

        /* Test Case Group Styling */
        .tc-group {
            background: rgba(255,255,255,0.02);
            padding: 15px;
            border-radius: 8px;
            border: 1px solid var(--border);
        }
        .tc-label {
            font-weight: 700;
            color: var(--accent);
            margin-bottom: 10px;
            display: block;
        }

        .submit-btn {
            background: var(--primary);
            color: white;
            border: none;
            padding: 14px 28px;
            border-radius: 8px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            width: 100%;
            transition: background 0.2s;
        }
        .submit-btn:hover { background: #2ea043; }
    </style>
    <link rel="stylesheet" href="../assets/css/theme.css">
</head>
<body>
    <?php require __DIR__ . '/partials/sidebar.php'; ?>

<div class="container">
    <div class="header">
        <h1>Create New Challenge</h1>
        <a href="questions.php" class="back-btn">
            <i data-lucide="arrow-left"></i> Back to List
        </a>
    </div>

    <?php if ($error_message): ?>
        <div class="alert error"><?= htmlspecialchars($error_message) ?></div>
    <?php endif; ?>
    <?php if ($success_message): ?>
        <div class="alert success"><?= htmlspecialchars($success_message) ?></div>
    <?php endif; ?>

    <form method="POST">
        
        <div class="card">
            <div class="section-title"><i data-lucide="file-text"></i> Basic Details</div>
            
            <div class="form-grid">
                <div class="full-width">
                    <label>Problem Title</label>
                    <input type="text" name="title" placeholder="e.g. Sum of Array" required>
                </div>
                
                <div class="full-width">
                    <label>Select Exam</label>
                    <select name="exam_id" required>
                        <option value="">-- Choose an Exam --</option>
                        <?php foreach($exams as $ex): ?>
                            <option value="<?= $ex['id'] ?>"><?= htmlspecialchars($ex['title']) ?> (ID: <?= $ex['id'] ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="full-width">
                    <label>Description</label>
                    <textarea name="description" rows="5" placeholder="Write a program to..." required></textarea>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="section-title"><i data-lucide="eye"></i> Visible Example</div>
            <p style="font-size: 0.85rem; color: #666; margin-bottom: 15px;">This example will be shown to the user in the problem description.</p>
            
            <div class="form-grid">
                <div>
                    <label>Example Input</label>
                    <textarea name="ex_in" placeholder="1 2 3" required></textarea>
                </div>
                <div>
                    <label>Example Output</label>
                    <textarea name="ex_out" placeholder="6" required></textarea>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="section-title"><i data-lucide="lock"></i> Hidden Test Cases</div>
            <p style="font-size: 0.85rem; color: #666; margin-bottom: 15px;">These are used to validate the user's code. Users will not see these.</p>

            <div class="form-grid">
                <div class="tc-group">
                    <span class="tc-label">Test Case #1</span>
                    <label>Input</label>
                    <textarea name="tc1" rows="2" required></textarea>
                    <label style="margin-top:10px">Output</label>
                    <textarea name="tc_out1" rows="2" required></textarea>
                </div>

                <div class="tc-group">
                    <span class="tc-label">Test Case #2</span>
                    <label>Input</label>
                    <textarea name="tc2" rows="2" required></textarea>
                    <label style="margin-top:10px">Output</label>
                    <textarea name="tc_out2" rows="2" required></textarea>
                </div>

                <div class="tc-group">
                    <span class="tc-label">Test Case #3</span>
                    <label>Input</label>
                    <textarea name="tc3" rows="2" required></textarea>
                    <label style="margin-top:10px">Output</label>
                    <textarea name="tc_out3" rows="2" required></textarea>
                </div>

                <div class="tc-group">
                    <span class="tc-label">Test Case #4</span>
                    <label>Input</label>
                    <textarea name="tc4" rows="2" required></textarea>
                    <label style="margin-top:10px">Output</label>
                    <textarea name="tc_out4" rows="2" required></textarea>
                </div>
            </div>
        </div>

        <button type="submit" class="submit-btn">Save Question</button>
    </form>
</div>

<script>
    lucide.createIcons();
</script>
</body>
</html>
