<!DOCTYPE html>
<html lang="en">
<head>
    <link rel="icon" type="image/webp" href="images/codecom-logo.webp">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Certificate - <?= htmlspecialchars($student_name) ?></title>
    
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Great+Vibes&family=Montserrat:wght@400;500;600;700&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="assets/css/certificate.css?v=<?= substr(hash_file('sha256', dirname(__DIR__, 2) . '/assets/css/certificate.css'), 0, 12) ?>">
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
            Print or save as PDF
        </button>
    </div>

    <?php require __DIR__ . '/certificate_template.php'; ?>
</body>
</html>
