<?php
$volunteerView = isset($volunteer, $feature);
if (!$volunteerView) {
    require dirname(__DIR__) . '/app/Admin/require_admin.php';
}
require_once __DIR__ . '/config.php';

$title = 'Exam results';
require __DIR__ . '/partials/common.php';
?>
<body class="results-admin">
    <style>
        .results-content { width: min(100%, 76rem); margin: 0 auto; }
        .results-table-wrap { overflow-x: auto; }
    </style>
    <?php if ($volunteerView): ?>
        <?php require dirname(__DIR__) . '/Volunteer/partials/navigation.php'; ?>
    <?php else: ?>
        <?php require __DIR__ . '/partials/sidebar.php'; ?>
    <?php endif; ?>

    <?php if ($volunteerView && array_intersect(['edit', 'delete'], $volunteer['grants'][$feature])): ?>
        <p><a class="site-button" href="?name=<?= urlencode($feature) ?>&amp;records=1">Manage individual records</a></p>
    <?php endif; ?>    <main class="results-content">
        <h1>Exam results</h1>
        <div class="results-table-wrap">
<?php
try {
    // Fetch all exams
    $stmt = $pdo->query("SELECT * FROM exams");
    $exams = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo "<table border='1'>
            <tr>
                <th>Exam Name</th>
                <th>Team</th>
                <th>Total Marks</th>
                <th>User Marks</th>
            </tr>";

    foreach ($exams as $exam) {
        $examId = $exam['id'];

        // Fetch the team_id from submissions (assuming submissions for each question in the exam)
        $stmtTeam = $pdo->prepare("SELECT DISTINCT team_id FROM submissions WHERE exam_id = :exam_id");
        $stmtTeam->execute(['exam_id' => $examId]);
        $team = $stmtTeam->fetch(PDO::FETCH_ASSOC);
        $teamId = $team ? $team['team_id'] : null;

        // Fetch the team name using the team_id
        if ($teamId) {
            $stmtTeamName = $pdo->prepare("SELECT team_name FROM teams WHERE id = :team_id");
            $stmtTeamName->execute(['team_id' => $teamId]);
            $teamData = $stmtTeamName->fetch(PDO::FETCH_ASSOC);
            $teamName = $teamData ? $teamData['team_name'] : 'No Team';
        } else {
            $teamName = 'No Team';
        }

        // Fetch questions for the current exam
        $stmtQuestions = $pdo->prepare("SELECT * FROM questions WHERE exam_id = :exam_id");
        $stmtQuestions->execute(['exam_id' => $examId]);
        $questions = $stmtQuestions->fetchAll(PDO::FETCH_ASSOC);
        $totalMarks = count($questions) * 10;

        // Initialize User Marks
        $userMarks = 0;

        // Loop through questions to fetch submissions
        foreach ($questions as $question) {
            $questionId = $question['id'];

            // Count submissions with pass = 1
            $stmtSubmissions = $pdo->prepare("SELECT * FROM submissions WHERE question_id = :question_id AND pass = 1");
            $stmtSubmissions->execute(['question_id' => $questionId]);
            $userMarks += $stmtSubmissions->rowCount() * 10;
        }

        // Output each exam's data in table rows
        $examTitle = htmlspecialchars($exam['title']);
        $teamName = htmlspecialchars($teamName);
        echo "<tr>
                <td>$examTitle</td>
                <td>$teamName</td>
                <td>$totalMarks</td>
                <td>$userMarks</td>
              </tr>";
    }

    echo "</table>";

} catch (PDOException $e) {
    echo "Results are temporarily unavailable.";
}

// Close the connection
$pdo = null;
?>
        </div>
    </main>
</body>
</html>
