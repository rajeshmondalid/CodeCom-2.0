<?php

function volunteerFeatureCatalog(): array
{
    return [
        'teams' => ['Teams', 'View registered teams and their leaders.'],
        'exams' => ['Exams', 'View the exam schedule and availability.'],
        'questions' => ['Question bank', 'View question titles and their exams.'],
        'submissions' => ['Submissions', 'Monitor recent code submissions.'],
        'results' => ['Results', 'View team scores and results.'],
        'queries' => ['Help desk', 'View participant support requests.'],
        'activities' => ['Exam activity', 'View recent exam monitoring activity.'],
        'notices' => ['Notices', 'Read and manage participant announcements.'],
    ];
}

function volunteerFeatureGroups(): array
{
    return [
        'Competition' => ['teams', 'exams', 'questions', 'submissions', 'results'],
        'Event operations' => ['activities', 'queries', 'notices'],
    ];
}

function volunteerFeatureActions(string $feature): array
{
    $actions = ['view', 'edit', 'delete'];
    if ($feature === 'queries') {
        $actions[] = 'reply';
    }
    if ($feature === 'notices') {
        $actions[] = 'create';
    }
    return $actions;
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
        foreach (array_diff(volunteerFeatureActions($feature), ['view']) as $action) {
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

function requireVolunteer(PDO $pdo, ?string $feature = null, string $loginUrl = '../Admin/login.php'): array
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }
    if (empty($_SESSION['volunteer_id'])) {
        header('Location: ' . $loginUrl . '?portal=volunteer');
        exit;
    }

    header('Cache-Control: no-store');
    $statement = $pdo->prepare('SELECT id, full_name, email, department, role_name, permissions, portal_status, password_hash
        FROM volunteer_registrations WHERE id = ? LIMIT 1');
    $statement->execute([(int) $_SESSION['volunteer_id']]);
    $volunteer = $statement->fetch(PDO::FETCH_ASSOC);
    if (!$volunteer || $volunteer['portal_status'] !== 'active'
        || !hash_equals(hash('sha256', $volunteer['password_hash']), $_SESSION['volunteer_credential'] ?? '')) {
        unset($_SESSION['volunteer_id'], $_SESSION['volunteer_credential']);
        header('Location: ' . $loginUrl . '?portal=volunteer&error=' . urlencode('Please sign in again to access the volunteer portal.'));
        exit;
    }

    unset($volunteer['password_hash']);
    $volunteer['grants'] = volunteerGrants(json_decode($volunteer['permissions'] ?? '[]', true));
    $volunteer['permission_list'] = array_keys($volunteer['grants']);
    if ($feature !== null && !in_array($feature, $volunteer['permission_list'], true)) {
        http_response_code(403);
        require dirname(__DIR__, 2) . '/Volunteer/partials/access-denied.php';
        exit;
    }
    return $volunteer;
}
