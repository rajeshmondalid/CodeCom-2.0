<?php
require dirname(__DIR__) . '/app/Admin/require_admin.php';
require __DIR__ . '/config.php';
header('Cache-Control: no-store');

$examId = filter_input(INPUT_GET, 'exam', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$exams = $pdo->query('SELECT id, title FROM exams ORDER BY id DESC')->fetchAll(PDO::FETCH_ASSOC);
$events = [];
$unavailable = false;
try {
    $query = 'SELECT a.recorded_at, a.exam_id, a.team_id, a.event_type,
              e.title AS exam_title, t.team_name
              FROM exam_activity a
              LEFT JOIN exams e ON e.id = a.exam_id
              LEFT JOIN teams t ON t.id = a.team_id';
    $stmt = $pdo->prepare($query . ($examId ? ' WHERE a.exam_id = ?' : '') . ' ORDER BY a.id DESC LIMIT 200');
    $stmt->execute($examId ? [$examId] : []);
    $events = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $error) {
    $unavailable = true;
    error_log('CodeCom could not read exam activity.');
}
$eventNames = [
    'fullscreen-enter' => 'Entered fullscreen', 'fullscreen-exit' => 'Exited fullscreen',
    'tab-hidden' => 'Exam tab hidden', 'focus-lost' => 'Window lost focus',
    'screenshot-shortcut' => 'Screenshot shortcut signal',
    'page-left' => 'Left or reloaded the exam page', 'copy' => 'Blocked copy',
    'cut' => 'Blocked cut', 'paste' => 'Blocked paste', 'drop' => 'Blocked drag and drop',
];
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Exam Activity | CodeCom</title>
    <style>
        body { margin: 0; padding: 24px; background: #0d1117; color: #e6edf3; font: 1rem/1.5 system-ui, sans-serif; }
        main { max-width: 1000px; margin: auto; }
        a { color: #79b8ff; }
        form { display: flex; align-items: center; flex-wrap: wrap; gap: 10px; margin: 20px 0; }
        select, button { background: #161b22; color: inherit; border: 1px solid #475269; border-radius: 6px; padding: 8px; font: inherit; }
        .table-scroll { overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; background: #161b22; }
        caption { text-align: left; padding: 10px; }
        th, td { text-align: left; padding: 10px; border-bottom: 1px solid #30363d; }
        td:first-child { font-variant-numeric: tabular-nums; white-space: nowrap; }
    </style>
    <link rel="stylesheet" href="../assets/css/theme.css">
</head>
<body>
<main>
    <a href="index.php">Back to dashboard</a>
    <h1>Exam activity</h1>
    <p>Review browser activity in context. Students may lose focus or exit fullscreen for ordinary reasons.</p>
    <form method="get">
        <label for="exam">Exam</label>
        <select id="exam" name="exam">
            <option value="">All exams</option>
            <?php foreach ($exams as $exam): ?>
                <option value="<?= (int) $exam['id'] ?>" <?= $examId === (int) $exam['id'] ? 'selected' : '' ?>>
                    <?= htmlspecialchars($exam['title']) ?>
                </option>
            <?php endforeach; ?>
        </select>
        <button type="submit">Apply filter</button>
    </form>
    <?php if ($unavailable): ?>
        <p>Activity history is unavailable. Check that the exam activity database migration has been applied.</p>
    <?php elseif (!$events): ?>
        <p>No browser activity has been recorded for this selection.</p>
    <?php else: ?>
        <div class="table-scroll">
            <table>
                <caption>Latest 200 events by server time</caption>
                <thead><tr><th scope="col">Time</th><th scope="col">Exam</th><th scope="col">Team</th><th scope="col">Activity</th></tr></thead>
                <tbody>
                <?php foreach ($events as $event): ?>
                    <tr>
                        <td><?= htmlspecialchars($event['recorded_at']) ?></td>
                        <td><?= htmlspecialchars($event['exam_title'] ?? ('Exam ' . $event['exam_id'])) ?></td>
                        <td><?= htmlspecialchars($event['team_name'] ?? ('Team ' . $event['team_id'])) ?></td>
                        <td><?= htmlspecialchars($eventNames[$event['event_type']] ?? $event['event_type']) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</main>
</body>
</html>
