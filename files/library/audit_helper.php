<?php
/**
 * Audit Log helper (Phase 6).
 * Records immutable audit entries for financial and administrative actions.
 */

function ff_audit_log(DatabaseClass $db, string $actorType, int $actorId, string $action, string $entityType, ?int $entityId = null, array $details = []): void
{
    try {
        $ip = (string)($_SERVER['REMOTE_ADDR'] ?? 'cli');
        $db->prepareAndExecute(
            "INSERT INTO audit_logs (actor_type, actor_id, action, entity_type, entity_id, details_json, ip_address)
             VALUES (?, ?, ?, ?, ?, ?, ?)",
            [$actorType, $actorId, $action, $entityType, $entityId, json_encode($details, JSON_UNESCAPED_UNICODE), $ip]
        );
    } catch (Throwable $e) {
        error_log('Audit log failed: ' . $e->getMessage());
    }
}
