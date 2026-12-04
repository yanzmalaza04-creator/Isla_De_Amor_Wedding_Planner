Isla De Amor Wedding Planner — Migration 2026_11_global_notifications.sql

For an existing database:
1. Back up isla_de_amor first in phpMyAdmin.
2. Select the existing isla_de_amor database.
3. Import database/migrations/2026_11_global_notifications.sql.
4. Confirm admin_notifications and booking_status_events exist.

The migration is additive (CREATE TABLE IF NOT EXISTS). It does not delete or
alter existing customer, booking, service, package, or notification records.
The same CREATE TABLE statements are appended to the consolidated SQL schema
for fresh installs.
