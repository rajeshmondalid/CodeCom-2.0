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
$actions = array_intersect(['edit', 'delete'], $volunteer['grants'][$feature]);

$definitions = [
    'teams' => ['SELECT id AS record_id, team_name AS `Team`, ld_name AS `Leader`, ld_em AS `Email`, ld_ph AS `Phone` FROM teams ORDER BY id DESC LIMIT 100'],
    'exams' => ['SELECT id AS record_id, title AS `Exam`, date AS `Date`, IF(available = 1, "Available", "Unavailable") AS `Status`, total_marks AS `Marks` FROM exams ORDER BY date DESC LIMIT 100'],
    'questions' => ['SELECT q.id AS record_id, q.title AS `Question`, e.title AS `Exam` FROM questions q LEFT JOIN exams e ON e.id = q.exam_id ORDER BY q.id DESC LIMIT 100'],
    'submissions' => ['SELECT s.id AS record_id, s.id AS `ID`, t.team_name AS `Team`, e.title AS `Exam`, IF(s.pass = 1, "Accepted", "Not accepted") AS `Result` FROM submissions s LEFT JOIN teams t ON t.id = s.team_id LEFT JOIN exams e ON e.id = s.exam_id ORDER BY s.id DESC LIMIT 100'],
    'results' => ['SELECT r.id AS record_id, t.team_name AS `Team`, e.title AS `Exam`, r.result AS `Score` FROM results r LEFT JOIN teams t ON t.id = r.team_id LEFT JOIN exams e ON e.id = r.exam_id ORDER BY r.id DESC LIMIT 100'],
    'queries' => ['SELECT id AS record_id, team_name AS `Team`, leader_name AS `Leader`, leader_email AS `Email`, status AS `Status`, created_at AS `Received` FROM help_desk_queries ORDER BY created_at DESC LIMIT 100'],
    'activities' => ['SELECT id AS record_id, team_id AS `Team ID`, exam_id AS `Exam ID`, event_type AS `Event`, recorded_at AS `Time` FROM exam_activity ORDER BY recorded_at DESC LIMIT 100'],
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
    <div><h1><?= htmlspecialchars($catalog[$feature][0]) ?></h1><p><?= htmlspecialchars($catalog[$feature][1]) ?></p></div>
</header>
<?php if (!empty($_SESSION['volunteer_record_saved'])): unset($_SESSION['volunteer_record_saved']); ?>
    <p class="portal-empty" role="status">Record updated.</p>
<?php endif; ?>
<?php if ($loadError): ?>
    <p class="portal-alert" role="alert"><?= htmlspecialchars($loadError) ?></p>
<?php elseif (!$rows): ?>
    <p class="portal-empty">No records are available yet.</p>
<?php else: ?>
    <div class="portal-table-wrap"><table><thead><tr>
        <?php foreach (array_keys(array_diff_key($rows[0], ['record_id' => true])) as $heading): ?><th><?= htmlspecialchars($heading) ?></th><?php endforeach; ?>
        <?php if ($actions): ?><th scope="col">Actions</th><?php endif; ?>
    </tr></thead><tbody>
        <?php foreach ($rows as $row): ?>
            <tr>
                <?php foreach (array_diff_key($row, ['record_id' => true]) as $value): ?>
                    <td><?= htmlspecialchars((string) ($value ?? '—')) ?></td>
                <?php endforeach; ?>
                <?php if ($actions): ?>
                    <td class="portal-record-actions">
                        <?php foreach ($actions as $action): ?>
                            <a href="record.php?name=<?= urlencode($feature) ?>&amp;id=<?= (int) $row['record_id'] ?>&amp;action=<?= $action ?>"><?= ucfirst($action) ?></a>
                        <?php endforeach; ?>
                    </td>
                <?php endif; ?>
            </tr>
        <?php endforeach; ?>
    </tbody></table></div>
<?php endif; ?>
<?php require __DIR__ . '/partials/footer.php'; ?>
