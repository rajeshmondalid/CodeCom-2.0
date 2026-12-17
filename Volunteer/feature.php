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
$adminPages = [
    'teams' => 'teams.php',
    'exams' => 'exams.php',
    'questions' => 'questions.php',
    'submissions' => 'submissions.php',
    'results' => 'results.php',
    'queries' => 'queries.php',
    'activities' => 'exam_activity.php',
    'notices' => 'manage_notices.php',
];
if (!$actions || !in_array($feature, ['submissions', 'results', 'activities'], true) || ($_GET['records'] ?? '') !== '1') {
    require dirname(__DIR__) . '/Admin/' . $adminPages[$feature];
    exit;
}

$definitions = [
    'teams' => ['SELECT id AS record_id, team_name AS `Team`, ld_name AS `Leader`, ld_em AS `Email`, ld_ph AS `Phone` FROM teams ORDER BY id DESC'],
    'exams' => ['SELECT id AS record_id, title AS `Exam`, date AS `Date`, IF(available = 1, "Available", "Unavailable") AS `Status`, total_marks AS `Marks` FROM exams ORDER BY date DESC, id DESC'],
    'questions' => ['SELECT q.id AS record_id, q.title AS `Question`, e.title AS `Exam` FROM questions q LEFT JOIN exams e ON e.id = q.exam_id ORDER BY q.id DESC'],
    'submissions' => ['SELECT s.id AS record_id, s.id AS `ID`, t.team_name AS `Team`, e.title AS `Exam`, IF(s.pass = 1, "Accepted", "Not accepted") AS `Result` FROM submissions s LEFT JOIN teams t ON t.id = s.team_id LEFT JOIN exams e ON e.id = s.exam_id ORDER BY s.id DESC'],
    'results' => ['SELECT r.id AS record_id, t.team_name AS `Team`, e.title AS `Exam`, r.result AS `Score` FROM results r LEFT JOIN teams t ON t.id = r.team_id LEFT JOIN exams e ON e.id = r.exam_id ORDER BY r.id DESC'],
    'queries' => ['SELECT id AS record_id, team_name AS `Team`, leader_name AS `Leader`, leader_email AS `Email`, status AS `Status`, created_at AS `Received` FROM help_desk_queries ORDER BY created_at DESC, id DESC'],
    'activities' => ['SELECT id AS record_id, team_id AS `Team ID`, exam_id AS `Exam ID`, event_type AS `Event`, recorded_at AS `Time` FROM exam_activity ORDER BY recorded_at DESC, id DESC'],
];
$rows = [];
$loadError = '';
$page = filter_input(INPUT_GET, 'page', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 1000000]]) ?: 1;
$pageSize = 50;
$hasNext = false;
try {
    $sql = $definitions[$feature][0];
    $offset = ($page - 1) * $pageSize;
    $rows = $pdo->query($sql . ' LIMIT ' . ($pageSize + 1) . ' OFFSET ' . $offset)->fetchAll(PDO::FETCH_ASSOC);
    $hasNext = count($rows) > $pageSize;
    if ($hasNext) {
        array_pop($rows);
    }
} catch (PDOException $exception) {
    error_log('Volunteer feature load failed: ' . $feature . ' SQLSTATE ' . $exception->getCode());
    $loadError = 'This data is temporarily unavailable.';
}
require __DIR__ . '/partials/header.php';
?>
<header class="portal-heading portal-heading-row">
    <div><h1><?= htmlspecialchars($catalog[$feature][0]) ?></h1><p><?= htmlspecialchars($catalog[$feature][1]) ?></p></div>
    <span class="volunteer-status volunteer-status-active"><?= $actions ? 'View + ' . implode(' + ', array_map('ucfirst', $actions)) : 'View only' ?></span>
</header>
<p><a href="?name=<?= urlencode($feature) ?>">Back to overview</a></p>
<?php if (!empty($_SESSION['volunteer_record_saved'])): unset($_SESSION['volunteer_record_saved']); ?>
    <p class="portal-empty" role="status">Record updated.</p>
<?php endif; ?>
<?php if ($loadError): ?>
    <p class="portal-alert" role="alert"><?= htmlspecialchars($loadError) ?></p>
<?php elseif (!$rows): ?>
    <p class="portal-empty">No records are available yet.</p>
<?php else: ?>
    <div class="portal-table-wrap" tabindex="0" role="region" aria-label="<?= htmlspecialchars($pageTitle) ?>"><table><thead><tr>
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
<?php if (!$loadError && ($page > 1 || $hasNext)): ?>
    <nav class="portal-pagination" aria-label="Record pages">
        <?php if ($page > 1): ?><a href="?name=<?= urlencode($feature) ?>&amp;records=1&amp;page=<?= $page - 1 ?>">Previous</a><?php endif; ?>
        <span>Page <?= $page ?></span>
        <?php if ($hasNext): ?><a href="?name=<?= urlencode($feature) ?>&amp;records=1&amp;page=<?= $page + 1 ?>">Next</a><?php endif; ?>
    </nav>
<?php endif; ?>
<?php require __DIR__ . '/partials/footer.php'; ?>
