Backup integrity tests

Run from the repository root:
  php tests/backup_archive_test.php
  ISLA_BACKUP_TEST_DB_USER=ubuntu python3 tests/backup_safety_e2e.py

The second test requires Linux, the MariaDB client, ZipArchive and an account
permitted to create/drop databases. It creates a randomly named disposable
ida_backup_test_* database and a temporary project with synthetic files; it
does not use the application's database or upload directory. It tests failed
ZIP writes under a temporary per-process file size limit and verifies reset and
restore leave the test data untouched, then tests successful backups and reset.
