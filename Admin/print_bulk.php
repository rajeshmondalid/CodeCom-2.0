<?php
// 1. CONFIGURATION
$batch_size = 20; // Number of teams per batch (Prevent browser crash)

session_start();
include 'config.php';

// 2. Security Check
if (!isset($_SESSION['admin_email']) && !isset($_SESSION['username'])) {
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
    die("Database Error: " . $e->getMessage());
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
    <title>Bulk Print (Page <?= $page ?>)</title>
    
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@700&family=Great+Vibes&family=Montserrat:wght@400;500;600;700&family=Open+Sans:wght@400;600&display=swap" rel="stylesheet">

    <style>
        :root { --certificate-forest: #1b5e20; --certificate-leaf: #6cc05e; --text-dark: #1f2937; --text-grey: #4b5563; }
        body { margin: 0; padding: 0; background: #e8eee6; font-family: 'Montserrat', sans-serif; }

        /* A4 Page */
        .page-container {
            width: 1123px; height: 794px; background: white; position: relative; overflow: hidden; 
            margin: 0 auto 30px auto; box-shadow: 0 10px 30px rgba(0,0,0,0.5);
            display: flex; flex-direction: column; padding: 40px; box-sizing: border-box;
        }

        /* Certificate Styles */
        .corner-shape { position: absolute; z-index: 0; }
        .tl-1 { top: 0; left: 0; width: 150px; height: 150px; background: var(--certificate-leaf); clip-path: polygon(0 0, 100% 0, 0 100%); }
        .tl-2 { top: 0; left: 20px; width: 200px; height: 200px; background: var(--certificate-forest); clip-path: polygon(0 0, 100% 0, 0 60%); z-index: -1; }
        .tr-1 { top: 0; right: 0; width: 180px; height: 180px; background: var(--certificate-leaf); clip-path: polygon(100% 0, 0 0, 100% 100%); }
        .tr-2 { top: 0; right: 0; width: 120px; height: 120px; background: #172d1c; clip-path: polygon(100% 0, 50% 0, 100% 50%); }
        .bl-1 { bottom: 0; left: 0; width: 150px; height: 150px; background: #172d1c; clip-path: polygon(0 100%, 100% 100%, 0 0%); }
        .bl-2 { bottom: 0; left: 0; width: 100px; height: 100px; background: var(--certificate-leaf); clip-path: polygon(0 100%, 50% 100%, 0 50%); z-index: 1; }
        .br-1 { bottom: 0; right: 0; width: 200px; height: 200px; background: var(--certificate-leaf); clip-path: polygon(100% 100%, 0 100%, 100% 0); }
        .br-2 { bottom: 0; right: 0; width: 250px; height: 100px; background: #ddd; clip-path: polygon(100% 100%, 80% 100%, 100% 80%); z-index: -1; }

        .content-layer { position: relative; z-index: 10; border: 2px solid #ccc; height: 100%; padding: 20px 50px; display: flex; flex-direction: column; align-items: center; text-align: center; }
        .header-logos { width: 100%; display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px; padding: 10px 10px 0 10px; }
        .logo-placeholder { height: 110px; flex: 1; display: flex; align-items: center; }
        .logo-left { justify-content: flex-start; } .logo-center { justify-content: center; } .logo-right { justify-content: flex-end; }
        .logo-placeholder img { height: 100%; width: auto; object-fit: contain; max-width: 280px; }

        .title-main { font-size: 3.5rem; font-weight: 700; color: #1f2937; letter-spacing: 2px; margin: 0; text-transform: uppercase; line-height: 1; }
        .title-sub { font-size: 1.2rem; letter-spacing: 4px; color: #4b5563; font-weight: 400; margin-top: 5px; text-transform: uppercase; }
        .presented-text { margin-top: 25px; font-size: 0.9rem; font-weight: 700; color: var(--certificate-forest); text-transform: uppercase; letter-spacing: 1px; }

        .student-name { font-family: 'Great Vibes', cursive; font-size: 4rem; color: #000; margin: 10px 0 15px 0; line-height: 1; padding: 0 20px; border-bottom: 2px solid #9ca3af; display: inline-block; min-width: 400px; }
        .body-text { font-family: 'Open Sans', sans-serif; font-size: 1.1rem; color: #374151; line-height: 1.6; margin: 0 auto; max-width: 90%; }
        .appreciation { font-size: 0.8rem; color: var(--text-grey); margin-top: 5px; font-style: italic; }

        .footer { margin-top: auto; width: 100%; display: flex; justify-content: space-between; align-items: flex-end; padding-top: 10px; }
        .signature-block { text-align: center; width: 300px; }
        .sig-placeholder { font-family: 'Great Vibes', cursive; font-size: 2rem; color: #1f2937; margin-bottom: 5px; }
        .sig-name { font-weight: 800; font-size: 0.9rem; color: var(--certificate-forest); text-transform: uppercase; border-top: 1px solid #ccc; padding-top: 5px; display: block; }
        .sig-title { font-size: 0.75rem; color: var(--text-grey); display: block; }
        .wreath-container { font-size: 3rem; color: var(--certificate-leaf); }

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

        @media print {
            @page { size: landscape; margin: 0; }
            body { margin: 0; padding: 0; background: white; }
            .page-container { margin: 0; border: none; box-shadow: none; page-break-after: always; width: 100vw; height: 100vh; }
            .no-print { display: none !important; }
        }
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
