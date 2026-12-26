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
}
