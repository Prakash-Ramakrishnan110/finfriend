ALTER TABLE `message_templates`
  MODIFY COLUMN `channel` ENUM('sms','whatsapp','both') NOT NULL DEFAULT 'both';

UPDATE `message_templates`
SET `channel` = 'both'
WHERE `template_key` <> 'otp';
