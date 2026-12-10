<?php
require_once dirname(__DIR__) . '/Admin/config.php';
require dirname(__DIR__) . '/app/Volunteer/access.php';
$catalog = volunteerFeatureCatalog();
$feature = is_string($_GET['name'] ?? null) ? $_GET['name'] : '';
if (!isset($catalog[$feature])) {
    http_response_code(404);
    exit('Feature not found.');
}
$volunteer = requireVolunteer($pdo, $feature);
$pageTitle = $catalog[$feature][0];

$definitions = [
    'teams' => ['SELECT team_name AS `Team`, ld_name AS `Leader`, ld_em AS `Email`, ld_ph AS `Phone` FROM teams ORDER BY id DESC LIMIT 100'],
    'exams' => ['SELECT title AS `Exam`, date AS `Date`, IF(available = 1, "Available", "Unavailable") AS `Status`, total_marks AS `Marks` FROM exams ORDER BY date DESC LIMIT 100'],
    'questions' => ['SELECT q.title AS `Question`, e.title AS `Exam` FROM questions q LEFT JOIN exams e ON e.id = q.exam_id ORDER BY q.id DESC LIMIT 100'],
    'submissions' => ['SELECT s.id AS `ID`, t.team_name AS `Team`, e.title AS `Exam`, IF(s.pass = 1, "Accepted", "Not accepted") AS `Result` FROM submissions s LEFT JOIN teams t ON t.id = s.team_id LEFT JOIN exams e ON e.id = s.exam_id ORDER BY s.id DESC LIMIT 100'],
    'results' => ['SELECT t.team_name AS `Team`, e.title AS `Exam`, r.result AS `Score` FROM results r LEFT JOIN teams t ON t.id = r.team_id LEFT JOIN exams e ON e.id = r.exam_id ORDER BY r.id DESC LIMIT 100'],
    'queries' => ['SELECT team_name AS `Team`, leader_name AS `Leader`, leader_email AS `Email`, status AS `Status`, created_at AS `Received` FROM help_desk_queries ORDER BY created_at DESC LIMIT 100'],
    'activities' => ['SELECT team_id AS `Team ID`, exam_id AS `Exam ID`, event_type AS `Event`, recorded_at AS `Time` FROM exam_activity ORDER BY recorded_at DESC LIMIT 100'],
];
$rows = [];
$loadError = '';
try {
    $rows = $pdo->query($definitions[$feature][0])->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $exception) {
    error_log('Volunteer feature load failed: ' . $feature . ' SQLSTATE ' . $exception->getCode());
    $loadError = 'This data is temporarily unavailable.';
}
require __DIR__ . '/partials/header.php';
?>
<header class="portal-heading portal-heading-row">
    <div><p class="portal-eyebrow">Assigned feature</p><h1><?= htmlspecialchars($catalog[$feature][0]) ?></h1><p><?= htmlspecialchars($catalog[$feature][1]) ?></p></div>
    <a href="index.php">Back to overview</a>
</header>
<?php if ($loadError): ?>
    <p class="portal-alert" role="alert"><?= htmlspecialchars($loadError) ?></p>
<?php elseif (!$rows): ?>
    <p class="portal-empty">No records are available yet.</p>
<?php else: ?>
    <div class="portal-table-wrap"><table><thead><tr>
        <?php foreach (array_keys($rows[0]) as $heading): ?><th><?= htmlspecialchars($heading) ?></th><?php endforeach; ?>
    </tr></thead><tbody>
        <?php foreach ($rows as $row): ?><tr><?php foreach ($row as $value): ?><td><?= htmlspecialchars((string) ($value ?? '—')) ?></td><?php endforeach; ?></tr><?php endforeach; ?>
    </tbody></table></div>
<?php endif; ?>
<?php require __DIR__ . '/partials/footer.php'; ?>
