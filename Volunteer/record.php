<?php
require_once dirname(__DIR__) . '/Admin/config.php';
require dirname(__DIR__) . '/app/Volunteer/access.php';

$catalog = volunteerFeatureCatalog();
$feature = filter_input(INPUT_GET, 'name');
$action = filter_input(INPUT_GET, 'action');
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if (!isset($catalog[$feature]) || $feature === 'notices' || !in_array($action, ['edit', 'delete'], true) || !$id) {
    http_response_code(404);
    exit('Record not found.');
}
$volunteer = requireVolunteer($pdo, $feature);
if (!in_array($action, $volunteer['grants'][$feature], true)) {
    http_response_code(403);
    require __DIR__ . '/partials/access-denied.php';
    exit;
}
if ($feature === 'teams' && $action === 'edit') {
    $volunteerTeamEditor = true;
    require dirname(__DIR__) . '/Admin/edit_team.php';
    exit;
}
if ($feature === 'exams' && $action === 'edit') {
    require dirname(__DIR__) . '/Admin/edit_exam.php';
    exit;
}

// Keep editable fields explicit. Credentials, record relationships and source code are excluded.
$definitions = [
    'teams' => ['teams', 'team_name', 'Team name', 100],
    'exams' => ['exams', 'title', 'Exam title', 255],
    'questions' => ['questions', 'title', 'Question title', 255],
    'submissions' => ['submissions', 'pass', 'Result', ['0' => 'Not accepted', '1' => 'Accepted']],
    'results' => ['results', 'result', 'Score', 'number'],
    'queries' => ['help_desk_queries', 'status', 'Status', ['open' => 'Open', 'resolved' => 'Resolved']],
    'activities' => ['exam_activity', 'event_type', 'Event type', [
        'fullscreen-enter' => 'Fullscreen enter', 'fullscreen-exit' => 'Fullscreen exit',
        'tab-hidden' => 'Tab hidden', 'tab-visible' => 'Tab visible', 'focus-lost' => 'Focus lost',
        'page-left' => 'Page left', 'copy' => 'Copy', 'cut' => 'Cut', 'paste' => 'Paste',
        'drop' => 'Drop', 'screenshot-shortcut' => 'Screenshot shortcut',
    ]],
];
[$table, $column, $label, $rule] = $definitions[$feature];
$back = 'feature.php?name=' . urlencode($feature);
if (in_array($feature, ['submissions', 'results', 'activities'], true)) {
    $back .= '&records=1';
}
$_SESSION['volunteer_record_csrf'] ??= bin2hex(random_bytes(32));
$csrf = $_SESSION['volunteer_record_csrf'];
$isPost = $_SERVER['REQUEST_METHOD'] === 'POST';
if ($isPost && (!is_string($_POST['csrf'] ?? null) || !hash_equals($csrf, $_POST['csrf']))) {
    http_response_code(403);
    exit('The form expired. Reload it and try again.');
}

try {
    $lookup = $pdo->prepare("SELECT id, $column AS field_value FROM $table WHERE id = ?");
    $lookup->execute([$id]);
    $record = $lookup->fetch(PDO::FETCH_ASSOC);
} catch (PDOException $exception) {
    error_log('Volunteer record lookup failed: ' . $exception->getCode());
    http_response_code(503);
    exit('Record unavailable.');
}
if (!$record) {
    http_response_code(404);
    exit('Record not found.');
}

$value = (string) $record['field_value'];
$error = '';
if ($isPost) {
    try {
        if ($action === 'delete') {
            // Avoid deleting parent rows with operational records that may lack foreign keys.
            $dependencies = [
                'teams' => ['submissions' => 'team_id', 'results' => 'team_id', 'exam_attempts' => 'team_id',
                    'help_desk_queries' => 'team_id', 'exam_activity' => 'team_id', 'exam_monitor' => 'team_id',
                    'exam_problem_active_time' => 'team_id', 'exam_monitor_history' => 'team_id'],
                'exams' => ['questions' => 'exam_id', 'submissions' => 'exam_id', 'results' => 'exam_id',
                    'exam_attempts' => 'exam_id', 'help_desk_queries' => 'exam_id', 'exam_activity' => 'exam_id',
                    'exam_monitor' => 'exam_id', 'exam_problem_active_time' => 'exam_id', 'exam_monitor_history' => 'exam_id'],
                'questions' => ['exams' => 'question_id', 'submissions' => 'question_id',
                    'exam_problem_active_time' => 'question_id', 'exam_monitor' => 'active_question_id'],
            ];
            $sql = "DELETE FROM $table WHERE id = ?";
            $parameters = [$id];
            foreach ($dependencies[$feature] ?? [] as $relatedTable => $relatedColumn) {
                $sql .= " AND NOT EXISTS (SELECT 1 FROM $relatedTable WHERE $relatedColumn = ?)";
                $parameters[] = $id;
            }
            $delete = $pdo->prepare($sql);
            $delete->execute($parameters);
            if ($delete->rowCount() !== 1) {
                $error = 'This record could not be deleted. It may still have related records.';
            }
        } else {
            $value = is_string($_POST['value'] ?? null) ? trim($_POST['value']) : '';
            if (is_array($rule)) {
                $valid = array_key_exists($value, $rule);
            } elseif ($rule === 'number') {
                $valid = is_numeric($value) && abs((float) $value) <= 3.4e38;
            } else {
                $valid = preg_match('/\A[^\p{Cc}]{1,' . $rule . '}\z/u', $value);
            }
            if ($valid) {
                $pdo->prepare("UPDATE $table SET $column = ? WHERE id = ?")->execute([$value, $id]);
            } else {
                $error = 'Enter a valid value for ' . strtolower($label) . '.';
            }
        }
    } catch (PDOException $exception) {
        error_log('Volunteer record change failed: ' . $exception->getCode());
        $error = 'The record could not be changed. Ask an administrator to review it.';
    }
    if ($error === '') {
        $_SESSION['volunteer_record_saved'] = true;
        header('Location: ' . $back, true, 303);
        exit;
    }
}

$pageTitle = ucfirst($action) . ' record';
require __DIR__ . '/partials/header.php';
?>
<header class="portal-heading portal-heading-row">
    <div><h1><?= htmlspecialchars($pageTitle) ?></h1><p><?= htmlspecialchars($catalog[$feature][0]) ?> · #<?= $id ?></p></div>
    <a href="<?= htmlspecialchars($back) ?>">Cancel</a>
</header>
<?php if ($error): ?><p class="portal-alert" role="alert"><?= htmlspecialchars($error) ?></p><?php endif; ?>
<form method="post" class="volunteer-admin-card">
    <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf) ?>">
    <?php if ($action === 'delete'): ?>
        <p>Permanently delete record #<?= $id ?>?</p>
        <button type="submit" class="workspace-danger">Delete record</button>
    <?php else: ?>
        <label><?= htmlspecialchars($label) ?>
            <?php if (is_array($rule)): ?>
                <select name="value" required>
                    <option value="">Select a value</option>
                    <?php foreach ($rule as $option => $caption): ?>
                        <option value="<?= htmlspecialchars((string) $option) ?>" <?= $value === (string) $option ? 'selected' : '' ?>><?= htmlspecialchars($caption) ?></option>
                    <?php endforeach; ?>
                </select>
            <?php elseif ($rule === 'number'): ?>
                <input name="value" type="number" step="any" value="<?= htmlspecialchars($value) ?>" required>
            <?php else: ?>
                <input name="value" maxlength="<?= $rule ?>" value="<?= htmlspecialchars($value) ?>" required>
            <?php endif; ?>
        </label>
        <button type="submit">Save changes</button>
    <?php endif; ?>
</form>
<?php require __DIR__ . '/partials/footer.php'; ?>
