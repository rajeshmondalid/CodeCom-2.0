<?php
$signatures = [];
foreach (['sig1', 'sig3', 'sig2'] as $slot) {
    $image = trim($cert[$slot . '_image'] ?? '');
    if ($image === '') {
        continue;
    }
    $signatures[] = [
        'image' => $image,
        'name' => trim($cert[$slot . '_name'] ?? ''),
        'title' => trim($cert[$slot . '_title'] ?? ''),
    ];
}
?>
<?php if ($signatures): ?>
    <div class="footer">
        <?php foreach ($signatures as $signature): ?>
            <div class="signature-block">
                <img src="<?= htmlspecialchars($signature['image']) ?>" class="sig-img" alt="Signature">
                <?php if ($signature['name'] !== ''): ?>
                    <span class="sig-name"><?= htmlspecialchars($signature['name']) ?></span>
                <?php endif; ?>
                <?php if ($signature['title'] !== ''): ?>
                    <span class="sig-title"><?= htmlspecialchars($signature['title']) ?></span>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
