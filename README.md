# Isla De Amor Wedding Planner

Web application para sa wedding planning business na may public customer site, customer accounts, wedding bookings, admin workspace, at online wedding invitations. Naka-build ito gamit ang PHP, MySQL/MariaDB, HTML, CSS, at JavaScript.

> **Status:** Local XAMPP setup ang pangunahing development environment. May InfinityFree import SQL at production config template, pero ang aktuwal na hosting/domain setup at end-to-end tests ay kailangan pang gawin sa sariling InfinityFree account. Tingnan ang [Production readiness](#production-readiness) bago gamitin sa public customers.

## Mga feature

- Public website para sa homepage, services, packages, gallery, at contact page.
- Customer registration, login, profile, settings, favorites, booking, at booking history na may branded print view para sa booking details.
- Admin dashboard para sa bookings, customers, services, payments, messages, gallery, website content, at notifications. Hindi ipinapakita ang customer wedding invitations o RSVP details sa admin panel.
- Awtomatikong minamarkahang `Completed` sa database ang pending o confirmed wedding booking kapag lumipas na ang wedding date at fully verified na ang kabuuang bayad. Nawawala ang Confirm/Cancel actions sa completed booking records.
- Customer wedding invitation editor na nagsa-save sa database. Sariling invitation ang nakatali sa bawat customer account; puwedeng pumili ang couple ng 10 luxury wedding cover-card designs at isa sa limang inside-invitation designs bago i-share ang public RSVP link. Makikita ng guests ang napiling cover at uploaded photos; puwede nilang i-tap ang photos para palakihin. Hindi dapat makita o ma-edit ng ibang customer ang invitation nila.
- Account-specific na light/dark theme sa customer pages; hiwalay ang theme ng bisita sa public invitation link.
- Wedding invitation background music upload (MP3, OGG, M4A, AAC, WAV; hanggang 5 MB) at banayad na notification chime pagkatapos payagan ng browser ang audio.
- Public invitation link at RSVP responses na nakatali sa invitation token.
- Virtual fitting room para makita ang published gowns at suits mula sa Services; locally processed ang camera/photo preview, at may size recommendation kapag available ang body measurements.
- Backup at recovery tools sa admin workspace, pati CLI backup script para sa server na may PHP CLI at `ZipArchive`.
- Theme at responsive frontend components.

## Requirements

### Local development

- Windows, macOS, o Linux na may Apache, PHP, at MySQL/MariaDB. Sa Windows, puwedeng XAMPP.
- PHP 8.1+ na may karaniwang extensions na `PDO`, `pdo_mysql`, `mbstring`, `fileinfo`, `json`, at `session`; kailangan din ang `zip` para sa backup/export functions.
- MySQL 5.7+ o MariaDB 10.4+ na may InnoDB at `utf8mb4` support.
- Apache `mod_rewrite` at `.htaccess` support.
- Internet connection para sa ilang externally hosted frontend libraries/assets.

Sinuri ang PHP syntax sa XAMPP PHP 8.2.12 sa kasalukuyang audit. Hindi nito pinatutunayan ang compatibility sa bawat PHP version o hosting provider.

### InfinityFree staging

- Gumamit ng PHP version at MySQL database na available sa aktuwal na InfinityFree control panel.
- Kailangan ang PDO MySQL support. I-check din ang `mbstring`, `fileinfo`, `zip`, upload limits, file write permissions, at Apache rewrite support sa hosting account.
- Kailangang writable ang existing `uploads/` directory para sa invitation music. Ang actual upload cap ay maaari pang mas mababa depende sa host PHP `upload_max_filesize` at `post_max_size`.
- May provider file size limit ang ilang hosting plan. Ang `images/videoswedding.mp4` ay humigit-kumulang 37.4 MB sa staging preparation at mas malaki sa 10 MB limit na naitala para sa InfinityFree free hosting. Hindi ito maisasama bilang regular upload sa ganitong limit; i-host sa video service o paliitin sa ilalim ng limit at baguhin ang video source.
- Ang libreng InfinityFree hosting ay hindi dapat asahan para sa scheduled cron at reliable PHP mail. Magplano ng external email/SMTP at backup copy sa labas ng hosting account kung kailangan ang mga iyon.

## Project layout

| Path | Gamit |
|---|---|
| `index.php` | Public site entry point |
| `frontend/pages/` | Customer/public pages, kasama ang booking, profile, settings, invitation editor, RSVP, at virtual fitting room |
| `frontend/js/` | Frontend interactions at API clients |
| `admin/pages/` | Admin login, dashboard, at management pages |
| `admin/js/` | Admin workspace interactions |
| `api/` | PHP JSON endpoints para sa auth, bookings, invitations, gallery, notifications, content, at iba pa |
| `config/` | App, session, database, admin, at production configuration |
| `database/isla_de_amor.sql` | Local/fresh-install SQL master file; demo catalog/customer data, no admin account |
| `database/isla_de_amor_infinityfree_import.sql` | Import file para sa bagong InfinityFree database; walang demo customer/admin accounts |
| `database/migrations/` | Reference/migration SQL para sa ilang existing installations |
| `images/` | Static images, icons, at media |
| `uploads/` | User/admin uploaded files; PHP-like script execution is denied by `.htaccess` |
| `scripts/daily_backup.php` | Command-line project/database/uploads backup |
| `storage/private_backups/` | Private backup artifacts; huwag ilagay sa public download links |
| `PRODUCTION_READINESS_AUDIT.md` | Audit notes, test status, at remaining launch blockers |

## Local installation (XAMPP)

1. I-install at buksan ang XAMPP. I-start ang **Apache** at **MySQL**.
2. Ilagay ang project folder sa `C:\xampp\htdocs\Isla_De_Amor_Wedding_Planner`.
3. Buksan ang `http://localhost/phpmyadmin`.
4. Para sa bagong local database, piliin ang **Import** at i-import ang `database/isla_de_amor.sql`. Gumagawa/gumagamit ito ng `isla_de_amor` at may demo catalog/customer data, pero walang seeded admin account.
5. Tingnan ang `config/database.php`. Ang default local settings ay:

   ```text
   Host: 127.0.0.1
   Port: 3306
   Database: isla_de_amor
   Username: root
   Password: empty (default XAMPP only)
   ```

   Puwede ring gumamit ng environment variables na `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, at `DB_PASS`.

6. Gumawa ng unang admin sa `http://localhost/Isla_De_Amor_Wedding_Planner/admin/pages/create_admin.php`. Gumagawa lang ang setup page ng account kapag wala pang admin; pagkatapos, mag-login sa admin login page.
7. Buksan ang `http://localhost/Isla_De_Amor_Wedding_Planner/`.
8. Buksan ang `http://localhost/Isla_De_Amor_Wedding_Planner/api/health.php` para makita kung nakaka-connect ang PHP sa database. Nagbabalik ito ng health details kaya huwag itong ituring na public monitoring endpoint nang walang review.

Para sa existing database na may customer o booking data, mag-export muna ng backup sa phpMyAdmin. Huwag mag-import ng schema o migration sa production nang hindi muna sinusubukan sa kopya ng database.

## Bagong admin at customer account

Sa InfinityFree import SQL, walang admin o customer account na naka-seed.

<!-- coderabbit-ai-generated:v1 -->

<!-- coderabbit-ai-generated-section:v1:1ac0fb3694783e6e6c6808ad6da7313359af7a9f78e892782f6ff80f00c90920 -->

1. Sa staging host, itakda ang `APP_ENV=production`, database credentials at `APP_PUBLIC_URL` sa eksaktong public HTTPS root ng installation (kasama ang subfolder kung mayroon). Parehong URL ang ginagamit para sa SEO at email links.
2. Para lang sa unang owner, gumawa sa password manager ng random secret na hindi bababa sa 32 characters. Ilagay ito bilang private server environment variable na `APP_OWNER_SETUP_KEY`. Buksan ang `admin/pages/create_admin.php` sa HTTPS, ilagay ang setup key at gumawa ng unique na owner password. Alisin ang setup key sa server matapos mag-login. Sa production, sarado ang setup page kapag walang key o walang HTTPS.
3. Gamitin ang HTTPS redirect ng hosting para kasama ang images at static files. Kapag gumagana na ang certificate, puwedeng idagdag ang `APP_FORCE_HTTPS=1` para sa PHP routes. Kung may reverse proxy, itakda lang ang `APP_TRUSTED_PROXIES` sa eksaktong IP ng mga pinagkakatiwalaang immediate proxy na nagpapatunay at nagre-replace ng forwarded protocol; huwag hulaan ito. I-test sa mismong hosting ang redirect, secure cookie, reset link, `robots.txt`, `sitemap.xml`, at missing page.
4. Staff: makita ang booking reference, pangalan, petsa at status; basahin at sagutin ang inquiries. Owner/admin: full admin workflows. Walang access ang staff sa payments, settings, backups o pagbabago ng booking status.
5. Para sa email, gumamit ng private server SMTP settings na mababasa rin ng PHP CLI. I-schedule ang `scripts/send_booking_emails.php` bawat 15 minuto sa hosting. Ihiwalay ang test customer/mailbox at tiyaking hindi sabay ang dalawang worker sa parehong production database. I-schedule ang backups at mag-test ng restore sa disposable database.
6. Naka-off ang optional statistics. Sa existing database, kunin lamang ang `CREATE TABLE IF NOT EXISTS analytics_daily` statement sa dulo ng installer, i-test sa staging, at saka itakda ang `APP_ANALYTICS=1` kung kailangan. Walang external analytics key. Huwag muling mag-import ng buong installer sa database na may customer records.

<!-- /coderabbit-ai-generated:v1 -->
4. Mag-login at i-review ang admin profile, services, packages, contact details, homepage content, payment details, at mga policy pages bago magbukas ng customer signups.
5. Gumawa ng hiwalay na customer account sa customer registration flow at gamitin iyon sa staging tests.

Pagkatapos makagawa ng owner/admin account, alisin ang `admin/pages/create_admin.php` sa public server o i-restrict ito sa server configuration. Naka-check ang page para gumawa lang ng account kapag wala pang admin, pero mas ligtas pa ring huwag iwang public ang initial setup route.

## InfinityFree deployment (staging)

### 1. Ihanda ang hosting account

1. Sa InfinityFree control panel, i-setup ang domain/subdomain at hintaying active ang domain.
2. Gumawa ng bagong MySQL database sa **MySQL Databases**. Kopyahin ang eksaktong database host, database name, username, at password na ibinibigay ng panel. Madalas may account prefix ang database name at username.
3. Huwag gumawa ng database sa SQL import mismo. Piliin muna ang database na ginawa sa control panel at saka i-import ang schema.
4. I-enable o i-check ang HTTPS/SSL sa domain.

### 2. I-import ang database

1. Buksan ang hosting phpMyAdmin mula sa InfinityFree control panel.
2. Piliin ang bagong database na ginawa sa control panel.
3. Pumunta sa **Import** at i-upload ang `database/isla_de_amor_infinityfree_import.sql` mula sa local project.
4. Hintaying matapos at tingnan kung may import error. Ang file na ito ay inihanda para sa hosting import: tinanggal ang local `CREATE DATABASE`/`USE` instructions at demo admin/customer accounts.
5. Tiyaking lumitaw ang core tables tulad ng `users`, `admin_users`, `services`, `packages`, `bookings`, `payments`, `invitations`, `invitation_rsvps`, at `notifications`.

### 3. I-upload ang project files

1. I-extract ang project package sa computer.
2. Gamit ang FTP client (halimbawa FileZilla), i-upload ang **mga laman ng project folder** sa `htdocs` directory na nakatalaga sa domain. Huwag i-upload ang outer project folder kung magiging `htdocs/Isla_De_Amor_Wedding_Planner/index.php` ang kinalabasan; dapat nasa domain web root ang `index.php`, `admin/`, `api/`, `config/`, `frontend/`, at iba pa.
3. Huwag i-upload ang local private backup files, SQL dump backups, `.git`, o development-only artifacts.
4. Hindi kayang i-upload nang buo ang `images/videoswedding.mp4` kung lalampas ito sa hosting file limit. I-host ito nang hiwalay o palitan ng compressed media file at i-update ang reference sa project.
5. Siguraduhing kasama sa upload ang root `.htaccess`, `uploads/.htaccess`, at `storage/private_backups/.htaccess`.

### 4. I-configure ang production database

1. Kopyahin ang `config/production.php.example` bilang `config/production.php` **sa hosting server lamang**.
2. Ilagay sa `production.php` ang eksaktong values mula sa InfinityFree MySQL control panel:

   ```php
   return [
       'db_host' => 'HOST_FROM_CONTROL_PANEL',
       'db_port' => '3306',
       'db_name' => 'FULL_DATABASE_NAME',
       'db_user' => 'FULL_DATABASE_USERNAME',
       'db_pass' => 'DATABASE_PASSWORD',
   ];
   ```

3. Huwag i-commit, i-email, o ipadala sa chat ang tunay na database password. Huwag palitan ang template sa source repository ng tunay na credentials.
4. Kapag may `config/production.php` sa server at walang `APP_ENV` environment variable, awtomatikong pipiliin ng app ang production mode. Sa production, naka-off ang displayed PHP errors.
5. Pagkatapos i-upload, subukan ang `https://YOUR-DOMAIN/config/production.php`. Dapat `403 Forbidden` o katumbas na denial ang resulta. Huwag magpatuloy sa public test kung naipapakita ang file o credentials.
6. Kung denied pati ang app, suriin ang server error logs at kung suportado ng host ang root `.htaccess`, PHP version, at database configuration.

### 5. First admin setup at smoke test

1. Buksan ang `https://YOUR-DOMAIN/api/health.php`; tiyaking matagumpay ang database connection. Huwag mag-publish ng verbose diagnostics kung may sensitibong detalye.
<!-- coderabbit-ai-generated:v1 -->

<!-- coderabbit-ai-generated-section:v1:5a2b4802f1de65eab19a9f256438a94a63d5b9dac7ff81a5dc2a25a9a058b9cb -->

2. Sundin ang setup key at HTTPS steps sa itaas para sa unang owner; pagkatapos ay alisin ang setup key sa hosting.

<!-- /coderabbit-ai-generated:v1 -->
3. Mag-login bilang admin at i-configure ang site content at catalog.
4. Gumawa ng disposable customer account at subukan ang login/logout, booking, profile, at invitation.
5. Gumawa ng dalawang customer test accounts. Mag-save ng magkahiwalay na invitation sa bawat isa; tiyaking ang bawat customer ay sariling invitation lamang ang nakakakita. Subukan din ang public invitation link at RSVP.
6. Subukan sa desktop at mobile viewport. Tingnan ang browser console at network responses para sa PHP/JavaScript errors.

## Configuration reference

| Setting | Local development | Production |
|---|---|---|
| App environment | Default `development` | `production` kapag may `config/production.php` o `APP_ENV=production` |
| Database config | XAMPP defaults o `DB_*` variables | Host-only `config/production.php` o server environment variables |
| Error display | Enabled for development | Disabled in production; check host error logs |
| Timezone | `Asia/Manila` | `Asia/Manila` |
| Base path | Computed mula sa deployed path | Computed mula sa domain/subdirectory |
| Session cookies | HTTP locally, HTTPS when detected | Gumamit ng HTTPS |

Ang `config/production.php.example` ay template lamang at walang valid credentials.

## Database files

- `database/isla_de_amor.sql` — master/fresh local install file. May demo catalog/customer data, pero walang seeded admin account. Gumawa ng unang admin sa `admin/pages/create_admin.php`.
- `database/isla_de_amor_infinityfree_import.sql` — sanitized import para sa bagong database sa InfinityFree, walang demo admin/customer accounts.
- `database/migrations/` — migration/reference files para sa partikular na existing installations. Hindi lahat ng file ay dapat i-run sa bawat setup; sundin ang katugmang README at gumawa muna ng backup.

Hindi inilaan ang SQL master file bilang paraan para i-reset ang live database. May ilang compatibility statements na additive, pero mag-backup pa rin at mag-import muna sa disposable database bago baguhin ang live schema.

## Backup at recovery

- Sa local XAMPP, puwedeng mag-export ng database mula sa phpMyAdmin.
- Ang `admin/pages/Backup.php` at kaugnay na API ay may admin backup/recovery functions. Kailangang available ang `ZipArchive` sa PHP para sa ZIP-based actions.
- Ang `scripts/daily_backup.php` ay CLI-only at gumagawa ng database + uploads + project backup sa `storage/private_backups/`. Patakbuhin lang sa trusted host na may PHP CLI, `pdo_mysql`, `ZipArchive`, at sapat na disk space.
- Para sa Windows XAMPP, Task Scheduler ang maaaring magpatakbo ng CLI script araw-araw. Tingnan ang `database/README.md` para sa halimbawa.
- Huwag umasa sa InfinityFree free hosting para sa scheduled cron. Itago ang backup copy sa ibang lokasyon/account at pana-panahong subukan ang restore.
- Huwag i-store o i-publish ang backup ZIP, SQL dump, o database credentials sa public `htdocs` path.

## Security at privacy notes

- Gumamit ng HTTPS sa public server.
- Magtakda ng malakas at unique na admin/database password.
- Huwag gamitin ang local demo data/accounts bilang production users.
- Panatilihin ang `.htaccess` protections para sa `config/`, `database/`, `scripts/`, dotfiles, at private backups.
- Panatilihin ang upload execution protection sa `uploads/.htaccess`; subukan ang upload flows sa aktuwal na host.
- Limitahan ang public access sa health/debug endpoints kung ibinubunyag ng host ang hindi kailangang operational details.
- I-review ang roles ng admin/staff at bawat protected API bago magbigay ng staff accounts.
- Maglagay lamang ng totoong business contact, payment, privacy, cancellation/refund, at retention details na aprubado ng may-ari. Hindi dapat mag-imbento ng legal policy text.
- Ang `.htaccess` ay nangangailangan ng Apache-compatible hosting configuration. Hindi ito kapalit ng server-side authorization o secure database configuration.

## Testing checklist

### Customer

- [ ] Registration, validation, login, logout, at password handling.
- [ ] Profile at settings save/load.
- [ ] Service/package browsing at booking submission.
- [ ] Booking appears only for the correct customer; status updates and notifications work.
- [ ] Favorites and contact/messages behave as expected.
- [ ] Invitation save/load works across page reloads and devices.
- [ ] Two separate users cannot see, edit, publish, or export one another's invitation/RSVPs.
- [ ] Public invitation link shows only public invitation data; guests can send RSVP; organizer can view/delete own RSVP.
- [ ] Couple can upload, save, remove, and play invitation background music; guest starts playback with the Music button.
- [ ] Customer theme preference stays independent per account, and guest theme changes do not change the couple's theme.
- [ ] New notification chime plays after the browser has accepted audio following a user interaction.

### Admin/staff

- [ ] Admin/staff login and logout.
- [ ] Every role can access only the pages and API actions permitted by the business.
- [ ] Booking, customer, service/package, payment, gallery, website content, message, and invitation tools.
- [ ] Upload limits, file types, and denied script execution in `uploads/`.
- [ ] Backup creation, download protection, and restore on a disposable test database.

### Hosting

- [ ] HTTPS redirect/certificate and correct domain/base paths.
- [ ] Production config is not directly downloadable.
- [ ] Database health and schema import succeeded.
- [ ] PHP extensions and write permissions match requirements.
- [ ] No oversized files exceed provider limits; video is served from an appropriate host.
- [ ] Browser console/network checks on desktop and mobile.
- [ ] Test external email/SMTP and offsite backup plan if needed.

## Production readiness

Ang kasalukuyang [Production Readiness Audit](PRODUCTION_READINESS_AUDIT.md) ay nagsasabing **partial / not yet approved for public launch**. Nakumpirma ang PHP syntax, local database connectivity, SQL restore sa isolated test database, at ilang Apache file protections. Hindi pa nakumpleto ang authenticated customer/admin/staff workflow tests, live InfinityFree account compatibility checks, browser/mobile checks, role matrix review, at business/legal policy review.

Ituring muna ang InfinityFree domain bilang **staging/testing**. Huwag mag-store ng totoong customer booking/payment data hangga't hindi natatapos ang natitirang checks at hindi validated ang backup/restore process sa hosting setup.

## Troubleshooting

| Sintomas | Suriin |
|---|---|
| Database connection failed | Host, full prefixed DB name/user, password, imported schema, `pdo_mysql`, at `config/production.php` location/format |
| White screen / HTTP 500 | PHP version, host error log, `.htaccess` compatibility, missing extensions, malformed production config |
| SQL/config file is downloadable | Itigil ang public use; ibalik ang `.htaccess` restrictions at i-test muli ang direct URL |
| Images/uploads fail | `uploads/` write permissions, PHP upload limits, file type/size, at provider restrictions |
| Invitation looks outdated | Hard refresh browser; check signed-in account, session cookies, invitation API response, and `invitations.user_id` records |
| Admin setup redirects to login | May admin account na sa database; mag-login sa existing admin account |
| Video fails on InfinityFree | File exceeds upload limit; host externally or compress/change the video source |
| Backup action reports ZipArchive missing | Enable/check PHP `zip` extension; confirm writable private backup directory and enough storage |

## Useful local URLs

```text
Home:             http://localhost/Isla_De_Amor_Wedding_Planner/
Database health:  http://localhost/Isla_De_Amor_Wedding_Planner/api/health.php
Admin setup:      http://localhost/Isla_De_Amor_Wedding_Planner/admin/pages/create_admin.php
Admin login:      http://localhost/Isla_De_Amor_Wedding_Planner/admin/pages/Admin_Login.php
```

