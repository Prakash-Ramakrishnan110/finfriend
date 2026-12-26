-- Rollback: Remove District & Franchise columns and districts table
-- Branch: district-franchise-setup

ALTER TABLE admin
  DROP INDEX idx_admin_district,
  DROP COLUMN district_id;

ALTER TABLE branch
  DROP INDEX idx_branch_partner,
  DROP INDEX idx_branch_district,
  DROP COLUMN outlet_code,
  DROP COLUMN partner_id,
  DROP COLUMN district_id;

DROP TABLE IF EXISTS districts;
