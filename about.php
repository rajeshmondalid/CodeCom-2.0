<?php
session_start();
require_once __DIR__ . '/Admin/config.php';
require __DIR__ . '/app/Site/about_content.php';

try {
    $about = readAboutContent($pdo);
} catch (PDOException | JsonException $error) {
    if (!$error instanceof PDOException || (int) ($error->errorInfo[1] ?? 0) !== 1146) {
        error_log('About page content could not be loaded: ' . $error->getCode());
    }
    $about = defaultAboutContent();
}
$companyLinks = ['website' => ['Website', 'globe'], 'linkedin' => ['LinkedIn', 'linkedin'], 'instagram' => ['Instagram', 'instagram']];
$profileLinks = ['linkedin' => 'LinkedIn', 'instagram' => 'Instagram'];
$renderIcon = static function (string $icon): void {
    $paths = [
        'globe' => '<circle cx="12" cy="12" r="9"/><ellipse cx="12" cy="12" rx="4" ry="9"/><path d="M3 12h18"/>',
        'linkedin' => '<rect x="3" y="3" width="18" height="18" rx="3"/><path d="M8 11v6m0-10h.01M12 17v-6m0 2a2 2 0 0 1 4 0v4"/>',
        'instagram' => '<rect x="3" y="3" width="18" height="18" rx="5"/><circle cx="12" cy="12" r="4"/><path d="M17 7h.01"/>',
    ];
    ?>
    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor"
        stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><?= $paths[$icon] ?></svg>
    <?php
};
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($about['title']) ?></title>
    <link rel="icon" type="image/webp" href="images/codecom-logo.webp">
    <link rel="stylesheet" href="assets/css/theme.css?v=<?= substr(hash_file('sha256', __DIR__ . '/assets/css/theme.css'), 0, 12) ?>">
</head>
<body class="participant-about">
    <main class="container">
        <nav class="nav-bar" aria-label="Portal navigation">
            <a href="index.php" class="back-btn">&larr; Back to portal</a>
        </nav>

        <section class="hero" aria-labelledby="about-title">
            <img class="codecom-logo" src="images/codecom-logo.webp" alt="" width="180" height="60">
            <h1 id="about-title"><?= htmlspecialchars($about['title']) ?></h1>
            <p><?= nl2br(htmlspecialchars($about['description'])) ?></p>
            <?php if ($about['website'] !== '' || $about['linkedin'] !== '' || $about['instagram'] !== ''): ?>
                <div class="company-links">
                    <?php foreach ($companyLinks as $key => [$label, $icon]): ?>
                        <?php if ($about[$key] !== ''): ?>
                            <a href="<?= htmlspecialchars($about[$key]) ?>" target="_blank" rel="noopener noreferrer" class="social-link">
                                <?php $renderIcon($icon); ?><?= $label ?>
                            </a>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>

        <?php if ($about['organizers']): ?>
            <section aria-labelledby="about-organizers-title">
                <h2 class="section-title" id="about-organizers-title"><?= htmlspecialchars($about['organizers_title']) ?></h2>
                <div class="team-grid">
                    <?php foreach ($about['organizers'] as $organizer): ?>
                        <article class="team-card">
                            <?php if ($organizer['photo'] !== ''): ?>
                                <div class="profile-img-container">
                                    <img src="<?= htmlspecialchars($organizer['photo']) ?>" class="profile-img" alt="" width="80" height="80" loading="lazy">
                                </div>
                            <?php endif; ?>
                            <h3 class="name"><?= htmlspecialchars($organizer['name']) ?></h3>
                            <?php if ($organizer['bio'] !== ''): ?>
                                <p class="organizer-bio"><?= nl2br(htmlspecialchars($organizer['bio'])) ?></p>
                            <?php endif; ?>
                            <?php if ($organizer['linkedin'] !== '' || $organizer['instagram'] !== ''): ?>
                                <div class="card-socials">
                                    <?php foreach ($profileLinks as $key => $label): ?>
                                        <?php if ($organizer[$key] !== ''): ?>
                                            <a href="<?= htmlspecialchars($organizer[$key]) ?>" target="_blank" rel="noopener noreferrer" class="icon-btn <?= $key ?>"
                                                aria-label="<?= htmlspecialchars($organizer['name'] . ' on ' . $label) ?>">
                                                <?php $renderIcon($key); ?>
                                            </a>
                                        <?php endif; ?>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                        </article>
                    <?php endforeach; ?>
                </div>
            </section>
        <?php endif; ?>

        <footer class="about-footer">&copy; <?= date('Y') ?> HyprDevs Software Solutions. All rights reserved.</footer>
    </main>
    <?php require __DIR__ . '/app/Site/help_reply_notification.php'; ?>
</body>
</html>
