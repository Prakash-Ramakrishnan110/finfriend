-- Migration: Super Admin TOTP 2FA columns on admin table
ALTER TABLE admin ADD COLUMN totp_secret VARCHAR(64) NULL;
ALTER TABLE admin ADD COLUMN totp_enabled TINYINT(1) NOT NULL DEFAULT 0;
