<?php $navigationFeatures = volunteerFeatureCatalog(); ?>
<!DOCTYPE html>
<html lang="en" data-theme="light" class="shared-admin volunteer-portal">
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
<?php
$workspaceRole = $volunteer['role_name'] ?: 'Volunteer';
$workspaceCurrent = $feature ?? 'overview';
$workspaceGroups = ['Volunteer workspace' => [['Overview', 'index.php', ['overview']]]];
foreach ($volunteer['permission_list'] as $navigationFeature) {
    $workspaceGroups['Assigned features'][] = [
        $navigationFeatures[$navigationFeature][0],
        'feature.php?name=' . urlencode($navigationFeature),
        [$navigationFeature],
    ];
}
require dirname(__DIR__, 2) . '/app/Site/workspace_navigation.php';
?>
<main class="volunteer-main">
