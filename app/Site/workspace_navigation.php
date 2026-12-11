<aside class="admin-sidebar" aria-label="Workspace navigation">
    <div class="workspace-brand">
        <a href="index.php" aria-label="Workspace overview"><img src="../images/hyprdevs.svg" alt="HyprDevs" width="125" height="41"></a>
        <button type="button" class="workspace-menu" aria-expanded="false" aria-controls="workspace-links" hidden>Menu</button>
    </div>
    <div class="workspace-links" id="workspace-links">
        <div class="workspace-identity">
            <span class="workspace-monogram" aria-hidden="true">&lt;/&gt;</span>
            <div><strong>CodeCom</strong><small><?= htmlspecialchars($workspaceRole) ?></small></div>
        </div>
        <nav class="workspace-nav" aria-label="Portal pages">
            <?php foreach ($workspaceGroups as $group => $links): ?>
                <div class="workspace-group">
                    <p><?= htmlspecialchars($group) ?></p>
                    <?php foreach ($links as [$label, $href, $pages]): ?>
                        <a href="<?= htmlspecialchars($href) ?>" <?= in_array($workspaceCurrent, $pages, true) ? 'aria-current="page"' : '' ?>>
                            <?= htmlspecialchars($label) ?>
                        </a>
                    <?php endforeach; ?>
                </div>
            <?php endforeach; ?>
        </nav>
        <div class="workspace-footer">
            <a href="../index.php">Participant portal <span aria-hidden="true">↗</span></a>
            <a href="../Admin/logout.php">Sign out</a>
        </div>
    </div>
</aside>
<script src="../assets/js/workspace-menu.js?v=<?= substr(hash_file('sha256', dirname(__DIR__, 2) . '/assets/js/workspace-menu.js'), 0, 12) ?>" defer></script>
