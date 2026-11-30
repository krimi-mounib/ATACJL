-- ATACJL V18.9.0
-- Additive migration: email delivery log. Stores recipient, subject and outcome only (never message bodies).
-- Safe to run on the existing database. The admin System health page can also create this table.

CREATE TABLE IF NOT EXISTS mail_log (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  recipient VARCHAR(190) NOT NULL,
  subject VARCHAR(200) NOT NULL DEFAULT '',
  transport VARCHAR(10) NOT NULL DEFAULT 'smtp',
  status ENUM('sent','failed') NOT NULL DEFAULT 'sent',
  detail VARCHAR(400) NOT NULL DEFAULT '',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_mail_log_created (created_at),
  KEY idx_mail_log_status (status, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
