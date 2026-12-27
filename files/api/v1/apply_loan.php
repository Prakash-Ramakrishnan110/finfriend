<?php
require_once __DIR__ . '/_bootstrap.php';
require_once __DIR__ . '/../../library/agreement_helper.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    ff_json_out(['ok' => false, 'error' => 'Method not allowed'], 405);
}

$cid = ff_require_customer_token($db_class);
$in = ff_json_input();
$agreementId = (int)($in['agreement_id'] ?? 0);

$cust = $db_class->fetchOnePrepared(
    "SELECT branch_id, aadhar_card_verification_status, bank_verification_status, pan_verification_status
     FROM customer WHERE customer_id = ? LIMIT 1",
    [$cid]
);
if ($cust === null || $cust['aadhar_card_verification_status'] !== 'Y' || $cust['bank_verification_status'] !== 'Y' || $cust['pan_verification_status'] !== 'Y') {
    ff_json_out(['ok' => false, 'error' => 'KYC must be approved before applying for a loan.'], 422);
}

$existing = $db_class->fetchOnePrepared(
    "SELECT loan_request_id FROM loan_request WHERE customer_id = ? AND request_status = 'Requested' LIMIT 1",
    [$cid]
);
if ($existing !== null) {
    ff_json_out(['ok' => false, 'error' => 'You already have a pending loan request.'], 409);
}

$db_class->beginTransaction();
try {
    $loan = $db_class->fetchOnePrepared(
        "SELECT loan_id FROM loan WHERE branch_id = ? AND loan_status IN ('Sales', 'Re-Sales') ORDER BY loan_id ASC LIMIT 1 FOR UPDATE",
        [$cust['branch_id']]
    );
    if ($loan === null) {
        throw new RuntimeException('No loan slots available right now.');
    }

    $tz = new DateTimeZone('Asia/Kolkata');
    $now = new DateTimeImmutable('now', $tz);
    $d = $now->format('Y/m/d');
    $t = $now->format('H:i:s');
    $db_class->prepareAndExecute(
        "INSERT INTO loan_request (loan_id, customer_id, requested_by, requested_by_id, requested_date, requested_time, request_status, status_by, status_by_id, status_date, status_time, reason, latitude, longitude, branch_id)
         VALUES (?, ?, 'customer', ?, ?, ?, 'Requested', '', 0, ?, ?, '', '', '', ?)",
        [$loan['loan_id'], $cid, $cid, $d, $t, $d, $t, $cust['branch_id']]
    );
    $reqId = (int)$db_class->getPdo()->lastInsertId();

    if ($agreementId > 0) {
        ff_ensure_loan_agreements_table($db_class);
        $db_class->prepareAndExecute(
            "UPDATE loan_agreements SET loan_request_id = ?, loan_id = ? WHERE agreement_id = ? AND customer_id = ?",
            [$reqId, $loan['loan_id'], $agreementId, $cid]
        );
    }

    $db_class->prepareAndExecute("UPDATE loan SET loan_status = 'Requested' WHERE loan_id = ?", [$loan['loan_id']]);
    $db_class->commit();

    ff_json_out(['ok' => true, 'loan_request_id' => $reqId]);
} catch (Throwable $e) {
    $db_class->rollback();
    ff_json_out(['ok' => false, 'error' => $e->getMessage()], 409);
}
