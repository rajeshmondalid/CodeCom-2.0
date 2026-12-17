<?php
require_once __DIR__ . '/Admin/config.php';
require __DIR__ . '/app/Site/settings.php';
session_start();

// 1. Security Check
if (!isset($_SESSION['email'])) {
    header('Location: login.php');
    exit;
}

// 2. Fetch Team Details
$siteSettings = readSiteSettings($pdo);
$siteName = htmlspecialchars($siteSettings['site_name']);
$stmt = $pdo->prepare("SELECT * FROM teams WHERE ld_em = ?");
$stmt->execute([$_SESSION['email']]);
$teams = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$teams) {
    die("Team data not found.");
}

$team_id = $teams['id'];
$showCertificate = false;
if ($siteSettings['show_certificate_shortcut']) {
    $attendance = $pdo->prepare('SELECT EXISTS(SELECT 1 FROM submissions WHERE team_id = ?)');
    $attendance->execute([$team_id]);
    $showCertificate = (bool) $attendance->fetchColumn();
    foreach (['exam_attempts', 'exam_monitor_history'] as $table) {
        if ($showCertificate) {
            break;
        }
        try {
            $attendance = $pdo->prepare("SELECT EXISTS(SELECT 1 FROM {$table} WHERE team_id = ?)");
            $attendance->execute([$team_id]);
            $showCertificate = (bool) $attendance->fetchColumn();
        } catch (PDOException $error) {
            // Older deployments may lack an attendance table.
            if ((int) ($error->errorInfo[1] ?? 0) !== 1146) {
                throw $error;
            }
        }
    }
}
$rosterSize = 1;
foreach (['m1_name', 'm2_name', 'm3_name'] as $memberName) {
    if (trim((string) ($teams[$memberName] ?? '')) !== '') {
        $rosterSize++;
    }
}

// 3. Fetch Active Exams
$stmt = $pdo->prepare("SELECT * FROM exams WHERE available = 1");
$stmt->execute();
$exams = $stmt->fetchAll(PDO::FETCH_ASSOC);

// 4. Fetch Recent Submissions
$stmtSub = $pdo->prepare("
    SELECT s.pass, q.title 
    FROM submissions s
    JOIN questions q ON s.question_id = q.id
    WHERE s.team_id = ?
    ORDER BY s.id DESC LIMIT 5
");
$stmtSub->execute([$team_id]);
$submissions = $stmtSub->fetchAll(PDO::FETCH_ASSOC);
$solves = $pdo->prepare('SELECT COUNT(DISTINCT question_id) FROM submissions WHERE team_id = ? AND pass = 1');
$solves->execute([$team_id]);
$solvedCount = (int) $solves->fetchColumn();

// 5. Fetch Latest Active Notice
$noticeStmt = $pdo->query("SELECT * FROM notices WHERE is_active = 1 ORDER BY id DESC LIMIT 1");
$active_notice = $noticeStmt->fetch(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <link rel="icon" type="image/webp" href="images/codecom-logo.webp">
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Dashboard // <?= $siteName ?></title>
    
    <script type="text/javascript">
    (function(c,l,a,r,i,t,y){
        c[a]=c[a]||function(){(c[a].q=c[a].q||[]).push(arguments)};
        t=l.createElement(r);t.async=1;t.src="https://www.clarity.ms/tag/"+i;
        y=l.getElementsByTagName(r)[0];y.parentNode.insertBefore(t,y);
    })(window, document, "clarity", "script", "v85gjw0xvw");
    </script>

    <script>
    window.clarity("identify", ...<?= json_encode([(string) $teams['id'], (string) $teams['id'], $teams['team_name'], $teams['ld_em']], JSON_HEX_TAG | JSON_INVALID_UTF8_SUBSTITUTE) ?>);
    </script>

    <link rel="stylesheet" href="assets/css/theme.css?v=<?= substr(hash_file('sha256', __DIR__ . '/assets/css/theme.css'), 0, 12) ?>">
    <link rel="stylesheet" href="assets/css/participant-dashboard.css?v=<?= substr(hash_file('sha256', __DIR__ . '/assets/css/participant-dashboard.css'), 0, 12) ?>">
</head>
<body class="participant-dashboard">


<nav class="dashboard-nav" aria-label="Participant navigation">
    <a class="dashboard-brand" href="index.php" aria-current="page">
        <img src="images/codecom-logo.webp" alt="" width="494" height="170">
        <span class="dashboard-brand-text">
            <strong><?= $siteName ?></strong>
            <?php if ($siteSettings['site_subtitle'] !== ''): ?>
                <small><?= htmlspecialchars($siteSettings['site_subtitle']) ?></small>
            <?php endif; ?>
        </span>
    </a>
    <div class="dashboard-nav-links">
        <a href="about.php">About</a>
        <a href="logout.php" class="dashboard-sign-out">Sign out</a>
    </div>
</nav>

<main class="dashboard-content">
    <header class="dashboard-hero" aria-labelledby="dashboard-team-name">
        <div class="dashboard-heading">
            <p class="dashboard-hero-label">Team dashboard</p>
            <h1 id="dashboard-team-name"><?= htmlspecialchars($teams['team_name']) ?></h1>
            <p class="dashboard-team-id">Team #SKF<?= str_pad((string) (int) $teams['id'], 3, '0', STR_PAD_LEFT) ?></p>
            <?php if ($exams || $siteSettings['leaderboard_enabled'] || $showCertificate): ?>
                <nav class="dashboard-hero-actions" aria-label="Dashboard shortcuts">
                    <?php if ($exams): ?><a class="site-button dashboard-hero-link" href="#exam-heading">View exams <span aria-hidden="true">&darr;</span></a><?php endif; ?>
                    <?php if ($siteSettings['leaderboard_enabled']): ?><a class="site-button dashboard-resource-link" href="rankings.php">Leaderboard</a><?php endif; ?>
                    <?php if ($showCertificate): ?><a class="site-button dashboard-resource-link" href="get_certificate.php">Certificates</a><?php endif; ?>
                </nav>
            <?php endif; ?>
        </div>
        <div class="dashboard-hero-art" aria-hidden="true">
            <img src="images/participant-hero.webp?v=<?= substr(hash_file('sha256', __DIR__ . '/images/participant-hero.webp'), 0, 12) ?>" alt="" width="1200" height="800" fetchpriority="high">
        </div>
    </header>

<?php if ($active_notice):
    $noticeType = $active_notice['type'] ?? 'info';
    $noticeTone = in_array($noticeType, ['warning', 'danger', 'success'], true) ? $noticeType : 'info';
?>
    <div class="dashboard-notice notice-<?= $noticeTone ?>" aria-labelledby="dashboard-notice-title">
        <h2 id="dashboard-notice-title"><?= htmlspecialchars($active_notice['title']) ?></h2>
        <p><?= nl2br(htmlspecialchars($active_notice['message'])) ?></p>
        <?php if (!empty($active_notice['link_text']) && !empty($active_notice['link_url'])
            && !preg_match('/[\x00-\x20\x7f\\\\]/', $active_notice['link_url'])
            && in_array(strtolower((string) parse_url($active_notice['link_url'], PHP_URL_SCHEME)), ['', 'https', 'http'], true)): ?>
            <a href="<?= htmlspecialchars($active_notice['link_url']) ?>"><?= htmlspecialchars($active_notice['link_text']) ?></a>
        <?php endif; ?>
    </div>
<?php endif; ?>

    <dl class="dashboard-overview" aria-label="Team overview">
        <div><dt>Exams listed</dt><dd><?= count($exams) ?></dd></div>
        <div><dt>Problems solved</dt><dd><?= $solvedCount ?></dd></div>
        <div><dt>Team members</dt><dd><?= $rosterSize ?></dd></div>
    </dl>

    <div class="dashboard-columns">
        <div class="dashboard-work">
            <section class="dashboard-section" aria-labelledby="roster-heading">
                <h2 id="roster-heading">Team roster</h2>
                <ul class="dashboard-roster">
                    <li>
                        <strong><?= htmlspecialchars($teams['ld_name']) ?> <span>Leader</span></strong>
                        <small><?= htmlspecialchars($teams['ld_em']) ?></small>
                    </li>
                    <?php foreach (['m1', 'm2', 'm3'] as $member): ?>
                        <?php if (!empty($teams[$member . '_name'])): ?>
                            <li>
                                <strong><?= htmlspecialchars($teams[$member . '_name']) ?></strong>
                                <?php if (!empty($teams[$member . '_ph'])): ?>
                                    <small><?= htmlspecialchars($teams[$member . '_ph']) ?></small>
                                <?php endif; ?>
                            </li>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </ul>
            </section>
            <section class="dashboard-section" aria-labelledby="submissions-heading">
                <h2 id="submissions-heading">Recent submissions</h2>
                <?php if ($submissions): ?>
                    <table class="dashboard-submissions">
                        <thead><tr><th scope="col">Problem</th><th scope="col">Result</th></tr></thead>
                        <tbody>
                            <?php foreach ($submissions as $submission): ?>
                                <tr>
                                    <td><?= htmlspecialchars($submission['title']) ?></td>
                                    <td><span class="submission-verdict <?= $submission['pass'] ? 'accepted' : 'not-accepted' ?>"><?= $submission['pass'] ? 'Accepted' : 'Not accepted' ?></span></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <p class="dashboard-empty">No submissions yet.</p>
                <?php endif; ?>
            </section>
        </div>

        <aside class="dashboard-aside" aria-labelledby="exam-heading">
            <section class="dashboard-section" aria-labelledby="exam-heading">
                <h2 id="exam-heading">Exams</h2>
                <?php if ($exams): ?>
                    <ul class="dashboard-exams">
                        <?php foreach ($exams as $exam): ?>
                            <li>
                                <div class="dashboard-exam-title">
                                    <span class="dashboard-exam-mark" aria-hidden="true">{ }</span>
                                    <div>
                                        <h3><?= htmlspecialchars($exam['title']) ?></h3>
                                        <small><?= (int) ($exam['duration_minutes'] ?? 60) ?> minutes</small>
                                    </div>
                                </div>
                                <a href="startexam.php?exam_id=<?= (int) $exam['id'] ?>" class="site-button"
                                    onclick="const examWindow = window.open('about:blank', '_blank', 'popup'); if (examWindow) { examWindow.opener = null; examWindow.location.replace(this.href); return false; }">Open exam</a>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php else: ?>
                    <p class="dashboard-empty">No exams are available right now.</p>
                <?php endif; ?>
            </section>
            <section class="dashboard-section dashboard-support">
                <h2>Help desk</h2>
                <!-- <?php if ($siteSettings['support_whatsapp'] !== '' || $siteSettings['support_email'] !== ''): ?>
                    <div><?php require __DIR__ . '/app/Site/support_links.php'; ?></div>
                <?php endif; ?> -->
                <div><button type="button" class="site-button" data-open-help>Report a problem</button></div>
            </section>
        </aside>
    </div>
</main>
<?php
$helpTeam = $teams;
$helpSource = 'dashboard';
require __DIR__ . '/app/Site/help_dialog.php';
?>
<?php require __DIR__ . '/app/Site/help_reply_notification.php'; ?>
<footer class="dashboard-footer"><?= $siteName ?> &middot; Built by HyprDevs Software Solutions</footer>
<script src="assets/js/help-desk.js" defer></script>
</body>
</html>
