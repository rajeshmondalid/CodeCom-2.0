<?php
require_once dirname(__DIR__) . '/Admin/config.php';
require dirname(__DIR__) . '/app/Volunteer/access.php';
$volunteer = requireVolunteer($pdo);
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
<header class="portal-heading">
    <h1>Volunteer dashboard</h1>
    <p><?= htmlspecialchars($volunteer['full_name']) ?> · <?= htmlspecialchars($volunteer['role_name']) ?></p>
</header>

<?php if (!$volunteer['permission_list']): ?>
    <article class="portal-empty">
        <h2>Your account is active</h2>
        <p>No features have been assigned yet. Please contact an administrator.</p>
    </article>
<?php else: ?>
    <?php if ($stats): ?>
        <section class="volunteer-stat-grid" aria-label="Workspace totals">
            <?php foreach ($stats as $feature => $total): ?>
                <a href="feature.php?name=<?= urlencode($feature) ?>">
                    <strong><?= number_format($total) ?></strong>
                    <span><?= htmlspecialchars($catalog[$feature][0]) ?></span>
                </a>
            <?php endforeach; ?>
        </section>
    <?php endif; ?>
    <h2 id="volunteer-quick-links">Quick links</h2>
    <section class="portal-feature-grid" aria-labelledby="volunteer-quick-links">
        <?php foreach ($volunteer['permission_list'] as $feature): ?>
            <a href="feature.php?name=<?= urlencode($feature) ?>" class="portal-feature-card">
                <strong><?= htmlspecialchars($catalog[$feature][0]) ?></strong>
                <span><?= htmlspecialchars($catalog[$feature][1]) ?></span>
            </a>
        <?php endforeach; ?>
    </section>
<?php endif; ?>
<?php require __DIR__ . '/partials/footer.php'; ?>
