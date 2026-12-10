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
    ['Volunteer applications', 'volunteers.php', ['volunteers.php']],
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
<style>
    body { padding-left: 260px !important; }
    .admin-sidebar {
        position: fixed;
        z-index: 1000;
        inset: 0 auto 0 0;
        display: flex;
        flex-direction: column;
        width: 244px;
        height: 100vh;
        height: 100dvh;
        padding: 1.15rem .8rem .85rem;
        border-right: 1px solid #263244;
        background: #111827;
        color: #cbd5e1;
        font: 500 .9rem/1.35 Inter, system-ui, sans-serif;
    }
    .admin-sidebar-brand {
        display: flex;
        align-items: center;
        gap: .7rem;
        min-height: 3.2rem;
        margin: 0 .4rem 1.5rem;
        color: #f8fafc;
        text-decoration: none;
    }
    .admin-sidebar-mark {
        display: grid;
        flex: none;
        place-items: center;
        width: 2.25rem;
        height: 2.25rem;
        border-radius: .65rem;
        background: #2563eb;
        color: white;
        font-size: .75rem;
        font-weight: 750;
        letter-spacing: -.04em;
    }
    .admin-sidebar-brand-copy { display: grid; gap: .1rem; }
    .admin-sidebar-brand-copy strong { font-size: .98rem; letter-spacing: -.02em; }
    .admin-sidebar-brand-copy small {
        color: #94a3b8;
        font-size: .65rem;
        font-weight: 700;
        letter-spacing: .12em;
    }
    .admin-sidebar-label {
        margin: 0 .65rem .5rem;
        color: #7c8ba1;
        font-size: .67rem;
        font-weight: 700;
        letter-spacing: .1em;
        text-transform: uppercase;
    }
    .admin-sidebar nav {
        display: flex;
        flex: 1;
        flex-direction: column;
        gap: .18rem;
        min-height: 0;
        min-width: 0;
        margin: 0;
        overflow-y: auto;
    }
    .admin-sidebar nav a,
    .admin-sidebar summary,
    .admin-sidebar-footer a {
        display: flex;
        align-items: center;
        min-height: 2.55rem;
        padding: .55rem .7rem;
        border: 0;
        border-radius: .5rem;
        background: transparent;
        color: #cbd5e1;
        font-size: .87rem;
        font-weight: 550;
        text-decoration: none;
        white-space: nowrap;
        cursor: pointer;
        transition: background-color .15s ease, color .15s ease;
    }
    .admin-sidebar nav a:hover,
    .admin-sidebar summary:hover,
    .admin-sidebar-footer a:hover {
        background: #1f2937;
        color: #f8fafc;
    }
    .admin-sidebar nav a.admin-sidebar-active,
    .admin-sidebar summary.admin-sidebar-active {
        background: #172554;
        color: #bfdbfe;
        font-weight: 650;
    }
    .admin-sidebar nav a.admin-sidebar-active {
        box-shadow: inset 3px 0 #60a5fa;
    }
    .admin-sidebar-more summary {
        justify-content: space-between;
        list-style: none;
    }
    .admin-sidebar-more summary::-webkit-details-marker { display: none; }
    .admin-sidebar-more summary::after {
        width: .4rem;
        height: .4rem;
        margin: 0 .2rem .2rem 0;
        border-right: 1.5px solid currentColor;
        border-bottom: 1.5px solid currentColor;
        content: "";
        transform: rotate(45deg);
        transition: transform .15s ease;
    }
    .admin-sidebar-more[open] summary::after {
        margin-bottom: 0;
        transform: rotate(225deg);
    }
    .admin-sidebar-subnav {
        display: grid;
        gap: .1rem;
        margin: .15rem 0 .35rem .65rem;
        padding-left: .5rem;
        border-left: 1px solid #263244;
    }
    .admin-sidebar-subnav a { min-height: 2.3rem !important; font-size: .82rem !important; }
    .admin-sidebar-footer {
        display: grid;
        gap: .18rem;
        margin-top: .8rem;
        padding-top: .75rem;
        border-top: 1px solid #263244;
    }
    .admin-sidebar-footer a { min-height: 2.35rem; font-size: .82rem; }
    .admin-sidebar-footer a:last-child { color: #fca5a5; }
    @media (max-width: 760px) {
        body { padding-left: 0 !important; padding-bottom: 76px !important; }
        .admin-sidebar {
            inset: auto 0 0;
            flex-direction: row;
            width: 100%;
            height: 68px;
            padding: .35rem;
            border-top: 1px solid #263244;
            border-right: 0;
        }
        .admin-sidebar-brand, .admin-sidebar-label { display: none; }
        .admin-sidebar nav {
            flex-direction: row;
            align-items: center;
            gap: .15rem;
            overflow-x: auto;
            overflow-y: hidden;
        }
        .admin-sidebar nav a,
        .admin-sidebar summary {
            flex: none;
            min-height: 44px;
            padding: .55rem .65rem;
            font-size: .78rem;
        }
        .admin-sidebar nav a.admin-sidebar-active { box-shadow: inset 0 -3px #60a5fa; }
        .admin-sidebar-subnav {
            display: flex;
            flex-direction: row;
            gap: .15rem;
            margin: 0;
            padding: 0;
            border: 0;
        }
        .admin-sidebar-subnav a { flex: none; }
        .admin-sidebar-footer {
            display: flex;
            flex: none;
            gap: .1rem;
            margin: 0 0 0 .2rem;
            padding: 0 0 0 .2rem;
            border-top: 0;
            border-left: 1px solid #263244;
        }
        .admin-sidebar-footer a { min-height: 44px; padding: .4rem; font-size: .73rem; }
    }
    @media print {
        body { padding: 0 !important; }
        .admin-sidebar { display: none !important; }
    }
</style>
<aside class="admin-sidebar" aria-label="Admin navigation">
    <a class="admin-sidebar-brand" href="index.php">
        <span class="admin-sidebar-mark" aria-hidden="true">CC</span>
        <span class="admin-sidebar-brand-copy"><strong>CodeCom</strong><small>ADMIN PORTAL</small></span>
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
        <a href="volunteers.php">Manage volunteer access</a>
        <a href="../index.php">Participant portal</a>
        <a href="logout.php">Sign out</a>
    </div>
</aside>
