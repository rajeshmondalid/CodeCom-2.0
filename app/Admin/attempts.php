<?php

// Call inside a transaction after acquiring the team's judge lock.
function resetTeamExamAttempts(PDO $pdo, int $team, ?int $exam = null, ?int $attempt = null): bool
{
    $lock = $pdo->prepare('SELECT id FROM teams WHERE id = ? FOR UPDATE');
    $lock->execute([$team]);
    if ($lock->fetchColumn() === false) {
        return false;
    }
    $scope = 'team_id = ?';
    $params = [$team];
    if ($exam !== null) {
        $scope .= ' AND exam_id = ?';
        $params[] = $exam;
    }
    $attemptScope = $scope . ($attempt === null ? '' : ' AND id = ?');
    $attemptParams = $attempt === null ? $params : [...$params, $attempt];
    $attemptLock = $pdo->prepare('SELECT exam_id FROM exam_attempts WHERE ' . $attemptScope . ' FOR UPDATE');
    $attemptLock->execute($attemptParams);
    $exams = array_values(array_unique($attemptLock->fetchAll(PDO::FETCH_COLUMN)));
    if (!$exams) {
        return false;
    }
    $archive = $pdo->prepare('INSERT INTO exam_monitor_history
        (attempt_id, exam_id, team_id, deadline_at, tab_incidents, screenshot_signals, terminated_at)
        SELECT MAX(a.id), a.exam_id, a.team_id, MAX(a.deadline_at),
            COALESCE(MAX(m.tab_incidents), 0), COALESCE(MAX(m.screenshot_signals), 0), MAX(m.terminated_at)
        FROM exam_attempts a
        LEFT JOIN exam_monitor m ON m.exam_id = a.exam_id AND m.team_id = a.team_id
        WHERE a.team_id = ?' . ($exam === null ? '' : ' AND a.exam_id = ?')
        . ($attempt === null ? '' : ' AND a.id = ?')
        // Legacy duplicate attempt rows share one monitor record. Archive its counts once.
        . ' GROUP BY a.exam_id, a.team_id');
    $archive->execute($attemptParams);
    $pdo->prepare('DELETE FROM exam_attempts WHERE ' . $attemptScope)->execute($attemptParams);

    $monitorScope = 'team_id = ? AND exam_id IN (' . implode(', ', array_fill(0, count($exams), '?')) . ')';
    $monitorParams = [$team, ...$exams];
    $pdo->prepare('DELETE FROM exam_monitor WHERE ' . $monitorScope)->execute($monitorParams);
    $pdo->prepare('DELETE FROM exam_problem_active_time WHERE ' . $monitorScope . ' AND solved_at IS NULL')->execute($monitorParams);
    return true;
}
