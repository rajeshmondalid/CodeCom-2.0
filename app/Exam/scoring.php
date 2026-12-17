<?php

const EXAM_SOLVE_POINTS = 100;
const EXAM_INCIDENT_POINTS = ['tab-hidden' => 100, 'screenshot-shortcut' => 50, 'copy' => 20, 'paste' => 20];

function loadExamStandings(PDO $pdo, int $exam): array
{
    $published = $pdo->prepare('SELECT standings FROM exam_published_standings WHERE exam_id = ?');
    $published->execute([$exam]);
    $snapshot = $published->fetchColumn();
    if ($snapshot !== false) {
        return ['official' => true, 'teams' => json_decode($snapshot, true, 32, JSON_THROW_ON_ERROR)];
    }

    $teams = $pdo->query('SELECT id, team_name, ld_name FROM teams')->fetchAll(PDO::FETCH_UNIQUE | PDO::FETCH_ASSOC);
    $problems = $pdo->prepare('SELECT s.team_id, s.question_id, q.title AS question_title,
        MAX(s.pass = 1) AS accepted, p.active_seconds, p.solved_at,
        TIMESTAMPDIFF(SECOND, TIMESTAMPADD(MINUTE, -GREATEST(1, COALESCE(e.duration_minutes, 60)),
            (SELECT MIN(attempt.deadline_at)
                FROM (
                    SELECT exam_id, team_id, deadline_at FROM exam_attempts
                    UNION ALL
                    SELECT exam_id, team_id, deadline_at FROM exam_monitor_history
                ) attempt
                WHERE attempt.exam_id = s.exam_id AND attempt.team_id = s.team_id
                    AND attempt.deadline_at >= p.solved_at)
        ), p.solved_at) AS elapsed
        FROM submissions s
        JOIN exams e ON e.id = s.exam_id
        LEFT JOIN questions q ON q.id = s.question_id
        LEFT JOIN exam_problem_active_time p ON p.exam_id = s.exam_id AND p.team_id = s.team_id AND p.question_id = s.question_id
        WHERE s.exam_id = ?
        GROUP BY s.team_id, s.exam_id, s.question_id, q.title, p.active_seconds, p.solved_at, e.duration_minutes
        ORDER BY s.question_id');
    $problems->execute([$exam]);
    $byTeam = $problems->fetchAll(PDO::FETCH_GROUP | PDO::FETCH_ASSOC);
    $events = $pdo->prepare("SELECT a.team_id, a.event_type, COUNT(*) AS incidents,
        SUM(CASE WHEN COALESCE(r.deduct, a.event_type = 'tab-hidden') = 1 THEN 1 ELSE 0 END) AS applied,
        SUM(r.event_id IS NULL AND a.event_type <> 'tab-hidden') AS pending
        FROM exam_activity a LEFT JOIN exam_scoring_reviews r ON r.event_id = a.id
        WHERE a.exam_id = ? AND a.event_type IN ('tab-hidden', 'screenshot-shortcut', 'copy', 'paste')
        GROUP BY a.team_id, a.event_type");
    $events->execute([$exam]);
    $incidents = $events->fetchAll(PDO::FETCH_GROUP | PDO::FETCH_ASSOC);
    $cancelled = $pdo->prepare('SELECT team_id FROM exam_monitor WHERE exam_id = ? AND terminated_at IS NOT NULL');
    $cancelled->execute([$exam]);
    $cancelledTeams = array_fill_keys($cancelled->fetchAll(PDO::FETCH_COLUMN), true);

    foreach ($teams as $id => &$team) {
        $team['id'] = (int) $id;
        $team['problems'] = $byTeam[$id] ?? [];
        $solved = array_filter($team['problems'], static fn ($problem) => (bool) $problem['accepted']);
        $team['solved'] = count($solved);
        $team['earned'] = $team['solved'] * EXAM_SOLVE_POINTS;
        $latest = null;
        $allTimed = (bool) $solved;
        foreach ($solved as $problem) {
            $allTimed = $allTimed && $problem['elapsed'] !== null;
            if ($latest === null || $problem['solved_at'] > $latest['solved_at']) {
                $latest = $problem;
            }
        }
        $team['last_solve'] = $allTimed ? max(0, (int) $latest['elapsed']) : null;
        $team['cancelled'] = isset($cancelledTeams[$id]);
        $team['eligible'] = $team['solved'] > 0 && !$team['cancelled'];
        $team['penalties'] = ['tab' => 0, 'screenshot' => 0, 'clipboard' => 0];
        $team['pending'] = 0;
        $team['screenshot_signals'] = 0;
        foreach ($incidents[$id] ?? [] as $incident) {
            $type = $incident['event_type'];
            $category = match ($type) {
                'tab-hidden' => 'tab',
                'screenshot-shortcut' => 'screenshot',
                default => 'clipboard',
            };
            $team['penalties'][$category] += (int) $incident['applied'];
            $team['pending'] += (int) $incident['pending'];
            if ($category === 'screenshot') {
                $team['screenshot_signals'] = (int) $incident['incidents'];
            }
        }
        $team['deducted'] = $team['penalties']['tab'] * EXAM_INCIDENT_POINTS['tab-hidden']
            + $team['penalties']['screenshot'] * EXAM_INCIDENT_POINTS['screenshot-shortcut']
            + $team['penalties']['clipboard'] * EXAM_INCIDENT_POINTS['copy'];
        $team['score'] = $team['earned'] - $team['deducted'];
    }
    unset($team);
    return ['official' => false, 'teams' => rankExamTeams(array_values($teams))];
}

function compareExamTeams(array $left, array $right): int
{
    return ($right['score'] <=> $left['score'])
        ?: ($right['solved'] <=> $left['solved'])
        ?: (($left['last_solve'] ?? PHP_INT_MAX) <=> ($right['last_solve'] ?? PHP_INT_MAX));
}

function rankExamTeams(array $teams): array
{
    usort($teams, static fn ($left, $right) =>
        ($right['eligible'] <=> $left['eligible']) ?: compareExamTeams($left, $right) ?: ($left['id'] <=> $right['id']));
    $previous = null;
    $rank = 0;
    foreach ($teams as $index => &$team) {
        if (!$team['eligible']) {
            $team['rank'] = null;
            continue;
        }
        if ($previous === null || compareExamTeams($previous, $team) !== 0) {
            $rank = $index + 1;
        }
        $team['rank'] = $rank;
        $previous = $team;
    }
    unset($team);
    return $teams;
}
