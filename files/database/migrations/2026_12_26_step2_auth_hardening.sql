-- Migration: Step 2 Auth Hardening (session_version for session/token revocation on password change/reset)
-- Branch: district-franchise-setup
--
-- BACKUP BEFORE RUNNING:
--   mysqldump -h <HOST> -P <PORT> -u <USER> -p <DB_NAME> admin partner agent customer > backup_step2_auth_20261226.sql

ALTER TABLE admin ADD COLUMN session_version INT NOT NULL DEFAULT 1;
ALTER TABLE partner ADD COLUMN session_version INT NOT NULL DEFAULT 1;
ALTER TABLE agent ADD COLUMN session_version INT NOT NULL DEFAULT 1;
ALTER TABLE customer ADD COLUMN session_version INT NOT NULL DEFAULT 1;
