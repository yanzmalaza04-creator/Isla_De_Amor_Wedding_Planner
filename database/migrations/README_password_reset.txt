Customer password reset setup

1. Back up the project's database. In phpMyAdmin, select the existing project
   database, then import 2026_12_password_reset.sql. Fresh installations from
   either SQL installer already have these tables. Importing the migration
   again does not delete existing records.
2. Copy config/mail.php.example to config/mail.php on this server only. Enter
   the exact public application URL, SMTP server, port, encryption, username,
   password, and verified sender address supplied by your email provider.
   Use TLS on port 587 or implicit TLS on port 465 as specified by that
   provider. The application requires HTTPS for a public reset URL; HTTP is
   accepted for localhost development only. Never commit or share mail.php.
3. Verify SMTP access from the actual hosting account and test a reset with
   a disposable account you control. Local XAMPP does not automatically
   provide outgoing email; hosting may restrict SMTP connections.

Reset links expire after 30 minutes and are single-use. Changing the account
email or password invalidates outstanding links. A successful reset signs out
existing customer sessions on their next request. Old customer sessions remain
valid after the migration until a password reset occurs. This feature is for
customer accounts; administrator login uses a separate account system.
