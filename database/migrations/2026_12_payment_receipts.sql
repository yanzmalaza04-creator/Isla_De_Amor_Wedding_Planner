-- Store customer-submitted payment proof privately; the receipt API checks booking ownership.
SET @ida_has_receipt_path = (
  SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'payments' AND COLUMN_NAME = 'receipt_path'
);
SET @ida_ddl = IF(@ida_has_receipt_path = 0,
  'ALTER TABLE payments ADD COLUMN receipt_path VARCHAR(255) NULL AFTER reference_code',
  'SELECT 1');
PREPARE ida_stmt FROM @ida_ddl;
EXECUTE ida_stmt;
DEALLOCATE PREPARE ida_stmt;
