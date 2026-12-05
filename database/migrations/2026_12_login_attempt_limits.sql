-- Apply before deploying the login attempt protection to an existing database.
CREATE TABLE IF NOT EXISTS login_attempt_limits (
  scope_hash CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  attempts INT UNSIGNED NOT NULL DEFAULT 0,
  window_started_at DATETIME NOT NULL,
  PRIMARY KEY (scope_hash), KEY idx_login_limit_window (window_started_at)
) ENGINE=InnoDB;
