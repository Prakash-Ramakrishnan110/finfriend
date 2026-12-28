<?php
require_once __DIR__ . '/_bootstrap.php';

$cid = ff_require_customer_token($db_class);

$customer = $db_class->fetchOnePrepared(
    "SELECT c.customer_id, c.name, c.mobileno, c.email_id, c.address, c.pincode, c.bank_name, c.bank_ac_no, c.bank_ifsc_code, c.pan_card_no, c.aadhar_card_no,
            c.aadhar_card_verification_status, c.bank_verification_status, c.pan_verification_status,
            COALESCE(b.name, 'Main Branch') AS branch_name
     FROM customer c
     LEFT JOIN branch b ON b.branch_id = c.branch_id
     WHERE c.customer_id = ? LIMIT 1",
    [$cid]
);
if ($customer === null) {
    ff_json_out(['ok' => false, 'error' => 'Customer not found'], 404);
}

$hasAadhaar = !empty($customer['aadhar_card_no']);
$hasBank = !empty($customer['bank_ac_no']);
$hasPan = !empty($customer['pan_card_no']);
$kycSteps = ($hasAadhaar ? 1 : 0) + ($hasBank ? 1 : 0) + ($hasPan ? 1 : 0);
$kycPercent = (int)round(($kycSteps / 3) * 100);

$rejected = [];
if ($customer['aadhar_card_verification_status'] === 'R') $rejected[] = 'Aadhaar';
if ($customer['bank_verification_status'] === 'R') $rejected[] = 'Bank Passbook';
if ($customer['pan_verification_status'] === 'R') $rejected[] = 'PAN Card';

$kycApproved = ($customer['aadhar_card_verification_status'] === 'Y'
    && $customer['bank_verification_status'] === 'Y'
    && $customer['pan_verification_status'] === 'Y');

$activeLoan = $db_class->fetchOnePrepared(
    "SELECT loan_disbursed_id, loan_id, disbursed_amount, disbursed_date, status
     FROM loan_disbursed WHERE customer_id = ? AND status = 'disbursed' ORDER BY loan_disbursed_id DESC LIMIT 1",
    [$cid]
);
$pendingReq = $db_class->fetchOnePrepared(
    "SELECT loan_request_id, requested_date, request_status
     FROM loan_request WHERE customer_id = ? AND request_status = 'Requested' ORDER BY loan_request_id DESC LIMIT 1",
    [$cid]
);
$paidLoans = $db_class->fetchAllPrepared(
    "SELECT loan_disbursed_id, loan_id, disbursed_amount, disbursed_date, status
     FROM loan_disbursed WHERE customer_id = ? AND status = 'Paid' ORDER BY loan_disbursed_id DESC",
    [$cid]
);

$tz = new DateTimeZone('Asia/Kolkata');
$todayIso = (new DateTimeImmutable('now', $tz))->format('Y-m-d');

$status = 'new';
$loanSummary = null;
$scheduleOut = [];

if ($activeLoan !== null) {
    $status = 'loan_active';
    $rows = $db_class->fetchAllPrepared(
        "SELECT loan_schedule_id, loan_due_date, loan_due_amount, loan_payment_status, total_amount, loan_paid_date
         FROM loan_schedule WHERE loan_disbursed_id = ? ORDER BY loan_schedule_id ASC",
        [$activeLoan['loan_disbursed_id']]
    );
    $paid = 0.0;
    $balance = 0.0;
    $fineTotal = 0.0;
    $nextDueDate = null;
    foreach ($rows as $r) {
        $isPaid = ($r['loan_payment_status'] === 'Paid');
        if ($isPaid) {
            $paid += (float)$r['total_amount'];
            $scheduleOut[] = [
                'schedule_id' => (int)$r['loan_schedule_id'],
                'due_date' => (string)$r['loan_due_date'],
                'amount' => (float)$r['loan_due_amount'],
                'fine' => max(0.0, (float)$r['total_amount'] - (float)$r['loan_due_amount']),
                'total' => (float)$r['total_amount'],
                'status' => 'Paid',
                'paid_date' => (string)$r['loan_paid_date'],
            ];
        } else {
            if ($nextDueDate === null) $nextDueDate = (string)$r['loan_due_date'];
            $calc = LoanCalculator::calculateOverdueFine(str_replace('/', '-', (string)$r['loan_due_date']), $todayIso, LoanCalculator::DEFAULT_FINE_PER_DAY, (float)$r['loan_due_amount']);
            $balance += $calc['total_amount'];
            $fineTotal += $calc['fine_amount'];
            $scheduleOut[] = [
                'schedule_id' => (int)$r['loan_schedule_id'],
                'due_date' => (string)$r['loan_due_date'],
                'amount' => (float)$r['loan_due_amount'],
                'fine' => $calc['fine_amount'],
                'total' => $calc['total_amount'],
                'status' => 'pending',
                'paid_date' => null,
            ];
        }
    }
    $loanSummary = [
        'loan_disbursed_id' => (int)$activeLoan['loan_disbursed_id'],
        'disbursed_amount' => (float)$activeLoan['disbursed_amount'],
        'paid' => round($paid, 2),
        'balance' => round($balance, 2),
        'fine' => round($fineTotal, 2),
        'next_due_date' => $nextDueDate,
    ];
} elseif ($pendingReq !== null) {
    $status = 'loan_requested';
} elseif (count($rejected) > 0) {
    $status = 'kyc_rejected';
} elseif (!$kycApproved && $kycSteps === 0) {
    $status = 'new';
} elseif (!$kycApproved && $kycSteps < 3) {
    $status = 'kyc_incomplete';
} elseif (!$kycApproved) {
    $status = 'under_review';
} elseif (count($paidLoans) > 0) {
    $status = 'fully_paid';
} else {
    $status = 'kyc_approved';
}

$pref = $db_class->fetchOnePrepared("SELECT language, non_essential_opt_out FROM notification_preferences WHERE customer_id = ? LIMIT 1", [$cid]);
$aadhaarDigits = preg_replace('/\D+/', '', (string)$customer['aadhar_card_no']);

$pendingProofs = [];
try {
    $pendingProofs = $db_class->fetchAllPrepared(
        "SELECT id, schedule_id, method, amount, utr_or_ref, status, created_at FROM payment_proofs WHERE customer_id = ? ORDER BY id DESC LIMIT 10",
        [$cid]
    );
} catch (Throwable $e) {
    $pendingProofs = [];
}

$unpaidCheck = $db_class->fetchOnePrepared(
    "SELECT COUNT(*) AS cnt FROM loan_schedule WHERE customer_id = ? AND loan_payment_status = 'pending'",
    [$cid]
);
$hasAnyPendingSchedule = ((int)($unpaidCheck['cnt'] ?? 0)) > 0;
$hasActiveUnpaid = ($loanSummary !== null && ((float)$loanSummary['balance'] > 0 || (float)$loanSummary['fine'] > 0));
$noDuesEligible = (count($paidLoans) > 0 && !$hasAnyPendingSchedule && !$hasActiveUnpaid);

$receipts = $db_class->fetchAllPrepared(
    "SELECT loan_collection_id, loan_id, loan_schedule_id, loan_payment_type, fine_amount, total_amount, loan_paid_date, transaction_id
     FROM loan_collection
     WHERE customer_id = ?
     ORDER BY loan_collection_id DESC
     LIMIT 50",
    [$cid]
);

$rzpKey = ff_env('RAZORPAY_KEY_ID', '');
$upiId = trim(ff_env('DEVASENA_UPI_ID', ''));

$unreadNotifs = 0;
try {
    $uRow = $db_class->fetchOnePrepared("SELECT COUNT(*) AS cnt FROM customer_notifications WHERE customer_id = ? AND is_read = 0", [$cid]);
    $unreadNotifs = (int)($uRow['cnt'] ?? 0);
} catch (Throwable $e) {
}

ff_json_out([
    'ok' => true,
    'unread_notifications' => $unreadNotifs,
    'status' => $status,
    'kyc_percent' => $kycPercent,
    'rejected_docs' => $rejected,
    'kyc_details' => [
        'aadhaar_status' => (string)($customer['aadhar_card_verification_status'] ?? 'P'),
        'pan_status' => (string)($customer['pan_verification_status'] ?? 'P'),
        'bank_status' => (string)($customer['bank_verification_status'] ?? 'P'),
        'rejection_reason' => count($rejected) > 0
            ? ('Rejected document(s): ' . implode(', ', $rejected) . '. Please contact your branch or assigned agent.')
            : '',
    ],
    'no_dues_eligible' => $noDuesEligible,
    'paid_loans' => $paidLoans,
    'receipts' => $receipts,
    'app_config' => [
        'upi_id' => $upiId,
        'upi_enabled' => $upiId !== '',
        'whatsapp_number' => ff_env('DEVASENA_WHATSAPP', '917418132954'),
        'support_phone' => ff_env('DEVASENA_SUPPORT_PHONE', '7418132954'),
        'razorpay_enabled' => $rzpKey !== '',
        'razorpay_mode' => strpos($rzpKey, 'rzp_live_') === 0 ? 'live' : 'test',
    ],
    'payment_proofs' => $pendingProofs,
    'offer' => [
        'principal' => LoanCalculator::DEFAULT_UNIT_AMOUNT,
        'interest' => LoanCalculator::calculateScheduledInterest(),
        'flat_rate_percent' => LoanCalculator::calculateFlatInterestRatePercent(),
        'total_repayment' => LoanCalculator::DEFAULT_INSTALLMENT_AMOUNT * 2,
        'installment_amount' => LoanCalculator::DEFAULT_INSTALLMENT_AMOUNT,
        'fine_per_day' => LoanCalculator::DEFAULT_FINE_PER_DAY,
    ],
    'active_loan' => $loanSummary,
    'schedule' => $scheduleOut,
    'paid_loans_count' => count($paidLoans),
    'language' => $pref['language'] ?? 'en',
    'non_essential_opt_out' => (int)($pref['non_essential_opt_out'] ?? 0) === 1,
    'profile' => [
        'name' => (string)$customer['name'],
        'mobileno' => (string)$customer['mobileno'],
        'email_id' => (string)$customer['email_id'],
        'address' => (string)$customer['address'],
        'pincode' => (string)$customer['pincode'],
        'branch_name' => (string)($customer['branch_name'] ?? 'Main Branch'),
        'aadhaar_masked' => strlen($aadhaarDigits) >= 4 ? 'XXXX-XXXX-' . substr($aadhaarDigits, -4) : '-',
        'pan' => (string)$customer['pan_card_no'],
        'bank_name' => (string)$customer['bank_name'],
        'ifsc' => (string)$customer['bank_ifsc_code'],
    ],
]);
