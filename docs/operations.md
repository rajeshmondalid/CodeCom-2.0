# Installation and operations

## Runtime

- Use PHP 8.1 or newer with PDO MySQL, cURL, mbstring, sessions, and JSON. QR generation uses the bundled PHP libraries in app/ThirdParty. Application development needs no frontend compilation step.
- Use MySQL or a compatible MariaDB release with the JSON functions, transactions, foreign keys, and advisory locks used by the application. Validate the specific server version on staging.
- Serve the project with Apache, mod_rewrite, and the overrides required by the supplied .htaccess files. Keep internal modules, CLI tools, database files, and host-specific configuration outside direct HTTP access. On other web servers, reproduce the deny rules and clean URL routing.
- Allow server-side outbound HTTPS to OnlineCompiler.io. The judge runs code remotely and does not require local compilers. The browser loads some UI dependencies and fonts externally. Validate staging in the same network environment used by contestants.

## Configuration

Use environment variables or copy [the example](../Admin/config.example.php) to the ignored Admin/config.local.php and set the database values and judge key there.

| Setting | Purpose |
| --- | --- |
| CODECOM_DB_HOST | Database host. Defaults to localhost when absent from both sources. |
| CODECOM_DB_NAME | Schema name. Defaults to codecom when absent from both sources. |
| CODECOM_DB_USER | Application database user. |
| CODECOM_DB_PASSWORD | Application database password. |
| ONLINECOMPILER_API_KEY | Server-side judge credential. |

Verify that CLI and Apache PHP use the expected configuration and extensions. Do not place credentials in SQL exports, public assets, or deployment archives. Keep production traffic on HTTPS and configure PHP session cookies for that environment.

## Database baseline

The numbered files are incremental migrations for an existing schema. There is no complete, sanitized clean-install schema in this repository. Start with a compatible, sanitized schema from a known working installation. In particular, the current application expects core exam, team, question, submission, and attempt tables, plus notices and a certificate_config row with ID 1. The [historical exam export](../database/legacy/exam_management.sql) includes historical data and omits portions of the current schema. Review it as a reference and keep it out of public deployment bundles.

Check which changes already exist on the target. Some migrations use ALTER TABLE and can fail on a second run. Back up the target, test in staging, then apply only missing migrations in order.

| Migration | Change |
| --- | --- |
| [001](../database/migrations/001_site_settings.sql) | Site identity and team registration switch |
| [002](../database/migrations/002_team_registration.sql) | Password storage width for team accounts |
| [003](../database/migrations/003_exam_monitoring.sql) | Activity signals, live monitoring, and active question timing |
| [004](../database/migrations/004_site_preferences.sql) | Extended website settings |
| [005](../database/migrations/005_exam_monitor_history.sql) | Archived attempt monitoring |
| [006](../database/migrations/006_help_desk_queries.sql) | Participant support reports |
| [007](../database/migrations/007_help_desk_replies.sql) | Staff replies |
| [008](../database/migrations/008_volunteer_registrations.sql) | Volunteer applications and credentials |
| [009](../database/migrations/009_volunteer_portal_access.sql) | Volunteer roles, status, and permissions |
| [010](../database/migrations/010_admin_users.sql) | Administrator accounts |
| [011](../database/migrations/011_rate_limits.sql) | Database-backed request limits |
| [012](../database/migrations/012_exam_scoring.sql) | Scoring reviews and published standings |
| [013](../database/migrations/013_certificate_attendance.sql) | Per-member attendance and identity checks |
| [014](../database/migrations/014_volunteer_certificate_attendance.sql) | Organizer attendance |

A local migration can be applied from a MySQL client, after selecting the intended database, with a command such as:

    SOURCE database/migrations/014_volunteer_certificate_attendance.sql;

Use the same database for the application and CLI scripts. From the project root, run php tools/create_admin.php in a trusted terminal to create an administrator. The tool prompts for the email and password with confirmation. See [hosted judge setup](../ONLINECOMPILER-JUDGE.md) to check runtime availability and run php tools/verify-judge.php --all.

## Deploy and check

1. Deploy between exams. Keep executable entry points, shared modules, bundled QR libraries, and assets at matching versions. Back up database and application files before changing either.
2. Apply the missing migrations and confirm the base schema and required configuration row exist.
3. Sign in as administrator, participant, and an active volunteer. Verify team registration settings and the volunteer permissions on test accounts.
4. In a test exam, verify the deadline, fullscreen gate, one judge submission, monitoring events, leaderboard, and publication workflow.
5. Exercise support reporting and replies. Verify participant and organizer attendance with both a present and absent test record.
6. Print a single participant certificate, an organizer certificate, and a bulk batch. Use A4 landscape and scan the result QR from a saved PDF or sample print. Check that logos and signature URLs load.
7. Record the release and migrations applied. If rolling back code, confirm the prior version works with the migrated schema. Use a tested backup or migration-specific recovery plan if database restoration is needed.

## Troubleshooting

| Symptom | Check |
| --- | --- |
| Database unavailable | Verify connection configuration and server reachability. Read the PHP server log without exposing credentials. |
| Sign-in gives 429 | Respect Retry-After. Sign-in limits are ten attempts per email and portal in five minutes and sixty attempts per source IP in five minutes. |
| Code execution gives 429 | Team Run and Submit share five requests in 60 seconds. A simultaneous judge request for the same team may also receive 429. |
| Code execution gives 503 | Check PHP cURL, the judge key and connectivity, the provider quota, and that the question has configured hidden tests. |
| An exam will not resume | Confirm exam availability, the attempt deadline, and monitoring status. A reset requires the team to rejoin. |
| A tab switch is missing | Look for tab-hidden, focus-lost, or page-left in Exam activity. Check request delivery and whether the attempt was open when the endpoint received the event. |
| Leaderboard unavailable or hidden | Confirm Website Settings and migrations 003, 005, and 012. |
| Certificate unavailable | Check the correct attendance status, volunteer account activation where applicable, and migration 013 or 014. |
| Certificate opens but QR standings are unavailable | Check the exam and the scoring schema. The QR can still contain recipient and event details when results cannot be loaded. |
| Clean URLs return 404 | Check Apache rewrite and directory overrides. If deployed under a path prefix, test the shipped redirect rules against that layout. |
