DELETE FROM `message_templates` WHERE `language` = 'ta';
ALTER TABLE `message_templates`
  DROP INDEX `uniq_key_lang_channel`,
  ADD UNIQUE KEY `uniq_key_channel` (`template_key`, `channel`),
  DROP COLUMN IF EXISTS `language`;
ALTER TABLE `notification_preferences` DROP COLUMN IF EXISTS `language`;
