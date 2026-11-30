-- ATACJL v18.1.9 additive security migration.
-- Safe to import repeatedly. Creates only the two attempt-tracking tables;
-- it does not DROP, TRUNCATE, UPDATE or DELETE application records.
SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS app_api_login_attempts (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  identity_hash CHAR(64) NOT NULL,
  client_hash CHAR(64) NOT NULL,
  attempted_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_app_api_login_window (identity_hash, client_hash, attempted_at),
  KEY idx_app_api_attempted (attempted_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS app_form_attempts (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  form_key VARCHAR(32) NOT NULL,
  client_hash CHAR(64) NOT NULL,
  attempted_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_app_form_rate_window (form_key, client_hash, attempted_at),
  KEY idx_app_form_attempted (attempted_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
