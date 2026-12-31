<?php
include("admin-session-header.php");
require_once("../library/accounts_helper.php");
ff_ensure_accounts_schema($db_class);

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !ff_verify_csrf()) {
    header("Location: customer.php?err=" . urlencode('Invalid request.'));
    exit();
}

$cid = (int)($_POST['customer_id'] ?? 0);
$notes = trim((string)($_POST['notes'] ?? 'Re-loan fee ₹500 collected'));

$tz = new DateTimeZone('Asia/Kolkata');
$now = new DateTime('now', $tz);
$dIso = $now->format('Y-m-d');
$dSlash = $now->format('Y/m/d');
$t = $now->format('H:i:s');

$db_class->beginTransaction();
try {
    $cust = $db_class->fetchOnePrepared(
        "SELECT customer_id, name, branch_id, agent_id FROM customer WHERE customer_id = ? AND agent_id = ? AND deleted_at IS NULL LIMIT 1",
        [$cid, (int)$uid]
    );
    if ($cust === null) {
        throw new RuntimeException('Customer not found or not assigned to you.');
    }

    $existingReq = $db_class->fetchOnePrepared(
        "SELECT loan_request_id FROM loan_request WHERE customer_id = ? AND request_status = 'Requested' LIMIT 1",
        [$cid]
    );
    if ($existingReq !== null) {
        throw new RuntimeException('This customer already has a pending loan request.');
    }

    $activeDisb = $db_class->fetchOnePrepared(
        "SELECT loan_disbursed_id, loan_id FROM loan_disbursed WHERE customer_id = ? AND status = 'disbursed' AND deleted_at IS NULL ORDER BY loan_disbursed_id DESC LIMIT 1",
        [$cid]
    );
    if ($activeDisb === null) {
        throw new RuntimeException('No active disbursed loan found for re-loan.');
    }
    $oldLdid = (int)$activeDisb['loan_disbursed_id'];

    $loanSlot = $db_class->fetchOnePrepared(
        "SELECT loan_id FROM loan WHERE branch_id = ? AND loan_status IN ('Sales', 'Re-Sales') ORDER BY loan_id ASC LIMIT 1 FOR UPDATE",
        [(int)$cust['branch_id']]
    );
    if ($loanSlot === null) {
        throw new RuntimeException('No loan slots available in this branch for re-loan.');
    }
    $newLoanId = (int)$loanSlot['loan_id'];

    // 1. Close pending due items on the active loan (maintains net outstanding when new ₹4,500 loan is approved)
    $db_class->prepareAndExecute(
        "UPDATE loan_schedule
         SET loan_payment_status = 'Paid', loan_payment_type = 'reloan', fine_days = 0, loan_fine_amount = 0, total_amount = 0,
             loan_paid_date = ?, loan_paid_time = ?, loan_paid_by = ?, loan_paid_by_id = ?, content = 'Closed via Re-loan (₹500)'
         WHERE loan_disbursed_id = ? AND loan_payment_status = 'pending'",
        [$dIso, $t, $utype, (int)$uid, $oldLdid]
    );

    // 2. Mark old disbursed loan Paid
    $db_class->prepareAndExecute(
        "UPDATE loan_disbursed SET status = 'Paid' WHERE loan_disbursed_id = ?",
        [$oldLdid]
    );

    // 3. Create new ₹4,500 loan request
    $db_class->prepareAndExecute(
        "INSERT INTO loan_request (loan_id, customer_id, requested_by, requested_by_id, requested_date, requested_time, request_status, status_by, status_by_id, status_date, status_time, reason, latitude, longitude, branch_id)
         VALUES (?, ?, 'agent', ?, ?, ?, 'Requested', '', 0, ?, ?, 'Re-loan (₹500 fee collected)', '', '', ?)",
        [$newLoanId, $cid, (int)$uid, $dSlash, $t, $dSlash, $t, (int)$cust['branch_id']]
    );
    $newReqId = (int)$db_class->getPdo()->lastInsertId();
    $db_class->prepareAndExecute("UPDATE loan SET loan_status = 'Requested' WHERE loan_id = ?", [$newLoanId]);

    // 4. Add ₹500 re-loan cash to accounts cash-in list
    $db_class->prepareAndExecute(
        "INSERT INTO account_cash_in (branch_id, customer_id, agent_id, loan_id, entry_type, amount, payment_mode, notes, entry_date, entry_time, created_by, created_by_id)
         VALUES (?, ?, ?, ?, 'reloan', 500.00, 'cash', ?, ?, ?, ?, ?)",
        [(int)$cust['branch_id'], $cid, (int)$uid, $newLoanId, $notes, $dIso, $t, $utype, (int)$uid]
    );

    $db_class->commit();

    require_once("../library/audit_helper.php");
    ff_audit_log($db_class, $utype, (int)$uid, 'agent_reloan_triggered', 'loan_request', $newReqId, [
        'customer_id' => $cid,
        'closed_disbursed_id' => $oldLdid,
        'reloan_fee' => 500,
    ]);

    header("Location: customer.php?status=" . urlencode("Re-loan submitted for " . $cust['name'] . " (₹500 added to Cash-In, 2 dues closed, new ₹4,500 loan requested)."));
    exit();
} catch (Throwable $e) {
    $db_class->rollback();
    header("Location: customer.php?err=" . urlencode($e->getMessage()));
    exit();
}
