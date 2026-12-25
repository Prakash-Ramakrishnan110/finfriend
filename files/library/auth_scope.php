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
        "SELECT branch_id FROM branch WHERE created_by = 'partner' AND created_by_id = ?",
        [$partnerId]
    );
    return array_map(static fn(array $r): int => (int)$r['branch_id'], $rows);
}

function ff_can_access_customer(
    DatabaseClass $db,
    string $actorType,
    int $actorId,
    int $actorBranchId,
    bool $isSuperAdmin,
    array $customer
): bool {
    if ($actorType === 'admin') {
        if ($isSuperAdmin) {
            return true;
        }
        return (int)($customer['branch_id'] ?? 0) === $actorBranchId;
    }
    if ($actorType === 'agent') {
        return (int)($customer['agent_id'] ?? 0) === $actorId;
    }
    if ($actorType === 'partner') {
        $branchIds = ff_partner_branch_ids($db, $actorId);
        return in_array((int)($customer['branch_id'] ?? 0), $branchIds, true);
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
        } catch (Throwable $e) {
            // Ignore if schema check/alter is not permitted
        }
    }
}
