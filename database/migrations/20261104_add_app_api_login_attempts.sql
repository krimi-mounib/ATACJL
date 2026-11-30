-- Add the shared login-attempt table on an existing ATACJL installation.
-- Safe to import repeatedly; no existing user/content records are changed.
SET NAMES utf8mb4;
CREATE TABLE IF NOT EXISTS app_api_login_attempts (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
 identity_hash CHAR(64) NOT NULL,
 client_hash CHAR(64) NOT NULL,
 attempted_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 PRIMARY KEY (id),
 KEY idx_app_api_login_window (identity_hash,client_hash,attempted_at),
 KEY idx_app_api_attempted (attempted_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
