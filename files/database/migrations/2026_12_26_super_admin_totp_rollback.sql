-- Rollback: Super Admin TOTP 2FA columns
ALTER TABLE admin DROP COLUMN totp_secret;
ALTER TABLE admin DROP COLUMN totp_enabled;
