<?php
session_start();
require 'Admin/config.php';

// 1. Security & Validation
if (!isset($_GET['team_id']) || !isset($_GET['role'])) {
    die("Invalid Request: Missing parameters.");
}

$team_id = intval($_GET['team_id']);
$role = $_GET['role']; // 'leader', 'm1', 'm2', 'm3'

// 2. Fetch Team Data
$stmt = $pdo->prepare("SELECT * FROM teams WHERE id = ?");
$stmt->execute([$team_id]);
$team = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$team) {
    die("Team not found.");
}

// 3. Determine Student Name & Dept based on Role
$student_name = "";
$student_dept = "";

switch ($role) {
    case 'leader':
        $student_name = $team['ld_name'];
        $student_dept = $team['ld_dept'];
        break;
    case 'm1':
        $student_name = $team['m1_name'];
        $student_dept = $team['m1_dept'];
        break;
    case 'm2':
        $student_name = $team['m2_name'];
        $student_dept = $team['m2_dept'];
        break;
    case 'm3':
        $student_name = $team['m3_name'];
        $student_dept = $team['m3_dept'];
        break;
    default:
        die("Invalid Role.");
}

if (empty($student_name)) {
    die("No student found for this slot.");
}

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
    <link rel="icon" type="image/png" href="images/logo.png">
    <meta charset="UTF-8">
    <title>Certificate - <?= htmlspecialchars($student_name) ?></title>
    
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@700&family=Great+Vibes&family=Montserrat:wght@400;500;600;700&family=Open+Sans:wght@400;600&display=swap" rel="stylesheet">

    <style>
        :root {
            --certificate-forest: #1b5e20;
            --certificate-leaf: #6cc05e;
            --text-dark: #1f2937;
            --text-grey: #4b5563;
        }
        
        body { margin: 0; padding: 0; background: #e8eee6; font-family: 'Montserrat', sans-serif; }

        /* A4 Landscape Page Wrapper */
        .page-container {
            width: 1123px; height: 794px; /* Standard A4 Landscape */
            background: white; 
            position: relative; 
            overflow: hidden; 
            margin: 40px auto; 
            box-shadow: 0 10px 30px rgba(0,0,0,0.5);
            display: flex; flex-direction: column; padding: 40px; box-sizing: border-box;
        }

        /* --- DECORATIVE SHAPES (CORNERS) --- */
        .corner-shape { position: absolute; z-index: 0; }
        .tl-1 { top: 0; left: 0; width: 150px; height: 150px; background: var(--certificate-leaf); clip-path: polygon(0 0, 100% 0, 0 100%); }
        .tl-2 { top: 0; left: 20px; width: 200px; height: 200px; background: var(--certificate-forest); clip-path: polygon(0 0, 100% 0, 0 60%); z-index: -1; }
        
        .tr-1 { top: 0; right: 0; width: 180px; height: 180px; background: var(--certificate-leaf); clip-path: polygon(100% 0, 0 0, 100% 100%); }
        .tr-2 { top: 0; right: 0; width: 120px; height: 120px; background: #172d1c; clip-path: polygon(100% 0, 50% 0, 100% 50%); }
        
        .bl-1 { bottom: 0; left: 0; width: 150px; height: 150px; background: #172d1c; clip-path: polygon(0 100%, 100% 100%, 0 0%); }
        .bl-2 { bottom: 0; left: 0; width: 100px; height: 100px; background: var(--certificate-leaf); clip-path: polygon(0 100%, 50% 100%, 0 50%); z-index: 1; }
        
        .br-1 { bottom: 0; right: 0; width: 200px; height: 200px; background: var(--certificate-leaf); clip-path: polygon(100% 100%, 0 100%, 100% 0); }
        .br-2 { bottom: 0; right: 0; width: 250px; height: 100px; background: #ddd; clip-path: polygon(100% 100%, 80% 100%, 100% 80%); z-index: -1; }

        /* --- CONTENT LAYER --- */
        .content-layer { 
            position: relative; z-index: 10; 
            border: 2px solid #e5e7eb; 
            height: 100%; 
            padding: 20px 50px; 
            display: flex; flex-direction: column; align-items: center; text-align: center; 
        }

        /* --- LOGOS --- */
        .header-logos { width: 100%; display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px; height: 100px; }
        .logo-placeholder { height: 100%; flex: 1; display: flex; align-items: center; }
        .logo-left { justify-content: flex-start; } .logo-center { justify-content: center; } .logo-right { justify-content: flex-end; }
        .logo-placeholder img { height: 100%; width: auto; object-fit: contain; max-width: 250px; }

        /* --- TITLES --- */
        .title-main { font-size: 3.5rem; font-weight: 700; color: #1f2937; letter-spacing: 2px; margin: 0; text-transform: uppercase; line-height: 1; font-family: 'Cinzel', serif; }
        .title-sub { font-size: 1.2rem; letter-spacing: 4px; color: #4b5563; font-weight: 400; margin-top: 5px; text-transform: uppercase; }
        .presented-text { margin-top: 25px; font-size: 0.9rem; font-weight: 700; color: var(--certificate-forest); text-transform: uppercase; letter-spacing: 1px; }

        /* --- STUDENT NAME --- */
        .student-name { 
            font-family: 'Great Vibes', cursive; 
            font-size: 4rem; 
            color: #000; 
            margin: 10px 0 15px 0; 
            line-height: 1.2; 
            padding: 0 40px; 
            border-bottom: 2px solid #9ca3af; 
            display: inline-block; 
            min-width: 400px; 
        }

        .body-text { font-family: 'Open Sans', sans-serif; font-size: 1.1rem; color: #374151; line-height: 1.6; margin: 0 auto; max-width: 90%; }
        .appreciation { font-size: 0.8rem; color: var(--text-grey); margin-top: 5px; font-style: italic; }

        /* --- FOOTER & SIGNATURES --- */
        .footer { margin-top: auto; width: 100%; display: flex; justify-content: space-between; align-items: flex-end; padding-top: 20px; }
        
        .signature-block { text-align: center; width: 300px; display: flex; flex-direction: column; align-items: center; justify-content: flex-end; }
        .sig-placeholder { font-family: 'Great Vibes', cursive; font-size: 2rem; color: #1f2937; margin-bottom: 5px; opacity: 0.5; }
        .sig-img { max-height: 60px; width: auto; display: block; margin-bottom: 5px; }
        
        .sig-name { font-weight: 800; font-size: 0.9rem; color: var(--certificate-forest); text-transform: uppercase; border-top: 1px solid #ccc; padding-top: 5px; display: block; width: 100%; }
        .sig-title { font-size: 0.75rem; color: var(--text-grey); display: block; width: 100%; }
        
        .wreath-container { font-size: 3rem; color: var(--certificate-leaf); display: flex; align-items: center; justify-content: center; width: 100px;}

        /* --- PRINT BUTTON --- */
        .no-print { position: fixed; top: 20px; right: 20px; z-index: 9999; }
        .print-btn { background: #2e7d32; color: white; border: none; padding: 15px 30px; font-size: 16px; font-weight: bold; border-radius: 8px; cursor: pointer; box-shadow: 0 4px 10px rgba(0,0,0,0.3); transition: 0.2s; }
        .print-btn:hover { background: #1b5e20; transform: translateY(-2px); }

        /* --- PRINT MEDIA QUERY (Crucial for Colors) --- */
        @media print {
            @page { size: landscape; margin: 0; }
            body { margin: 0; padding: 0; background: white; }
            
            /* FORCE BACKGROUND GRAPHICS */
            * { -webkit-print-color-adjust: exact !important; print-color-adjust: exact !important; }
            
            .page-container { 
                width: 100vw; height: 100vh; 
                margin: 0; border: none; box-shadow: none; 
                page-break-after: always; 
            }
            .no-print { display: none !important; }
        }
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
