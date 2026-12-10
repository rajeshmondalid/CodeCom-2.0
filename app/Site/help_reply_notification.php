<?php if (!empty($_SESSION['team_id']) && !empty($_SESSION['email'])): ?>
<dialog id="help-reply-dialog" class="help-reply-dialog" aria-labelledby="help-reply-title"
    aria-describedby="help-reply-issue help-reply-message" data-team-id="<?= (int) $_SESSION['team_id'] ?>">
    <p class="help-reply-eyebrow">Help desk response</p>
    <h2 id="help-reply-title">The exam team replied</h2>
    <p id="help-reply-issue" class="help-reply-issue"></p>
    <div class="help-reply-content">
        <p id="help-reply-message"></p>
    </div>
    <p id="help-reply-status" class="help-reply-status"></p>
    <button type="button" class="site-button" id="help-reply-close">Close</button>
</dialog>
<script src="assets/js/help-replies.js?v=<?= hash_file('sha256', __DIR__ . '/../../assets/js/help-replies.js') ?>" defer></script>
<?php endif; ?>
