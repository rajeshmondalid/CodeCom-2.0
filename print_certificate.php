<?php
session_start();
require 'Admin/config.php';
require __DIR__ . '/app/Site/certificate_attendance.php';
header('Cache-Control: no-store');

// 1. Security & Validation
if (!isset($_GET['team_id']) || !isset($_GET['role'])) {
    die("Invalid Request: Missing parameters.");
}

$team_id = filter_input(INPUT_GET, 'team_id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$role = $_GET['role'];
if (!$team_id || !is_string($role)) {
    http_response_code(400);
    exit('Invalid certificate request.');
}
if (empty($_SESSION['admin_email']) && (empty($_SESSION['team_id']) || (int) $_SESSION['team_id'] !== $team_id)) {
    http_response_code(403);
    exit('Sign in with the team that owns this certificate.');
}

// 2. Fetch Team Data
$stmt = $pdo->prepare("SELECT * FROM teams WHERE id = ?");
$stmt->execute([$team_id]);
$team = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$team) {
    die("Team not found.");
}

// 3. Determine Student Name & Dept based on Role
try {
    $attendance = loadCertificateAttendance($pdo, $team_id);
} catch (PDOException $exception) {
    http_response_code(503);
    exit('Certificate attendance is temporarily unavailable.');
}
$member = certificateRoster($team, $attendance[$team_id] ?? [])[$role] ?? null;
if (!$member) {
    http_response_code(404);
    exit('No participant found for this roster slot.');
}
if ($member['status'] !== 'present') {
    http_response_code(403);
    exit(CERTIFICATE_ATTENDANCE_LABELS[$member['status']] . '.');
}
$student_name = $member['name'];
$student_dept = $member['dept'];

// 4. Fetch Certificate Configuration (From Admin Panel)
$cert = $pdo->query("SELECT * FROM certificate_config WHERE id = 1")->fetch(PDO::FETCH_ASSOC);

// Fallback defaults if DB is empty
if(!$cert) {
    $cert = [
        'title_main' => 'Certificate',
        'title_sub' => 'of Achievement',
        'event_name' => 'CODECOM',
        'organizer_name' => 'Organization Name',
        'event_date' => date('Y'),
        'event_place' => 'City',
        'logo_left' => '', 'logo_center' => '', 'logo_right' => ''
    ];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <link rel="icon" type="image/webp" href="images/codecom-logo.webp">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Certificate - <?= htmlspecialchars($student_name) ?></title>
    
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@700&family=Great+Vibes&family=Montserrat:wght@400;500;600;700&family=Open+Sans:wght@400;600&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="assets/css/certificate.css?v=<?= substr(hash_file('sha256', __DIR__ . '/assets/css/certificate.css'), 0, 12) ?>">
    <style>

        /* --- PRINT BUTTON --- */
        .no-print { position: fixed; top: 20px; right: 20px; z-index: 9999; }
        .print-btn { background: #2e7d32; color: white; border: none; padding: 15px 30px; font-size: 16px; font-weight: bold; border-radius: 8px; cursor: pointer; box-shadow: 0 4px 10px rgba(0,0,0,0.3); transition: 0.2s; }
        .print-btn:hover { background: #1b5e20; transform: translateY(-2px); }

        /* --- PRINT MEDIA QUERY (Crucial for Colors) --- */
    </style>
</head>
<body>

    <div class="no-print">
        <button onclick="window.print()" class="print-btn">
            PRINT CERTIFICATE
        </button>
    </div>

    <div class="page-container">
        <div class="corner-shape tl-1"></div><div class="corner-shape tl-2"></div>
        <div class="corner-shape tr-1"></div><div class="corner-shape tr-2"></div>
        <div class="corner-shape bl-1"></div><div class="corner-shape bl-2"></div>
        <div class="corner-shape br-1"></div><div class="corner-shape br-2"></div>

        <div class="content-layer">
            
            <div class="header-logos">
                <div class="logo-placeholder logo-left">
                    <?php if($cert['logo_left']) echo '<img src="'.htmlspecialchars($cert['logo_left']).'" alt="Logo L">'; ?>
                </div>
                <div class="logo-placeholder logo-center">
                    <?php if($cert['logo_center']) echo '<img src="'.htmlspecialchars($cert['logo_center']).'" alt="Logo C">'; ?>
                </div>
                <div class="logo-placeholder logo-right">
                    <?php if($cert['logo_right']) echo '<img src="'.htmlspecialchars($cert['logo_right']).'" alt="Logo R">'; ?>
                </div>
            </div>

            <h1 class="title-main"><?= htmlspecialchars($cert['title_main']) ?></h1>
            <div class="title-sub"><?= htmlspecialchars($cert['title_sub']) ?></div>
            
            <div class="presented-text">This Certificate is Presented To</div>
            
            <div class="student-name"><?= htmlspecialchars($student_name) ?></div>

            <p class="body-text">
                for Participating in the <strong><?= htmlspecialchars($cert['event_name']) ?></strong> Coding Competition, organized by <br>
                <strong><?= htmlspecialchars($cert['organizer_name']) ?></strong>, as a 
                <span style="border-bottom:1px solid #000; padding:0 10px; font-weight:700;"><?= htmlspecialchars($student_dept) ?></span> student, held on <br>
                <strong><?= htmlspecialchars($cert['event_date']) ?></strong> at <strong><?= htmlspecialchars($cert['event_place']) ?></strong>.
            </p>
            <div class="appreciation">we appreciate his/her achievement</div>

            <div class="footer">
                
                <div class="signature-block">
                    <?php if(!empty($cert['sig1_image'])): ?>
                        <img src="<?= htmlspecialchars($cert['sig1_image']) ?>" class="sig-img" alt="Sig">
                    <?php else: ?>
                        <div class="sig-placeholder">Signature</div>
                    <?php endif; ?>
                    <span class="sig-name"><?= htmlspecialchars($cert['sig1_name']) ?></span>
                    <span class="sig-title"><?= htmlspecialchars($cert['sig1_title']) ?></span>
                </div>

                <?php if(!empty($cert['sig3_name'])): ?>
                    <div class="signature-block">
                        <?php if(!empty($cert['sig3_image'])): ?>
                            <img src="<?= htmlspecialchars($cert['sig3_image']) ?>" class="sig-img" alt="Sig">
                        <?php else: ?>
                            <div class="sig-placeholder">Signature</div>
                        <?php endif; ?>
                        <span class="sig-name"><?= htmlspecialchars($cert['sig3_name']) ?></span>
                        <span class="sig-title"><?= htmlspecialchars($cert['sig3_title']) ?></span>
                    </div>
                <?php else: ?>
                    <div class="wreath-container"><span>&#127894;</span></div>
                <?php endif; ?>

                <div class="signature-block">
                    <?php if(!empty($cert['sig2_image'])): ?>
                        <img src="<?= htmlspecialchars($cert['sig2_image']) ?>" class="sig-img" alt="Sig">
                    <?php else: ?>
                        <div class="sig-placeholder">Signature</div>
                    <?php endif; ?>
                    <span class="sig-name"><?= htmlspecialchars($cert['sig2_name']) ?></span>
                    <span class="sig-title"><?= htmlspecialchars($cert['sig2_title']) ?></span>
                </div>

            </div>
        </div>
    </div>

</body>
</html>
