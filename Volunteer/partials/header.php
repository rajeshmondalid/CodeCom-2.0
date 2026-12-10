<?php $catalog = volunteerFeatureCatalog(); ?>
<!DOCTYPE html>
<html lang="en" data-theme="dark" class="shared-admin volunteer-portal">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= htmlspecialchars($pageTitle ?? 'Volunteer portal') ?> // CodeCom</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@picocss/pico@2/css/pico.min.css">
    <link rel="stylesheet" href="../assets/css/theme.css">
</head>
<body>
<aside class="volunteer-sidebar">
    <a class="volunteer-brand" href="index.php"><span>CC</span><strong>Volunteer portal</strong></a>
    <div class="volunteer-account">
        <strong><?= htmlspecialchars($volunteer['full_name']) ?></strong>
        <small><?= htmlspecialchars($volunteer['role_name']) ?></small>
    </div>
    <nav aria-label="Volunteer features">
        <a href="index.php" <?= basename($_SERVER['SCRIPT_NAME']) === 'index.php' ? 'aria-current="page"' : '' ?>>Overview</a>
        <?php foreach ($volunteer['permission_list'] as $feature): ?>
            <a href="feature.php?name=<?= urlencode($feature) ?>" <?= ($_GET['name'] ?? '') === $feature ? 'aria-current="page"' : '' ?>>
                <?= htmlspecialchars($catalog[$feature][0]) ?>
            </a>
        <?php endforeach; ?>
    </nav>
    <a class="volunteer-signout" href="../Admin/logout.php">Sign out</a>
</aside>
<main class="volunteer-main">
