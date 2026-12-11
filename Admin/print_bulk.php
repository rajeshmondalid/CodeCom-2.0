<?php
// 1. CONFIGURATION
$batch_size = 20; // Number of teams per batch (Prevent browser crash)

session_start();
include 'config.php';

// 2. Security Check
if (!isset($_SESSION['admin_email'])) {
    die("Access Denied");
}

// 3. Handle Batching
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
if ($page < 1) $page = 1;
$offset = ($page - 1) * $batch_size;

// 4. Fetch Total Count (For Pagination)
$count_sql = "SELECT COUNT(DISTINCT t.id) FROM teams t 
              JOIN submissions s ON t.id = s.team_id";
$total_teams = $pdo->query($count_sql)->fetchColumn();
$total_pages = ceil($total_teams / $batch_size);

// 5. Fetch Current Batch
$sql = "SELECT DISTINCT t.* FROM teams t 
        JOIN submissions s ON t.id = s.team_id 
        ORDER BY t.id ASC 
        LIMIT :limit OFFSET :offset";

try {
    $stmt = $pdo->prepare($sql);
    $stmt->bindValue(':limit', $batch_size, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();
    $teams = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die('The database operation could not be completed.');
}

if ($total_teams === 0) {
    die("<div style='text-align:center; padding:50px; font-family:sans-serif;'>
            <h2>No Attended Teams Found</h2>
            <p>Only teams who have submitted code will appear here.</p>
         </div>");
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <link rel="icon" type="image/png" href="../images/logo.png">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Bulk Print (Page <?= $page ?>)</title>
    
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@700&family=Great+Vibes&family=Montserrat:wght@400;500;600;700&family=Open+Sans:wght@400;600&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="../assets/css/certificate.css?v=<?= substr(hash_file('sha256', dirname(__DIR__) . '/assets/css/certificate.css'), 0, 12) ?>">
    <style>

        /* --- CONTROLS --- */
        .controls-bar {
            position: fixed; top: 0; left: 0; width: 100%; height: 70px;
            background: #1f2937; z-index: 9999; display: flex; align-items: center;
            justify-content: space-between; padding: 0 40px; box-shadow: 0 2px 10px rgba(0,0,0,0.3);
        }
        .btn { padding: 10px 20px; border-radius: 6px; font-weight: bold; cursor: pointer; text-decoration: none; border: none; font-size: 0.9rem; }
        .btn-green { background: #2e7d32; color: white; } .btn-green:hover { background: #1b5e20; }
        .btn-blue { background: #2e7d32; color: white; } .btn-blue:hover { background: #1b5e20; }
        .btn-disabled { background: #30363d; color: #8b949e; pointer-events: none; }
        
        .status { color: white; font-size: 1.1rem; }

    </style>
</head>
<body>
    <?php require __DIR__ . '/partials/sidebar.php'; ?>

    <div class="controls-bar no-print">
        <div class="status">
            Batch <strong><?= $page ?> / <?= $total_pages ?></strong> 
            <span style="font-size:0.8rem; color:#8b949e; margin-left:10px;">(Printing Teams <?= $offset + 1 ?> - <?= $offset + count($teams) ?>)</span>
        </div>
        
        <div style="display:flex; gap:10px;">
            <?php if($page > 1): ?>
                <a href="?page=<?= $page - 1 ?>" class="btn btn-blue">Previous Batch</a>
            <?php else: ?>
                <span class="btn btn-disabled">Previous Batch</span>
            <?php endif; ?>

            <button onclick="window.print()" class="btn btn-green">PRINT THIS BATCH</button>

            <?php if($page < $total_pages): ?>
                <a href="?page=<?= $page + 1 ?>" class="btn btn-blue">Next Batch</a>
            <?php else: ?>
                <span class="btn btn-disabled">Next Batch</span>
            <?php endif; ?>
        </div>
    </div>
    
    <div class="no-print" style="height:90px;"></div>

    <?php 
    foreach($teams as $team): 
        $members = [
            ['name' => $team['ld_name'], 'dept' => $team['ld_dept']],
            ['name' => $team['m1_name'], 'dept' => $team['m1_dept']],
            ['name' => $team['m2_name'], 'dept' => $team['m2_dept']],
            ['name' => $team['m3_name'], 'dept' => $team['m3_dept']]
        ];

        foreach($members as $m): 
            if(empty($m['name'])) continue; 
            $name = htmlspecialchars($m['name']);
            $dept = htmlspecialchars($m['dept']);
    ?>

    <div class="page-container">
        <div class="corner-shape tl-1"></div><div class="corner-shape tl-2"></div>
        <div class="corner-shape tr-1"></div><div class="corner-shape tr-2"></div>
        <div class="corner-shape bl-1"></div><div class="corner-shape bl-2"></div>
        <div class="corner-shape br-1"></div><div class="corner-shape br-2"></div>

        <div class="content-layer">
            <div class="header-logos">
                <div class="logo-placeholder logo-left"><img src="https://mic.gov.in/assets/img/MIC-Big.png" alt="MoE"></div>
                <div class="logo-placeholder logo-center"><img src="https://skf.edu.in/images/skf-newlogo-new1.jpg?v=3" alt="SKF"></div>
                <div class="logo-placeholder logo-right"><img src="https://iic.mic.gov.in/assets/img/iic-logo.png" alt="IIC"></div>
            </div>

            <h1 class="title-main">Certificate</h1>
            <div class="title-sub">of Achievement</div>
            <div class="presented-text">This Certificate is Presented To</div>
            <div class="student-name"><?= $name ?></div>

            <p class="body-text">
                for Participating in the <strong>CODECOM26</strong> Coding Competition, organized by <br>
                <strong>Supreme Knowledge Foundation</strong>, as a 
                <span style="border-bottom:1px solid #000; padding:0 10px; font-weight:700;"><?= $dept ?></span> student, held on <br>
                <strong>25th January 2026</strong> at <strong>Mankundu</strong>.
            </p>
            <div class="appreciation">we appreciate his/her achievement</div>

            <div class="footer">
                <div class="signature-block">
                    <div class="sig-placeholder">D. Sarkar</div>
                    <span class="sig-name">Prof. (Dr.) Dhrubasish Sarkar</span>
                    <span class="sig-title">Department Chair | CSE & IT Studies<br>Supreme Knowledge Foundation</span>
                </div>
                <div class="wreath-container"><span>&#127894;</span></div>
                <div class="signature-block">
                    <div class="sig-placeholder">Sayon Ghosh</div>
                    <span class="sig-name">Prof. Sayon Ghosh</span>
                    <span class="sig-title">Convener, IIC(SKFGI)</span>
                </div>
            </div>
        </div>
    </div>
    <?php endforeach; ?>
    <?php endforeach; ?>

</body>
</html>
