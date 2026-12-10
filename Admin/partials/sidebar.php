<?php
$currentAdminPage = basename($_SERVER['SCRIPT_NAME'] ?? '');
$primaryAdminNavigation = [
    ['Dashboard', 'index.php', ['index.php']],
    ['Teams', 'teams.php', ['teams.php', 'add_team.php', 'edit_team.php', 'team_view.php']],
    ['Exams', 'exams.php', ['exams.php', 'add_exam.php', 'edit_exam.php', 'delete_exam.php']],
    ['Questions', 'questions.php', ['questions.php', 'add_question.php', 'edit_question.php', 'delete_questions.php']],
    ['Submissions', 'submissions.php', ['submissions.php', 'viewsubmission.php', 'export_data.php']],
    ['Queries', 'queries.php', ['queries.php']],
    ['Results', 'results.php', ['results.php', 'add_result.php', 'edit_results.php']],
];
$additionalAdminNavigation = [
    ['Activities & attempts', 'exam_activity.php', ['exam_activity.php', 'delete_attempt.php']],
    ['Volunteers', 'volunteers.php', ['volunteers.php', 'edit_volunteer.php']],
    ['Notices', 'manage_notices.php', ['manage_notices.php']],
    ['Certificates', 'manage_certificates.php', ['manage_certificates.php', 'print_bulk.php']],
    ['Certificate settings', 'certificate_settings.php', ['certificate_settings.php']],
    ['Website settings', 'settings.php', ['settings.php']],
];
$isAdditionalPage = false;
foreach ($additionalAdminNavigation as $item) {
    if (in_array($currentAdminPage, $item[2], true)) {
        $isAdditionalPage = true;
        break;
    }
}
?>
<?php require __DIR__ . '/sidebar-style.php'; ?>
<aside class="admin-sidebar" aria-label="Admin navigation">
    <a class="admin-sidebar-brand" href="index.php">
        <img class="codecom-logo" src="../images/logo.png" alt="CodeCom" width="168" height="56">
        <span class="admin-sidebar-brand-copy"><small>ADMIN PORTAL</small></span>
    </a>
    <p class="admin-sidebar-label">Workspace</p>
    <nav aria-label="Admin pages">
        <?php foreach ($primaryAdminNavigation as [$label, $href, $activePages]):
            $isActive = in_array($currentAdminPage, $activePages, true);
        ?>
            <a href="<?= htmlspecialchars($href) ?>" class="<?= $isActive ? 'admin-sidebar-active' : '' ?>"
                <?= $isActive ? 'aria-current="page"' : '' ?>><?= htmlspecialchars($label) ?></a>
        <?php endforeach; ?>
        <details class="admin-sidebar-more" <?= $isAdditionalPage ? 'open' : '' ?>>
            <summary class="<?= $isAdditionalPage ? 'admin-sidebar-active' : '' ?>">More</summary>
            <div class="admin-sidebar-subnav">
                <?php foreach ($additionalAdminNavigation as [$label, $href, $activePages]):
                    $isActive = in_array($currentAdminPage, $activePages, true);
                ?>
                    <a href="<?= htmlspecialchars($href) ?>" class="<?= $isActive ? 'admin-sidebar-active' : '' ?>"
                        <?= $isActive ? 'aria-current="page"' : '' ?>><?= htmlspecialchars($label) ?></a>
                <?php endforeach; ?>
            </div>
        </details>
    </nav>
    <div class="admin-sidebar-footer">
        <a href="../index.php">Participant portal</a>
        <a href="logout.php">Sign out</a>
    </div>
</aside>
