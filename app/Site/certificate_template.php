<?php
$subtitle = trim($cert['title_sub'] ?? 'of Achievement');
$event = trim($cert['event_name'] ?? '');
$organizer = trim($cert['organizer_name'] ?? '');
$details = array_filter([
    trim($student_dept),
    trim($cert['event_date'] ?? ''),
    trim($cert['event_place'] ?? ''),
], static fn ($detail) => $detail !== '');
?>
<section class="page-container">
    <div class="certificate-frame" aria-hidden="true"></div>
    <div class="content-layer">
        <header class="certificate-heading">
            <div class="header-logos">
                <?php foreach (['logo_left', 'logo_center', 'logo_right'] as $slot): ?>
                    <?php $logo = trim($cert[$slot] ?? ''); ?>
                    <?php if ($logo !== ''): ?>
                        <img src="<?= htmlspecialchars($logo) ?>" alt="" onerror="this.remove()">
                    <?php endif; ?>
                <?php endforeach; ?>
            </div>
            <h1 class="title-main"><?= htmlspecialchars(trim($cert['title_main'] ?? '') ?: 'Certificate') ?></h1>
            <?php if ($subtitle !== ''): ?>
                <div class="title-sub"><?= htmlspecialchars($subtitle) ?></div>
            <?php endif; ?>
        </header>

        <div class="certificate-recipient">
            <p class="presented-text">This certificate is presented to</p>
            <div class="student-name"><?= htmlspecialchars($student_name) ?></div>
            <?php if ($event !== ''): ?>
                <p class="body-text"><?= ($isOrganizerCertificate ?? false)
                    ? 'In recognition of their contribution as an organizer of'
                    : 'In recognition of their participation in' ?> <strong><?= htmlspecialchars($event) ?></strong>.</p>
            <?php endif; ?>
            <?php if ($organizer !== ''): ?>
                <p class="certificate-organizer">Organized by <strong><?= htmlspecialchars($organizer) ?></strong></p>
            <?php endif; ?>
            <?php if ($details): ?>
                <p class="certificate-details"><?= htmlspecialchars(implode(' · ', $details)) ?></p>
            <?php endif; ?>
        </div>

        <div class="certificate-proof">
            <div class="certificate-signatures">
                <?php require __DIR__ . '/certificate_signatures.php'; ?>
            </div>
            <?php if (!empty($certificateQr)): ?>
                <figure class="certificate-qr">
                    <img src="<?= htmlspecialchars($certificateQr) ?>" alt="QR code with certificate details" width="146" height="146">
                    <figcaption>Scan for details</figcaption>
                </figure>
            <?php endif; ?>
        </div>
    </div>
</section>
