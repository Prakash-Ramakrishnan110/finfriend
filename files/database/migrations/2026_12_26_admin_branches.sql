-- Migration: Multi-branch assignment table for Admins (Super Admin assigns 1, 2, 3+ branches per Admin)
-- Branch: district-franchise-setup
--
-- BACKUP BEFORE RUNNING:
--   mysqldump -h <HOST> -P <PORT> -u <USER> -p <DB_NAME> admin branch > backup_admin_branches_20261226.sql

CREATE TABLE IF NOT EXISTS admin_branches (
  id INT NOT NULL AUTO_INCREMENT,
  admin_id INT NOT NULL,
  branch_id INT NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_admin_branch (admin_id, branch_id),
  KEY idx_ab_branch (branch_id)
);

INSERT IGNORE INTO admin_branches (admin_id, branch_id)
SELECT a.admin_id, b.branch_id
FROM admin a
INNER JOIN branch b ON (
  (a.district_id > 0 AND b.district_id = a.district_id)
  OR (a.district_id = 0 AND b.branch_id = a.branch_id)
)
WHERE a.users_type <> 'Super Admin';
