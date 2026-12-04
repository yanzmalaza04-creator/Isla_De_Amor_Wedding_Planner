-- Add the verified portion of a payment. Existing partial payments stay NULL
-- because their received amount was never recorded and must be reviewed.
SET @ida_has_received_amount = (
  SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'payments' AND COLUMN_NAME = 'received_amount'
);
SET @ida_ddl = IF(@ida_has_received_amount = 0,
  'ALTER TABLE payments ADD COLUMN received_amount DECIMAL(12,2) NULL DEFAULT NULL AFTER amount',
  'SELECT 1');
PREPARE ida_stmt FROM @ida_ddl;
EXECUTE ida_stmt;
DEALLOCATE PREPARE ida_stmt;
