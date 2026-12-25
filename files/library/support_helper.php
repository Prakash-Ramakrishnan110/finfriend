<?php
require_once(__DIR__ . "/audit_helper.php");

/**
 * Ensures support_tickets has sender_type, sender_id, and branch_id columns
 * so Customer, Partner, and Agent tickets route cleanly to Admin.
 */
function ff_ensure_support_ticket_columns($db_class): void {
    static $checked = false;
    if ($checked) {
        return;
    }
    $checked = true;
    $col = $db_class->fetchOnePrepared(
        "SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'support_tickets' AND COLUMN_NAME = 'sender_type'"
    );
    if (!$col) {
        $db_class->prepareAndExecute(
            "ALTER TABLE support_tickets
             ADD COLUMN sender_type VARCHAR(20) NOT NULL DEFAULT 'customer' AFTER ticket_id,
             ADD COLUMN sender_id BIGINT NOT NULL DEFAULT 0 AFTER sender_type,
             ADD COLUMN branch_id INT NOT NULL DEFAULT 0 AFTER sender_id"
        );
    }
}

/**
 * Handles creating and listing own support tickets for Partner or Agent.
 */
function ff_handle_role_support_tickets($db_class, string $senderType, int $senderId, int $branchId): array {
    ff_ensure_support_ticket_columns($db_class);
    $msg = '';
    $err = '';

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $subject = trim((string)($_POST['subject'] ?? ''));
        $message = trim((string)($_POST['message'] ?? ''));
        if ($subject === '' || $message === '') {
            $err = 'Subject and message are required.';
        } else {
            $db_class->prepareAndExecute(
                "INSERT INTO support_tickets (sender_type, sender_id, branch_id, customer_id, subject, message, status)
                 VALUES (?, ?, ?, 0, ?, ?, 'open')",
                [$senderType, $senderId, $branchId, mb_substr($subject, 0, 200), $message]
            );
            $newId = (int)$db_class->lastInsertId();
            ff_audit_log($db_class, ucfirst($senderType), $senderId, 'support_ticket_created', 'support_ticket', $newId, [
                'sender_type' => $senderType,
                'branch_id' => $branchId,
            ]);
            $msg = "Support ticket #$newId submitted. Admin will review and reply here.";
        }
    }

    $tickets = $db_class->fetchAllPrepared(
        "SELECT ticket_id, subject, message, status, admin_reply, created_at, updated_at
         FROM support_tickets
         WHERE sender_type = ? AND sender_id = ?
         ORDER BY ticket_id DESC
         LIMIT 100",
        [$senderType, $senderId]
    );

    return [$tickets, $msg, $err];
}
