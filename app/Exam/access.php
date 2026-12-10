<?php

function examCsrfToken(?int $exam = null): string
{
    $secret = $_SESSION['exam_csrf'] ??= bin2hex(random_bytes(32));
    $exam ??= (int) ($_SESSION['exam_id'] ?? 0);
    return hash_hmac('sha256', (string) $exam, $secret);
}

function validExamCsrf($token, ?int $exam = null): bool
{
    return is_string($token) && hash_equals(examCsrfToken($exam), $token);
}

function activeExamDeadline(PDO $pdo): int
{
    if (!isset($_SESSION['team_id'], $_SESSION['exam_id'])) {
        return 0;
    }
    $stmt = $pdo->prepare('SELECT UNIX_TIMESTAMP(a.deadline_at) FROM exam_attempts a
        JOIN exams e ON e.id = a.exam_id
        LEFT JOIN exam_monitor m ON m.exam_id = a.exam_id AND m.team_id = a.team_id
        WHERE a.team_id = ? AND a.exam_id = ? AND e.available = 1 AND a.deadline_at > NOW()
        AND m.terminated_at IS NULL
        ORDER BY a.id LIMIT 1');
    $stmt->execute([$_SESSION['team_id'], $_SESSION['exam_id']]);
    return (int) $stmt->fetchColumn();
}
