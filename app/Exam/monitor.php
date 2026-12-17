<?php

const EXAM_TAB_LIMIT = 2;

// Return one lifetime summary per team without mixing archived counts into enforcement.
function examMonitorTotalsQuery(): string
{
    return 'SELECT team_id, SUM(tab_incidents) AS tab_incidents,
            SUM(screenshot_signals) AS screenshot_signals, SUM(terminated_at IS NOT NULL) AS cancelled
        FROM (
            SELECT team_id, tab_incidents, screenshot_signals, terminated_at FROM exam_monitor
            UNION ALL
            SELECT team_id, tab_incidents, screenshot_signals, terminated_at FROM exam_monitor_history
        ) monitor_records GROUP BY team_id';
}

function examMonitorState(PDO $pdo, int $exam, int $team): array
{
    $statement = $pdo->prepare('SELECT * FROM exam_monitor WHERE exam_id = ? AND team_id = ?');
    $statement->execute([$exam, $team]);
    return $statement->fetch(PDO::FETCH_ASSOC) ?: [];
}

function examMonitorSummary(array $state): array
{
    $count = (int) ($state['tab_incidents'] ?? 0);
    return [
        'tabIncidents' => $count,
        'warnings' => min($count, EXAM_TAB_LIMIT - 1),
        'remaining' => max(0, EXAM_TAB_LIMIT - $count),
        'screenshotSignals' => (int) ($state['screenshot_signals'] ?? 0),
        'terminated' => !empty($state['terminated_at']),
    ];
}

// Call inside a transaction. The attempt row serializes timing, incidents and grading.
function lockExamAttempt(PDO $pdo, int $exam, int $team): void
{
    $statement = $pdo->prepare('SELECT id FROM exam_attempts WHERE exam_id = ? AND team_id = ? FOR UPDATE');
    $statement->execute([$exam, $team]);
    $statement->fetchAll(PDO::FETCH_COLUMN);
}

// Hold a shared exam lock while writing scores or incidents so closing and
// publishing the exam cannot race with a write from an active attempt.
function lockExamScoringWindow(PDO $pdo, int $exam): bool
{
    $statement = $pdo->prepare('SELECT available FROM exams WHERE id = ? LOCK IN SHARE MODE');
    $statement->execute([$exam]);
    return (int) $statement->fetchColumn() === 1;
}

function updateExamWorkspace(PDO $pdo, int $exam, int $team, ?int $question, array $state): void
{
    $now = (int) $pdo->query('SELECT UNIX_TIMESTAMP()')->fetchColumn();
    $elapsed = $now - (int) ($state['last_seen'] ?? 0);
    // Five-second browser heartbeats. Discard gaps when the tab stopped reporting.
    if (!empty($state['active_question_id']) && $elapsed > 0 && $elapsed <= 12) {
        $credit = $pdo->prepare('UPDATE exam_problem_active_time SET active_seconds = active_seconds + ?
            WHERE exam_id = ? AND team_id = ? AND question_id = ? AND solved_at IS NULL');
        $credit->execute([$elapsed, $exam, $team, $state['active_question_id']]);
    }
    if ($question !== null) {
        $start = $pdo->prepare('INSERT IGNORE INTO exam_problem_active_time (exam_id, team_id, question_id)
            VALUES (?, ?, ?)');
        $start->execute([$exam, $team, $question]);
    }
    $update = $pdo->prepare('INSERT INTO exam_monitor (exam_id, team_id, active_question_id, last_seen)
        VALUES (?, ?, ?, ?) ON DUPLICATE KEY UPDATE active_question_id = ?, last_seen = ?');
    $update->execute([$exam, $team, $question, $now, $question, $now]);
}

function recordExamSignal(PDO $pdo, int $exam, int $team, string $event, array $state): array
{
    if (in_array($event, ['tab-hidden', 'fullscreen-exit', 'focus-lost', 'page-left'], true)) {
        updateExamWorkspace($pdo, $exam, $team, null, $state);
    }
    if ($event === 'tab-hidden') {
        if (!empty($state['tab_hidden'])) {
            return $state;
        }
        $count = min(EXAM_TAB_LIMIT, (int) ($state['tab_incidents'] ?? 0) + 1);
        $update = $pdo->prepare('UPDATE exam_monitor SET tab_hidden = 1, tab_incidents = ?,
            terminated_at = CASE WHEN ? >= ? THEN NOW() ELSE NULL END WHERE exam_id = ? AND team_id = ?');
        $update->execute([$count, $count, EXAM_TAB_LIMIT, $exam, $team]);
    } elseif ($event === 'tab-visible') {
        $update = $pdo->prepare('UPDATE exam_monitor SET tab_hidden = 0 WHERE exam_id = ? AND team_id = ?');
        $update->execute([$exam, $team]);
        return examMonitorState($pdo, $exam, $team);
    } elseif ($event === 'screenshot-shortcut') {
        $update = $pdo->prepare('INSERT INTO exam_monitor (exam_id, team_id, screenshot_signals)
            VALUES (?, ?, 1) ON DUPLICATE KEY UPDATE screenshot_signals = screenshot_signals + 1');
        $update->execute([$exam, $team]);
    }

    $log = $pdo->prepare('INSERT INTO exam_activity (exam_id, team_id, event_type) VALUES (?, ?, ?)');
    $log->execute([$exam, $team, $event]);
    return examMonitorState($pdo, $exam, $team);
}
