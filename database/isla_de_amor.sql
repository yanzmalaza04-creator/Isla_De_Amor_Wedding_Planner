-- ============================================================
-- ISLA DE AMOR WEDDING PLANNER â€” MASTER DATABASE INSTALLER
-- Import this ONE file in phpMyAdmin for a fresh installation.
-- Includes schema, compatibility updates, demo seed data, homepage
-- content, notifications, and admin package-catalog synchronization.
-- Database: isla_de_amor | Charset: utf8mb4
-- ============================================================

CREATE DATABASE IF NOT EXISTS isla_de_amor
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;
USE isla_de_amor;

CREATE TABLE IF NOT EXISTS users (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  full_name VARCHAR(150) NOT NULL,
  email VARCHAR(190) NOT NULL,
  phone VARCHAR(40) NULL,
  password_hash VARCHAR(255) NOT NULL,
  profile_image LONGTEXT NULL,
  status ENUM('active','inactive','blocked','vip') NOT NULL DEFAULT 'active',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id), UNIQUE KEY uq_users_email (email), KEY idx_users_status_created (status, created_at)
) ENGINE=InnoDB;

-- Customer reset tokens contain hashes only. No existing accounts are changed.
CREATE TABLE IF NOT EXISTS password_reset_tokens (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id BIGINT UNSIGNED NOT NULL,
  token_hash CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  account_fingerprint CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  expires_at DATETIME NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id), UNIQUE KEY uq_reset_token_hash (token_hash),
  KEY idx_reset_user (user_id), KEY idx_reset_expiry (expires_at),
  CONSTRAINT fk_reset_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS password_reset_limits (
  scope_hash CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  attempts INT UNSIGNED NOT NULL DEFAULT 0,
  window_started_at DATETIME NOT NULL,
  PRIMARY KEY (scope_hash), KEY idx_reset_limit_window (window_started_at)
) ENGINE=InnoDB;

-- Apply before deploying the login attempt protection to an existing database.
CREATE TABLE IF NOT EXISTS login_attempt_limits (
  scope_hash CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  attempts INT UNSIGNED NOT NULL DEFAULT 0,
  window_started_at DATETIME NOT NULL,
  PRIMARY KEY (scope_hash), KEY idx_login_limit_window (window_started_at)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS password_reset_versions (
  user_id BIGINT UNSIGNED NOT NULL,
  version BIGINT UNSIGNED NOT NULL DEFAULT 0,
  PRIMARY KEY (user_id),
  CONSTRAINT fk_reset_version_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS admin_users (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  full_name VARCHAR(150) NOT NULL,
  email VARCHAR(190) NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  role ENUM('owner','admin','staff') NOT NULL DEFAULT 'admin',
  status ENUM('active','inactive') NOT NULL DEFAULT 'active',
  last_login_at DATETIME NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id), UNIQUE KEY uq_admin_users_email (email)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS services (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  service_key VARCHAR(100) NOT NULL,
  name VARCHAR(180) NOT NULL,
  category VARCHAR(100) NOT NULL,
  description TEXT NULL,
  price DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  image_path LONGTEXT NULL,
  gallery_images LONGTEXT NULL,
  freebies LONGTEXT NULL,
  icon VARCHAR(80) NULL,
  status ENUM('draft','published','unpublished') NOT NULL DEFAULT 'published',
  is_available TINYINT(1) NOT NULL DEFAULT 1,
  sort_order INT NOT NULL DEFAULT 0,
  extra_data LONGTEXT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id), UNIQUE KEY uq_services_service_key (service_key), KEY idx_services_category_active (category, is_available), KEY idx_services_publication (status, is_available, sort_order)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS packages (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  package_code VARCHAR(60) NOT NULL,
  name VARCHAR(180) NOT NULL,
  description TEXT NULL,
  price DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  image_path LONGTEXT NULL,
  inclusions LONGTEXT NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  is_featured TINYINT(1) NOT NULL DEFAULT 0,
  sort_order INT NOT NULL DEFAULT 0,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id), UNIQUE KEY uq_packages_code (package_code), KEY idx_packages_active_sort (is_active, sort_order)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS bookings (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  booking_code VARCHAR(40) NOT NULL,
  user_id BIGINT UNSIGNED NULL,
  client_name VARCHAR(150) NOT NULL,
  client_email VARCHAR(190) NOT NULL,
  client_phone VARCHAR(40) NULL,
  package_id BIGINT UNSIGNED NULL,
  package_name VARCHAR(180) NULL,
  wedding_date DATE NULL,
  wedding_type VARCHAR(100) NULL,
  event_time TIME NULL,
  venue_name VARCHAR(180) NULL,
  gown_name VARCHAR(180) NULL,
  suit_name VARCHAR(180) NULL,
  theme VARCHAR(120) NULL,
  venue_address VARCHAR(255) NULL,
  guest_count SMALLINT UNSIGNED NOT NULL DEFAULT 1,
  special_requests TEXT NULL,
  subtotal DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  total_amount DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  status ENUM('pending','confirmed','rejected','cancelled','completed') NOT NULL DEFAULT 'pending',
  customer_notes TEXT NULL,
  admin_notes TEXT NULL,
  extra_data LONGTEXT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id), UNIQUE KEY uq_bookings_code (booking_code), KEY idx_bookings_user_created (user_id, created_at), KEY idx_bookings_status_date (status, wedding_date), KEY idx_bookings_email (client_email),
  CONSTRAINT fk_bookings_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT fk_bookings_package FOREIGN KEY (package_id) REFERENCES packages(id) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS wedding_date_blocks (
  wedding_date DATE NOT NULL,
  reason VARCHAR(255) NULL,
  blocked_by INT UNSIGNED NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (wedding_date),
  KEY idx_wedding_date_blocks_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS booking_items (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  booking_id BIGINT UNSIGNED NOT NULL,
  service_id BIGINT UNSIGNED NULL,
  item_name VARCHAR(180) NOT NULL,
  category VARCHAR(100) NULL,
  quantity SMALLINT UNSIGNED NOT NULL DEFAULT 1,
  unit_price DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  line_total DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  PRIMARY KEY (id), KEY idx_booking_items_booking (booking_id), KEY idx_booking_items_service (service_id),
  CONSTRAINT fk_booking_items_booking FOREIGN KEY (booking_id) REFERENCES bookings(id) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT fk_booking_items_service FOREIGN KEY (service_id) REFERENCES services(id) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS payments (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  booking_id BIGINT UNSIGNED NOT NULL,
  amount DECIMAL(12,2) NOT NULL,
  received_amount DECIMAL(12,2) NULL DEFAULT NULL,
  payment_method VARCHAR(80) NULL,
  reference_code VARCHAR(120) NULL,
  receipt_path VARCHAR(255) NULL,
  status ENUM('pending','paid','partially_paid','failed','refunded','cancelled') NOT NULL DEFAULT 'pending',
  paid_at DATETIME NULL,
  notes TEXT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id), KEY idx_payments_booking_status (booking_id, status),
  CONSTRAINT fk_payments_booking FOREIGN KEY (booking_id) REFERENCES bookings(id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS payment_refunds (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  payment_id BIGINT UNSIGNED NOT NULL,
  amount DECIMAL(12,2) NOT NULL,
  reference VARCHAR(120) NULL,
  request_key CHAR(32) NOT NULL,
  created_by_id BIGINT UNSIGNED NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id), UNIQUE KEY uq_payment_refund_request (request_key),
  KEY idx_payment_refunds_payment (payment_id),
  CONSTRAINT fk_payment_refunds_payment FOREIGN KEY (payment_id) REFERENCES payments(id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS message_threads (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  thread_key VARCHAR(100) NOT NULL,
  user_id BIGINT UNSIGNED NULL,
  customer_name VARCHAR(150) NULL,
  customer_email VARCHAR(190) NULL,
  status ENUM('open','closed','archived') NOT NULL DEFAULT 'open',
  last_message_at DATETIME NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id), UNIQUE KEY uq_message_threads_key (thread_key), KEY idx_message_threads_user (user_id, status), KEY idx_message_threads_recent (last_message_at),
  CONSTRAINT fk_message_threads_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS messages (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  thread_id BIGINT UNSIGNED NOT NULL,
  sender_type ENUM('customer','admin') NOT NULL,
  sender_name VARCHAR(150) NULL,
  body TEXT NOT NULL,
  is_read TINYINT(1) NOT NULL DEFAULT 0,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id), KEY idx_messages_thread_created (thread_id, created_at), KEY idx_messages_unread (sender_type, is_read),
  CONSTRAINT fk_messages_thread FOREIGN KEY (thread_id) REFERENCES message_threads(id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS message_reactions (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  message_id BIGINT UNSIGNED NOT NULL,
  actor_type ENUM('customer','admin') NOT NULL,
  actor_key VARCHAR(80) NOT NULL,
  reaction_type ENUM('love') NOT NULL DEFAULT 'love',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_message_reaction_actor (message_id, actor_type, actor_key),
  CONSTRAINT fk_message_reactions_message FOREIGN KEY (message_id) REFERENCES messages(id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS gallery_images (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  title VARCHAR(180) NULL,
  category VARCHAR(100) NULL,
  image_url LONGTEXT NOT NULL,
  alt_text VARCHAR(255) NULL,
  is_published TINYINT(1) NOT NULL DEFAULT 1,
  sort_order INT NOT NULL DEFAULT 0,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id), KEY idx_gallery_published_category (is_published, category, sort_order),
  UNIQUE KEY uq_gallery_image_url (image_url(191))
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS invitations (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  invitation_key VARCHAR(100) NOT NULL,
  user_id BIGINT UNSIGNED NULL,
  public_token VARCHAR(100) NOT NULL,
  bride_name VARCHAR(150) NULL,
  groom_name VARCHAR(150) NULL,
  wedding_date DATE NULL,
  venue_name VARCHAR(180) NULL,
  payload LONGTEXT NOT NULL,
  is_published TINYINT(1) NOT NULL DEFAULT 0,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id), UNIQUE KEY uq_invitations_key (invitation_key), UNIQUE KEY uq_invitations_public_token (public_token), KEY idx_invitations_user_date (user_id, wedding_date),
  CONSTRAINT fk_invitations_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS invitation_rsvps (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  invitation_id BIGINT UNSIGNED NOT NULL,
  guest_name VARCHAR(150) NOT NULL,
  guest_email VARCHAR(190) NOT NULL,
  attendance ENUM('accepted','declined','maybe') NOT NULL,
  guest_count SMALLINT UNSIGNED NOT NULL DEFAULT 1,
  message VARCHAR(1000) NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id), KEY idx_rsvps_invitation_created (invitation_id, created_at), KEY idx_rsvps_guest_email (guest_email),
  UNIQUE KEY uq_rsvps_invitation_guest (invitation_id, guest_email),
  CONSTRAINT fk_rsvps_invitation FOREIGN KEY (invitation_id) REFERENCES invitations(id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS favorites (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id BIGINT UNSIGNED NOT NULL,
  service_key VARCHAR(100) NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id), UNIQUE KEY uq_favorites_user_service (user_id, service_key),
  CONSTRAINT fk_favorites_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS user_settings (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id BIGINT UNSIGNED NOT NULL,
  setting_key VARCHAR(100) NOT NULL,
  setting_value LONGTEXT NULL,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id), UNIQUE KEY uq_user_settings_user_key (user_id, setting_key),
  CONSTRAINT fk_user_settings_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB;

-- Homepage content and testimonials (formerly 2026_11_homepage_content.sql)
CREATE TABLE IF NOT EXISTS homepage_content (
  content_key VARCHAR(100) NOT NULL PRIMARY KEY,
  content_value TEXT NULL,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS testimonials (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  couple_names VARCHAR(180) NOT NULL,
  quote_text VARCHAR(1000) NOT NULL,
  is_published TINYINT(1) NOT NULL DEFAULT 1,
  sort_order INT NOT NULL DEFAULT 0,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  KEY idx_testimonials_public (is_published, sort_order)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Notifications (formerly 2026_11_notifications.sql)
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
  SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'notifications' AND COLUMN_NAME = 'is_archived'
);
SET @ida_ddl = IF(@ida_notifications_has_archive = 0,
  'ALTER TABLE `notifications` ADD COLUMN `is_archived` TINYINT(1) NOT NULL DEFAULT 0 AFTER `is_read`',
  'SELECT 1');
PREPARE ida_stmt FROM @ida_ddl; EXECUTE ida_stmt; DEALLOCATE PREPARE ida_stmt;

CREATE TABLE IF NOT EXISTS backup_audit (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  admin_id BIGINT UNSIGNED NULL,
  action VARCHAR(40) NOT NULL,
  filename VARCHAR(255) NULL,
  status VARCHAR(30) NOT NULL,
  details TEXT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_backup_audit_created (created_at),
  KEY idx_backup_audit_admin (admin_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Compatibility updates for existing installs: extend enums without requiring
-- separate migration files. These are guarded and safe to run repeatedly.
SET @ida_users_status_type = (
  SELECT COLUMN_TYPE FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'users' AND COLUMN_NAME = 'status'
);
SET @ida_ddl = IF(@ida_users_status_type IS NOT NULL AND LOCATE('vip', @ida_users_status_type) = 0,
  "ALTER TABLE `users` MODIFY `status` ENUM('active','inactive','blocked','vip') NOT NULL DEFAULT 'active'",
  'SELECT 1');
PREPARE ida_stmt FROM @ida_ddl; EXECUTE ida_stmt; DEALLOCATE PREPARE ida_stmt;

SET @ida_payments_status_type = (
  SELECT COLUMN_TYPE FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'payments' AND COLUMN_NAME = 'status'
);
SET @ida_ddl = IF(@ida_payments_status_type IS NOT NULL AND (
    LOCATE('partially_paid', @ida_payments_status_type) = 0 OR
    LOCATE('refunded', @ida_payments_status_type) = 0 OR
    LOCATE('cancelled', @ida_payments_status_type) = 0),
  "ALTER TABLE `payments` MODIFY `status` ENUM('pending','paid','partially_paid','failed','refunded','cancelled') NOT NULL DEFAULT 'pending'",
  'SELECT 1');
PREPARE ida_stmt FROM @ida_ddl; EXECUTE ida_stmt; DEALLOCATE PREPARE ida_stmt;

-- Compatibility guards for an existing database created from an older
-- version of this project. On a fresh install, these statements are no-ops.
SET @ida_has_status = (
  SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'services' AND COLUMN_NAME = 'status'
);
SET @ida_ddl = IF(@ida_has_status = 0,
  "ALTER TABLE `services` ADD COLUMN `status` ENUM('draft','published','unpublished') NOT NULL DEFAULT 'published' AFTER `icon`",
  'SELECT 1');
PREPARE ida_stmt FROM @ida_ddl; EXECUTE ida_stmt; DEALLOCATE PREPARE ida_stmt;

SET @ida_has_available = (
  SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'services' AND COLUMN_NAME = 'is_available'
);
SET @ida_ddl = IF(@ida_has_available = 0,
  "ALTER TABLE `services` ADD COLUMN `is_available` TINYINT(1) NOT NULL DEFAULT 1 AFTER `status`",
  'SELECT 1');
PREPARE ida_stmt FROM @ida_ddl; EXECUTE ida_stmt; DEALLOCATE PREPARE ida_stmt;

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

SET @ida_has_inclusions = (
  SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'packages' AND COLUMN_NAME = 'inclusions'
);
SET @ida_ddl = IF(@ida_has_inclusions = 0,
  "ALTER TABLE `packages` ADD COLUMN `inclusions` LONGTEXT NULL AFTER `image_path`",
  'SELECT 1');
PREPARE ida_stmt FROM @ida_ddl; EXECUTE ida_stmt; DEALLOCATE PREPARE ida_stmt;

UPDATE `services`
SET `service_key` = CONCAT('svc-', `id`)
WHERE `service_key` IS NULL OR `service_key` = '';

SET @ida_service_key_nullable = (
  SELECT IS_NULLABLE FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'services' AND COLUMN_NAME = 'service_key'
);
SET @ida_ddl = IF(@ida_service_key_nullable = 'YES',
  'ALTER TABLE `services` MODIFY `service_key` VARCHAR(100) NOT NULL',
  'SELECT 1');
PREPARE ida_stmt FROM @ida_ddl; EXECUTE ida_stmt; DEALLOCATE PREPARE ida_stmt;

SET @ida_has_publication_idx = (
  SELECT COUNT(*) FROM information_schema.STATISTICS
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'services' AND INDEX_NAME = 'idx_services_publication'
);
SET @ida_ddl = IF(@ida_has_publication_idx = 0,
  'CREATE INDEX `idx_services_publication` ON `services` (`status`, `is_available`, `sort_order`)',
  'SELECT 1');
PREPARE ida_stmt FROM @ida_ddl; EXECUTE ida_stmt; DEALLOCATE PREPARE ida_stmt;


-- ============================================================
-- DEMO AND CATALOG SEED DATA (formerly database/seed.sql)
-- ============================================================
-- ============================================================
-- ISLA DE AMOR - SEED DATA
-- Generated from the original pages/Services.html so every
-- service, package, price, description and image is preserved.
-- Idempotent seed statements are included in this one master installer.
-- ============================================================
USE `isla_de_amor`;

-- ---------- ADMIN ACCOUNTS ----------
-- password for every account below: Admin@123
INSERT INTO admin_users (full_name, email, password_hash, role, status) VALUES
('Isla De Amor Owner', 'admin@isladeamor.test', '$2y$10$AM.CFLsP5bqlI8f8pCkcyeD8xgmW2pjjLAxkt5itw1eAsZRcH71cm', 'owner', 'active')
ON DUPLICATE KEY UPDATE full_name = VALUES(full_name);

-- ---------- WEDDING PACKAGES ----------
INSERT INTO packages (package_code, name, description, price, image_path, inclusions, is_active, is_featured, sort_order) VALUES
('ocean_breeze', 'Essential', 'A simple and intimate island wedding with essential services and charming touches for your special day, including attire for your little wedding entourage.', 75000, 'images/beach_bless_wedding.jpg', '["Intimate Beach Wedding Venue", "Basic Wedding Decoration", "Bridal Bouquet", "Basic Catering", "Wedding Coordinator", "Basic Wedding Sound System", "Basic Wedding Photography", "Flower Girl Dresses for 5 Girls", "Formal Attire for 5 Boys", "Basic Accessories for Children"]', 1, 0, 10),
('19e6ba459c7f', 'Platinum', 'Exclusive luxury wedding experience', 250000.00, 'uploads/packages/packages-e1a754e6ded4c9e4.png', '["Garden Estate","Premium Wedding Styling & Decoration","5 Bridal Gown & 5 Groom Suit Assistance","Bridal Bouquet & Boutonniere","Photography & Videography","On-the-Day Coordination","5 Premium Flower Girl Gowns","5 Premium Boys'' Wedding Suits","Children''s Shoes & Accessories","Coordinated Children''s Hairstyles","Flower Girl Hair Accessories","Boys'' Bow Ties & Formal Accessories","Premium Children''s Entourage Styling","Fireworks Display","Classic Black Suit","Classic Filipino Set","Garden Ceremony Gown"]', 1, 0, 17),
('silver_elegance', 'Silver', 'A romantic and graceful celebration featuring coordinated wedding styling, photography, and matching outfits for your flower girls and young gentlemen.', 100000, 'images/garden_estate.jpg', '["Premium Wedding Venue", "Elegant Wedding Decoration", "Bridal Bouquet & Boutonniere", "Buffet Catering", "Wedding Cake", "Photography Coverage", "Professional Wedding Coordinator", "5 Flower Girl Dresses", "5 Boys'' Formal Wedding Outfits", "Children''s Accessories", "Coordinated Children''s Outfit Colors"]', 1, 0, 20),
('golden_romance', 'Gold', 'Enjoy a premium wedding experience with elegant attire for the couple, beautiful event styling, and coordinated outfits for your children''s wedding entourage.', 125000, 'images/royal_ballroom.jpg', '["Luxury Wedding Venue", "Premium Wedding Decoration", "Bridal Gown Assistance", "Groom Suit Assistance", "Premium Buffet Catering", "Photography & Videography", "Full Wedding Coordination", "5 Elegant Flower Girl Dresses", "5 Coordinated Boys'' Suits", "Flower Girl Hair Accessories", "Boys'' Bow Ties & Formal Accessories", "Matching Children''s Entourage Styling"]', 1, 1, 30),
('diamond_forever', 'Diamond', 'Our signature luxury collection offers an unforgettable wedding celebration with premium services, personalized details, and beautifully coordinated attire for your little entourage.', 150000, 'images/beach_bless_wedding.jpg', '["Exclusive Luxury Wedding Venue", "Premium Wedding Styling & Decoration", "Bridal Gown & Groom Suit Assistance", "Premium Food Package", "Premium Photography & Videography", "Full Wedding Coordination", "5 Premium Flower Girl Gowns", "5 Premium Boys'' Wedding Suits", "Children''s Shoes & Accessories", "Coordinated Children''s Hairstyles", "Premium Children''s Entourage Styling", "Exclusive Wedding Freebies", "Romantic Special Extras"]', 1, 0, 40)
ON DUPLICATE KEY UPDATE name=VALUES(name), description=VALUES(description),
  price=VALUES(price), image_path=VALUES(image_path), inclusions=VALUES(inclusions),
  is_featured=VALUES(is_featured), sort_order=VALUES(sort_order);

-- ---------- WEDDING SERVICES ----------
INSERT INTO services (service_key, name, category, description, price, image_path, freebies, status, is_available, sort_order, extra_data) VALUES
('beach', 'Beachside Bliss', 'venues', 'Perfect for sunset ceremonies and barefoot vows.', 45000, 'images/beach_bless_wedding.jpg', NULL, 'published', 1, 10, '{"badge": "Best Seller", "alt": "Beachside Bliss wedding venue"}'),
('garden', 'Garden Estate', 'venues', 'Natural beauty for a romantic outdoor wedding.', 25000, 'images/garden_estate.jpg', NULL, 'published', 1, 20, '{"badge": "", "alt": "Garden Estate wedding venue"}'),
('ballroom', 'Royal Ballroom', 'venues', 'Elegant indoor setup for grand celebrations.', 30000, 'images/royal_ballroom.jpg', NULL, 'published', 1, 30, '{"badge": "", "alt": "Royal Ballroom wedding venue"}'),
('classic_gown', 'Classic Bridal Gown', 'gowns', 'Timeless design for a magical wedding.', 12500, 'images/classic_bridal_gown.jpg', NULL, 'published', 1, 40, '{"badge": "", "alt": "Classic bridal wedding gown"}'),
('garden_gown', 'Garden Ceremony Gown', 'gowns', 'Lightweight and floral for outdoor themes.', 16500, 'images/garden_ceremony_gown.jpg', NULL, 'published', 1, 50, '{"badge": "", "alt": "Garden Ceremony bridal gown"}'),
('modern_lace', 'Modern Lace Gown', 'gowns', 'Detailed lace design with an elegant finish.', 15000, 'images/modern_lace_gown.jpg', NULL, 'published', 1, 60, '{"badge": "", "alt": "Modern lace bridal gown"}'),
('classic_suit', 'Classic Black Suit', 'suits', 'Perfect for traditional weddings.', 10000, 'images/classic_black_suit.jpg', NULL, 'published', 1, 70, '{"badge": "", "alt": "Classic black groom suit"}'),
('gray_suit', 'Modern Gray Suit', 'suits', 'Stylish and contemporary for any theme.', 10000, 'images/modern_gray_suit.jpg', NULL, 'published', 1, 80, '{"badge": "", "alt": "Modern gray groom suit"}'),
('blue_suit', 'Royal Blue Suit', 'suits', 'Stand out with a bold and elegant color.', 12000, 'images/royal_blue_suit.jpg', NULL, 'published', 1, 90, '{"badge": "", "alt": "Royal blue groom suit"}'),
('premium_buffet', 'Premium Buffet', 'food', 'Full-course meal for large gatherings.', 2998, 'images/premium_buffet.jpg', NULL, 'published', 1, 100, '{"badge": "", "alt": "Premium wedding buffet"}'),
('filipino_set', 'Classic Filipino Set', 'food', 'Traditional Filipino dishes with modern presentation.', 2998, 'images/classic_filipino_set.jpg', NULL, 'published', 1, 110, '{"badge": "", "alt": "Classic Filipino wedding food set"}'),
('international', 'International Cuisine', 'food', 'Global flavors for your wedding guests.', 2998, 'images/international_cuisine.jpg', NULL, 'published', 1, 120, '{"badge": "", "alt": "International wedding cuisine"}'),
('nuptials_food', 'Nuptials', 'food', 'Classic nuptials dining experience', 2348, NULL, NULL, 'published', 1, 130, NULL),
('photo_video', 'Photography & Videography', 'services', 'Complete photo and video coverage for your wedding', 12000, NULL, NULL, 'published', 1, 140, NULL),
('catering_svc', 'Catering Service', 'services', 'Professional catering and waitstaff', 15000, NULL, NULL, 'published', 1, 150, NULL),
('coordination', 'On-the-Day Coordination', 'services', 'Dedicated on-the-day coordinators', 8000, NULL, NULL, 'published', 1, 160, NULL),
('decor_styling', 'Decoration & Styling', 'services', 'Custom theme decoration and event styling', 10000, NULL, NULL, 'published', 1, 170, NULL),
('floral_design', 'Wedding Floral Design', 'services', 'Fresh floral arrangements and bouquets', 7500, NULL, NULL, 'published', 1, 180, NULL),
('entertainment', 'Wedding Entertainment', 'services', 'Live music and wedding entertainment', 6000, NULL, NULL, 'published', 1, 190, NULL),
('honeymoon_resort', '3 Days Beach Resort Stay', 'honeymoon_experience', '3 days and 2 nights honeymoon beach resort stay', 25000, NULL, NULL, 'published', 1, 200, NULL),
('fireworks', 'Fireworks Display', 'romantic_extras', 'Spectacular romantic fireworks show', 5000, NULL, NULL, 'published', 1, 210, NULL),
('sky_lanterns', 'Sky Lantern Release', 'romantic_extras', 'Magical sky lantern release ceremony', 3500, NULL, NULL, 'published', 1, 220, NULL),
('violin_perf', 'Live Violin Performance', 'romantic_extras', 'Romantic live violin performance', 4500, NULL, NULL, 'published', 1, 230, NULL)
ON DUPLICATE KEY UPDATE name=VALUES(name), category=VALUES(category),
  description=VALUES(description), price=VALUES(price), image_path=VALUES(image_path),
  sort_order=VALUES(sort_order), extra_data=VALUES(extra_data);

-- ---------- CUSTOMER ACCOUNTS ----------
-- password for every account below: Customer@123
INSERT INTO users (full_name, email, phone, password_hash, status) VALUES
('Maria Santos', 'maria@example.com', '09171234567', '$2y$10$6EZYIrIgO/hZG/dDwEjLTOV2tuvOi/Vj3wRk0MnHZrHUAjZ2diarW', 'active'),
('Jose Dela Cruz', 'jose@example.com', '09181234567', '$2y$10$6EZYIrIgO/hZG/dDwEjLTOV2tuvOi/Vj3wRk0MnHZrHUAjZ2diarW', 'active')
ON DUPLICATE KEY UPDATE full_name = VALUES(full_name), phone = VALUES(phone), status = VALUES(status);

-- ---------- GALLERY ----------
INSERT INTO gallery_images (title, category, image_url, alt_text, is_published, sort_order) VALUES
('Beachside Bliss', 'venues', 'images/beachside_bliss1.jpg', 'Beachside wedding ceremony', 1, 10),
('Garden Estate', 'venues', 'images/garden_estate1.jpg', 'Garden wedding venue', 1, 20),
('Royal Ballroom', 'venues', 'images/royal_ballroom1.jpg', 'Elegant ballroom reception', 1, 30),
('Classic Bridal Gown', 'gowns', 'images/classic_bridal_gown1.jpg', 'Classic bridal gown', 1, 40),
('Premium Buffet', 'food', 'images/premium_buffet1.jpg', 'Premium wedding buffet', 1, 50),
('Bride and Groom', 'moments', 'images/bride_and_groom_outdoors.jpg', 'Bride and groom outdoors', 1, 60)
ON DUPLICATE KEY UPDATE title = VALUES(title), category = VALUES(category),
  alt_text = VALUES(alt_text), is_published = VALUES(is_published), sort_order = VALUES(sort_order);


-- ============================================================
-- HOMEPAGE CONTENT AND TESTIMONIAL SEEDS
-- ============================================================
INSERT INTO homepage_content (content_key, content_value) VALUES
('hero_eyebrow','A Glimpse of Forever'),
('hero_title','Your Diamond Wedding Journey'),
('services_eyebrow','Curated Packages'),
('services_title','Our Wedding Services'),
('expo_title','Upcoming Wedding Expo'),
('expo_description','Meet our wedding team and discover ideas for your celebration.'),
('expo_date',''),
('stat_weddings','500'),
('stat_venues','100'),
('stat_satisfaction','98'),
('stat_packages','4'),
('booking_theme_title','Choose Your Wedding Theme'),
('booking_theme_options','Garden Romance\nTropical Beach\nRoyal Luxury\nModern Elegant'),
('freebies_title','Exclusive Wedding Freebies'),
('freebies_description','Beautiful complimentary surprises for your special celebration.'),
('freebies_items','Free Wedding Cake\nBridal Car Service\nFloral Entrance Styling\nFirst Dance Music\nWedding Photo Prints\nRomantic Welcome Setup'),
('inspiration_eyebrow','CURATED ISLAND INSPIRATION'),
('inspiration_description','Discover beautiful wedding inspirations, unforgettable moments, and timeless celebrations at Isla De Amor.'),
('inspiration_title','A Love Story'),
('inspiration_title_accent','in Every Detail'),
('experience_eyebrow','MORE THAN A WEDDING'),
('experience_label','01 / THE EXPERIENCE'),
('experience_title','Every love story deserves a'),
('experience_title_accent','beautiful setting.'),
('experience_description','At Isla De Amor, we believe a wedding is more than a single day. It is a collection of meaningful moments, thoughtful details, and memories that stay with you forever.'),
('isla_eyebrow','THE ISLA EXPERIENCE'),
('isla_title','Thoughtfully Curated.'),
('isla_title_accent','Beautifully Celebrated.'),
('isla_description','Everything you need to create a celebration that feels uniquely yours.'),
('promise_eyebrow','OUR PROMISE TO YOU'),
('promise_title','Your vision.'),
('promise_title_accent','Our passion.'),
('promise_title_final','One unforgettable day.'),
('promise_description','From the first inspiration to the final celebration, every detail deserves care. Our goal is to make your wedding journey beautiful, seamless, and memorable.'),
('freebies_eyebrow','A LITTLE SOMETHING EXTRA'),
('featured_eyebrow','CURATED WITH LOVE'),
('featured_title','Beautiful Moments Begin Here'),
('featured_description','Our featured services, handpicked by the Isla De Amor team.')
ON DUPLICATE KEY UPDATE content_value=VALUES(content_value);

INSERT INTO testimonials (couple_names, quote_text, is_published, sort_order)
SELECT 'Mark & Jane', 'The perfect wedding experience!', 1, 10
WHERE NOT EXISTS (SELECT 1 FROM testimonials WHERE couple_names='Mark & Jane');
INSERT INTO testimonials (couple_names, quote_text, is_published, sort_order)
SELECT 'Kevin & Anne', 'Everything was beautiful.', 1, 20
WHERE NOT EXISTS (SELECT 1 FROM testimonials WHERE couple_names='Kevin & Anne');

-- ============================================================
-- MIRROR PACKAGES INTO THE ADMIN-MANAGED SERVICES CATALOG
-- (formerly 2026_11_admin_package_catalog.sql)
-- ============================================================
INSERT INTO services
  (service_key, name, category, description, price, image_path,
   gallery_images, freebies, status, is_available, sort_order)
SELECT
  CONCAT('pkg-', p.package_code), p.name, 'packages', p.description, p.price,
  p.image_path, JSON_ARRAY(p.image_path), p.inclusions,
  IF(p.is_active = 1, 'published', 'unpublished'), p.is_active, p.sort_order
FROM packages p
ON DUPLICATE KEY UPDATE
  name=VALUES(name),
  category=VALUES(category),
  description=VALUES(description),
  price=VALUES(price),
  image_path=VALUES(image_path),
  gallery_images=VALUES(gallery_images),
  freebies=VALUES(freebies),
  status=VALUES(status),
  is_available=VALUES(is_available),
  sort_order=VALUES(sort_order);


-- Added 2026-11: database-backed admin notifications and booking event audit.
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

-- Email jobs support booking confirmations, payment verification and reminders.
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

-- Optional consent-based counters (no customer records or identifiers).
CREATE TABLE IF NOT EXISTS analytics_daily (
    event_day DATE NOT NULL,
    event_name VARCHAR(32) NOT NULL,
    total BIGINT UNSIGNED NOT NULL DEFAULT 0,
    PRIMARY KEY (event_day, event_name)
) ENGINE=InnoDB;
