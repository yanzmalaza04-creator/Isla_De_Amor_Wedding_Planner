Login attempt protection

Existing installations: back up the database, then import
2026_12_login_attempt_limits.sql with phpMyAdmin before using the updated
login pages. Fresh installers already include the table. Without the table,
both login forms return a temporary-unavailable message; existing sessions,
registration and password reset remain separate.

For each customer or admin login, up to 10 attempts per email and server-seen
IP address are allowed in a 15-minute window; successful login clears that
email/IP counter. A separate limit of 100 attempts per server-seen IP and
login type also applies for 15 minutes, including successful logins. These
limits apply across browser sessions. Addresses behind a shared reverse proxy
may share the server-seen IP and limit. The app does not trust forwarded IP
headers supplied by clients. This reduces repeated guessing from one address;
it cannot stop distributed attacks. Limits reset after the window expires.

Use php tests with disposable databases, not customer accounts. On failure,
check the database migration and server logs. Keep backups outside public web
folders and test recovery before production.
