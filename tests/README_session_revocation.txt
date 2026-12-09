    
Account session integration test

Run on a local Linux or similar development machine from the repository root:

  ISLA_SESSION_TEST_DB_USER=ubuntu python3 tests/session_revocation_e2e.py

The test requires PHP with PDO MySQL, the MariaDB client, and a local database
user with permission to create and drop a database. It creates a randomly named
ida_session_test_* database, imports the sanitized installer, starts a local
PHP server and uses synthetic accounts. It deletes the database afterward.
It does not need or use an actual SMTP account or customer information.
