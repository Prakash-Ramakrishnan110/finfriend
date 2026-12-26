-- Rollback: Remove session_version columns
-- Branch: district-franchise-setup

ALTER TABLE customer DROP COLUMN session_version;
ALTER TABLE agent DROP COLUMN session_version;
ALTER TABLE partner DROP COLUMN session_version;
ALTER TABLE admin DROP COLUMN session_version;
