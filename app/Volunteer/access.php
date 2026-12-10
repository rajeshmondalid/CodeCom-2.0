<?php

function volunteerFeatureCatalog(): array
{
    return [
        'teams' => ['Teams', 'View registered teams and their leaders.'],
        'exams' => ['Exams', 'View the exam schedule and availability.'],
        'questions' => ['Questions', 'View questions grouped by exam.'],
        'submissions' => ['Submissions', 'Monitor recent code submissions.'],
        'results' => ['Results', 'View team scores and results.'],
        'queries' => ['Help desk', 'View participant support requests.'],
        'activities' => ['Exam activity', 'View recent exam monitoring activity.'],
    ];
}

function volunteerGrants(mixed $selected): array
{
    if (!is_array($selected)) {
        return [];
    }
    $grants = [];
    foreach (volunteerFeatureCatalog() as $feature => $details) {
        $actions = $selected[$feature] ?? [];
        $actions = is_array($actions) ? $actions : [];
        foreach (['edit', 'delete'] as $action) {
            if (in_array($action, $actions, true)) {
                $grants[$feature][] = $action;
            }
        }
        if (isset($grants[$feature]) || in_array('view', $actions, true) || in_array($feature, $selected, true)) {
            $grants[$feature][] = 'view';
        }
    }
    return $grants;
}

function requireVolunteer(PDO $pdo, ?string $feature = null): array
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }
    if (empty($_SESSION['volunteer_id'])) {
        header('Location: ../Admin/login.php?portal=volunteer');
        exit;
    }

    header('Cache-Control: no-store');
    $statement = $pdo->prepare('SELECT id, full_name, email, role_name, permissions, portal_status, password_hash
        FROM volunteer_registrations WHERE id = ? LIMIT 1');
    $statement->execute([(int) $_SESSION['volunteer_id']]);
    $volunteer = $statement->fetch(PDO::FETCH_ASSOC);
    if (!$volunteer || $volunteer['portal_status'] !== 'active'
        || !hash_equals(hash('sha256', $volunteer['password_hash']), $_SESSION['volunteer_credential'] ?? '')) {
        unset($_SESSION['volunteer_id'], $_SESSION['volunteer_credential']);
        header('Location: ../Admin/login.php?error=' . urlencode('Please sign in again to access the volunteer portal.'));
        exit;
    }

    unset($volunteer['password_hash']);
    $volunteer['grants'] = volunteerGrants(json_decode($volunteer['permissions'] ?? '[]', true));
    $volunteer['permission_list'] = array_keys($volunteer['grants']);
    if ($feature !== null && !in_array($feature, $volunteer['permission_list'], true)) {
        http_response_code(403);
        exit('You do not have access to this feature. Ask an administrator to update your role.');
    }
    return $volunteer;
}
