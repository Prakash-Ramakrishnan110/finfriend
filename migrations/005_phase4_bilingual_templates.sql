-- Phase 4 Migration: Bilingual (English + Tamil) Templates

ALTER TABLE `message_templates`
  ADD COLUMN IF NOT EXISTS `language` ENUM('en','ta') NOT NULL DEFAULT 'en' AFTER `template_key`;

ALTER TABLE `message_templates`
  DROP INDEX `uniq_key_channel`,
  ADD UNIQUE KEY `uniq_key_lang_channel` (`template_key`, `language`, `channel`);

ALTER TABLE `notification_preferences`
  ADD COLUMN IF NOT EXISTS `language` ENUM('en','ta') NOT NULL DEFAULT 'en' AFTER `customer_id`;

INSERT IGNORE INTO `message_templates` (`template_key`, `language`, `channel`, `dlt_template_id`, `wa_template_name`, `body_template`, `is_essential`) VALUES
  ('otp', 'ta', 'sms', '', 'finfriend_otp_ta', 'உங்கள் FinFriend சரிபார்ப்பு குறியீடு {{otp}}. இது 10 நிமிடங்கள் செல்லுபடியாகும்.', 1),
  ('kyc_received', 'ta', 'both', '', 'finfriend_kyc_received_ta', 'வணக்கம் {{name}}, உங்கள் KYC ஆவணங்கள் பெறப்பட்டன. அவை சரிபார்ப்பில் உள்ளன.', 1),
  ('kyc_approved', 'ta', 'both', '', 'finfriend_kyc_approved_ta', 'வணக்கம் {{name}}, உங்கள் KYC அங்கீகரிக்கப்பட்டது! இப்போது நீங்கள் FinFriend-இல் கடனுக்கு விண்ணப்பிக்கலாம்.', 1),
  ('kyc_rejected', 'ta', 'both', '', 'finfriend_kyc_rejected_ta', 'வணக்கம் {{name}}, உங்கள் KYC நிராகரிக்கப்பட்டது: {{reason}}. தயவுசெய்து ஆவணத்தை மீண்டும் பதிவேற்றவும்.', 1),
  ('loan_approved', 'ta', 'both', '', 'finfriend_loan_approved_ta', 'வணக்கம் {{name}}, உங்கள் கடன் #{{loan_id}} (ரூ.{{amount}}) அங்கீகரிக்கப்பட்டது.', 1),
  ('loan_disbursed', 'ta', 'both', '', 'finfriend_loan_disbursed_ta', 'வணக்கம் {{name}}, கடன் #{{loan_id}}-க்கான ரூ.{{amount}} வழங்கப்பட்டது.', 1),
  ('reminder_3_days', 'ta', 'both', '', 'finfriend_due_3d_ta', 'வணக்கம் {{name}}, நினைவூட்டல்: ரூ.{{amount}} தவணை {{due_date}} அன்று 3 நாட்களில் செலுத்த வேண்டும்.', 0),
  ('reminder_1_day', 'ta', 'both', '', 'finfriend_due_1d_ta', 'வணக்கம் {{name}}, நினைவூட்டல்: ரூ.{{amount}} தவணை நாளை ({{due_date}}) செலுத்த வேண்டும்.', 0),
  ('reminder_due_today', 'ta', 'both', '', 'finfriend_due_today_ta', 'வணக்கம் {{name}}, உங்கள் FinFriend தவணை ரூ.{{amount}} இன்று ({{due_date}}) செலுத்த வேண்டும்.', 0),
  ('overdue_notice', 'ta', 'both', '', 'finfriend_overdue_ta', 'வணக்கம் {{name}}, உங்கள் ரூ.{{amount}} தவணை {{days}} நாள்(கள்) தாமதமாகியுள்ளது. கூடுதல் கட்டணத்தை தவிர்க்க உடனே செலுத்தவும்.', 0),
  ('payment_receipt', 'ta', 'both', '', 'finfriend_receipt_ta', 'வணக்கம் {{name}}, நன்றி! {{date}} அன்று ரூ.{{amount}} கட்டணம் பெறப்பட்டது.', 1),
  ('loan_closed', 'ta', 'both', '', 'finfriend_loan_closed_ta', 'வணக்கம் {{name}}, வாழ்த்துகள்! உங்கள் கடன் #{{loan_id}} முழுமையாக செலுத்தப்பட்டு மூடப்பட்டது.', 1);
