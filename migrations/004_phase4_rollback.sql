UPDATE `message_templates` SET `channel` = 'sms' WHERE `channel` = 'both';
ALTER TABLE `message_templates`
  MODIFY COLUMN `channel` ENUM('sms','whatsapp') NOT NULL DEFAULT 'sms';
