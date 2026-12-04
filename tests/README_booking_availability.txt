Booking date integration test (disposable local database only)

Use the disposable MariaDB setup and test router described in
README_password_reset.txt. Run two separate local PHP development servers
against the same disposable ida_reset_test_... database with the test router.

Set ISLA_DATE_TEST_URL and ISLA_DATE_TEST_URL_2 to their different local
server roots, ISLA_DATE_TEST_DB to the disposable database, and
ISLA_DATE_TEST_DB_USER to the local MariaDB user. Run:

  python3 tests/booking_availability_e2e.py

The test checks both servers use the named disposable database, creates and
removes synthetic customers and bookings, and races booking and calendar paths.
Never point this test at a database containing real data.

Use an isolated checkout with no config/mail.php and no SMTP credentials in
the environment. The test router reports only whether those settings exist.
