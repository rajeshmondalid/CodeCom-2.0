<?php

function examCsrfToken(?int $exam = null): string
{
    $secret = $_SESSION['exam_csrf'] ??= bin2hex(random_bytes(32));
    $scope = $exam !== null ? "start:{$exam}" : sprintf('attempt:%d:%d',
        $_SESSION['exam_id'] ?? 0, $_SESSION['exam_attempt_id'] ?? 0);
    return hash_hmac('sha256', $scope, $secret);
}

function validExamCsrf($token, ?int $exam = null): bool
{
    return ($exam !== null || !empty($_SESSION['exam_attempt_id']))
        && is_string($token) && hash_equals(examCsrfToken($exam), $token);
}

function findActiveExamAttempt(PDO $pdo, ?int $attemptId = null): ?array
{
    if (!isset($_SESSION['team_id'], $_SESSION['exam_id'])) {
        return null;
    }
    $params = [$_SESSION['team_id'], $_SESSION['exam_id']];
    if ($attemptId !== null) $params[] = $attemptId;
    $stmt = $pdo->prepare('SELECT a.id, UNIX_TIMESTAMP(a.deadline_at) AS deadline FROM exam_attempts a
        JOIN exams e ON e.id = a.exam_id
        LEFT JOIN exam_monitor m ON m.exam_id = a.exam_id AND m.team_id = a.team_id
        WHERE a.team_id = ? AND a.exam_id = ? AND e.available = 1 AND a.deadline_at > NOW()
        AND m.terminated_at IS NULL' . ($attemptId === null ? '' : ' AND a.id = ?') . ' ORDER BY a.id LIMIT 1');
    $stmt->execute($params);
    return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
}

function activeExamDeadline(PDO $pdo): int
{
    $boundAttempt = (int) ($_SESSION['exam_attempt_id'] ?? 0);
    if (!$boundAttempt) return 0;
    return (int) (findActiveExamAttempt($pdo, $boundAttempt)['deadline'] ?? 0);
}

function boundExamAttemptWasReset(PDO $pdo): bool
{
    if (!isset($_SESSION['exam_attempt_id'], $_SESSION['exam_id'], $_SESSION['team_id'])) {
        return false;
    }
    $archive = $pdo->prepare('SELECT 1 FROM exam_monitor_history WHERE attempt_id = ? AND exam_id = ? AND team_id = ?');
    $archive->execute([$_SESSION['exam_attempt_id'], $_SESSION['exam_id'], $_SESSION['team_id']]);
    return $archive->fetchColumn() !== false;
}
