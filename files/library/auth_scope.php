<?php
/**
 * Server-side Role, Branch, and Record-Ownership Access Control Helper (Phase 1).
 */

require_once __DIR__ . '/audit_helper.php';

function ff_deny_access(DatabaseClass $db, string $actorType, int $actorId, string $reason, string $entityType = 'access', ?int $entityId = null): void
{
    ff_audit_log($db, $actorType, $actorId, 'unauthorized_access_attempt', $entityType, $entityId, [
        'reason' => $reason,
        'uri' => (string)($_SERVER['REQUEST_URI'] ?? ''),
    ]);
    http_response_code(403);
    die('Access Denied: ' . htmlspecialchars($reason));
}

function ff_require_super_admin(bool $isSuperAdmin, DatabaseClass $db, string $actorType, int $actorId): void
{
    if (!$isSuperAdmin) {
        ff_deny_access($db, $actorType, $actorId, 'Super Admin privileges required.');
    }
}

function ff_partner_branch_ids(DatabaseClass $db, int $partnerId): array
{
    $rows = $db->fetchAllPrepared(
        "SELECT branch_id FROM branch WHERE partner_id = ? OR (created_by = 'partner' AND created_by_id = ?)",
        [$partnerId, $partnerId]
    );
    return array_map(static fn(array $r): int => (int)$r['branch_id'], $rows);
}

function ff_district_branch_ids(DatabaseClass $db, int $districtId): array
{
    if ($districtId <= 0) {
        return [];
    }
    $rows = $db->fetchAllPrepared(
        "SELECT branch_id FROM branch WHERE district_id = ?",
        [$districtId]
    );
    return array_map(static fn(array $r): int => (int)$r['branch_id'], $rows);
}

function ff_admin_branch_ids(DatabaseClass $db, int $adminId, int $fallbackDistrictId = 0, int $fallbackBranchId = 0): array
{
    if ($adminId > 0) {
        $rows = $db->fetchAllPrepared(
            "SELECT branch_id FROM admin_branches WHERE admin_id = ?",
            [$adminId]
        );
        if (count($rows) > 0) {
            return array_values(array_unique(array_map(static fn(array $r): int => (int)$r['branch_id'], $rows)));
        }
    }
    if ($fallbackDistrictId > 0) {
        return ff_district_branch_ids($db, $fallbackDistrictId);
    }
    return $fallbackBranchId > 0 ? [$fallbackBranchId] : [];
}

function ff_branch_scope_clause(string $column, bool $isSuperAdmin, array $allowedBranchIds): array
{
    if ($isSuperAdmin) {
        return ['1=1', []];
    }
    $ids = array_values(array_filter(array_map('intval', $allowedBranchIds), static fn(int $id): bool => $id > 0));
    if (count($ids) === 0) {
        return ['1=0', []];
    }
    $ph = implode(',', array_fill(0, count($ids), '?'));
    return ["{$column} IN ({$ph})", $ids];
}

function ff_can_access_branch(
    DatabaseClass $db,
    string $actorType,
    int $actorId,
    int $actorDistrictId,
    bool $isSuperAdmin,
    int $branchId
): bool {
    if ($branchId <= 0) {
        return $isSuperAdmin;
    }
    if ($actorType === 'admin') {
        if ($isSuperAdmin) {
            return true;
        }
        $allowed = ff_admin_branch_ids($db, $actorId, $actorDistrictId, (int)($_SESSION['admin_branch_id'] ?? 0));
        return in_array($branchId, $allowed, true);
    }
    if ($actorType === 'partner') {
        return in_array($branchId, ff_partner_branch_ids($db, $actorId), true);
    }
    return false;
}

function ff_can_access_customer(
    DatabaseClass $db,
    string $actorType,
    int $actorId,
    int $actorBranchId,
    bool $isSuperAdmin,
    array $customer,
    int $actorDistrictId = 0
): bool {
    $custBranchId = (int)($customer['branch_id'] ?? 0);
    if ($actorType === 'admin') {
        if ($isSuperAdmin) {
            return true;
        }
        $did = $actorDistrictId > 0 ? $actorDistrictId : (int)($_SESSION['admin_district_id'] ?? 0);
        $allowed = ff_admin_branch_ids($db, $actorId, $did, $actorBranchId);
        return in_array($custBranchId, $allowed, true);
    }
    if ($actorType === 'agent') {
        return (int)($customer['agent_id'] ?? 0) === $actorId;
    }
    if ($actorType === 'partner') {
        return in_array($custBranchId, ff_partner_branch_ids($db, $actorId), true);
    }
    return false;
}

function ff_ensure_must_change_password_columns(DatabaseClass $db): void
{
    static $done = false;
    if ($done) {
        return;
    }
    $done = true;

    $flagFile = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'ff_schema_v5.ok';
    if (is_file($flagFile)) {
        return;
    }

    try {
        $db->prepareAndExecute(
            "CREATE TABLE IF NOT EXISTS districts (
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
            )"
        );
        $d1 = $db->fetchOnePrepared("SELECT district_id FROM districts WHERE district_id = 1 LIMIT 1");
        if ($d1 === null) {
            $db->prepareAndExecute("INSERT IGNORE INTO districts (district_id, name, code, active_sts) VALUES (1, 'Primary District', 'DIST-01', 'Y')");
        }

        $bDist = $db->fetchOnePrepared(
            "SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'branch' AND COLUMN_NAME = 'district_id' LIMIT 1"
        );
        if ($bDist === null) {
            $db->prepareAndExecute(
                "ALTER TABLE branch
                  ADD COLUMN district_id INT NOT NULL DEFAULT 0 AFTER branch_id,
                  ADD COLUMN partner_id BIGINT NOT NULL DEFAULT 0 AFTER district_id,
                  ADD COLUMN outlet_code VARCHAR(30) NOT NULL DEFAULT '' AFTER partner_id,
                  ADD INDEX idx_branch_district (district_id),
                  ADD INDEX idx_branch_partner (partner_id)"
            );
            $db->prepareAndExecute("UPDATE branch SET district_id = 1 WHERE district_id = 0");
            $db->prepareAndExecute("UPDATE branch SET partner_id = created_by_id WHERE created_by = 'partner' AND partner_id = 0");
        }

        $aDist = $db->fetchOnePrepared(
            "SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'admin' AND COLUMN_NAME = 'district_id' LIMIT 1"
        );
        if ($aDist === null) {
            $db->prepareAndExecute("ALTER TABLE admin ADD COLUMN district_id INT NOT NULL DEFAULT 0 AFTER branch_id, ADD INDEX idx_admin_district (district_id)");
            $db->prepareAndExecute(
                "UPDATE admin a INNER JOIN branch b ON b.branch_id = a.branch_id
                 SET a.district_id = b.district_id
                 WHERE a.users_type <> 'Super Admin' AND a.district_id = 0"
            );
        }

        $abExists = $db->fetchOnePrepared(
            "SELECT TABLE_NAME FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'admin_branches' LIMIT 1"
        );
        if ($abExists === null) {
            $db->prepareAndExecute(
                "CREATE TABLE IF NOT EXISTS admin_branches (
                  id INT NOT NULL AUTO_INCREMENT,
                  admin_id INT NOT NULL,
                  branch_id INT NOT NULL,
                  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                  PRIMARY KEY (id),
                  UNIQUE KEY uq_admin_branch (admin_id, branch_id),
                  KEY idx_ab_branch (branch_id)
                )"
            );
            $db->prepareAndExecute(
                "INSERT IGNORE INTO admin_branches (admin_id, branch_id)
                 SELECT a.admin_id, b.branch_id
                 FROM admin a
                 INNER JOIN branch b ON (
                   (a.district_id > 0 AND b.district_id = a.district_id)
                   OR (a.district_id = 0 AND b.branch_id = a.branch_id)
                 )
                 WHERE a.users_type <> 'Super Admin'"
            );
        }
    } catch (Throwable $e) {
        // Ignore if schema check/alter is not permitted
    }

    $tables = ['admin', 'partner', 'agent', 'customer'];
    foreach ($tables as $tbl) {
        try {
            $col = $db->fetchOnePrepared(
                "SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = 'must_change_password' LIMIT 1",
                [$tbl]
            );
            if ($col === null) {
                $db->prepareAndExecute("ALTER TABLE `{$tbl}` ADD COLUMN must_change_password TINYINT(1) NOT NULL DEFAULT 0");
            }
            $svCol = $db->fetchOnePrepared(
                "SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = 'session_version' LIMIT 1",
                [$tbl]
            );
            if ($svCol === null) {
                $db->prepareAndExecute("ALTER TABLE `{$tbl}` ADD COLUMN session_version INT NOT NULL DEFAULT 1");
            }
        } catch (Throwable $e) {
            // Ignore if schema check/alter is not permitted
        }
    }

    $perfIndexes = [
        ['loan_schedule',   'idx_ls_branch_status_due',    'ALTER TABLE loan_schedule ADD INDEX idx_ls_branch_status_due (branch_id, loan_payment_status, loan_due_date)'],
        ['loan_collection', 'idx_lc_branch_date_sts',      'ALTER TABLE loan_collection ADD INDEX idx_lc_branch_date_sts (branch_id, loan_paid_date, collection_status)'],
        ['loan_disbursed',  'idx_ld_branch_date',          'ALTER TABLE loan_disbursed ADD INDEX idx_ld_branch_date (branch_id, disbursed_date)'],
        ['loan_request',    'idx_lr_branch_status',        'ALTER TABLE loan_request ADD INDEX idx_lr_branch_status (branch_id, request_status)'],
        ['customer',        'idx_cust_branch_agent_sts',   'ALTER TABLE customer ADD INDEX idx_cust_branch_agent_sts (branch_id, agent_id, active_sts)'],
        ['agent',           'idx_agent_branch_sts',        'ALTER TABLE agent ADD INDEX idx_agent_branch_sts (branch_id, active_sts)'],
    ];
    foreach ($perfIndexes as $idx) {
        try {
            $exists = $db->fetchOnePrepared(
                "SELECT INDEX_NAME FROM INFORMATION_SCHEMA.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND INDEX_NAME = ? LIMIT 1",
                [$idx[0], $idx[1]]
            );
            if ($exists === null) {
                $db->prepareAndExecute($idx[2]);
            }
        } catch (Throwable $e) {
            // Ignore if index creation is not permitted
        }
    }
    try {
        $tSecret = $db->fetchOnePrepared("SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'admin' AND COLUMN_NAME = 'totp_secret' LIMIT 1");
        if ($tSecret === null) {
            $db->prepareAndExecute("ALTER TABLE admin ADD COLUMN totp_secret VARCHAR(64) NULL");
        }
        $tEnabled = $db->fetchOnePrepared("SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'admin' AND COLUMN_NAME = 'totp_enabled' LIMIT 1");
        if ($tEnabled === null) {
            $db->prepareAndExecute("ALTER TABLE admin ADD COLUMN totp_enabled TINYINT(1) NOT NULL DEFAULT 0");
        }
    } catch (Throwable $e) {
        // Ignore if schema alter is not permitted
    }
    @file_put_contents($flagFile, '1');
}

function ff_is_staff_username_taken(DatabaseClass $db, string $username): bool
{
    $u = trim($username);
    if ($u === '') {
        return false;
    }
    if ($db->fetchOnePrepared("SELECT admin_id FROM admin WHERE users_login_username = ? LIMIT 1", [$u]) !== null) {
        return true;
    }
    if ($db->fetchOnePrepared("SELECT partner_id FROM partner WHERE login_username = ? OR contact_mobileno = ? LIMIT 1", [$u, $u]) !== null) {
        return true;
    }
    if ($db->fetchOnePrepared("SELECT agent_id FROM agent WHERE username = ? OR mobileno = ? LIMIT 1", [$u, $u]) !== null) {
        return true;
    }
    return false;
}
