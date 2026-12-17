<?php
require_once __DIR__ . '/Admin/config.php';
require __DIR__ . '/app/Site/settings.php';
require __DIR__ . '/problem_timing.php';
require __DIR__ . '/app/Exam/scoring.php';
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
$viewerExam = (int) ($_SESSION['exam_id'] ?? 0);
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
    $exams = [];
    $examId = 0;
    $official = false;
    if ($enabled) {
        $exams = $pdo->query('SELECT id, title FROM exams ORDER BY available DESC, id DESC')->fetchAll(PDO::FETCH_KEY_PAIR);
        $requestedExam = filter_input(INPUT_GET, 'exam', FILTER_VALIDATE_INT) ?: $viewerExam;
        $examId = isset($exams[$requestedExam]) ? $requestedExam : (int) array_key_first($exams);
        if ($examId) {
            ['official' => $official, 'teams' => $teams] = loadExamStandings($pdo, $examId);
        }
    }
} catch (PDOException $error) {
    error_log('Leaderboard query failed (SQLSTATE ' . $error->getCode() . ').');
    http_response_code(503);
    exit('The leaderboard is temporarily unavailable.');
}

$placements = [1 => '1st', 2 => '2nd', 3 => '3rd'];
$podium = [];
foreach ($teams as $team) {
    if ($team['rank'] !== null) {
        $podium[$team['rank']][] = $team;
    }
}
ksort($podium, SORT_NUMERIC);
$podium = array_slice(array_values($podium), 0, count($placements));

ob_start();
?>
<div id="standings-data" data-refresh-seconds="<?= (int) $refreshSeconds ?>" data-exam="<?= $examId ?>">
    <?php if (!$enabled): ?>
        <p class="rankings-empty">The participant leaderboard is currently hidden.</p>
    <?php elseif (!$teams): ?>
        <p class="rankings-empty">No standings are available for this exam yet.</p>
    <?php else: ?>
        <div class="rankings-section-heading">
            <?php if ($podium): ?><h2>Podium</h2><?php endif; ?>
            <span class="rankings-status<?= $official ? ' is-official' : '' ?>"><?= $official ? 'Official results' : 'Provisional standings' ?></span>
        </div>
        <?php if ($podium): ?>
        <ol class="rankings-podium" aria-label="Top three places">
            <?php foreach ($podium as $index => $group): ?>
                <?php $place = $index + 1; $team = $group[0]; ?>
                <li data-place="<?= $place ?>">
                    <?php if ($place === 1): ?><span class="podium-trophy" aria-hidden="true">&#127942;</span><?php endif; ?>
                    <span class="placement"><?= $placements[$place] ?></span>
                    <div class="podium-team">
                        <h3><?= count($group) > 1 ? count($group) . ' teams tied' : htmlspecialchars($team['team_name']) ?></h3>
                        <p><?= (int) $team['solved'] ?> solved &middot; <?= (int) $team['score'] ?> pts</p>
                        <?php if ($team['rank'] !== $place): ?>
                            <p>Overall rank #<?= (int) $team['rank'] ?></p>
                        <?php endif; ?>
                    </div>
                </li>
            <?php endforeach; ?>
        </ol>
        <?php endif; ?>
        <section class="rankings-list" aria-labelledby="teams-heading">
            <h2 id="teams-heading">Team standings <small><?= count($teams) ?> teams</small></h2>
            <?php foreach ($teams as $team):
                $id = (int) $team['id'];
                $attempted = $team['problems'];
                $ownTeam = $id === $viewerTeam;
            ?>
                <details data-team="<?= $id ?>" class="rankings-team<?= $ownTeam ? ' own-team' : '' ?>">
                    <summary>
                        <span class="rankings-place"<?= $team['rank'] === null ? ' aria-label="Unranked"' : '' ?>><?= $team['rank'] !== null ? '#' . $team['rank'] : '—' ?></span>
                        <span class="rankings-identity">
                            <strong><?= htmlspecialchars($team['team_name']) ?></strong>
                            <?= $ownTeam ? '<span class="own-label">Your team</span>' : '' ?>
                            <?php if ($team['ld_name'] !== ''): ?><small><?= htmlspecialchars($team['ld_name']) ?></small><?php endif; ?>
                            <?php if ($team['cancelled']): ?><small>Attempt cancelled</small><?php endif; ?>
                        </span>
                        <span class="rankings-metric rankings-secondary"><b><?= (int) $team['solved'] ?></b><small>Solved</small></span>
                        <span class="rankings-metric rankings-secondary"><b><?= $team['earned'] ?></b><small>Earned</small></span>
                        <span class="rankings-metric rankings-score"><b><?= $team['score'] ?></b><small>Points</small></span>
                        <span class="rankings-chevron" aria-hidden="true"></span>
                    </summary>
                    <div class="team-results">
                        <dl class="team-result-totals">
                            <div><dt>Earned points</dt><dd><?= $team['earned'] ?> from <?= $team['solved'] ?> solved</dd></div>
                            <div><dt>Tab switches</dt><dd><?= $team['penalties']['tab'] ?> &times; &minus;100</dd></div>
                            <div><dt>Confirmed screenshots</dt><dd><?= $team['penalties']['screenshot'] ?> &times; &minus;50</dd></div>
                            <div><dt>Confirmed copy/paste</dt><dd><?= $team['penalties']['clipboard'] ?> &times; &minus;20</dd></div>
                            <div><dt>Total deducted</dt><dd><?= $team['deducted'] ?></dd></div>
                            <div><dt>Time to last solve</dt><dd><?= formatSolveDuration($team['last_solve']) ?></dd></div>
                            <?php if ($ownTeam && !$official && $team['pending']): ?>
                                <div><dt>Pending review</dt><dd><?= $team['pending'] ?></dd></div>
                            <?php endif; ?>
                            <?php if ($ownTeam && $showSignals): ?>
                                <div><dt>Screenshot signals recorded</dt><dd><?= $team['screenshot_signals'] ?? 0 ?></dd></div>
                            <?php endif; ?>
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
                                        </div>
                                        <div class="question-outcome">
                                            <span class="verdict <?= $problem['accepted'] ? 'accepted' : 'not-accepted' ?>"><?= $problem['accepted'] ? 'Accepted' : 'Not accepted' ?></span>
                                            <?php if ($problem['accepted'] && $problem['active_seconds'] !== null): ?>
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
    <link rel="icon" type="image/webp" href="images/codecom-logo.webp">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Leaderboard // <?= $siteName ?></title>
    <link rel="stylesheet" href="assets/css/theme.css?v=<?= substr(hash_file('sha256', __DIR__ . '/assets/css/theme.css'), 0, 12) ?>">
    <link rel="stylesheet" href="assets/css/leaderboard.css?v=<?= substr(hash_file('sha256', __DIR__ . '/assets/css/leaderboard.css'), 0, 12) ?>">
    <?php if ($enabled): ?><script src="assets/js/leaderboard.js?v=<?= hash_file('sha256', __DIR__ . '/assets/js/leaderboard.js') ?>" defer></script><?php endif; ?>
</head>
<body class="live-rankings">
    <nav class="rankings-nav" aria-label="Portal navigation">
        <a class="rankings-brand" href="index.php" aria-label="<?= $siteName ?> dashboard"><img src="images/codecom-logo.webp" alt="" width="128" height="44"></a>
        <a href="index.php"><span aria-hidden="true">&larr; </span>Dashboard</a>
    </nav>
    <main>
        <header class="rankings-header">
            <div class="rankings-intro">
                <h1>Leaderboard</h1>
                <?php if ($examId): ?><p><?= htmlspecialchars($exams[$examId]) ?></p><?php endif; ?>
            </div>
            <?php if ($enabled): ?>
            <dl class="rankings-rules" aria-label="Scoring rules">
                <div><dt>Solved question</dt><dd>+100</dd></div>
                <div><dt>Tab switch</dt><dd>&minus;100</dd></div>
                <div><dt>Confirmed screenshot</dt><dd>&minus;50</dd></div>
                <div><dt>Confirmed copy or paste</dt><dd>&minus;20</dd></div>
            </dl>
            <?php endif; ?>
        </header>
        <?php if ($enabled): ?>
            <div class="rankings-toolbar">
            <?php if ($exams): ?>
                <form method="get" class="rankings-exam-form">
                    <label for="rankings-exam">Exam</label>
                    <select id="rankings-exam" name="exam">
                        <?php foreach ($exams as $id => $title): ?>
                            <option value="<?= (int) $id ?>" <?= (int) $id === $examId ? 'selected' : '' ?>><?= htmlspecialchars($title) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <button type="submit">View standings</button>
                </form>
            <?php endif; ?>
            <div class="rankings-refresh">
                <p id="standings-status" role="status">Refreshes every <?= (int) $refreshSeconds ?> seconds</p>
                <button id="refresh-standings" type="button" aria-label="Refresh standings"><span aria-hidden="true">&#8635;</span> Refresh</button>
            </div>
            </div>
        <?php endif; ?>
        <?= $board ?>
    </main>
    <?php require __DIR__ . '/app/Site/help_reply_notification.php'; ?>
</body>
</html>
