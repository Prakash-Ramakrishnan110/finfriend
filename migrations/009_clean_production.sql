-- FinFriend Production Clean Reset Script
-- Clears all sample/historical customers, loans, collections, deposits, partners, agents, and logs.
-- Keeps system configuration: app_settings, message_templates, privilege tables, 1 Main Branch, and 1 Super Admin.

SET FOREIGN_KEY_CHECKS = 0;

TRUNCATE TABLE account_deletion_requests;
TRUNCATE TABLE api_tokens;
TRUNCATE TABLE audit_logs;
TRUNCATE TABLE customer;
TRUNCATE TABLE kyc_drafts;
TRUNCATE TABLE loan;
TRUNCATE TABLE loan_collection;
TRUNCATE TABLE loan_disbursed;
TRUNCATE TABLE loan_request;
TRUNCATE TABLE loan_schedule;
TRUNCATE TABLE message_logs;
TRUNCATE TABLE message_queue;
TRUNCATE TABLE notification_preferences;
TRUNCATE TABLE partner;
TRUNCATE TABLE partner_investment;
TRUNCATE TABLE support_tickets;
TRUNCATE TABLE agent;

DELETE FROM admin WHERE admin_id <> 1;
UPDATE admin SET users_contact_name='FinFriend Admin', users_contact_mobileno='9999999999', users_email_id='', users_address='', users_login_username='admin', users_original_password='', users_active_sts='Y', users_type='Super Admin' WHERE admin_id=1;
DELETE FROM branch WHERE branch_id <> 1;

SET FOREIGN_KEY_CHECKS = 1;
