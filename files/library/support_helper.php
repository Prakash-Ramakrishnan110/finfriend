<?php
require_once(__DIR__ . "/audit_helper.php");
require_once(__DIR__ . "/security_helper.php");

/**
 * Verifies support_tickets has sender_type, sender_id, and branch_id columns
 * (applied via files/database/migrations/2026_12_25_support_tickets_sender_columns.sql).
 * Never runs automatic ALTER TABLE at runtime.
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
        throw new RuntimeException('Missing support_tickets.sender_type column. Run files/database/migrations/2026_12_25_support_tickets_sender_columns.sql first.');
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
        if (!ff_verify_csrf()) {
            $err = 'Invalid or expired form token. Please refresh and try again.';
        } else {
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
