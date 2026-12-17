<?php
$volunteerView = isset($volunteer, $feature);
if (!$volunteerView) {
    session_start();
    if (empty($_SESSION['admin_email'])) {
        header('Location: login.php');
        exit;
    }
}
require_once __DIR__ . '/config.php';
require dirname(__DIR__) . '/app/Exam/monitor.php';
header('Cache-Control: no-store');

$csrf = $_SESSION['team_delete_csrf'] ??= bin2hex(random_bytes(32));
$feedback = $_SESSION['team_delete_feedback'] ?? null;
unset($_SESSION['team_delete_feedback']);

if (!$volunteerView && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf'] ?? null;
    if (!is_string($token) || !hash_equals($csrf, $token)) {
        http_response_code(403);
        exit('Invalid team deletion request.');
    }
    $id = filter_var($_POST['delete_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if (!$id) {
        http_response_code(400);
        exit('Invalid team ID.');
    }
    try {
        $delete = $pdo->prepare('DELETE FROM teams WHERE id = ?');
        $delete->execute([$id]);
        $_SESSION['team_delete_feedback'] = $delete->rowCount() === 1
            ? ['message' => 'Team deleted.', 'error' => false]
            : ['message' => 'That team no longer exists.', 'error' => true];
    } catch (PDOException $error) {
        error_log('Team deletion failed (SQLSTATE ' . $error->getCode() . ').');
        $_SESSION['team_delete_feedback'] = ['message' => 'The team could not be deleted.', 'error' => true];
    }
    header('Location: teams.php', true, 303);
    exit;
}

$teams = $pdo->query('SELECT t.id, t.team_name, t.ld_name, t.ld_em, t.ld_ph, t.m1_name, t.m2_name, t.m3_name,
    COALESCE(m.tab_incidents, 0) AS tab_incidents, COALESCE(m.screenshot_signals, 0) AS screenshot_signals
    FROM teams t LEFT JOIN (' . examMonitorTotalsQuery() . ') m ON m.team_id = t.id
    ORDER BY t.id DESC')->fetchAll(PDO::FETCH_ASSOC);
$teamCount = count($teams);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <link rel="icon" type="image/webp" href="../images/codecom-logo.webp">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Registered Teams // Admin</title>
    <link rel="stylesheet" href="../assets/css/theme.css?v=<?= substr(hash_file('sha256', dirname(__DIR__, 1) . '/assets/css/theme.css'), 0, 12) ?>">
    <script src="../assets/js/admin-teams.js" defer></script>
</head>
<body class="teams-page">
    <?php if ($volunteerView): ?>
        <?php require dirname(__DIR__) . '/Volunteer/partials/navigation.php'; ?>
    <?php else: ?>
        <?php require __DIR__ . '/partials/sidebar.php'; ?>
    <?php endif; ?>
<main class="teams-directory">
    <header class="teams-heading">
        <div>
            <h1>Registered teams</h1>
            <p><?= $teamCount ?> <?= $teamCount === 1 ? 'team' : 'teams' ?> in the directory</p>
        </div>
        <?php if (!$volunteerView): ?><a href="add_team.php" class="teams-button teams-primary">+ Add team</a><?php endif; ?>
    </header>

    <?php if ($feedback): ?>
        <p class="teams-feedback<?= $feedback['error'] ? ' teams-error' : '' ?>" role="<?= $feedback['error'] ? 'alert' : 'status' ?>">
            <?= htmlspecialchars($feedback['message']) ?>
        </p>
    <?php endif; ?>

    <?php if (!$teams): ?>
        <p class="teams-empty">No teams registered yet. Use <strong>Add team</strong> to create the first team.</p>
    <?php else: ?>
        <div class="teams-toolbar">
            <label for="team-search">Search teams
                <input type="search" id="team-search" placeholder="Team name, leader, email, phone, or ID" autocomplete="off">
            </label>
            <label for="team-order">Sort by
                <select id="team-order">
                    <option value="newest">Newest first</option>
                    <option value="name">Team name A–Z</option>
                </select>
            </label>
        </div>
        <p id="team-results" class="teams-count" role="status">Showing <?= $teamCount ?> of <?= $teamCount ?> teams</p>
        <div class="teams-grid" id="team-grid">
            <?php foreach ($teams as $team):
                $id = (int) $team['id'];
                $name = (string) $team['team_name'];
                $leader = (string) $team['ld_name'];
                $email = (string) $team['ld_em'];
                $phone = (string) $team['ld_ph'];
                $members = array_values(array_filter([$team['m1_name'], $team['m2_name'], $team['m3_name']],
                    static fn ($value) => is_string($value) && trim($value) !== ''));
                preg_match('/^./us', trim($name), $initial);
                $recordingsUrl = 'https://clarity.microsoft.com/projects/view/v85gjw0xvw/recordings?date=Last3Days&filter='
                    . rawurlencode(json_encode(['tags' => ['TeamName' => [$name]]], JSON_INVALID_UTF8_SUBSTITUTE));
                $searchText = implode(' ', [$name, '#' . $id, $leader, $email, $phone, ...$members]);
            ?>
                <article class="teams-card" data-id="<?= $id ?>" data-name="<?= htmlspecialchars($name) ?>"
                    data-search="<?= htmlspecialchars($searchText) ?>">
                    <header class="team-card-heading">
                        <span class="team-avatar" aria-hidden="true"><?= htmlspecialchars(strtoupper($initial[0] ?? '?')) ?></span>
                        <div>
                            <h2><?= htmlspecialchars($name) ?></h2>
                            <small>Team #<?= $id ?></small>
                        </div>
                    </header>
                    <div class="team-contact">
                        <strong><?= htmlspecialchars($leader) ?></strong><small>Team leader</small>
                        <?php if ($email !== ''): ?><a href="mailto:<?= str_replace('%40', '@', rawurlencode($email)) ?>"><?= htmlspecialchars($email) ?></a><?php endif; ?>
                        <?php if ($phone !== ''): ?><a href="tel:<?= htmlspecialchars(preg_replace('/[^0-9+]/', '', $phone)) ?>"><?= htmlspecialchars($phone) ?></a><?php endif; ?>
                    </div>
                    <p class="team-browser-counts">
                        <span><strong><?= (int) $team['tab_incidents'] ?></strong> tab incidents</span>
                        <span><strong><?= (int) $team['screenshot_signals'] ?></strong> screenshot signals</span>
                    </p>
                    <?php if ($members): ?>
                        <details class="team-roster">
                            <summary><?= count($members) ?> <?= count($members) === 1 ? 'teammate' : 'teammates' ?></summary>
                            <ul><?php foreach ($members as $member): ?><li><?= htmlspecialchars($member) ?></li><?php endforeach; ?></ul>
                        </details>
                    <?php else: ?>
                        <p class="team-roster team-solo">Leader only</p>
                    <?php endif; ?>
                    <?php if (!$volunteerView): ?><footer class="team-actions">
                        <a href="exam_activity.php?team=<?= $id ?>" class="teams-button team-activity-link">Activity</a>
                        <a href="edit_team.php?id=<?= $id ?>" class="teams-button">Edit</a>
                        <details class="team-more">
                            <summary>More</summary>
                            <div class="team-more-menu">
                                <a href="<?= htmlspecialchars($recordingsUrl) ?>" target="_blank" rel="noopener noreferrer">Watch recordings <span aria-hidden="true">↗</span></a>
                                <button type="button" class="team-delete-trigger">Delete team</button>
                            </div>
                        </details>
                    </footer><?php endif; ?>
                    <?php if ($volunteerView): ?>
                        <footer class="team-actions"><?php $recordId = $id; require dirname(__DIR__) . '/Volunteer/partials/record-actions.php'; ?></footer>
                    <?php endif; ?>
                </article>
            <?php endforeach; ?>
        </div>
        <div id="team-no-matches" class="teams-empty" hidden>
            <p>No teams match your search.</p>
            <button type="button" id="team-clear-search" class="teams-button">Clear search</button>
        </div>
        <?php if (!$volunteerView): ?><dialog id="team-delete-dialog" class="teams-dialog" role="alertdialog" aria-labelledby="team-delete-title"
            aria-describedby="team-delete-description">
            <h2 id="team-delete-title">Delete team?</h2>
            <p id="team-delete-description">This permanently deletes <strong id="team-delete-name"></strong>.</p>
            <div class="teams-dialog-actions">
                <form method="dialog"><button class="teams-button" type="submit" autofocus>Cancel</button></form>
                <form method="post">
                    <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf) ?>">
                    <input type="hidden" name="delete_id" id="team-delete-id">
                    <button type="submit" class="teams-button teams-danger">Delete team</button>
                </form>
            </div>
        </dialog><?php endif; ?>
    <?php endif; ?>
</main>
</body>
</html>
