<?php

function ensureProblemTimingSchema(PDO $pdo): void
{
    $pdo->exec("CREATE TABLE IF NOT EXISTS problem_timings (
        id INT NOT NULL AUTO_INCREMENT,
        exam_id INT NOT NULL,
        team_id INT NOT NULL,
        question_id INT NOT NULL,
        started_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        solved_at DATETIME DEFAULT NULL,
        duration_seconds INT UNSIGNED DEFAULT NULL,
        PRIMARY KEY (id),
        UNIQUE KEY uq_problem_timing (exam_id, team_id, question_id),
        KEY idx_problem_timing_scoreboard (team_id, solved_at)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");
}

function formatSolveDuration(?int $seconds): string
{
    if ($seconds === null) return 'Not recorded';
    $hours = intdiv($seconds, 3600);
    $minutes = intdiv($seconds % 3600, 60);
    $remaining = $seconds % 60;
    return $hours > 0
        ? sprintf('%dh %02dm %02ds', $hours, $minutes, $remaining)
        : sprintf('%dm %02ds', $minutes, $remaining);
}
