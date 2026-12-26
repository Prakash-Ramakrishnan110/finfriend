-- Migration: District & Franchise Setup (Super Admin > District > Branch > Agent > Customer)
-- Branch: district-franchise-setup
--
-- BACKUP BEFORE RUNNING:
--   mysqldump -h <HOST> -P <PORT> -u <USER> -p <DB_NAME> branch admin partner > backup_district_setup_20261226.sql

CREATE TABLE IF NOT EXISTS districts (
  district_id INT NOT NULL AUTO_INCREMENT,
  name VARCHAR(150) NOT NULL,
  code VARCHAR(30) NOT NULL DEFAULT '',
  active_sts ENUM('Y','N') NOT NULL DEFAULT 'Y',
  created_by VARCHAR(50) NOT NULL DEFAULT 'Super Admin',
  created_by_id BIGINT NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (district_id),
  UNIQUE KEY uq_districts_name (name)
);

INSERT INTO districts (district_id, name, code, active_sts)
SELECT 1, 'Primary District', 'DIST-01', 'Y'
WHERE NOT EXISTS (SELECT 1 FROM districts WHERE district_id = 1);

ALTER TABLE branch
  ADD COLUMN district_id INT NOT NULL DEFAULT 0 AFTER branch_id,
  ADD COLUMN partner_id BIGINT NOT NULL DEFAULT 0 AFTER district_id,
  ADD COLUMN outlet_code VARCHAR(30) NOT NULL DEFAULT '' AFTER partner_id,
  ADD INDEX idx_branch_district (district_id),
  ADD INDEX idx_branch_partner (partner_id);

UPDATE branch SET district_id = 1 WHERE district_id = 0;
UPDATE branch SET partner_id = created_by_id WHERE created_by = 'partner' AND partner_id = 0;

ALTER TABLE admin
  ADD COLUMN district_id INT NOT NULL DEFAULT 0 AFTER branch_id,
  ADD INDEX idx_admin_district (district_id);

UPDATE admin a
INNER JOIN branch b ON b.branch_id = a.branch_id
SET a.district_id = b.district_id
WHERE a.users_type <> 'Super Admin' AND a.district_id = 0;
