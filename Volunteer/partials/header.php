<!DOCTYPE html>
<html lang="en" data-theme="light" class="shared-admin volunteer-portal">
<head>
    <link rel="icon" type="image/webp" href="../images/codecom-logo.webp">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= htmlspecialchars($pageTitle ?? 'Volunteer portal') ?> // CodeCom</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@picocss/pico@2/css/pico.min.css">
    <link rel="stylesheet" href="../assets/css/theme.css?v=<?= substr(hash_file('sha256', dirname(__DIR__, 2) . '/assets/css/theme.css'), 0, 12) ?>">
</head>
<body>
<?php require __DIR__ . '/navigation.php'; ?>
<main class="volunteer-main">
