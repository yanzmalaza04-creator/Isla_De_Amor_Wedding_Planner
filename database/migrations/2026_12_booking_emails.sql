-- Email jobs support confirmations, payment verification, reminders, and post-wedding congratulations.
CREATE TABLE IF NOT EXISTS booking_email_jobs (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  booking_id BIGINT UNSIGNED NOT NULL,
  payment_id BIGINT UNSIGNED NULL,
  event_key VARCHAR(100) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  kind ENUM('confirmation','cancellation','reminder','payment_verified','congratulations') NOT NULL,
  status_event_id BIGINT UNSIGNED NULL,
  reminder_days SMALLINT UNSIGNED NULL,
  wedding_date DATE NULL,
  status ENUM('pending','sending','sent','cancelled') NOT NULL DEFAULT 'pending',
  attempts INT UNSIGNED NOT NULL DEFAULT 0,
  next_attempt_at DATETIME NULL,
  last_attempt_at DATETIME NULL,
  sent_at DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id), UNIQUE KEY uq_booking_email_event (event_key),
  KEY idx_booking_email_due (status, next_attempt_at),
  KEY idx_booking_email_booking (booking_id, kind),
  KEY idx_booking_email_payment (payment_id),
  CONSTRAINT fk_booking_email_booking FOREIGN KEY (booking_id) REFERENCES bookings(id) ON DELETE CASCADE,
  CONSTRAINT fk_booking_email_payment FOREIGN KEY (payment_id) REFERENCES payments(id) ON DELETE CASCADE
) ENGINE=InnoDB;

SET @ida_has_payment_email_id = (
  SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'booking_email_jobs' AND COLUMN_NAME = 'payment_id'
);
SET @ida_ddl = IF(@ida_has_payment_email_id = 0,
  'ALTER TABLE booking_email_jobs ADD COLUMN payment_id BIGINT UNSIGNED NULL AFTER booking_id',
  'SELECT 1');
PREPARE ida_stmt FROM @ida_ddl;
EXECUTE ida_stmt;
DEALLOCATE PREPARE ida_stmt;

SET @ida_has_payment_email_kind = (
  SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'booking_email_jobs'
    AND COLUMN_NAME = 'kind'
    AND COLUMN_TYPE LIKE '%confirmation%'
    AND COLUMN_TYPE LIKE '%cancellation%'
    AND COLUMN_TYPE LIKE '%reminder%'
    AND COLUMN_TYPE LIKE '%payment_verified%'
    AND COLUMN_TYPE LIKE '%congratulations%'
);
SET @ida_ddl = IF(@ida_has_payment_email_kind = 0,
  'ALTER TABLE booking_email_jobs MODIFY COLUMN kind ENUM(''confirmation'',''cancellation'',''reminder'',''payment_verified'',''congratulations'') NOT NULL',
  'SELECT 1');
PREPARE ida_stmt FROM @ida_ddl;
EXECUTE ida_stmt;
DEALLOCATE PREPARE ida_stmt;

SET @ida_has_payment_email_index = (
  SELECT COUNT(*) FROM information_schema.STATISTICS
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'booking_email_jobs' AND INDEX_NAME = 'idx_booking_email_payment'
);
SET @ida_ddl = IF(@ida_has_payment_email_index = 0,
  'ALTER TABLE booking_email_jobs ADD KEY idx_booking_email_payment (payment_id)',
  'SELECT 1');
PREPARE ida_stmt FROM @ida_ddl;
EXECUTE ida_stmt;
DEALLOCATE PREPARE ida_stmt;

SET @ida_has_payment_email_fk = (
  SELECT COUNT(*) FROM information_schema.REFERENTIAL_CONSTRAINTS
  WHERE CONSTRAINT_SCHEMA = DATABASE() AND TABLE_NAME = 'booking_email_jobs'
    AND CONSTRAINT_NAME = 'fk_booking_email_payment'
);
SET @ida_ddl = IF(@ida_has_payment_email_fk = 0,
  'ALTER TABLE booking_email_jobs ADD CONSTRAINT fk_booking_email_payment FOREIGN KEY (payment_id) REFERENCES payments(id) ON DELETE CASCADE',
  'SELECT 1');
PREPARE ida_stmt FROM @ida_ddl;
EXECUTE ida_stmt;
DEALLOCATE PREPARE ida_stmt;
