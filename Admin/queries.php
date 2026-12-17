<?php
$volunteerView = isset($volunteer, $feature);
if (!$volunteerView) {
    require dirname(__DIR__) . '/app/Admin/require_admin.php';
}
require_once __DIR__ . '/config.php';
header('Cache-Control: no-store');

$csrf = $_SESSION['help_queries_csrf'] ??= bin2hex(random_bytes(32));
$feedback = $_SESSION['help_queries_feedback'] ?? null;
unset($_SESSION['help_queries_feedback']);

$canEditQueries = !$volunteerView || in_array('edit', $volunteer['grants'][$feature], true);
$canReplyQueries = !$volunteerView || in_array('reply', $volunteer['grants'][$feature], true);
$queriesBack = $volunteerView ? 'feature.php?name=queries' : 'queries.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf'] ?? null;
    if (!is_string($token) || !hash_equals($csrf, $token)) {
        http_response_code(403);
        exit('Invalid help query update request.');
    }

    $queryId = filter_var($_POST['query_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $action = $_POST['action'] ?? null;
    if (($action === 'status' && !$canEditQueries) || ($action === 'reply' && !$canReplyQueries)) {
        http_response_code(403);
        exit('You do not have permission for this action.');
    }
    if (!$queryId || !is_string($action)) {
        http_response_code(400);
        exit('Invalid help query update.');
    }

    if ($action === 'reply') {
        $reply = is_string($_POST['admin_reply'] ?? null) ? trim($_POST['admin_reply']) : '';
        $validReply = preg_match('/\A.{1,3000}\z/su', $reply) === 1
            && preg_match('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F\x{80}-\x{9F}]/u', $reply) !== 1;
        if (!$validReply) {
            http_response_code(422);
            exit('Replies must contain 1 to 3,000 characters.');
        }
        try {
            $update = $pdo->prepare('UPDATE help_desk_queries
                SET admin_reply = ?, admin_replied_at = CURRENT_TIMESTAMP(6) WHERE id = ?');
            $update->execute([$reply, $queryId]);
            $_SESSION['help_queries_feedback'] = [
                'message' => $update->rowCount() > 0
                    ? 'Reply saved and shown to the team.'
                    : 'No reply was saved. The query may no longer exist.',
                'error' => $update->rowCount() === 0,
            ];
        } catch (PDOException $error) {
            error_log('Help query reply save failed (SQLSTATE ' . $error->getCode() . ').');
            $_SESSION['help_queries_feedback'] = [
                'message' => 'The reply could not be saved. Confirm that migration 007 has been applied.',
                'error' => true,
            ];
        }
        header('Location: ' . $queriesBack, true, 303);
        exit;
    }

    if ($action !== 'status') {
        http_response_code(400);
        exit('Invalid help query action.');
    }
    $status = $_POST['status'] ?? null;
    if (!is_string($status) || !in_array($status, ['open', 'resolved'], true)) {
        http_response_code(400);
        exit('Invalid help query update.');
    }

    try {
        $update = $pdo->prepare('UPDATE help_desk_queries SET status = ? WHERE id = ?');
        $update->execute([$status, $queryId]);
        $_SESSION['help_queries_feedback'] = [
            'message' => $update->rowCount() > 0
                ? 'Query status updated.'
                : 'No query status changed. The query may already have that status or no longer exist.',
            'error' => $update->rowCount() === 0,
        ];
    } catch (PDOException $error) {
        error_log('Help query status update failed (SQLSTATE ' . $error->getCode() . ').');
        $_SESSION['help_queries_feedback'] = ['message' => 'The query status could not be updated.', 'error' => true];
    }
    header('Location: ' . $queriesBack, true, 303);
    exit;
}

$statusFilter = $_GET['status'] ?? 'all';
if (!is_string($statusFilter) || !in_array($statusFilter, ['all', 'open', 'resolved'], true)) {
    $statusFilter = 'all';
}
$queries = [];
$unavailable = false;
try {
    $where = $statusFilter === 'all' ? '' : ' WHERE status = ?';
    $statement = $pdo->prepare('SELECT id, team_id, team_name, leader_name, leader_email, leader_phone,
        exam_id, description, admin_reply, admin_replied_at, status, created_at
        FROM help_desk_queries' . $where . ' ORDER BY created_at DESC, id DESC LIMIT 200');
    $statement->execute($statusFilter === 'all' ? [] : [$statusFilter]);
    $queries = $statement->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $error) {
    $unavailable = true;
    error_log('Help queries page load failed (SQLSTATE ' . $error->getCode() . ').');
}

$title = 'Help desk queries | CodeCom';
require __DIR__ . '/partials/common.php';
?>
<body class="queries-page">
    <?php if ($volunteerView): ?>
        <?php require dirname(__DIR__) . '/Volunteer/partials/navigation.php'; ?>
    <?php else: ?>
        <?php require __DIR__ . '/partials/sidebar.php'; ?>
    <?php endif; ?>
<main class="queries-content">
    <header class="queries-heading">
        <div>
            <h1>Help desk queries</h1>
            <p>Review and reply to participant support requests.</p>
        </div>
        <form method="get" class="queries-filter">
            <?php if ($volunteerView): ?><input type="hidden" name="name" value="queries"><?php endif; ?>
            <label for="query-status">Status</label>
            <select id="query-status" name="status">
                <option value="all" <?= $statusFilter === 'all' ? 'selected' : '' ?>>All</option>
                <option value="open" <?= $statusFilter === 'open' ? 'selected' : '' ?>>Open</option>
                <option value="resolved" <?= $statusFilter === 'resolved' ? 'selected' : '' ?>>Resolved</option>
            </select>
            <button type="submit">Filter</button>
        </form>
    </header>

    <?php if (is_array($feedback) && isset($feedback['message'])): ?>
        <p class="queries-feedback<?= !empty($feedback['error']) ? ' queries-error' : '' ?>"
            role="<?= !empty($feedback['error']) ? 'alert' : 'status' ?>"><?= htmlspecialchars($feedback['message']) ?></p>
    <?php endif; ?>
    <?php if ($unavailable): ?>
        <p class="queries-feedback" role="alert">Help desk records are unavailable. Confirm that database migrations 006 and 007 have been applied.</p>
    <?php elseif (!$queries): ?>
        <p class="queries-empty">No <?= $statusFilter === 'all' ? '' : htmlspecialchars($statusFilter) . ' ' ?>queries found.<?php if ($statusFilter !== 'all'): ?> <a href="<?= $volunteerView ? '?name=queries' : 'queries.php' ?>">View all queries</a><?php endif; ?></p>
    <?php else: ?>
        <p class="queries-count">Showing <?= count($queries) ?><?= count($queries) === 200 ? ' (latest 200)' : '' ?> quer<?= count($queries) === 1 ? 'y' : 'ies' ?>.</p>
        <div class="queries-list">
            <?php foreach ($queries as $query): ?>
                <article class="query-card">
                    <header class="query-card-heading">
                        <div>
                            <h2>Query #<?= (int) $query['id'] ?> &middot; <?= htmlspecialchars($query['team_name']) ?></h2>
                            <p>Team #<?= (int) $query['team_id'] ?><?php if ($query['exam_id'] !== null): ?> &middot; Exam #<?= (int) $query['exam_id'] ?><?php endif; ?></p>
                        </div>
                        <span class="query-status query-status-<?= htmlspecialchars($query['status']) ?>"><?= htmlspecialchars(ucfirst($query['status'])) ?></span>
                    </header>
                    <dl class="query-contact">
                        <div><dt>Team leader</dt><dd><?= htmlspecialchars($query['leader_name']) ?></dd></div>
                        <div><dt>Email</dt><dd><a href="mailto:<?= htmlspecialchars($query['leader_email']) ?>"><?= htmlspecialchars($query['leader_email']) ?></a></dd></div>
                        <?php if ($query['leader_phone'] !== ''): ?>
                            <div><dt>Phone</dt><dd><?= htmlspecialchars($query['leader_phone']) ?></dd></div>
                        <?php endif; ?>
                        <div><dt>Submitted</dt><dd><time><?= htmlspecialchars($query['created_at']) ?></time></dd></div>
                    </dl>
                    <p class="query-description"><?= nl2br(htmlspecialchars($query['description'])) ?></p>
                    <?php if ($query['admin_reply'] !== null && $query['admin_reply'] !== ''): ?>
                        <section class="query-reply" aria-label="Current admin reply">
                            <h3>Reply to team</h3>
                            <p><?= nl2br(htmlspecialchars($query['admin_reply'])) ?></p>
                            <?php if ($query['admin_replied_at'] !== null): ?>
                                <small>Replied <time><?= htmlspecialchars($query['admin_replied_at']) ?></time></small>
                            <?php endif; ?>
                        </section>
                    <?php endif; ?>
                    <?php if ($canReplyQueries): ?><form method="post" class="query-reply-form">
                        <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf) ?>">
                        <input type="hidden" name="query_id" value="<?= (int) $query['id'] ?>">
                        <input type="hidden" name="action" value="reply">
                        <label for="query-reply-<?= (int) $query['id'] ?>">Write or update reply</label>
                        <textarea id="query-reply-<?= (int) $query['id'] ?>" name="admin_reply" rows="3"
                            maxlength="3000" required><?= htmlspecialchars($query['admin_reply'] ?? '') ?></textarea>
                        <button type="submit"><?= $query['admin_reply'] ? 'Update reply' : 'Send reply' ?></button>
                    </form><?php endif; ?>
                    <?php if ($canEditQueries): ?><form method="post" class="query-status-form">
                        <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf) ?>">
                        <input type="hidden" name="query_id" value="<?= (int) $query['id'] ?>">
                        <input type="hidden" name="action" value="status">
                        <label for="query-status-<?= (int) $query['id'] ?>">Update status</label>
                        <select id="query-status-<?= (int) $query['id'] ?>" name="status">
                            <option value="open" <?= $query['status'] === 'open' ? 'selected' : '' ?>>Open</option>
                            <option value="resolved" <?= $query['status'] === 'resolved' ? 'selected' : '' ?>>Resolved</option>
                        </select>
                        <button type="submit">Save status</button>
                    </form><?php endif; ?>
                <?php if ($volunteerView): ?>
                    <div class="portal-record-actions"><?php $recordId = (int) $query['id']; $visibleRecordActions = ['delete']; require dirname(__DIR__) . '/Volunteer/partials/record-actions.php'; ?></div>
                <?php endif; ?>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</main>
</body>
</html>
