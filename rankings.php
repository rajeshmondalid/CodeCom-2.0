<?php
require_once __DIR__ . '/Admin/config.php';
require __DIR__ . '/app/Site/settings.php';
require __DIR__ . '/problem_timing.php';
require __DIR__ . '/app/Exam/monitor.php';
session_start();
header('Cache-Control: no-store');

$fragment = ($_GET['fragment'] ?? null) === '1';
if (!isset($_SESSION['email'])) {
    if ($fragment) {
        http_response_code(401);
    } else {
        header('Location: login.php');
    }
    exit;
}
$viewerTeam = (int) ($_SESSION['team_id'] ?? 0);
session_write_close();

try {
    $siteSettings = readSiteSettings($pdo);
    $enabled = $siteSettings['leaderboard_enabled'];
    $refreshSeconds = $siteSettings['leaderboard_refresh'];
    $showSignals = $siteSettings['show_leaderboard_signals'];
    $showVerdicts = $siteSettings['show_question_verdicts'];
    $siteName = htmlspecialchars($siteSettings['site_name']);
    if (!$enabled && $fragment) {
        http_response_code(403);
        exit('The participant leaderboard is currently hidden.');
    }
    $teams = [];
    $problems = [];
    $activeTimes = [];
    if ($enabled) {
        // Aggregate independently so activity and problem timings cannot multiply submission counts.
        $teams = $pdo->query("SELECT t.id, t.team_name, t.ld_name, COALESCE(t.manual_score, 0) AS bonus,
            COALESCE(s.attempts, 0) AS attempts, COALESCE(s.solved, 0) AS solved,
            COALESCE(m.screenshot_signals, 0) AS screenshot_signals,
            COALESCE(m.tab_incidents, 0) AS tab_incidents, COALESCE(m.cancelled, 0) AS cancelled
            FROM teams t
            LEFT JOIN (
                SELECT team_id, COUNT(*) AS attempts,
                    COUNT(DISTINCT CASE WHEN pass = 1 THEN question_id END) AS solved
                FROM submissions GROUP BY team_id
            ) s ON s.team_id = t.id
            LEFT JOIN (" . examMonitorTotalsQuery() . ") m ON m.team_id = t.id")->fetchAll(PDO::FETCH_ASSOC);
        foreach ($pdo->query("SELECT attempt.team_id, attempt.exam_id, attempt.question_id, attempt.accepted,
            q.title AS question_title, e.title AS exam_title, p.active_seconds
            FROM (
                SELECT team_id, exam_id, question_id, MAX(CASE WHEN pass = 1 THEN 1 ELSE 0 END) AS accepted
                FROM submissions GROUP BY team_id, exam_id, question_id
            ) attempt
            LEFT JOIN questions q ON q.id = attempt.question_id
            LEFT JOIN exams e ON e.id = attempt.exam_id
            LEFT JOIN exam_problem_active_time p ON p.team_id = attempt.team_id AND p.exam_id = attempt.exam_id
                AND p.question_id = attempt.question_id AND p.solved_at IS NOT NULL AND attempt.accepted = 1
            ORDER BY attempt.team_id, attempt.exam_id, attempt.question_id") as $problem) {
            $id = $problem['team_id'];
            $problems[$id][] = $problem;
            if ($problem['active_seconds'] !== null) {
                $activeTimes[$id][] = (int) $problem['active_seconds'];
            }
        }
    }
} catch (PDOException $error) {
    error_log('Leaderboard query failed (SQLSTATE ' . $error->getCode() . ').');
    http_response_code(503);
    exit('The leaderboard is temporarily unavailable.');
}

foreach ($teams as &$team) {
    $team['accuracy'] = $team['attempts'] ? (int) round($team['solved'] / $team['attempts'] * 100) : 0;
    $team['score'] = $team['solved'] * 100 + $team['accuracy'] + $team['bonus'];
}
unset($team);
usort($teams, static fn ($left, $right) =>
    ($right['score'] <=> $left['score'])
    ?: ($right['solved'] <=> $left['solved'])
    ?: ($left['attempts'] <=> $right['attempts'])
    ?: ($left['id'] <=> $right['id']));

ob_start();
?>
<div id="standings-data" data-refresh-seconds="<?= (int) $refreshSeconds ?>">
    <?php if (!$enabled): ?>
        <p class="rankings-empty">The participant leaderboard is currently hidden.</p>
    <?php elseif (!$teams): ?>
        <p class="rankings-empty">No teams have registered yet.</p>
    <?php else: ?>
        <ol class="rankings-podium" aria-label="Top three teams">
            <?php foreach (array_slice($teams, 0, 3) as $index => $team): ?>
                <li>
                    <span class="placement" aria-label="Rank <?= $index + 1 ?>">#<?= $index + 1 ?></span>
                    <div class="podium-team">
                        <h2><?= htmlspecialchars($team['team_name']) ?></h2>
                        <p><?= (int) $team['solved'] ?> solved &middot; <?= $team['accuracy'] ?>% accuracy</p>
                    </div>
                    <strong><?= $team['score'] ?> <small>pts</small></strong>
                </li>
            <?php endforeach; ?>
        </ol>
        <section class="rankings-list" aria-labelledby="teams-heading">
            <h2 id="teams-heading">Team standings <small><?= count($teams) ?> teams</small></h2>
            <?php foreach ($teams as $index => $team):
                $id = (int) $team['id'];
                $recorded = $activeTimes[$id] ?? [];
                $attempted = $problems[$id] ?? [];
                $ownTeam = $id === $viewerTeam;
            ?>
                <details data-team="<?= $id ?>" class="rankings-team<?= $ownTeam ? ' own-team' : '' ?>">
                    <summary>
                        <span class="rankings-place" aria-label="Rank <?= $index + 1 ?>">#<?= $index + 1 ?></span>
                        <span class="rankings-identity">
                            <strong><?= htmlspecialchars($team['team_name']) ?></strong>
                            <?= $ownTeam ? '<span class="own-label">Your team</span>' : '' ?>
                            <?php if ($team['ld_name'] !== ''): ?><small><?= htmlspecialchars($team['ld_name']) ?></small><?php endif; ?>
                            <?php if ($showSignals): ?>
                            <span class="team-signals">
                                <span>Screenshot signals <b><?= (int) $team['screenshot_signals'] ?></b></span>
                                <span>Tab switches <b><?= (int) $team['tab_incidents'] ?></b></span>
                                <?php if ($team['cancelled']): ?><span>Cancelled <b><?= (int) $team['cancelled'] ?></b></span><?php endif; ?>
                            </span>
                            <?php endif; ?>
                        </span>
                        <span class="rankings-metric"><b><?= (int) $team['solved'] ?> / <?= count($attempted) ?></b><small>Solved / attempted</small></span>
                        <span class="rankings-metric"><b><?= $team['accuracy'] ?>%</b><small>Accuracy</small></span>
                        <span class="rankings-metric rankings-score"><b><?= $team['score'] ?></b><small>Points</small></span>
                        <span class="rankings-chevron" aria-hidden="true"></span>
                    </summary>
                    <div class="team-results">
                        <dl class="team-result-totals">
                            <div><dt>Submissions</dt><dd><?= (int) $team['attempts'] ?></dd></div>
                            <div><dt>Bonus points</dt><dd><?= (int) $team['bonus'] ?></dd></div>
                            <div><dt>Active solve time</dt>
                                <dd><?= $recorded ? formatSolveDuration(array_sum($recorded)) : 'Not recorded' ?></dd>
                                <?php if ($recorded && count($recorded) < $team['solved']): ?>
                                    <dd class="rankings-muted"><?= count($recorded) ?> of <?= (int) $team['solved'] ?> timed</dd>
                                <?php endif; ?>
                            </div>
                        </dl>
                        <?php if ($showVerdicts): ?>
                        <h3>Attempted questions</h3>
                        <?php if (!$attempted): ?>
                            <p class="rankings-muted">No submissions yet.</p>
                        <?php else: ?>
                            <ul class="team-question-list">
                                <?php foreach ($attempted as $problem): ?>
                                    <li>
                                        <div>
                                            <strong><?= htmlspecialchars($problem['question_title'] ?? 'Question #' . $problem['question_id']) ?></strong>
                                            <small><?= htmlspecialchars($problem['exam_title'] ?? 'Exam #' . $problem['exam_id']) ?></small>
                                        </div>
                                        <div class="question-outcome">
                                            <span class="verdict <?= $problem['accepted'] ? 'accepted' : 'not-accepted' ?>"><?= $problem['accepted'] ? 'Accepted' : 'Not accepted' ?></span>
                                            <?php if ($problem['active_seconds'] !== null): ?>
                                                <small><?= formatSolveDuration((int) $problem['active_seconds']) ?></small>
                                            <?php endif; ?>
                                        </div>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        <?php endif; ?>
                        <?php endif; ?>
                    </div>
                </details>
            <?php endforeach; ?>
        </section>
    <?php endif; ?>
</div>
<?php
$board = ob_get_clean();
if ($fragment) {
    echo $board;
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <link rel="icon" type="image/png" href="images/logo.png">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Leaderboard // <?= $siteName ?></title>
    <link rel="stylesheet" href="assets/css/theme.css?v=<?= substr(hash_file('sha256', __DIR__ . '/assets/css/theme.css'), 0, 12) ?>">
    <?php if ($enabled): ?><script src="assets/js/leaderboard.js?v=<?= hash_file('sha256', __DIR__ . '/assets/js/leaderboard.js') ?>" defer></script><?php endif; ?>
</head>
<body class="live-rankings">
    <nav class="rankings-nav" aria-label="Portal navigation">
        <a href="index.php"><?= $siteName ?></a>
        <a href="index.php">Back to dashboard</a>
    </nav>
    <main>
        <header class="rankings-header">
            <div>
                <img class="codecom-logo" src="images/logo.png" alt="CodeCom" width="144" height="48">
                <h1>Leaderboard</h1>
                <?php if ($enabled): ?><p>Score = 100 points per solve + accuracy percentage + bonus.</p><?php endif; ?>
            </div>
            <?php if ($enabled): ?><div class="rankings-refresh">
                <p id="standings-status" role="status">Refreshes every <?= (int) $refreshSeconds ?> seconds</p>
                <button id="refresh-standings" type="button">Refresh now</button>
            </div><?php endif; ?>
        </header>
        <?php if ($enabled): ?>
            <p class="rankings-note">Expand a team to see <?= $showVerdicts ? 'submitted questions, verdicts, and' : 'its' ?> solve time.
                <?php if ($showSignals): ?>Browser counts include previous attempts. Tab-switch counts include other times the exam was hidden. Screenshot signals are shortcuts received by the browser.<?php endif; ?>
            </p>
        <?php endif; ?>
        <?= $board ?>
    </main>
    <?php require __DIR__ . '/app/Site/help_reply_notification.php'; ?>
</body>
</html>
