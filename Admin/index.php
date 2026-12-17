<?php
session_start();

// 1. Config Loader
if (file_exists('config.php')) {
    require 'config.php';
} elseif (file_exists('../config.php')) {
    require '../config.php';
} else {
    die("Error: config.php not found.");
}

// 2. Security Check
if (!isset($_SESSION['admin_email'])) {
    header('Location: login.php');
    exit;
}

// 3. Data Fetching
require dirname(__DIR__) . '/app/Site/settings.php';
try {
    $siteName = htmlspecialchars(readSiteSettings($pdo)['site_name']);
    $stats = [];
    
    // Basic Counters
    $stats['exams'] = $pdo->query("SELECT COUNT(*) FROM exams")->fetchColumn();
    $stats['teams'] = $pdo->query("SELECT COUNT(*) FROM teams")->fetchColumn();
    $stats['questions'] = $pdo->query("SELECT COUNT(*) FROM questions")->fetchColumn();
    $stats['submissions'] = $pdo->query("SELECT COUNT(*) FROM submissions")->fetchColumn();

    // --- Team Performance Leaderboard ---
    $stmt = $pdo->query("
        SELECT 
            t.id, t.team_name, t.ld_name,
            COUNT(s.id) as total_attempts,
            COUNT(DISTINCT CASE WHEN s.pass = 1 THEN s.question_id END) as solved_count
        FROM teams t
        LEFT JOIN submissions s ON t.id = s.team_id
        GROUP BY t.id
        ORDER BY solved_count DESC, total_attempts ASC
        LIMIT 5
    ");
    $team_performance = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    die('The database operation could not be completed.');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Competition overview · <?= $siteName ?></title>
    <link rel="icon" type="image/webp" href="../images/codecom-logo.webp">
    <link rel="stylesheet" href="../assets/css/theme.css?v=<?= substr(hash_file('sha256', dirname(__DIR__, 1) . '/assets/css/theme.css'), 0, 12) ?>">
</head>
<body>
    <?php require __DIR__ . '/partials/sidebar.php'; ?>
    <main class="workspace-overview">
        <header class="workspace-hero">
            <div><p><?= $siteName ?></p><h1>Competition overview</h1></div>
            <a href="exam_activity.php">Exam activity <span aria-hidden="true">→</span></a>
        </header>
        <section class="workspace-stats" aria-label="Competition totals">
            <?php foreach (['teams' => ['Registered teams', 'teams.php'], 'exams' => ['Exams', 'exams.php'],
                'questions' => ['Questions', 'questions.php'], 'submissions' => ['Submissions', 'submissions.php']] as $key => [$label, $href]): ?>
                <a href="<?= $href ?>"><span><?= $label ?></span><strong><?= number_format((int) $stats[$key]) ?></strong></a>
            <?php endforeach; ?>
        </section>
        <div class="overview-columns">
            <section class="overview-panel">
                <header><h2>Team standings</h2><a href="teams.php">All teams →</a></header>
                <div class="standings-scroll" tabindex="0" role="region" aria-label="Team standings">
                    <table>
                        <thead><tr><th scope="col">Rank</th><th scope="col">Team / leader</th><th scope="col">Solved</th><th scope="col">Attempts</th></tr></thead>
                        <tbody>
                        <?php foreach ($team_performance as $index => $row): ?>
                            <tr><td><span class="standing-rank"><?= $index + 1 ?></span></td>
                                <td><strong><?= htmlspecialchars($row['team_name']) ?></strong><small><?= htmlspecialchars($row['ld_name']) ?></small></td>
                                <td><?= (int) $row['solved_count'] ?></td><td><?= (int) $row['total_attempts'] ?></td></tr>
                        <?php endforeach; ?>
                        <?php if (!$team_performance): ?><tr><td colspan="4">No teams have registered yet.</td></tr><?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </section>
            <section class="overview-panel">
                <header><h2>Quick actions</h2></header>
                <nav class="overview-actions" aria-label="Quick actions">
                    <a href="add_team.php">Add a team</a>
                    <a href="manage_notices.php">Post a notice</a>
                    <a href="volunteers.php">Manage volunteer access</a>
                    <a href="manage_certificates.php">Verify attendance and print certificates</a>
                    <a href="https://clarity.microsoft.com/projects/view/v85gjw0xvw/recordings" target="_blank" rel="noopener noreferrer">Clarity recordings</a>
                </nav>
            </section>
        </div>
    </main>
</body>
</html>
