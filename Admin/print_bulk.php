<?php
// 1. CONFIGURATION
$batch_size = 20; // Number of teams per batch (Prevent browser crash)

session_start();
include 'config.php';
require dirname(__DIR__) . '/app/Site/certificate_attendance.php';
require dirname(__DIR__) . '/app/Site/certificate_qr.php';
header('Cache-Control: no-store');

// 2. Security Check
if (!isset($_SESSION['admin_email'])) {
    die("Access Denied");
}

// 3. Handle Batching
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
if ($page < 1) $page = 1;
try {
    $attendance = loadCertificateAttendance($pdo);
    $rosters = [];
    $candidates = $pdo->query("SELECT t.* FROM teams t WHERE EXISTS (
        SELECT 1 FROM certificate_attendance a WHERE a.team_id = t.id AND a.attendance_status = 'present'
    ) ORDER BY t.id");
    foreach ($candidates as $team) {
        $roster = certificateRoster($team, $attendance[$team['id']] ?? []);
        $members = array_filter($roster,
            static fn ($member) => $member['status'] === 'present');
        if ($members) {
            $rosters[] = ['id' => $team['id'], 'name' => $team['team_name'], 'roster' => $roster, 'members' => $members];
        }
    }
} catch (PDOException $e) {
    http_response_code(503);
    exit('Certificate attendance is temporarily unavailable.');
}

$total_teams = count($rosters);
if ($total_teams === 0) {
    die("<div style='text-align:center; padding:50px; font-family:sans-serif;'>
            <h2>No verified attendance yet</h2>
            <p>Mark participants present before printing certificates.</p>
         </div>");
}
$total_pages = (int) ceil($total_teams / $batch_size);
$page = min($page, $total_pages);
$offset = ($page - 1) * $batch_size;
$batch = array_slice($rosters, $offset, $batch_size);
$cert = $pdo->query('SELECT * FROM certificate_config WHERE id = 1')->fetch(PDO::FETCH_ASSOC) ?: [];
$certificateResults = certificateExamResults($pdo);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <link rel="icon" type="image/webp" href="../images/codecom-logo.webp">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Bulk Print (Page <?= $page ?>)</title>
    
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Great+Vibes&family=Montserrat:wght@400;500;600;700&display=swap" rel="stylesheet">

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
            <span style="font-size:0.8rem; color:#8b949e; margin-left:10px;">(Printing Teams <?= $offset + 1 ?> - <?= $offset + count($batch) ?>)</span>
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
    foreach ($batch as $team):
        foreach ($team['members'] as $m):
            $student_name = $m['name'];
            $student_dept = $m['dept'];
            $certificateQr = certificateQrImage(certificateQrPayload($cert, $m, $team, $certificateResults));
    ?>

    <?php require dirname(__DIR__) . '/app/Site/certificate_template.php'; ?>
    <?php endforeach; ?>
    <?php endforeach; ?>

</body>
</html>
