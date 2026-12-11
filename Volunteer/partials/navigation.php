<?php
require dirname(__DIR__, 2) . '/Admin/partials/sidebar-style.php';
$navigationFeatures = volunteerFeatureCatalog();
$workspaceRole = $volunteer['role_name'] ?: 'Volunteer';
$workspaceCurrent = $feature ?? 'overview';
$workspaceGroups = ['Competition' => [['Overview', 'index.php', ['overview']]]];
foreach (volunteerFeatureGroups() as $group => $features) {
    foreach (array_intersect($features, $volunteer['permission_list']) as $navigationFeature) {
        $workspaceGroups[$group][] = [
            $navigationFeatures[$navigationFeature][0],
            'feature.php?name=' . urlencode($navigationFeature),
            [$navigationFeature],
        ];
    }
}
require dirname(__DIR__, 2) . '/app/Site/workspace_navigation.php';
