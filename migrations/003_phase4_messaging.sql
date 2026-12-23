-- Phase 4 Migration: Official WhatsApp Business & DLT SMS Messaging

CREATE TABLE IF NOT EXISTS `app_settings` (
  `setting_key` VARCHAR(64) NOT NULL,
  `setting_val` VARCHAR(255) NOT NULL,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`setting_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `app_settings` (`setting_key`, `setting_val`) VALUES
  ('reminders_enabled', '1'),
  ('quiet_hours_start', '09:00'),
  ('quiet_hours_end', '20:00');

CREATE TABLE IF NOT EXISTS `message_templates` (
  `template_id` INT(11) NOT NULL AUTO_INCREMENT,
  `template_key` VARCHAR(64) NOT NULL,
  `channel` ENUM('sms','whatsapp') NOT NULL DEFAULT 'sms',
  `dlt_template_id` VARCHAR(64) NOT NULL DEFAULT '',
  `wa_template_name` VARCHAR(100) NOT NULL DEFAULT '',
  `body_template` TEXT NOT NULL,
  `is_essential` TINYINT(1) NOT NULL DEFAULT 0,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`template_id`),
  UNIQUE KEY `uniq_key_channel` (`template_key`, `channel`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `message_templates` (`template_key`, `channel`, `dlt_template_id`, `wa_template_name`, `body_template`, `is_essential`) VALUES
  ('otp', 'sms', '', 'finfriend_otp', 'Your FinFriend verification code is {{otp}}. Valid for 10 minutes.', 1),
  ('kyc_received', 'whatsapp', '', 'finfriend_kyc_received', 'Hi {{name}}, we have received your KYC documents and they are under review.', 1),
  ('kyc_approved', 'whatsapp', '', 'finfriend_kyc_approved', 'Hi {{name}}, your KYC is approved! You can now apply for a loan in FinFriend.', 1),
  ('kyc_rejected', 'whatsapp', '', 'finfriend_kyc_rejected', 'Hi {{name}}, your KYC was rejected: {{reason}}. Please re-upload your document.', 1),
  ('loan_approved', 'whatsapp', '', 'finfriend_loan_approved', 'Hi {{name}}, your loan #{{loan_id}} of Rs.{{amount}} has been approved.', 1),
  ('loan_disbursed', 'sms', '', 'finfriend_loan_disbursed', 'Hi {{name}}, Rs.{{amount}} for loan #{{loan_id}} has been disbursed.', 1),
  ('reminder_3_days', 'whatsapp', '', 'finfriend_due_3d', 'Hi {{name}}, reminder: Rs.{{amount}} installment is due in 3 days on {{due_date}}.', 0),
  ('reminder_1_day', 'whatsapp', '', 'finfriend_due_1d', 'Hi {{name}}, reminder: Rs.{{amount}} installment is due tomorrow ({{due_date}}).', 0),
  ('reminder_due_today', 'sms', '', 'finfriend_due_today', 'Hi {{name}}, your FinFriend installment of Rs.{{amount}} is due today ({{due_date}}).', 0),
  ('overdue_notice', 'sms', '', 'finfriend_overdue', 'Hi {{name}}, your installment of Rs.{{amount}} is overdue by {{days}} day(s). Please pay to avoid extra charges.', 0),
  ('payment_receipt', 'whatsapp', '', 'finfriend_receipt', 'Hi {{name}}, thank you! Payment of Rs.{{amount}} received on {{date}}.', 1),
  ('loan_closed', 'whatsapp', '', 'finfriend_loan_closed', 'Hi {{name}}, congratulations! Your loan #{{loan_id}} is fully paid and closed.', 1);

CREATE TABLE IF NOT EXISTS `notification_preferences` (
  `customer_id` BIGINT(20) NOT NULL,
  `sms_opt_in` TINYINT(1) NOT NULL DEFAULT 1,
  `whatsapp_opt_in` TINYINT(1) NOT NULL DEFAULT 1,
  `non_essential_opt_out` TINYINT(1) NOT NULL DEFAULT 0,
  `consented_at` DATETIME NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`customer_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `message_queue` (
  `queue_id` BIGINT(20) NOT NULL AUTO_INCREMENT,
  `customer_id` BIGINT(20) NULL,
  `channel` ENUM('sms','whatsapp') NOT NULL,
  `phone` VARCHAR(20) NOT NULL,
  `template_key` VARCHAR(64) NOT NULL,
  `payload_json` TEXT NULL,
  `rendered_body` TEXT NOT NULL,
  `dedupe_key` VARCHAR(128) NOT NULL,
  `status` ENUM('pending','sent','failed','skipped') NOT NULL DEFAULT 'pending',
  `attempts` TINYINT(3) NOT NULL DEFAULT 0,
  `max_attempts` TINYINT(3) NOT NULL DEFAULT 3,
  `scheduled_for` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `last_error` TEXT NULL,
  `sent_at` DATETIME NULL DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`queue_id`),
  UNIQUE KEY `uniq_dedupe` (`dedupe_key`),
  KEY `idx_queue_status` (`status`, `scheduled_for`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `message_logs` (
  `log_id` BIGINT(20) NOT NULL AUTO_INCREMENT,
  `queue_id` BIGINT(20) NULL,
  `customer_id` BIGINT(20) NULL,
  `channel` ENUM('sms','whatsapp') NOT NULL,
  `phone` VARCHAR(20) NOT NULL,
  `template_key` VARCHAR(64) NOT NULL,
  `provider_msg_id` VARCHAR(128) NULL,
  `status` VARCHAR(32) NOT NULL,
  `response_json` TEXT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`log_id`),
  KEY `idx_logs_created` (`created_at`),
  KEY `idx_logs_customer` (`customer_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
