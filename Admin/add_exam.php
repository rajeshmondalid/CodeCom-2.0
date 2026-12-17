<?php
session_start();
require __DIR__ . '/../app/Admin/form_token.php';
if (!isset($_SESSION['admin_email'])) {
    header('Location: login.php');
    exit;
}
include 'config.php';

$message = "";
$msg_type = "";

// Handle Form Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Sanitize and validate inputs
    $title = trim($_POST['title']);
    $date = $_POST['date'];
    $available = isset($_POST['available']) ? 1 : 0;
    $total_marks = intval($_POST['total_marks']);

    if ($title && $date && $total_marks > 0) {
        try {
            $stmt = $pdo->prepare("INSERT INTO exams (title, date, available, total_marks) VALUES (?, ?, ?, ?)");
            $stmt->execute([$title, $date, $available, $total_marks]);
            
            // Redirect to exams page with success status
            header("Location: exams.php?msg=created");
            exit;
        } catch (PDOException $e) {
            $message = 'The database operation could not be completed.';
            $msg_type = "error";
        }
    } else {
        $message = "Please fill in all required fields correctly.";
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
    <title>Add New Exam // Admin</title>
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
            --danger: #f85149;
        }

        * { box-sizing: border-box; }

        body {
            background: var(--bg);
            color: var(--text);
            font-family: 'Inter', sans-serif;
            margin: 0;
            padding: 40px 20px;
            display: flex;
            justify-content: center;
            align-items: flex-start;
            min-height: 100vh;
        }

        .container {
            width: 100%;
            max-width: 600px;
        }

        /* Header */
        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }
        .header h1 { margin: 0; font-size: 1.5rem; color: var(--theme-text); }
        
        .back-link {
            color: var(--text-muted);
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 6px;
            font-size: 0.9rem;
            transition: color 0.2s;
        }
        .back-link:hover { color: var(--accent); }

        /* Card */
        .card {
            background: var(--card-bg);
            border: 1px solid var(--border);
            border-radius: 12px;
            padding: 30px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
        }

        /* Alert */
        .alert {
            padding: 12px 16px;
            border-radius: 6px;
            margin-bottom: 20px;
            font-size: 0.9rem;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .error { background: rgba(248, 81, 73, 0.1); color: var(--danger); border: 1px solid rgba(248, 81, 73, 0.4); }

        /* Form Elements */
        .form-group { margin-bottom: 20px; }
        
        label {
            display: block;
            margin-bottom: 8px;
            font-size: 0.9rem;
            color: var(--text);
            font-weight: 500;
        }

        input[type="text"], input[type="date"], input[type="number"] {
            width: 100%;
            background: var(--input-bg);
            border: 1px solid var(--border);
            color: var(--theme-text);
            padding: 12px;
            border-radius: 6px;
            font-size: 0.95rem;
            font-family: inherit;
            transition: border-color 0.2s;
        }
        
        input:focus { outline: none; border-color: var(--accent); }

        /* Grid for smaller inputs */
        .row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }

        /* Custom Toggle Switch */
        .toggle-wrapper {
            display: flex;
            align-items: center;
            justify-content: space-between;
            background: var(--input-bg);
            border: 1px solid var(--border);
            padding: 12px;
            border-radius: 6px;
            cursor: pointer;
        }
        
        .toggle-switch {
            position: relative;
            width: 40px;
            height: 22px;
            background: var(--theme-line);
            border-radius: 20px;
            transition: 0.3s;
        }
        
        .toggle-switch::after {
            content: '';
            position: absolute;
            top: 2px; left: 2px;
            width: 18px; height: 18px;
            background: #fff;
            border-radius: 50%;
            transition: 0.3s;
        }

        input[type="checkbox"] { display: none; }
        input[type="checkbox"]:checked + .toggle-switch { background: var(--primary); }
        input[type="checkbox"]:checked + .toggle-switch::after { transform: translateX(18px); }

        /* Submit Button */
        .submit-btn {
            background: var(--primary);
            color: #fff;
            border: none;
            padding: 14px;
            border-radius: 6px;
            font-size: 1rem;
            font-weight: 600;
            width: 100%;
            cursor: pointer;
            margin-top: 10px;
            display: flex;
            justify-content: center;
            align-items: center;
            gap: 8px;
            transition: background 0.2s;
        }
        .submit-btn:hover { background: var(--theme-button-hover); }

        @media (max-width: 500px) { .row { grid-template-columns: 1fr; } }
    </style>
    <link rel="stylesheet" href="../assets/css/theme.css?v=<?= substr(hash_file('sha256', dirname(__DIR__, 1) . '/assets/css/theme.css'), 0, 12) ?>">
</head>
<body>
    <?php require __DIR__ . '/partials/sidebar.php'; ?>

    <div class="container">
        
        <div class="header">
            <h1>Create New Exam</h1>
            <a href="exams.php" class="back-link">
                <i data-lucide="arrow-left" width="16"></i> Cancel
            </a>
        </div>

        <?php if ($message): ?>
            <div class="alert <?= $msg_type ?>">
                <i data-lucide="alert-circle" width="18"></i>
                <?= htmlspecialchars($message) ?>
            </div>
        <?php endif; ?>

        <div class="card">
            <form method="POST">
                <input type="hidden" name="admin_token" value="<?= $_SESSION['admin_form_token'] ?>">
                
                <div class="form-group">
                    <label>Exam Title</label>
                    <input type="text" name="title" required placeholder="e.g. Finals 2024 - Data Structures" autofocus>
                </div>

                <div class="row">
                    <div class="form-group">
                        <label>Schedule Date</label>
                        <input type="date" name="date" required>
                    </div>
                    <div class="form-group">
                        <label>Total Marks</label>
                        <input type="number" name="total_marks" min="1" required placeholder="100">
                    </div>
                </div>

                <div class="form-group">
                    <label>Availability Status</label>
                    <label class="toggle-wrapper">
                        <span style="font-size:0.9rem; color:var(--text-muted);">Make exam active immediately?</span>
                        <div>
                            <input type="checkbox" name="available">
                            <div class="toggle-switch"></div>
                        </div>
                    </label>
                </div>

                <button type="submit" class="submit-btn">
                    <i data-lucide="plus-circle" width="18"></i> Create Exam
                </button>

            </form>
        </div>
    </div>

    <script>
        lucide.createIcons();
    </script>
</body>
</html>
