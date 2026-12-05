Partial refund tracking: existing database update

Back up the existing database first. In phpMyAdmin select the project's existing
database and import 2026_12_payment_refunds.sql. The migration creates only the
payment_refunds table and can safely be run again. Fresh installs already have
the table. Do not re-import the full database into an existing installation.
The Payments page also requires the earlier received_amount column. If that
column is missing, follow README_payment_received_amount.txt first.

In Admin > Payments, record a refund only after the money has actually been
returned and verified. The website does not transfer money. A recorded refund
cannot exceed the remaining verified amount on that payment; the payment status
cannot be changed once refunds are recorded. Older records marked refunded also
remain locked for review; their amounts were not recorded and must not be
assumed. Enter any further payment as a separate record. Cancelled and rejected
booking balances need manual review.

Refund records are deleted if their parent booking/payment is permanently
deleted. Keep verified backups and follow the business record-retention policy.
