# Production Readiness Audit — Initial Baseline

**Project:** Isla De Amor Wedding Planner  
**Audit started:** 2026-12-02 (Asia/Manila)  
**Scope:** Read-only baseline inspection before application changes  
**PHP CLI:** 8.2.12  
**Database/runtime access:** Not yet verified

## Overall condition

**PARTIAL — not ready to approve for public launch.** The existing project is a substantial PHP application with customer, admin, API, database, upload, and backup components. Its PHP files pass syntax linting, but live database behavior, workflows, permissions, browser behavior, backups, and hosting compatibility have not yet been exercised.

## Initial findings

| Area | Status | Evidence / note |
|---|---|---|
| Project structure | PASS (inventory) | Existing frontend, admin, API, config, SQL, migrations, assets, uploads, and backup script are present. |
| PHP syntax | PASS (after fix) | Final repeat lint passes all 54 PHP files under XAMPP PHP 8.2.12. The final sweep caught a leading newline before the PHP tag in `api/admin_dashboard.php`; it was removed and lint then passed. |
| Repository change baseline | NOT TESTED | `git` is unavailable on PATH, so working-tree status could not be established. |
| Database connectivity and schema | PARTIAL | Local PDO connected; `api/health.php` returned HTTP 200 with 5 packages, 27 services, and 1 message thread. Full schema/relationship and restore checks remain outstanding. |
| Configuration separation | FAIL | `config/app.php` hardcodes `APP_ENV` to `development`; production error behavior therefore needs explicit preparation. `config/database.php` falls back to XAMPP root with an empty password when environment variables are absent. |
| Authentication primitives | PARTIAL | Password hashing/verification, session hardening, and CSRF checks are present in reviewed files; complete endpoint and workflow coverage remains outstanding. |
| Authorization consistency | PARTIAL / INVESTIGATE | `config/admin.php` authorizes only owner/admin, while several API endpoints explicitly admit staff. Scope of staff permissions needs to be reconciled and tested per action. |
| Upload execution protection | PARTIAL | `uploads/.htaccess` denies PHP-like files and disables PHP execution for Apache module variants. Other server configurations and actual upload validation need review. |
| Backup exposure controls | FAIL | Existing ZIP backups under `storage/private_backups` returned HTTP 403, but a direct request to `database/isla_de_amor.sql` returned HTTP 200 (`application/x-sql`, 33,493 bytes). The install SQL is publicly downloadable through local Apache. |
| Error/health endpoint | PARTIAL | `api/health.php` returns a generic connection error to clients and logs details, but is unauthenticated and reports database/table counts when connected. Its timestamp used UTC+1 despite the app being configured for Asia/Manila because the health route does not load app timezone configuration. |
| UI, links, JS, integration | NOT TESTED | Requires browser/runtime checks; static inventory alone cannot establish functionality. |
| Existing customer data preservation | NOT TESTED | No database writes or imports performed. A backup is required before code modifications; no live DB export has yet been made. |
| InfinityFree compatibility | NOT TESTED | Hosting capabilities, PHP version/extensions, cron, email, storage, and HTTPS need current provider verification and deployment access/configuration. |
| Policies and business data | BLOCKED | Privacy, terms, booking/cancellation rules, and accurate business contact/payment details require owner-provided facts; none will be invented. |

## Initial critical issues to resolve

1. Establish environment-specific production configuration without embedding credentials.
2. Reconcile role authorization across admin pages and APIs, especially staff actions.
3. Verify database state and make a separate, restorable backup before any database-sensitive change.
4. Exercise customer/admin/staff workflows and inspect browser/network errors.
5. Confirm production hosting requirements and owner-supplied policy/business details.

## Change and test log

- No application code, database, customer data, or production hosting was changed during the baseline phase.
- Local Apache route checks returned HTTP 200 for the landing page, services, package detail, contact, login, booking, favorites, gallery API, and homepage content API. Auth-gated pages redirected; protected customer/admin flows remain unverified.
- Local database connection was established and the unauthenticated health endpoint returned HTTP 200. The SQL file exposure was verified before any remediation.
- A pre-change project ZIP (`storage/private_backups/ida-prechange-20261202-144002.zip`, 76,688,311 bytes, 248 files) and a separate SQL dump (`storage/private_backups/isla_de_amor-20261202-144102.sql`, 87,966 bytes) were created. Restore/integrity verification has not yet been performed.
- All 54 PHP files passed PHP 8.2.12 lint. No customer workflow, authenticated admin/staff workflow, browser console, JavaScript interaction, or responsive-device test has yet been run.

## Follow-up results and changes

The initial baseline found that `database/isla_de_amor.sql` was publicly downloadable (HTTP 200, `application/x-sql`, 33,493 bytes). After documenting the exposure, root `.htaccess` was updated to deny direct requests to `config/`, `database/`, and `scripts/`, dotfiles, and common database/config/backup extensions. Requests to the SQL file, config file, existing ZIP backup, and CLI backup script now return HTTP 403 on local Apache. The public landing page and health endpoint remain HTTP 200.

`api/health.php` now loads `config/app.php`; the local health timestamp now uses Asia/Manila (`+08:00`). `APP_ENV` now accepts validated `development` or `production`, defaults to development for local XAMPP, and production mode disables displayed PHP errors. Production DB connectivity now requires explicit `DB_HOST`, `DB_NAME`, `DB_USER`, and `DB_PASS`; a production-mode probe without those values was rejected as expected. Local health remained connected after the change.

The SQL backup was restored into a newly created isolated `isla_de_amor_restore_test` database. It restored 21 tables, including users (3), admin users (1), services (27), packages (5), bookings (1), payments (1), and homepage content (105). The isolated test database was removed after verification. The live database was not modified by the restore test.

The pre-change project ZIP was opened and enumerated successfully (248 entries); SHA-256 hashes were recorded for the project ZIP and SQL dump. Full archive extraction and byte-for-byte comparison were not performed. All 54 PHP files still pass PHP 8.2.12 lint.

## Updated status

| Area | Status | Notes |
|---|---|---|
| PHP syntax | PASS | 54/54 files pass PHP 8.2.12 lint. |
| Local DB connection | PASS | PDO and HTTP health check succeed; catalog shows 5 packages and 27 services. |
| Pre-change project and SQL backups | PASS | ZIP and separate SQL dump created before code changes. |
| Restore test | PASS | Restored to isolated DB, verified core tables/counts, then removed test DB. |
| Local Apache sensitive-file protection | PASS | SQL/config/backup/script requests return HTTP 403 after changes. |
| Production config behavior | PASS (local probe) | APP_ENV selects production mode; explicit environment variables or the protected host-only `config/production.php` are required. Template prepared; no real host values configured. |
| Frontend/admin synchronization | NOT TESTED | Requires authenticated workflow tests. |
| Customer, admin, staff workflows | NOT TESTED | No credentials used; no test customer or booking created. |
| Role authorization matrix | NOT TESTED | Staff permissions need owner-defined scope and per-action verification. |
| Upload/payment security flows | NOT TESTED | Static patterns only; no upload attack or payment flow tests run. |
| Browser JavaScript / responsive layout | NOT TESTED | No browser console or mobile/tablet viewport testing run. |
| Privacy, terms, booking/cancellation policies | BLOCKED | Owner must supply accurate legal/business policy text and contact/payment details. |
| InfinityFree account compatibility | PARTIAL | Provider support guidance says free hosting has no scheduled cron, PHP mail is unreliable/disabled, and external SMTP is needed. Host-only config and SQL import copy are prepared; account database settings, extension availability, limits, and HTTPS remain unverified. Sources: [cron support](https://forum.infinityfree.com/t/cron-job-feature-is-now-disabled/80495), [PHP version guidance](https://forum.infinityfree.com/t/how-to-change-php-version/104908), [email guidance](https://forum.infinityfree.com/t/emails-from-my-website-arent-working/49242). |
| Public domain / production deployment | NOT TESTED | No hosting account or DNS access was provided; nothing was deployed. |

## Remaining launch blockers

1. Create the staging database in InfinityFree, enter its values in a server-only `config/production.php`, and verify via the domain. Do not send the database password in chat.
2. Supply approved privacy policy, terms, booking/cancellation/refund rules, payment details, business contact details, and retention practices. No such business/legal terms were fabricated.
3. Define the staff permission matrix and test each admin page/API against it.
4. Run customer registration/login/booking/status and admin/staff workflows on a cloned test database using disposable accounts, plus browser console and responsive-device checks.
5. If using InfinityFree free hosting, arrange external SMTP and backups outside that account; this project's CLI daily backup cannot run as a scheduled task there. Verify PHP extension availability, database host/limits, and HTTPS in the actual hosting account.

## InfinityFree staging preparation

InfinityFree free hosting does not provide configurable PHP environment variables, so the production database configuration now supports a host-only `config/production.php` PHP file. The template is [config/production.php.example](config/production.php.example); copy it to `production.php` on the hosting account and fill in the exact values shown in the InfinityFree control panel. The existing root `.htaccess` denies HTTP access to `/config/`. No real hosting credentials are stored in the workspace.

InfinityFree database names include an account prefix, and the provider requires choosing a database in phpMyAdmin rather than creating it from imported SQL. The project now has [database/isla_de_amor_infinityfree_import.sql](database/isla_de_amor_infinityfree_import.sql), derived from the existing installer with local `CREATE DATABASE` and `USE isla_de_amor` directives removed and demo admin/customer inserts omitted. It imported successfully into an isolated local MariaDB test DB: 21 tables, 0 seeded users, 0 seeded admin users, 4 catalog packages, and 27 services were verified; the temporary DB was removed. This lets the first owner account be created through `admin/pages/create_admin.php`. It has not been imported into the actual InfinityFree account.

InfinityFree forum guidance says free hosting does not provide configurable PHP environment variables and recommends an included PHP config. A recent provider answer says a private config file above the web root is not supported for a primary `htdocs` domain, so this project uses the web-blocked `/config/` path. Verify on the live domain that `/config/production.php` returns HTTP 403 before relying on it. [Provider config discussion](https://forum.infinityfree.com/t/sa-topic-title-ilagay-mo-does-infinityfree-support-php-environment-variables-and-private-c/121148), [database setup](https://forum.infinityfree.com/t/how-to-setup-a-new-mysql-database/49342/1).

A clean staging upload package is available at `storage/private_backups/ida-staging-package-20261202-153005.zip` (250 files; excludes local private backup archives and includes the sanitized SQL import and config template). No hosting credentials are included.

InfinityFree file limits require uploading the extracted package contents rather than the ZIP: PHP/HTML/JS files have a 1 MB per-file limit and other files a 10 MB per-file limit. The existing `images/videoswedding.mp4` is 37.4 MB and is referenced by the homepage, so it cannot be hosted there as-is. Compress it below 10 MB or host it on a video service and update the source URL; otherwise the homepage video section will not play. Use FTP and upload only into the domain's assigned `htdocs` folder. [Provider file-size limits and FTP guidance](https://forum.infinityfree.com/t/how-to-upload-files-with-ftp/49306).

<!-- coderabbit-ai-generated:v1 -->

<!-- coderabbit-ai-generated-section:v1:4beeccc2561727429580c55451a163c44559e54d36c4fa0c55d6b5af21ae73f2 -->

Final lint found and fixed a leading newline before `<?php` in `api/admin_dashboard.php`, which made PHP reject the following `declare(strict_types=1)`. Final repeat: 54/54 PHP files and `config/production.php.example` pass PHP 8.2.12 lint.

## Launch checklist follow-up — 2026-12-08

This follow-up checks the current Alwaysdata site and a separate local fixture for the mobile update. The historical baseline above describes an earlier deployment plan.

| # | Check | Result |
|---|---|---|
| 1 | Privacy policy | The live Booking Information page opens and contains a privacy section. Owner review of the policy content remains outstanding. |
| 2 | Terms | Booking terms are on the same live page. Owner review of the terms remains outstanding. |
| 3 | API keys off the frontend | A targeted scan of frontend scripts/templates and the root page found no API_KEY, SECRET or SMTP_PASS matches. This is a spot check, not a full secret audit. |
| 4 | Force HTTPS | Public HTTP homepage redirected to HTTPS and TLS verification succeeded. |
| 5 | Cookie banner | No optional analytics consent UI appeared on sampled public pages. The code exposes controls when optional analytics is enabled. Confirm actual hosting settings and consent behavior before enabling it. |
| 6 | Meta title and description | Present on all five sampled public routes. |
| 7 | Social preview image | Open Graph image tags present; linked image destinations returned no HTTP errors in the sample. Social-platform rendering not verified. |
| 8 | Favicon | Icon links present on sampled pages; linked destinations returned no HTTP errors. |
| 9 | Sitemap and robots.txt | Both returned HTTP 200 with expected content. |
| 10 | Image alt text | No missing alt attributes in the five sampled public pages. The affected card images also had nonempty alt in the local browser check. |
| 11 | Compress images | No site-wide optimization measurement performed. The repository homepage video is about 8.7 MiB; video size does not establish image optimization. |
| 12 | Load speed | Live homepage and Services respond over HTTPS. A full Core Web Vitals or slow-network benchmark remains outstanding. |
| 13 | Color contrast | Package cards were visually inspected on the phone preview. Full contrast audit remains outstanding. |
| 14 | Test on mobile | Book Now, View Details and Services fit simulated 320, 390, 600, 768 and 1366px widths, with three cards in the targeted mobile grids. Physical phone and deployment of this follow-up are still unverified. |
| 15 | Custom 404 | A nonexistent public route returned the branded page with HTTP 404. |
| 16 | Broken links | 68 distinct same-site destinations linked from five public pages returned no 4xx or 5xx. Fragment targets and protected routes were outside that link sample. |
| 17 | Form validation | Login, inquiry and invitation validation found in source; local booking availability and mobile package selection/total checks passed. Broad live form coverage remains outstanding. |
| 18 | Spam protection | Rate-limit calls present for login, signup and contact inquiries. No new live throttling test was run. |
| 19 | Analytics | Optional first-party counts exist in code. No active analytics UI appeared on sampled pages; no collection or reporting was independently verified. |
| 20 | One call to action | A primary Book Now action is visible; supporting actions such as View Details remain for exploration. Confirm the desired marketing hierarchy with the site owner. |


<!-- /coderabbit-ai-generated:v1 -->
