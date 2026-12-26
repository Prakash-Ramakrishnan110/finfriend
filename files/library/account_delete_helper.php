<?php
/**
 * Safe account deletion and cleanup helpers for Super Admin.
 */

function ff_account_has_financial_history(DatabaseClass $db, string $role, int $id): bool
{
    if ($id <= 0) {
        return false;
    }

    switch ($role) {
        case 'admin':
            $c1 = $db->fetchOnePrepared("SELECT COUNT(*) AS cnt FROM loan_disbursed WHERE disbursed_by = 'admin' AND disbursed_by_id = ?", [$id]);
            $c2 = $db->fetchOnePrepared("SELECT COUNT(*) AS cnt FROM loan_collection WHERE collection_by = 'admin' AND collection_by_id = ?", [$id]);
            $c3 = $db->fetchOnePrepared("SELECT COUNT(*) AS cnt FROM partner_investment WHERE created_by = 'admin' AND created_by_id = ?", [$id]);
            $c4 = $db->fetchOnePrepared("SELECT COUNT(*) AS cnt FROM cash_handovers WHERE approved_by_id = ?", [$id]);
            return ((int)($c1['cnt'] ?? 0) + (int)($c2['cnt'] ?? 0) + (int)($c3['cnt'] ?? 0) + (int)($c4['cnt'] ?? 0)) > 0;

        case 'partner':
            $c1 = $db->fetchOnePrepared("SELECT COUNT(*) AS cnt FROM partner_investment WHERE partner_id = ?", [$id]);
            return ((int)($c1['cnt'] ?? 0)) > 0;

        case 'agent':
            $c1 = $db->fetchOnePrepared("SELECT COUNT(*) AS cnt FROM loan_request WHERE requested_by = 'agent' AND requested_by_id = ?", [$id]);
            $c2 = $db->fetchOnePrepared("SELECT COUNT(*) AS cnt FROM loan_disbursed WHERE requested_by = 'agent' AND requested_by_id = ?", [$id]);
            $c3 = $db->fetchOnePrepared("SELECT COUNT(*) AS cnt FROM loan_collection WHERE (loan_requested_by = 'agent' AND loan_request_by_id = ?) OR (collection_by = 'agent' AND collection_by_id = ?)", [$id, $id]);
            $c4 = $db->fetchOnePrepared("SELECT COUNT(*) AS cnt FROM cash_handovers WHERE agent_id = ?", [$id]);
            return ((int)($c1['cnt'] ?? 0) + (int)($c2['cnt'] ?? 0) + (int)($c3['cnt'] ?? 0) + (int)($c4['cnt'] ?? 0)) > 0;

        case 'customer':
            $c1 = $db->fetchOnePrepared("SELECT COUNT(*) AS cnt FROM loan_request WHERE customer_id = ?", [$id]);
            $c2 = $db->fetchOnePrepared("SELECT COUNT(*) AS cnt FROM loan_disbursed WHERE customer_id = ?", [$id]);
            $c3 = $db->fetchOnePrepared("SELECT COUNT(*) AS cnt FROM loan_collection WHERE customer_id = ?", [$id]);
            return ((int)($c1['cnt'] ?? 0) + (int)($c2['cnt'] ?? 0) + (int)($c3['cnt'] ?? 0)) > 0;
    }

    return false;
}

function ff_delete_or_deactivate_account(DatabaseClass $db, string $role, int $targetId, int $actorAdminId, bool $isSuperAdmin): array
{
    if (!$isSuperAdmin) {
        return ['ok' => false, 'action' => 'blocked', 'message' => 'Only Super Admin can delete accounts.'];
    }
    if ($targetId <= 0) {
        return ['ok' => false, 'action' => 'blocked', 'message' => 'Invalid account ID.'];
    }

    if ($role === 'admin') {
        $row = $db->fetchOnePrepared("SELECT admin_id, users_contact_name, users_login_username, users_type FROM admin WHERE admin_id = ? LIMIT 1", [$targetId]);
        if ($row === null) {
            return ['ok' => false, 'action' => 'blocked', 'message' => 'Admin account not found.'];
        }
        if (strcasecmp((string)$row['users_type'], 'Super Admin') === 0 || (int)$row['admin_id'] === $actorAdminId) {
            return ['ok' => false, 'action' => 'blocked', 'message' => 'Super Admin and your own account cannot be deleted.'];
        }

        $db->prepareAndExecute("DELETE FROM api_tokens WHERE user_type = 'admin' AND user_id = ?", [$targetId]);
        $db->prepareAndExecute("DELETE FROM password_resets WHERE user_type = 'admin' AND user_id = ?", [$targetId]);

        if (ff_account_has_financial_history($db, 'admin', $targetId)) {
            $db->prepareAndExecute("UPDATE admin SET users_active_sts = 'N', session_version = session_version + 1 WHERE admin_id = ?", [$targetId]);
            ff_audit_log($db, 'admin', $actorAdminId, 'admin_deactivated_has_history', 'admin', $targetId, ['username' => (string)$row['users_login_username']]);
            return ['ok' => true, 'action' => 'deactivated', 'message' => 'Admin "' . $row['users_contact_name'] . '" has financial records, so the account was deactivated instead of permanently deleted.'];
        }

        $db->prepareAndExecute("DELETE FROM admin_branches WHERE admin_id = ?", [$targetId]);
        $db->prepareAndExecute("DELETE FROM admin WHERE admin_id = ?", [$targetId]);
        ff_audit_log($db, 'admin', $actorAdminId, 'admin_permanently_deleted', 'admin', $targetId, ['username' => (string)$row['users_login_username']]);
        return ['ok' => true, 'action' => 'deleted', 'message' => 'Admin "' . $row['users_contact_name'] . '" permanently deleted.'];
    }

    if ($role === 'partner') {
        $row = $db->fetchOnePrepared("SELECT partner_id, contact_name, login_username FROM partner WHERE partner_id = ? LIMIT 1", [$targetId]);
        if ($row === null) {
            return ['ok' => false, 'action' => 'blocked', 'message' => 'Partner not found.'];
        }

        $db->prepareAndExecute("DELETE FROM api_tokens WHERE user_type = 'partner' AND user_id = ?", [$targetId]);
        $db->prepareAndExecute("DELETE FROM password_resets WHERE user_type = 'partner' AND user_id = ?", [$targetId]);

        if (ff_account_has_financial_history($db, 'partner', $targetId)) {
            $db->prepareAndExecute("UPDATE partner SET active_sts = 'N', session_version = session_version + 1 WHERE partner_id = ?", [$targetId]);
            ff_audit_log($db, 'admin', $actorAdminId, 'partner_deactivated_has_history', 'partner', $targetId, ['username' => (string)$row['login_username']]);
            return ['ok' => true, 'action' => 'deactivated', 'message' => 'Partner "' . $row['contact_name'] . '" has deposit history, so the account was deactivated instead of permanently deleted.'];
        }

        $db->prepareAndExecute("DELETE FROM partner WHERE partner_id = ?", [$targetId]);
        ff_audit_log($db, 'admin', $actorAdminId, 'partner_permanently_deleted', 'partner', $targetId, ['username' => (string)$row['login_username']]);
        return ['ok' => true, 'action' => 'deleted', 'message' => 'Partner "' . $row['contact_name'] . '" permanently deleted.'];
    }

    if ($role === 'agent') {
        $row = $db->fetchOnePrepared("SELECT agent_id, name, username FROM agent WHERE agent_id = ? LIMIT 1", [$targetId]);
        if ($row === null) {
            return ['ok' => false, 'action' => 'blocked', 'message' => 'Agent not found.'];
        }

        $db->prepareAndExecute("DELETE FROM api_tokens WHERE user_type = 'agent' AND user_id = ?", [$targetId]);
        $db->prepareAndExecute("DELETE FROM password_resets WHERE user_type = 'agent' AND user_id = ?", [$targetId]);

        if (ff_account_has_financial_history($db, 'agent', $targetId)) {
            $db->prepareAndExecute("UPDATE agent SET active_sts = 'N', session_version = session_version + 1 WHERE agent_id = ?", [$targetId]);
            ff_audit_log($db, 'admin', $actorAdminId, 'agent_deactivated_has_history', 'agent', $targetId, ['username' => (string)$row['username']]);
            return ['ok' => true, 'action' => 'deactivated', 'message' => 'Agent "' . $row['name'] . '" has loan/collection history, so the account was deactivated instead of permanently deleted.'];
        }

        $db->prepareAndExecute("DELETE FROM agent WHERE agent_id = ?", [$targetId]);
        ff_audit_log($db, 'admin', $actorAdminId, 'agent_permanently_deleted', 'agent', $targetId, ['username' => (string)$row['username']]);
        return ['ok' => true, 'action' => 'deleted', 'message' => 'Agent "' . $row['name'] . '" permanently deleted.'];
    }

    if ($role === 'customer') {
        $row = $db->fetchOnePrepared("SELECT customer_id, name, mobileno FROM customer WHERE customer_id = ? LIMIT 1", [$targetId]);
        if ($row === null) {
            return ['ok' => false, 'action' => 'blocked', 'message' => 'Customer not found.'];
        }

        $db->prepareAndExecute("DELETE FROM api_tokens WHERE user_type = 'customer' AND user_id = ?", [$targetId]);
        $db->prepareAndExecute("DELETE FROM password_resets WHERE user_type = 'customer' AND user_id = ?", [$targetId]);

        if (ff_account_has_financial_history($db, 'customer', $targetId)) {
            $now = (new DateTime('now', new DateTimeZone('Asia/Kolkata')))->format('Y-m-d H:i:s');
            $db->prepareAndExecute("UPDATE customer SET active_sts = 'N', deleted_at = ?, session_version = session_version + 1 WHERE customer_id = ?", [$now, $targetId]);
            ff_audit_log($db, 'admin', $actorAdminId, 'customer_deactivated_has_history', 'customer', $targetId, ['name' => (string)$row['name']]);
            return ['ok' => true, 'action' => 'deactivated', 'message' => 'Customer "' . $row['name'] . '" has loan history, so the account was deactivated instead of permanently deleted.'];
        }

        $db->prepareAndExecute("DELETE FROM customer WHERE customer_id = ?", [$targetId]);
        ff_audit_log($db, 'admin', $actorAdminId, 'customer_permanently_deleted', 'customer', $targetId, ['name' => (string)$row['name']]);
        return ['ok' => true, 'action' => 'deleted', 'message' => 'Customer "' . $row['name'] . '" permanently deleted.'];
    }

    return ['ok' => false, 'action' => 'blocked', 'message' => 'Unsupported account role.'];
}

function ff_clear_all_non_super_admins(DatabaseClass $db, int $actorAdminId, bool $isSuperAdmin, string $password, string $confirmText): array
{
    if (!$isSuperAdmin) {
        return ['ok' => false, 'message' => 'Only Super Admin can run this cleanup.'];
    }
    if (trim($confirmText) !== 'DELETE ALL') {
        return ['ok' => false, 'message' => 'Please type DELETE ALL exactly to confirm.'];
    }

    $actor = $db->fetchOnePrepared(
        "SELECT admin_id, users_login_password, users_type, users_active_sts FROM admin WHERE admin_id = ? LIMIT 1",
        [$actorAdminId]
    );
    if ($actor === null || strcasecmp((string)$actor['users_type'], 'Super Admin') !== 0 || $actor['users_active_sts'] !== 'Y') {
        return ['ok' => false, 'message' => 'Super Admin verification failed.'];
    }
    if ($password === '' || !DatabaseClass::verifyPassword($password, (string)$actor['users_login_password'])) {
        return ['ok' => false, 'message' => 'Incorrect Super Admin password.'];
    }

    $db->prepareAndExecute("DELETE FROM admin_branches", []);
    $db->prepareAndExecute("DELETE FROM partner", []);
    $db->prepareAndExecute("DELETE FROM agent", []);
    $db->prepareAndExecute("DELETE FROM customer", []);
    $db->prepareAndExecute("DELETE FROM api_tokens", []);
    $db->prepareAndExecute("DELETE FROM password_resets", []);
    $db->prepareAndExecute("DELETE FROM admin WHERE users_type <> 'Super Admin'", []);

    ff_audit_log($db, 'admin', $actorAdminId, 'clear_all_non_super_admins', 'system', $actorAdminId, [
        'cleared_tables' => ['admin_branches', 'partner', 'agent', 'customer', 'api_tokens', 'password_resets', 'admin(!Super Admin)']
    ]);

    return ['ok' => true, 'message' => 'All District Admins, Partners, Agents, Customers, tokens, and reset links were deleted. Only Super Admin remains.'];
}
