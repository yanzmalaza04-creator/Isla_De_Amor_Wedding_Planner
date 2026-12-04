-- Safe additive migration: admin inbox and booking audit history.
CREATE TABLE IF NOT EXISTS admin_notifications (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  admin_id BIGINT UNSIGNED NULL,
  title VARCHAR(180) NOT NULL,
  body TEXT NULL,
  type VARCHAR(40) NOT NULL DEFAULT 'general',
  booking_id BIGINT UNSIGNED NULL,
  booking_code VARCHAR(40) NULL,
  link VARCHAR(255) NULL,
  is_read TINYINT(1) NOT NULL DEFAULT 0,
  is_archived TINYINT(1) NOT NULL DEFAULT 0,
  read_at TIMESTAMP NULL DEFAULT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_admin_notifications_recipient (admin_id, is_read, created_at),
  KEY idx_admin_notifications_booking (booking_id, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET @ida_admin_notifications_has_archive = (
  SELECT COUNT(*)
  FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'admin_notifications'
    AND COLUMN_NAME = 'is_archived'
);
SET @ida_admin_notifications_archive_sql = IF(
  @ida_admin_notifications_has_archive = 0,
  'ALTER TABLE admin_notifications ADD COLUMN is_archived TINYINT(1) NOT NULL DEFAULT 0 AFTER is_read',
  'SELECT 1'
);
PREPARE ida_admin_notifications_archive_stmt FROM @ida_admin_notifications_archive_sql;
EXECUTE ida_admin_notifications_archive_stmt;
DEALLOCATE PREPARE ida_admin_notifications_archive_stmt;

CREATE TABLE IF NOT EXISTS notifications (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id BIGINT UNSIGNED NOT NULL,
  title VARCHAR(180) NOT NULL,
  body TEXT NULL,
  type VARCHAR(40) NOT NULL DEFAULT 'general',
  link VARCHAR(255) NULL,
  is_read TINYINT(1) NOT NULL DEFAULT 0,
  is_archived TINYINT(1) NOT NULL DEFAULT 0,
  read_at TIMESTAMP NULL DEFAULT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_notifications_user_read (user_id, is_archived, is_read, created_at),
  CONSTRAINT fk_notifications_user
    FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET @ida_notifications_has_archive = (
  SELECT COUNT(*)
  FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'notifications'
    AND COLUMN_NAME = 'is_archived'
);
SET @ida_notifications_archive_sql = IF(
  @ida_notifications_has_archive = 0,
  'ALTER TABLE notifications ADD COLUMN is_archived TINYINT(1) NOT NULL DEFAULT 0 AFTER is_read',
  'SELECT 1'
);
PREPARE ida_notifications_archive_stmt FROM @ida_notifications_archive_sql;
EXECUTE ida_notifications_archive_stmt;
DEALLOCATE PREPARE ida_notifications_archive_stmt;

CREATE TABLE IF NOT EXISTS booking_status_events (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  booking_id BIGINT UNSIGNED NULL,
  booking_code VARCHAR(40) NOT NULL,
  user_id BIGINT UNSIGNED NULL,
  actor_type ENUM('customer','admin','system') NOT NULL,
  actor_id BIGINT UNSIGNED NULL,
  old_status VARCHAR(30) NULL,
  new_status VARCHAR(30) NULL,
  event_type VARCHAR(40) NOT NULL,
  details TEXT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_booking_events_booking (booking_id, created_at),
  KEY idx_booking_events_code (booking_code, created_at),
  KEY idx_booking_events_user (user_id, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
