<?php
require_once dirname(__DIR__) . '/Admin/config.php';
require dirname(__DIR__) . '/app/Volunteer/access.php';
$volunteer = requireVolunteer($pdo);
$catalog = volunteerFeatureCatalog();
$pageTitle = 'Volunteer dashboard';
require __DIR__ . '/partials/header.php';
?>
<header class="portal-heading">
    <p class="portal-eyebrow"><?= htmlspecialchars($volunteer['role_name']) ?></p>
    <h1>Welcome, <?= htmlspecialchars(explode(' ', trim($volunteer['full_name']))[0]) ?></h1>
    <p>Your workspace only shows features assigned to you by an administrator.</p>
</header>

<?php if (!$volunteer['permission_list']): ?>
    <article class="portal-empty">
        <h2>Your account is active</h2>
        <p>No features have been assigned yet. Please contact an administrator.</p>
    </article>
<?php else: ?>
    <section class="portal-feature-grid" aria-label="Assigned features">
        <?php foreach ($volunteer['permission_list'] as $feature): ?>
            <a href="feature.php?name=<?= urlencode($feature) ?>" class="portal-feature-card">
                <small>Assigned feature</small>
                <strong><?= htmlspecialchars($catalog[$feature][0]) ?></strong>
                <span><?= htmlspecialchars($catalog[$feature][1]) ?></span>
            </a>
        <?php endforeach; ?>
    </section>
<?php endif; ?>
<?php require __DIR__ . '/partials/footer.php'; ?>
