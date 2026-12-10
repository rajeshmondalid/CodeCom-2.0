<?php $navigationFeatures = volunteerFeatureCatalog(); ?>
<!DOCTYPE html>
<html lang="en" data-theme="dark" class="shared-admin volunteer-portal">
<head>
    <link rel="icon" type="image/png" href="../images/logo.png">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= htmlspecialchars($pageTitle ?? 'Volunteer portal') ?> // CodeCom</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@picocss/pico@2/css/pico.min.css">
    <link rel="stylesheet" href="../assets/css/theme.css">
    <?php require dirname(__DIR__, 2) . '/Admin/partials/sidebar-style.php'; ?>
</head>
<body>
<aside class="admin-sidebar" aria-label="Volunteer navigation">
    <a class="admin-sidebar-brand" href="index.php">
        <img class="codecom-logo" src="../images/logo.png" alt="CodeCom" width="168" height="56">
        <span class="admin-sidebar-brand-copy"><small>VOLUNTEER PORTAL</small></span>
    </a>
    <p class="admin-sidebar-label">Workspace</p>
    <nav aria-label="Volunteer features">
        <a href="index.php" <?= basename($_SERVER['SCRIPT_NAME']) === 'index.php' ? 'aria-current="page"' : '' ?>>Dashboard</a>
        <?php foreach ($volunteer['permission_list'] as $navigationFeature): ?>
            <a href="feature.php?name=<?= urlencode($navigationFeature) ?>" <?= ($feature ?? null) === $navigationFeature ? 'aria-current="page"' : '' ?>>
                <?= htmlspecialchars($navigationFeatures[$navigationFeature][0]) ?>
            </a>
        <?php endforeach; ?>
    </nav>
    <div class="admin-sidebar-footer">
        <a href="../index.php">Participant portal</a>
        <a href="../Admin/logout.php">Sign out</a>
    </div>
</aside>
<main class="volunteer-main">
