# CodeCom

CodeCom is a PHP and MySQL team exam portal. The site root and `Admin/`
contain the web entry points so existing links and exam requests keep their URLs.

```text
Admin/                Admin pages and the site's config.php
  partials/           Shared admin markup
app/                  Internal PHP modules
  Admin/              Admin session guard
  Exam/               Exam access checks and OnlineCompiler.io integration
  Site/               Site settings and defaults
assets/
  css/                Shared theme and legacy styles
  js/                 Exam editor and supporting scripts
database/
  migrations/         Current incremental changes
  legacy/             Earlier standalone SQL scripts
  snapshots/          Historical database exports
images/               Existing public image URLs
tools/                CLI maintenance and verification scripts
```

Configure `DB_HOST`, `DB_NAME`, `DB_USER`, `DB_PASSWORD`, and
`ONLINECOMPILER_API_KEY` with environment variables, or copy
`Admin/config.example.php` to the ignored `Admin/config.local.php` and set the
values there. Never commit the local configuration or credentials. Deploy the
new directories together with the PHP entry points. Keep the Apache
`.htaccess` files in place to deny direct access to internal PHP and database
files. If you use a different web server, configure the equivalent
restrictions there.

Apache uses the root `.htaccess` to serve public, Admin, and Volunteer pages at
extensionless URLs such as `/about`. Enable `mod_rewrite` and allow the
project's `.htaccess` overrides. Existing `.php` links redirect to the clean
URL, and existing POST endpoints continue to accept form and API requests.

For an existing database that still needs website settings and public team
registration, apply the numbered SQL files under `database/migrations/` in
order. If you already applied the original `site_settings.sql` and
`team_registration.sql`, moving them does not require running them again.
Historical database snapshots are excluded from source control because they
may contain production data.

Apply `003_exam_monitoring.sql` before deploying the updated exam and
leaderboard pages. Deploy between exams because open editor tabs will need
to reload to use the new exam-specific tokens. Active solve time starts
being recorded after deployment. Historical elapsed times are retained in
the database and are not shown as active solve time.

Apply `004_site_preferences.sql` to enable the expanded Website Settings
page. Existing site names and registration settings are retained.

Apply `005_exam_monitor_history.sql` before deploying the update that keeps
monitoring records when exam attempts are reset. Open editor tabs must
reload to use the new attempt-specific tokens.

Apply `006_help_desk_queries.sql` to enable student help-desk reports and the
admin Queries page.

Apply `007_help_desk_replies.sql` to enable admin replies and team notifications.

Apply `012_exam_scoring.sql` after the exam monitoring migrations to enable
exam-specific standings. The leaderboard awards 100 points per solved question
and deducts 100 per tab switch, 50 per confirmed screenshot incident, and 20
per confirmed copy or paste incident. In **Admin > Results**, review incidents,
close the exam from the Exams page, then publish the official standings.

Apply `013_certificate_attendance.sql` to enable manual attendance verification.
In **Admin > Certificates**, mark each participant present or absent. Individual
downloads and bulk printing are available for verified present participants.

Apply `008_volunteer_registrations.sql` to collect volunteer applications. Admins
can open or close applications, set an optional deadline in India Standard Time,
and configure allowed colleges in Website Settings. Admins review submissions
from the Volunteer applications page. Volunteer passwords are stored as hashes.

See [OnlineCompiler.io setup](ONLINECOMPILER-JUDGE.md) for configuring and
testing the hosted judge.
# Volunteer portal access

Administrators and volunteers use the same entry point: `Admin/login.php`. The administrator account is sent to the admin dashboard; an approved volunteer is sent to `Volunteer/index.php` and receives a separate, restricted session.

Before using volunteer access, apply migrations `008_volunteer_registrations.sql` and `009_volunteer_portal_access.sql` in order. In **Admin > Volunteer applications**, set an account to **Active**, choose a role name, select its feature permissions, and save. Volunteers sign in with the email and password submitted on the volunteer registration form.

Apply `014_volunteer_certificate_attendance.sql` for organizer certificates. Open **Admin > Volunteers > Organizer attendance** and mark the volunteer **Present**. The volunteer can then open the certificate from their workspace and save it as a PDF through the print dialog. The certificate uses the event details, logos, and signatures from **Certificate Settings**.
### Administrator sign-in

Before deploying, apply `database/migrations/011_rate_limits.sql`. Team Run and Submit share five requests per rolling 60 seconds. Team and staff login each allow ten attempts per email per five minutes, with a shared ceiling of sixty per source IP per five minutes. Limits use MySQL and return HTTP 429 with Retry-After.

Provide database and judge credentials through an untracked `Admin/config.local.php` (see `Admin/config.example.php`) or the PHP environment: `CODECOM_DB_HOST`, `CODECOM_DB_NAME`, `CODECOM_DB_USER`, `CODECOM_DB_PASSWORD`, and `ONLINECOMPILER_API_KEY`. Rotate any previously committed credentials. Enable HTTPS and secure session cookies on the production PHP host.

Apply `010_admin_users.sql` to create the administrator accounts table. From the project root on a trusted machine with `Admin/config.php` connected to the target database, run `php tools/create_admin.php`. The CLI-only command prompts for the email and a new password, confirms the password, and stores only its PHP password hash. Choose a new password of 12 to 72 bytes; do not reuse a password shared in chat. Administrators sign in with this account, while approved volunteers continue to use their registered accounts.
