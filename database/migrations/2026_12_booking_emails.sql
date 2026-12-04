-- Email jobs are added without changing existing bookings or payments.
CREATE TABLE IF NOT EXISTS booking_email_jobs (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  booking_id BIGINT UNSIGNED NOT NULL,
  event_key VARCHAR(100) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  kind ENUM('confirmation','reminder') NOT NULL,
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
  CONSTRAINT fk_booking_email_booking FOREIGN KEY (booking_id) REFERENCES bookings(id) ON DELETE CASCADE
) ENGINE=InnoDB;
