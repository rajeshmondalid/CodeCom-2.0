<?php session_start(); ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <link rel="icon" type="image/webp" href="images/codecom-logo.webp">
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Exam attempt cancelled</title>
    <link rel="stylesheet" href="assets/css/theme.css?v=<?= substr(hash_file('sha256', __DIR__ . '/assets/css/theme.css'), 0, 12) ?>">
</head>
<body class="exam-cancelled">
  <main>
    <h1>Exam attempt cancelled</h1>
    <p>The exam was hidden twice. The first incident used your warning and the second ended the attempt.</p>
    <p><strong>Warnings: 1 of 1 · Incidents remaining: 0</strong></p>
    <p>Contact the exam administrator if you believe this was a mistake.</p>
    <a href="index.php">Return to dashboard</a>
  </main>
  <?php require __DIR__ . '/app/Site/help_reply_notification.php'; ?>
</body>
</html>
