<?php if ($siteSettings['support_whatsapp'] !== ''): ?>
    <a href="https://wa.me/<?= htmlspecialchars($siteSettings['support_whatsapp']) ?>">WhatsApp support</a>
<?php endif; ?>
<?php if ($siteSettings['support_email'] !== ''): ?>
    <a href="mailto:<?= str_replace('%40', '@', rawurlencode($siteSettings['support_email'])) ?>">Email support</a>
<?php endif; ?>
