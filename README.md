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

Use the existing installation's `Admin/config.php` for database settings and
the compiler key. Deploy the new directories together with the PHP entry
points. Keep the Apache `.htaccess` files in place to deny direct access to
internal PHP and database files. If you use a different web server, configure
the equivalent restrictions there.

For an existing database that still needs website settings and public team
registration, apply the numbered SQL files under `database/migrations/` in
order. If you already applied the original `site_settings.sql` and
`team_registration.sql`, moving them does not require running them again.
Historical dumps and scripts are kept separately and are not part of this
upgrade.

Apply `003_exam_monitoring.sql` before deploying the updated exam and
leaderboard pages. Deploy between exams because open editor tabs will need
to reload to use the new exam-specific tokens. Active solve time starts
being recorded after deployment.
Historical elapsed times are retained in the database and are not shown as
active solve time.

See [OnlineCompiler.io setup](ONLINECOMPILER-JUDGE.md) for configuring and
testing the hosted judge.
