Password reset integration test (disposable local environment only)

Create a disposable MariaDB database named ida_reset_test_... and import the
sanitized SQL installer into it. Install the test-only Python package aiosmtpd
outside the project, and run tests/support/reset_test_smtp.py on 127.0.0.1.
Start the PHP development server with tests/support/reset_test_router.php as
the router, ISLA_RESET_TEST_ROUTER=1, DB_NAME set to that database, an
APP_PUBLIC_URL pointing to that local server, SMTP_HOST=127.0.0.1,
SMTP_PORT=8026, SMTP_ENCRYPTION=none and a synthetic SMTP_FROM address.
The test inbox contains reset links; keep its directory private.

Run tests/password_reset_e2e.py with ISLA_RESET_TEST_URL pointing to the local
server root, ISLA_RESET_TEST_DB set to the disposable database name,
ISLA_RESET_TEST_DB_USER set to its local MariaDB user, and optionally
ISLA_RESET_TEST_MAILBOX set to the inbox file. The test refuses non-local URLs
or a database name without the ida_reset_test_ prefix and checks the test router's
actual database before creating synthetic users and clearing rate limits.
Never point this test at a database containing real data.

Use an isolated checkout with no config/mail.php and no SMTP credentials in
the environment. The test router reports only whether those settings exist.
