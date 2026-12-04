Payment balances: existing database update

Before using the updated payment screens, back up the database. In phpMyAdmin,
select the project's existing database, choose Import, and import
2026_12_payment_received_amount.sql once. The migration only adds a nullable
column and can be run again safely. Fresh installs already include it.

Previously paid records still count their full record amount. Old partially
paid records have no recorded received amount: the admin must review each one
on the Payments page and enter the amount actually received. Until reviewed,
the booking balance is shown as under review. Enter each real payment only
once; the application does not process online payments or verify transfers.
