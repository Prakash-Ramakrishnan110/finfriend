<?php
require_once __DIR__ . '/_bootstrap.php';

$cid = ff_require_customer_token($db_class);

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $tickets = $db_class->fetchAllPrepared(
        "SELECT ticket_id, subject, message, status, admin_reply, created_at FROM support_tickets WHERE customer_id = ? ORDER BY ticket_id DESC",
        [$cid]
    );
    ff_json_out(['ok' => true, 'tickets' => $tickets]);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $in = ff_json_input();
    $action = (string)($in['action'] ?? 'ticket');

    if ($action === 'delete_account') {
        $reason = trim((string)($in['reason'] ?? 'Customer requested account deletion'));
        $db_class->prepareAndExecute(
            "INSERT INTO account_deletion_requests (customer_id, reason, status) VALUES (?, ?, 'requested')",
            [$cid, $reason]
        );
        ff_json_out(['ok' => true, 'message' => 'Account deletion request submitted. Legally required loan records are retained per policy.']);
    }

    $subject = trim((string)($in['subject'] ?? ''));
    $message = trim((string)($in['message'] ?? ''));
    if ($subject === '' || $message === '') {
        ff_json_out(['ok' => false, 'error' => 'Subject and message are required.'], 422);
    }
    $custRow = $db_class->fetchOnePrepared("SELECT branch_id FROM customer WHERE customer_id = ? LIMIT 1", [$cid]);
    $branchId = (int)($custRow['branch_id'] ?? 0);
    $db_class->prepareAndExecute(
        "INSERT INTO support_tickets (customer_id, sender_type, sender_id, branch_id, subject, message, status) VALUES (?, 'customer', ?, ?, ?, ?, 'open')",
        [$cid, $cid, $branchId, $subject, $message]
    );
    ff_json_out(['ok' => true, 'ticket_id' => (int)$db_class->getPdo()->lastInsertId()]);
}

ff_json_out(['ok' => false, 'error' => 'Method not allowed'], 405);
