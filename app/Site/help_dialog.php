<?php
$helpToken = $_SESSION['help_desk_csrf'] ??= bin2hex(random_bytes(32));
?>
<dialog class="help-dialog" id="help-desk-dialog" aria-labelledby="help-desk-title">
    <h2 id="help-desk-title">Help desk</h2>
    <?php if ($helpSource === 'exam'): ?><p>The exam timer continues while you report an issue.</p><?php endif; ?>
    <dl class="help-identity">
        <div><dt>Team</dt><dd><?= htmlspecialchars($helpTeam['team_name']) ?> (#<?= (int) $helpTeam['id'] ?>)</dd></div>
        <div><dt>Team leader</dt><dd><?= htmlspecialchars($helpTeam['ld_name']) ?></dd></div>
        <div><dt>Email</dt><dd><?= htmlspecialchars($helpTeam['ld_em']) ?></dd></div>
        <?php if (!empty($helpTeam['ld_ph'])): ?>
            <div><dt>Phone</dt><dd><?= htmlspecialchars($helpTeam['ld_ph']) ?></dd></div>
        <?php endif; ?>
    </dl>
    <form action="help_desk.php" method="post" id="help-desk-form">
        <input type="hidden" name="csrf" value="<?= htmlspecialchars($helpToken) ?>">
        <input type="hidden" name="source" value="<?= htmlspecialchars($helpSource) ?>">
        <label for="help-description">What problem are you facing?</label>
        <textarea id="help-description" name="description" rows="4" minlength="10" maxlength="2000"
            aria-describedby="help-hint" required autofocus></textarea>
        <p id="help-hint">Describe what happened and include any error message. Keep passwords and API keys private.</p>
        <p id="help-feedback" role="status"></p>
        <div class="help-actions">
            <button type="button" id="help-close" class="help-secondary">Close</button>
            <button type="submit" class="site-button">Send report</button>
        </div>
    </form>
</dialog>
