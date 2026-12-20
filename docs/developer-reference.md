# Developer reference

## Architecture

CodeCom uses server-rendered PHP pages, session-backed access control, MySQL via PDO, and browser JavaScript for the editor and periodic updates. Public PHP files remain at the document root. Admin and Volunteer contain workspace entry points. [Apache routing](../.htaccess) serves clean URLs for the PHP entry points. The browser contacts CodeCom for grading, and the PHP backend contacts the hosted judge.

~~~mermaid
flowchart LR
    P[Participant browser] --> T[Participant routes and exam editor]
    A[Admin browser] --> S[Admin workspace]
    V[Volunteer browser] --> O[Volunteer workspace]
    T --> E[Exam access, monitoring and scoring]
    S --> E
    S --> C[Attendance and certificate rendering]
    T --> C
    O --> C
    E --> D[(MySQL)]
    S --> D
    O --> D
    C --> D
    E --> J[OnlineCompiler.io]
~~~

| Source | Responsibility |
| --- | --- |
| [Root participant dashboard](../index.php) | Notices, available exams, support and participant navigation |
| [Exam entry](../startexam.php) and [editor](../code.php) | Rules acceptance, attempt binding, editor markup, and browser state |
| [Exam editor JavaScript](../assets/js/exam-editor.js) | Fullscreen gate, local drafts, monitoring queue, heartbeat, and grading requests |
| [Exam access](../app/Exam/access.php) | Session tokens, availability and deadline checks |
| [Monitor](../app/Exam/monitor.php) | Transactions, signals, tab incident limits, and active workspace timing |
| [Judge](../app/Exam/judge.php) | Runtime mapping, output comparison and hosted provider HTTP requests |
| [Scoring](../app/Exam/scoring.php) | Result aggregation, tie-breaking, and published snapshot reads |
| [Admin navigation](../Admin/partials/sidebar.php) | Competition, event operations and administration routes |
| [Volunteer access](../app/Volunteer/access.php) | Active account check and feature grants |
| [Volunteer record actions](../Volunteer/record.php) | Feature-scoped edits and deletes with action checks |
| [Site settings](../app/Site/settings.php) | Typed preferences, registration dates, and defaults |
| [Certificate template](../app/Site/certificate_template.php) | Shared printable markup, configured signatures, and QR placement |
| [Certificate QR](../app/Site/certificate_qr.php) | Offline text payload, standings selection, and server-side SVG generation |

## Storage and ownership

| Area | Tables and ownership |
| --- | --- |
| Competition | teams, exams and questions supply identity, schedule and tasks. exam_attempts holds the exam deadline for each team. |
| Grading and activity | submissions supplies accepted outcomes. exam_activity stores browser events. exam_monitor and exam_monitor_history store current and archived monitoring. exam_problem_active_time stores active work time. |
| Results | exam_scoring_reviews records decisions against activity events. exam_published_standings stores the official JSON snapshot per exam. The legacy results table is distinct from exam-scoped standings. |
| Staff | admin_users stores administrator accounts. volunteer_registrations stores applications, login hashes, account state and grants. |
| Portal | site_settings and site_preferences store website controls. notices stores announcements. help_desk_queries stores team reports and responses. request_limits tracks limits. |
| Certificates | certificate_config supplies shared branding. certificate_attendance is keyed by team and roster role and verifies the saved member identity. volunteer_certificate_attendance is keyed by volunteer account. |

### Exam lifecycle

1. A team signs in and accepts the rules for an available exam. The server binds its session to the exam attempt and issues an attempt-scoped token.
2. Fullscreen and focus enable editor interaction. The editor sends periodic workspace updates. The server credits short heartbeat gaps for the active unsolved question and tracks the overall deadline separately.
3. Grading validates the question belongs to the exam, enforces the per-team lock and quota, sends hidden tests to the judge, and rechecks the attempt before saving. A later failure does not overwrite an earlier pass.
4. Monitoring persists reported signals and ends an attempt after two counted hidden-tab incidents. A reset archives attempt monitoring. When the team rejoins, the server gives them the seconds left at termination, or at reset if the attempt was still running. An attempt with zero seconds left cannot resume.
5. The leaderboard reads provisional data until official standings are saved. Publishing requires a closed exam and reviewed pending scoring incidents.

### Certificate lifecycle

Team print requests require the team session that owns the roster or an admin session. Bulk printing requires an admin. Organizer printing uses the active volunteer session's own identity. Each print entry point checks attendance before rendering.

The QR embeds text locally using the bundled library, including recipient, role, event and attendance. Team certificates include roster names, rank, earned and deducted points, solved and attempted counts, and available timing and penalty summaries. The result selector prefers the latest published exam globally and falls back to the most recent exam by ID with provisional standings. If the selected exam has no corresponding team result, the payload reports results unavailable. Organizer certificates have no team scoring. Contact details and source code are excluded. A changed result affects newly generated certificates. Existing QR payloads remain readable as historical snapshots.

## Browser endpoints

The following routes serve the application's own session-backed UI. PHP filenames are shown for locating handlers. Apache also serves their extensionless URLs.

| Route | Method and request | Response |
| --- | --- | --- |
| [startexam.php](../startexam.php) | GET with exam_id to view rules. POST with csrf and agree=1 to start or resume. | Redirect to the editor on success. |
| [startProblem.php](../startProblem.php) | POST JSON with question_id as a positive integer or null. Optional status_only=true. Include X-Exam-Token. | Monitoring summary. A reset returns 409 with reset=true. |
| [exam_event.php](../exam_event.php) | POST JSON with event. Include X-Exam-Token. | Monitoring summary. Request can be rejected after an attempt or exam closes. |
| [submitCode.php](../submitCode.php) | POST JSON with action (run or submit), question_id, language, code and optional stdin. Include X-Exam-Token. | passed, solved and verdict. Run can also return output, error and a public sample comparison. |
| [rankings.php](../rankings.php) | GET with optional exam and fragment=1. Requires team sign-in for participant standings. | Full HTML page or standings HTML fragment. |
| [help_desk.php](../help_desk.php) | POST form with csrf, description and source (dashboard or exam). | 201 JSON response with report ID. |
| [help_replies.php](../help_replies.php) | GET using the team session. | JSON replies, limited to the latest 100 for the signed-in team and leader email. |
| [get_certificate.php](../get_certificate.php) | GET with a signed-in team session. | Team certificate availability by roster member. |
| [print_certificate.php](../print_certificate.php) | GET with team_id and role. | Printable HTML for a verified participant belonging to the signed-in team, or requested by an admin. |
| [Admin/print_bulk.php](../Admin/print_bulk.php) | GET with optional page, using an admin session. | Printable HTML for attendance-verified participant certificates. |
| [print_organizer_certificate.php](../print_organizer_certificate.php) | GET using the active volunteer session. | Printable HTML for the signed-in volunteer when their attendance is verified. |

Exam APIs validate both the session and the X-Exam-Token provided by the editor. Common states include 400 for invalid input, 403 for invalid access or a closed attempt, 404 for an unavailable question, 429 for rate or concurrency limits, and 503 for storage or judge failures. Response bodies vary by endpoint.

## Verification and maintenance

- Check changed PHP files with php -l and changed JavaScript files with node --check. The CLI [judge checker](../tools/verify-judge.php) uses live provider credentials and is best run against staging.
- Use the [release checklist](operations.md#deploy-and-check) to exercise session roles, grading, attendance, and print layout in a browser with test accounts.
- Run php tools/check-docs.php from the project root after updating documentation. It checks local Markdown link targets in the documentation set.
- Keep workflow docs and tables in sync when endpoint payloads, permissions, migrations or scoring rules change.
