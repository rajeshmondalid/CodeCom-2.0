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

function volunteerPermissions(?string $stored): array
{
    $decoded = json_decode($stored ?? '[]', true);
    if (!is_array($decoded)) {
        return [];
    }
    return array_values(array_intersect(array_keys(volunteerFeatureCatalog()), $decoded));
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

    $statement = $pdo->prepare('SELECT id, full_name, email, role_name, permissions, portal_status
        FROM volunteer_registrations WHERE id = ? LIMIT 1');
    $statement->execute([(int) $_SESSION['volunteer_id']]);
    $volunteer = $statement->fetch(PDO::FETCH_ASSOC);
    if (!$volunteer || $volunteer['portal_status'] !== 'active') {
        unset($_SESSION['volunteer_id']);
        header('Location: ../Admin/login.php?error=' . urlencode('Your volunteer portal access is not active.'));
        exit;
    }

    $volunteer['permission_list'] = volunteerPermissions($volunteer['permissions']);
    if ($feature !== null && !in_array($feature, $volunteer['permission_list'], true)) {
        http_response_code(403);
        exit('You do not have access to this feature. Ask an administrator to update your role.');
    }
    return $volunteer;
}
