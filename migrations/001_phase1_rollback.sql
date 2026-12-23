-- Rollback for 001_phase1_decimal_and_security.sql

DROP TABLE IF EXISTS `audit_logs`;

ALTER TABLE `customer` DROP COLUMN IF EXISTS `deleted_at`;
ALTER TABLE `loan_request` DROP COLUMN IF EXISTS `deleted_at`;
ALTER TABLE `loan_disbursed` DROP COLUMN IF EXISTS `deleted_at`;

ALTER TABLE `loan` MODIFY COLUMN `amount` DOUBLE(20,2) NOT NULL;
ALTER TABLE `loan_disbursed` MODIFY COLUMN `disbursed_amount` DOUBLE(20,2) NOT NULL;
ALTER TABLE `loan_schedule`
  MODIFY COLUMN `loan_due_amount` DOUBLE(20,2) NOT NULL,
  MODIFY COLUMN `loan_fine_amount` DOUBLE(20,2) NOT NULL,
  MODIFY COLUMN `total_amount` DOUBLE(20,2) NOT NULL,
  MODIFY COLUMN `fine_request_amount` DOUBLE(20,2) NOT NULL,
  MODIFY COLUMN `fine_approved_amount` DOUBLE(20,2) NOT NULL;
ALTER TABLE `loan_collection`
  MODIFY COLUMN `fine_amount` DOUBLE(20,2) NOT NULL,
  MODIFY COLUMN `total_amount` DOUBLE(20,2) NOT NULL;
ALTER TABLE `partner_investment` MODIFY COLUMN `amount` DOUBLE(20,2) NOT NULL;
