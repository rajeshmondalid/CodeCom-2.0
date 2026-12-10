<?php
require __DIR__ . '/Admin/config.php';
require __DIR__ . '/app/Site/settings.php';
require __DIR__ . '/problem_timing.php';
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
    // Aggregate independently so activity and problem timings cannot multiply submission counts.
    $teams = $pdo->query("SELECT t.id, t.team_name, t.ld_name, COALESCE(t.manual_score, 0) AS bonus,
        COALESCE(s.attempts, 0) AS attempts, COALESCE(s.solved, 0) AS solved,
        COALESCE(m.screenshot_signals, 0) AS screenshot_signals, COALESCE(m.cancelled, 0) AS cancelled
        FROM teams t
        LEFT JOIN (
            SELECT team_id, COUNT(*) AS attempts,
                COUNT(DISTINCT CASE WHEN pass = 1 THEN question_id END) AS solved
            FROM submissions GROUP BY team_id
        ) s ON s.team_id = t.id
        LEFT JOIN (
            SELECT team_id, SUM(screenshot_signals) AS screenshot_signals,
                SUM(terminated_at IS NOT NULL) AS cancelled
            FROM exam_monitor GROUP BY team_id
        ) m ON m.team_id = t.id")->fetchAll(PDO::FETCH_ASSOC);
    $timings = [];
    foreach ($pdo->query("SELECT p.team_id, p.active_seconds, q.title, e.title AS exam_title
        FROM exam_problem_active_time p
        JOIN questions q ON q.id = p.question_id AND q.exam_id = p.exam_id
        JOIN exams e ON e.id = p.exam_id
        WHERE p.solved_at IS NOT NULL AND EXISTS (
            SELECT 1 FROM submissions s WHERE s.exam_id = p.exam_id AND s.team_id = p.team_id
                AND s.question_id = p.question_id AND s.pass = 1
        ) ORDER BY p.solved_at, p.question_id") as $timing) {
        $timings[$timing['team_id']][] = $timing;
    }
    $siteName = $fragment ? '' : htmlspecialchars(readSiteSettings($pdo)['site_name']);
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
<div id="standings-data">
    <?php if (!$teams): ?>
        <p class="rankings-empty">No teams have registered yet.</p>
    <?php else: ?>
        <ol class="rankings-podium" aria-label="Top three teams">
            <?php foreach (array_slice($teams, 0, 3) as $index => $team): ?>
                <li>
                    <span class="placement">#<?= $index + 1 ?></span>
                    <h2><?= htmlspecialchars($team['team_name']) ?></h2>
                    <p><?= (int) $team['solved'] ?> solved <span aria-hidden="true">·</span> <?= $team['accuracy'] ?>% accuracy</p>
                    <strong><?= $team['score'] ?> <small>pts</small></strong>
                </li>
            <?php endforeach; ?>
        </ol>
        <div class="rankings-table" role="region" aria-label="Leaderboard table" tabindex="0">
            <table>
                <thead>
                    <tr>
                        <th scope="col">Rank</th>
                        <th scope="col">Team</th>
                        <th scope="col">Solved</th>
                        <th scope="col">Submissions</th>
                        <th scope="col">Accuracy</th>
                        <th scope="col">Active solve time</th>
                        <th scope="col">Screenshot signals</th>
                        <th scope="col">Cancelled attempts</th>
                        <th scope="col">Bonus</th>
                        <th scope="col">Score</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($teams as $index => $team):
                        $recorded = $timings[$team['id']] ?? [];
                        $ownTeam = (int) $team['id'] === $viewerTeam;
                    ?>
                        <tr<?= $ownTeam ? ' class="own-team"' : '' ?>>
                            <td>#<?= $index + 1 ?></td>
                            <th scope="row">
                                <?= htmlspecialchars($team['team_name']) ?>
                                <?= $ownTeam ? '<span class="own-label">Your team</span>' : '' ?>
                                <small><?= htmlspecialchars($team['ld_name']) ?></small>
                            </th>
                            <td><?= (int) $team['solved'] ?></td>
                            <td><?= (int) $team['attempts'] ?></td>
                            <td><?= $team['accuracy'] ?>%</td>
                            <td>
                                <?php if (!$recorded): ?>
                                    <span class="rankings-muted"><?= $team['solved'] ? 'Not recorded' : '—' ?></span>
                                <?php else: ?>
                                    <details data-team="<?= (int) $team['id'] ?>">
                                        <summary><?= formatSolveDuration(array_sum(array_column($recorded, 'active_seconds'))) ?></summary>
                                        <ul>
                                            <?php foreach ($recorded as $time): ?>
                                                <li><?= htmlspecialchars($time['exam_title'] . ' / ' . $time['title']) ?>
                                                    <strong><?= formatSolveDuration((int) $time['active_seconds']) ?></strong></li>
                                            <?php endforeach; ?>
                                        </ul>
                                    </details>
                                    <?php if (count($recorded) < $team['solved']): ?>
                                        <small><?= count($recorded) ?> of <?= (int) $team['solved'] ?> timed</small>
                                    <?php endif; ?>
                                <?php endif; ?>
                            </td>
                            <td><?= (int) $team['screenshot_signals'] ?></td>
                            <td><?= (int) $team['cancelled'] ?></td>
                            <td><?= (int) $team['bonus'] ?></td>
                            <td><strong><?= $team['score'] ?></strong></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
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
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Leaderboard // <?= $siteName ?></title>
    <link rel="stylesheet" href="assets/css/theme.css">
    <script src="assets/js/leaderboard.js" defer></script>
</head>
<body class="live-rankings">
    <nav class="rankings-nav" aria-label="Portal navigation">
        <a href="index.php"><?= $siteName ?></a>
        <a href="index.php">Back to dashboard</a>
    </nav>
    <main>
        <header class="rankings-header">
            <div>
                <h1>Leaderboard</h1>
                <p>Score = 100 points per solve + accuracy percentage + bonus.</p>
            </div>
            <div class="rankings-refresh">
                <p id="standings-status" role="status">Refreshes every 30 seconds</p>
                <button id="refresh-standings" type="button">Refresh now</button>
            </div>
        </header>
        <p class="rankings-note">Active solve time covers focused workspace time on recorded problems. Screenshot signals are shortcut events received by the browser.</p>
        <?= $board ?>
    </main>
</body>
</html>
