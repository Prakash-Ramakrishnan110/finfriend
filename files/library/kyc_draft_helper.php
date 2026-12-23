<?php
/**
 * Server-side KYC draft persistence helper (Phase 3).
 * Saves and restores multi-step KYC form drafts in `kyc_drafts` so typed data is never lost.
 */

function ff_load_kyc_draft(DatabaseClass $db, string $role, int $ownerId): array
{
    $row = $db->fetchOnePrepared(
        "SELECT step, form_json FROM kyc_drafts WHERE owner_role = ? AND owner_id = ? LIMIT 1",
        [$role, $ownerId]
    );
    if ($row === null) {
        return ['step' => 1, 'data' => []];
    }
    $decoded = json_decode((string)$row['form_json'], true);
    return [
        'step' => max(1, min(4, (int)$row['step'])),
        'data' => is_array($decoded) ? $decoded : [],
    ];
}

function ff_save_kyc_draft(DatabaseClass $db, string $role, int $ownerId, int $step, array $data): void
{
    $json = json_encode($data, JSON_UNESCAPED_UNICODE);
    $db->prepareAndExecute(
        "INSERT INTO kyc_drafts (owner_role, owner_id, step, form_json)
         VALUES (?, ?, ?, ?)
         ON DUPLICATE KEY UPDATE step = VALUES(step), form_json = VALUES(form_json)",
        [$role, $ownerId, $step, $json]
    );
}

function ff_clear_kyc_draft(DatabaseClass $db, string $role, int $ownerId): void
{
    $db->prepareAndExecute(
        "DELETE FROM kyc_drafts WHERE owner_role = ? AND owner_id = ?",
        [$role, $ownerId]
    );
}
