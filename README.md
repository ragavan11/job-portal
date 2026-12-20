# Workfield · PHP job portal

A responsive PHP 8.2+ and SQL application for finding jobs and managing recruitment. Job seekers can search by title, location, industry or job type, save positions, apply with a message, review companies and track decisions. Employers can edit and close listings, review candidates and update application status. A separate administrator role can see all applications and manage listing availability.

[Desktop preview](preview-desktop.png) · [Mobile preview](preview-mobile.png)

## Quick start with SQLite

Install PHP with PDO and pdo_sqlite. In a terminal in the project folder, run the following commands.

~~~sh
php setup.php demo
php -S 127.0.0.1:8080 router.php
~~~

Open [Workfield](http://127.0.0.1:8080). The demo seeds three fictional employers with randomly generated, unavailable passwords. For an empty database run **php setup.php** instead. The default database lives in the current user's home folder under .job-portal/portal.sqlite, outside the web root.

1. Register as an employer. In Dashboard, post a job with a future deadline.
2. Use another browser profile to register as a job seeker. Search for the role, save it and send an application message.
3. In the employer dashboard, change the application to Shortlisted. Refresh the seeker dashboard to see the result.
4. Export the scoped application CSV or use the browser print dialog to save a PDF. The application text and email are visible to the posting employer and administrators.

## MySQL alternative

Create a dedicated empty MySQL 8 database with utf8mb4 and a user with permissions on that database. Install pdo_mysql. In PowerShell, set the connection variables in the same terminal used for setup and serving.

~~~powershell
$env:PORTAL_DSN = "mysql:host=127.0.0.1;dbname=jobportal;charset=utf8mb4"
$env:PORTAL_USER = "portal_user"
$env:PORTAL_PASSWORD = Read-Host "Database password" -MaskInput
php setup.php
php -S 127.0.0.1:8080 router.php
~~~

Use PowerShell 7 for masked input. On macOS and Linux set the same environment variables using your shell. Never commit database credentials or personal records. JobPortal.sql contains the MySQL schema. The installer translates identity columns for SQLite. The new jp_ tables are independent of any earlier schema. Existing data is neither migrated nor deleted.

## Verification and account recovery

Run **php setup.php** to add the account state and expiring-code tables, including on existing installations. Local mode starts without outbound mail. For a mail-enabled deployment follow [the deployment guide](DEPLOYMENT.md). The automated tests use a disposable private mailbox and never contact an email provider.

## Administrator

Administrators can only be created from the command line. Set PORTAL_ADMIN_PASSWORD temporarily to a unique 12–72 byte password. Run **php setup.php admin admin@example.test** with your own unused email, then unset that environment variable before starting the server. Public registration only creates job seeker and employer accounts.

## Verification and scope

Run **python test_portal.py** using Python 3.10+ with PHP available on PATH. The default test starts an isolated SQLite database and HTTP server. It checks registration, session handling, ownership, search, job changes, saving, applications, status tracking, reviews and reports.

The built-in PHP server is for local demonstrations. The app uses parameterised queries, password hashing, CSRF tokens, output escaping and role checks. For internet hosting, use HTTPS with a production web server, keep non-public files out of the web root, and add operational controls for abuse prevention, mail delivery monitoring, moderation and backups. Use fictional data for demonstrations.

## Background and licence

This version rebuilds the missing application logic and preserves the original PHP page names, with shared request handlers and local styling. The original MIT notice in LICENSE remains in effect. The old README referenced [Job Portal Project](https://github.com/Md-SabbirHosen/Job-Portal-Project-PHP-MySql-CSS).

## Desktop and mobile previews

![Workfield job search, filters and sample vacancies](preview-desktop.png)

[Open the mobile view](preview-mobile.png)

The Project checks workflow captures desktop and mobile screenshots using demo inputs. Open a successful run in GitHub Actions and download the **screenshots** artifact, retained for 14 days. To reproduce locally, start the app using the command in the workflow, install Playwright for Python and run **python capture.py** with Google Chrome available.

[Architecture](ARCHITECTURE.md) · [Demo](DEMO.md) · [Checks](TEST_RESULTS.md) · [Changes](CHANGELOG.md)
