CREATE TABLE IF NOT EXISTS `kyc_drafts` (
  `draft_id` BIGINT(20) NOT NULL AUTO_INCREMENT,
  `owner_role` VARCHAR(20) NOT NULL,
  `owner_id` BIGINT(20) NOT NULL,
  `step` TINYINT(2) NOT NULL DEFAULT 1,
  `form_json` LONGTEXT NOT NULL,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`draft_id`),
  UNIQUE KEY `uniq_owner_draft` (`owner_role`, `owner_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
