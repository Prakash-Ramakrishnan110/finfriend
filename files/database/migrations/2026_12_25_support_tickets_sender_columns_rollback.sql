-- Rollback: Remove sender_type, sender_id, and branch_id from support_tickets
-- Branch: phase-1-roles-access

DROP INDEX idx_support_tickets_sender ON support_tickets;
DROP INDEX idx_support_tickets_branch ON support_tickets;

ALTER TABLE support_tickets
  DROP COLUMN branch_id,
  DROP COLUMN sender_id,
  DROP COLUMN sender_type;
