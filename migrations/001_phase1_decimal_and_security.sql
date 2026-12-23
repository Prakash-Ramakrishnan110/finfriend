-- Phase 1 Migration: DECIMAL money columns, password_hash column sizing, soft-delete, audit_logs, and indexes
-- Always run backups/pre_phase1_backup.sql before applying.

ALTER TABLE `loan` MODIFY COLUMN `amount` DECIMAL(12,2) NOT NULL;
ALTER TABLE `loan_disbursed` MODIFY COLUMN `disbursed_amount` DECIMAL(12,2) NOT NULL;
ALTER TABLE `loan_schedule`
  MODIFY COLUMN `loan_due_amount` DECIMAL(12,2) NOT NULL,
  MODIFY COLUMN `loan_fine_amount` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  MODIFY COLUMN `total_amount` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  MODIFY COLUMN `fine_request_amount` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  MODIFY COLUMN `fine_approved_amount` DECIMAL(12,2) NOT NULL DEFAULT 0.00;
ALTER TABLE `loan_collection`
  MODIFY COLUMN `fine_amount` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  MODIFY COLUMN `total_amount` DECIMAL(12,2) NOT NULL DEFAULT 0.00;
ALTER TABLE `partner_investment` MODIFY COLUMN `amount` DECIMAL(12,2) NOT NULL;

ALTER TABLE `admin` MODIFY COLUMN `users_login_password` VARCHAR(255) NOT NULL;
ALTER TABLE `partner` MODIFY COLUMN `login_password` VARCHAR(255) NOT NULL;
ALTER TABLE `agent` MODIFY COLUMN `password` VARCHAR(255) NOT NULL;
ALTER TABLE `customer` MODIFY COLUMN `password` VARCHAR(255) NOT NULL;

ALTER TABLE `customer` ADD COLUMN IF NOT EXISTS `deleted_at` DATETIME NULL DEFAULT NULL;
ALTER TABLE `loan_request` ADD COLUMN IF NOT EXISTS `deleted_at` DATETIME NULL DEFAULT NULL;
ALTER TABLE `loan_disbursed` ADD COLUMN IF NOT EXISTS `deleted_at` DATETIME NULL DEFAULT NULL;

CREATE TABLE IF NOT EXISTS `audit_logs` (
  `audit_id` BIGINT(20) NOT NULL AUTO_INCREMENT,
  `actor_type` VARCHAR(32) NOT NULL,
  `actor_id` BIGINT(20) NOT NULL,
  `action` VARCHAR(64) NOT NULL,
  `entity_type` VARCHAR(64) NOT NULL,
  `entity_id` BIGINT(20) NULL,
  `details_json` TEXT NULL,
  `ip_address` VARCHAR(45) NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`audit_id`),
  KEY `idx_audit_entity` (`entity_type`, `entity_id`),
  KEY `idx_audit_actor` (`actor_type`, `actor_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
