-- Migration: Add sender_type, sender_id, and branch_id to support_tickets
-- Branch: phase-1-roles-access
--
-- BACKUP BEFORE RUNNING (example):
--   mysqldump -h <HOST> -P <PORT> -u <USER> -p <DB_NAME> support_tickets > backup_support_tickets_20261225.sql

ALTER TABLE support_tickets
  ADD COLUMN sender_type VARCHAR(20) NOT NULL DEFAULT 'customer' AFTER ticket_id,
  ADD COLUMN sender_id BIGINT NOT NULL DEFAULT 0 AFTER sender_type,
  ADD COLUMN branch_id INT NOT NULL DEFAULT 0 AFTER sender_id;

CREATE INDEX idx_support_tickets_sender ON support_tickets (sender_type, sender_id);
CREATE INDEX idx_support_tickets_branch ON support_tickets (branch_id);
