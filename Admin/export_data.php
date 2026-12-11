<?php
require dirname(__DIR__) . '/app/Admin/require_admin.php';
require 'config.php';

// 1. Check if it's a CSV request
if (isset($_GET['format']) && $_GET['format'] == 'csv') {
    
    // 2. Fetch Data
    try {
        // Query to get raw submission data
        $stmt = $pdo->query("
            SELECT s.*, t.team_name, t.ld_name, t.manual_score
            FROM submissions s
            JOIN teams t ON s.team_id = t.id
            ORDER BY s.team_id
        ");
        $submissions = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        die("Error fetching data");
    }

    // 3. Process Data (Same Logic as submissions.php)
    $teamStats = [];
    foreach ($submissions as $submission) {
        $tid = $submission['team_id'];
        if (!isset($teamStats[$tid])) {
            $teamStats[$tid] = [
                'team_name' => $submission['team_name'],
                'leader_name' => $submission['ld_name'],
                'manual_score' => $submission['manual_score'] ?? 0,
                'total_attempts' => 0,
                'solved_count' => 0
            ];
        }
        $teamStats[$tid]['total_attempts']++;
        if ($submission['pass'] == 1) {
            $teamStats[$tid]['solved_count']++;
        }
    }

    // 4. Send Headers to Download File
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="CodeCom_Results_' . date('Y-m-d') . '.csv"');

    // 5. Open Output Stream
    $output = fopen('php://output', 'w');

    // 6. Write Column Headers
    fputcsv($output, ['Team ID', 'Team Name', 'Team Leader', 'Questions Solved', 'Total Questions', 'Accuracy %', 'Bonus Score']);

    // 7. Write Rows
    foreach ($teamStats as $tid => $team) {
        $percentage = ($team['total_attempts'] > 0) ? round(($team['solved_count'] / $team['total_attempts']) * 100) . '%' : '0%';
        
        fputcsv($output, [
            $tid,
            preg_replace('/^(?=[\s]*[=+@-]|[\t\r\n])/', "'", $team['team_name']),
            preg_replace('/^(?=[\s]*[=+@-]|[\t\r\n])/', "'", $team['leader_name']),
            $team['solved_count'],
            $team['total_attempts'],
            $percentage,
            $team['manual_score']
        ]);
    }

    fclose($output);
    exit;
}
?>
