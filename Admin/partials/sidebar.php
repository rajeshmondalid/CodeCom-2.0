<?php
$currentAdminPage = basename($_SERVER['SCRIPT_NAME'] ?? '');
$workspaceRole = 'Administrator';
$workspaceGroups = [
    'Competition' => [
        ['Overview', 'index.php', ['index.php']],
        ['Teams', 'teams.php', ['teams.php', 'add_team.php', 'edit_team.php', 'team_view.php', 'members.php', 'edit_member.php']],
        ['Exams', 'exams.php', ['exams.php', 'add_exam.php', 'edit_exam.php', 'delete_exam.php']],
        ['Question bank', 'questions.php', ['questions.php', 'add_question.php', 'edit_question.php', 'delete_questions.php']],
        ['Submissions', 'submissions.php', ['submissions.php', 'viewsubmission.php', 'export_data.php']],
        ['Results', 'results.php', ['results.php', 'add_result.php', 'edit_results.php']],
    ],
    'Event operations' => [
        ['Exam activity', 'exam_activity.php', ['exam_activity.php', 'delete_attempt.php']],
        ['Help desk', 'queries.php', ['queries.php']],
        ['Notices', 'manage_notices.php', ['manage_notices.php']],
        ['Certificates', 'manage_certificates.php', ['manage_certificates.php', 'print_bulk.php', 'volunteer_attendance.php']],
    ],
    'Administration' => [
        ['Volunteer access', 'volunteers.php', ['volunteers.php', 'edit_volunteer.php']],
        ['Certificate settings', 'certificate_settings.php', ['certificate_settings.php']],
        ['Website settings', 'settings.php', ['settings.php']],
        ['About page', 'about_settings.php', ['about_settings.php']],
    ],
];
$workspaceCurrent = $currentAdminPage;
require __DIR__ . '/sidebar-style.php';
require dirname(__DIR__, 2) . '/app/Site/workspace_navigation.php';
