Booking email integration test (disposable local environment only)

Follow README_password_reset.txt to start a disposable ida_reset_test_...
database and local aiosmtpd inbox. Apply 2026_12_booking_emails.sql or import a
fresh sanitized schema. Run two local PHP servers on that database using the
test router: one with SMTP_HOST=127.0.0.1 and the inbox port, and another with
SMTP_HOST=127.0.0.1 and a port with no listener for the failure test.

Set ISLA_EMAIL_TEST_URL and ISLA_EMAIL_FAILURE_URL to the local server roots,
ISLA_EMAIL_TEST_DB to the disposable database, ISLA_EMAIL_TEST_DB_USER to its
local MariaDB user, and optionally ISLA_EMAIL_TEST_MAILBOX,
ISLA_EMAIL_TEST_SMTP_PORT and ISLA_EMAIL_FAILURE_PORT. Run:

  python3 tests/booking_emails_e2e.py

The test refuses non-local URLs, checks each server's test-router database and
SMTP endpoint, and creates only synthetic @example.test bookings. Never point
it at real data or a real mail service.

Use an isolated checkout with no config/mail.php and no SMTP credentials in
the environment. The test router reports only whether those settings exist.

For migration compatibility, use a separate disposable ida_reset_test_...
database without booking_email_jobs and a local test-router PHP server. Set
ISLA_EMAIL_MIGRATION_URL, ISLA_EMAIL_MIGRATION_DB and ISLA_EMAIL_TEST_DB_USER,
then run tests/booking_emails_migration_e2e.py. It verifies that existing admin
booking views remain available and that approval explains the missing migration.
