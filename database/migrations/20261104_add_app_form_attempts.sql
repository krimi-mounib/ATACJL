-- Adds per-form spam throttling for contact, registration and volunteer submissions.
-- Safe to import repeatedly; does not modify existing application records.
SET NAMES utf8mb4;
CREATE TABLE IF NOT EXISTS app_form_attempts (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  form_key VARCHAR(32) NOT NULL,
  client_hash CHAR(64) NOT NULL,
  attempted_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_app_form_rate_window (form_key, client_hash, attempted_at),
  KEY idx_app_form_attempted (attempted_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
