<?php
require_once dirname(__DIR__) . '/Admin/config.php';
require dirname(__DIR__) . '/app/Volunteer/access.php';
require dirname(__DIR__) . '/app/Volunteer/certificate_attendance.php';
$volunteer = requireVolunteer($pdo);
$certificateStatus = null;
try {
    $certificateStatus = volunteerCertificateAttendance($pdo, (int) $volunteer['id']);
} catch (PDOException $exception) {
    error_log('Volunteer certificate status unavailable: ' . $exception->getCode());
}
$catalog = volunteerFeatureCatalog();
$pageTitle = 'Volunteer dashboard';
$statTables = [
    'teams' => 'teams',
    'submissions' => 'submissions',
    'questions' => 'questions',
    'exams' => 'exams',
];
$stats = [];
foreach (array_intersect_key($statTables, $volunteer['grants']) as $feature => $table) {
    try {
        $stats[$feature] = (int) $pdo->query("SELECT COUNT(*) FROM $table")->fetchColumn();
    } catch (PDOException $exception) {
        error_log('Volunteer dashboard count unavailable: ' . $feature . ' (' . $exception->getCode() . ')');
    }
}
unset($feature);
require __DIR__ . '/partials/header.php';
?>
<header class="workspace-hero">
    <div>
        <p><?= htmlspecialchars($volunteer['full_name']) ?> · <?= htmlspecialchars($volunteer['role_name']) ?></p>
        <h1>Volunteer workspace</h1>
    </div>
</header>

<article>
    <h2>Organizer certificate</h2>
    <?php if ($certificateStatus === 'present'): ?>
        <p>Attendance verified. Open your certificate to print it or save it as a PDF.</p>
        <a class="site-button" href="../print_organizer_certificate.php">Open certificate</a>
    <?php elseif ($certificateStatus === 'absent'): ?>
        <p>Your attendance was marked not present.</p>
    <?php elseif ($certificateStatus === null): ?>
        <p>Certificate status is temporarily unavailable.</p>
    <?php else: ?>
        <p>Your certificate will be available once an administrator verifies your attendance.</p>
    <?php endif; ?>
</article>

<?php if (!$volunteer['permission_list']): ?>
    <article class="portal-empty">
        <h2>Your account is active</h2>
        <p>No features have been assigned yet. Please contact an administrator.</p>
    </article>
<?php else: ?>
    <?php if ($stats): ?>
        <section class="workspace-stats" aria-label="Workspace totals">
            <?php foreach ($stats as $feature => $total): ?>
                <a href="feature.php?name=<?= urlencode($feature) ?>">
                    <span><?= htmlspecialchars($catalog[$feature][0]) ?></span>
                    <strong><?= number_format($total) ?></strong>
                </a>
            <?php endforeach; ?>
        </section>
    <?php endif; ?>
    <h2 id="volunteer-quick-links" class="workspace-section-title">Assigned features</h2>
    <section class="portal-feature-grid" aria-labelledby="volunteer-quick-links">
        <?php foreach ($volunteer['permission_list'] as $feature): ?>
            <a href="feature.php?name=<?= urlencode($feature) ?>" class="portal-feature-card">
                <strong><?= htmlspecialchars($catalog[$feature][0]) ?></strong>
                <span><?= htmlspecialchars($catalog[$feature][1]) ?></span>
                <span class="access-level"><?= implode(' · ', array_map('ucfirst', array_intersect(volunteerFeatureActions($feature), $volunteer['grants'][$feature]))) ?></span>
            </a>
        <?php endforeach; ?>
    </section>
<?php endif; ?>
<?php require __DIR__ . '/partials/footer.php'; ?>
