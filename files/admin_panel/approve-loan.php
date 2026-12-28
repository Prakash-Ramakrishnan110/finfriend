<?php
include("admin-session-header.php");
require_once("../library/LoanCalculator.php");

$lrid = (string)($_REQUEST["lrid"] ?? '');
$dt = (string)($_REQUEST["dt"] ?? '');
$rn = (string)($_REQUEST["rn"] ?? '');

$timezone = new DateTimeZone("Asia/Kolkata");
$date = new DateTime('now', $timezone);
$t = $date->format('H:i:s');
$d = $date->format('Y/m/d');

$db_class->beginTransaction();
try {
    $lridInt = $db_class->resolveHashedId('loan_request', 'loan_request_id', $lrid);
    $req = $lridInt > 0 ? $db_class->fetchOnePrepared(
        "SELECT loan_id, loan_request_id, customer_id, requested_by, requested_by_id, branch_id FROM loan_request WHERE loan_request_id = ? LIMIT 1",
        [$lridInt]
    ) : null;
    if ($req === null) {
        throw new RuntimeException('Loan request not found.');
    }
    if (!ff_can_access_branch($db_class, $utype, (int)$uid, $admin_district_id, $isSuperAdmin, (int)$req['branch_id'])) {
        $db_class->rollBack();
        ff_deny_access($db_class, $utype, $uid, 'Loan request belongs to another district.', 'loan_request', (int)$req['loan_request_id']);
    }

    $lid = $req['loan_id'];
    $loan_rid = $req['loan_request_id'];
    $cid = $req['customer_id'];
    $rb = $req['requested_by'];
    $rbid = $req['requested_by_id'];

    $db_class->prepareAndExecute(
        "UPDATE loan_request SET request_status = 'Approved', reason = 'Approved', status_by = ?, status_by_id = ?, status_date = ?, status_time = ? WHERE loan_request_id = ?",
        [$utype, $uid, $d, $t, $loan_rid]
    );

    $db_class->prepareAndExecute(
        "UPDATE loan SET loan_status = 'Sold' WHERE loan_id = ?",
        [$lid]
    );

    $da = LoanCalculator::DEFAULT_UNIT_AMOUNT;
    $reqBranchId = (int)$req['branch_id'] > 0 ? (int)$req['branch_id'] : $admin_branch_id;
    $db_class->prepareAndExecute(
        "INSERT INTO loan_disbursed (loan_request_id, loan_id, customer_id, requested_by, requested_by_id, disbursed_date, disbursed_time, disbursed_by, disbursed_by_id, status, disbursed_amount, branch_id, disbursed_type, reference_number) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'disbursed', ?, ?, ?, ?)",
        [$loan_rid, $lid, $cid, $rb, $rbid, $d, $t, $utype, $uid, $da, $reqBranchId, $dt, $rn]
    );
    $ldid = (int)$db_class->getPdo()->lastInsertId();

    $schedule = LoanCalculator::calculateSchedule($date->format('Y-m-d'));
    $zeroDate = '1970-01-01';
    $zeroTime = '00:00:00';
    foreach ($schedule as $item) {
        $dueDate = str_replace('-', '/', $item['due_date']);
        $db_class->prepareAndExecute(
            "INSERT INTO loan_schedule (
                loan_id, customer_id, loan_requested_id, loan_requested_by, loan_requested_by_id,
                loan_disbursed_id, loan_due_date, loan_payment_status, loan_due_amount,
                loan_payment_type, fine_days, loan_paid_date, loan_paid_time, loan_paid_by, loan_paid_by_id,
                content, content_date, content_time, content_by, content_by_id,
                fine_request_date, fine_request_time, fine_request_by, fine__request_by_id,
                fine_approved_date, fine_approved_time, fine_approved_by, fine_approved_by_id,
                fine_request_status, branch_id
             ) VALUES (
                ?, ?, ?, ?, ?,
                ?, ?, 'pending', ?,
                '', 0, ?, ?, '', 0,
                '', ?, ?, '', 0,
                ?, ?, '', 0,
                ?, ?, '', 0,
                '', ?
             )",
            [
                $lid, $cid, $loan_rid, $rb, $rbid,
                $ldid, $dueDate, $item['due_amount'],
                $zeroDate, $zeroTime,
                $zeroDate, $zeroTime,
                $zeroDate, $zeroTime,
                $zeroDate, $zeroTime,
                $reqBranchId,
            ]
        );
    }

    $db_class->commit();

    require_once("../library/audit_helper.php");
    ff_audit_log($db_class, $utype, (int)$uid, 'loan_approved_disbursed', 'loan_disbursed', $ldid, ['loan_id' => $lid, 'amount' => $da]);

    require_once("../library/NotificationService.php");
    require_once("../library/AppPushHelper.php");
    $custRow = $db_class->fetchOnePrepared("SELECT name, mobileno FROM customer WHERE customer_id = ? LIMIT 1", [$cid]);
    if ($custRow !== null) {
        $notifier = new NotificationService($db_class);
        $vars = ['name' => (string)$custRow['name'], 'loan_id' => (string)$lid, 'amount' => number_format($da, 2, '.', '')];
        $notifier->queueNotification((int)$cid, (string)$custRow['mobileno'], 'loan_approved', $vars, 'loan_approved:' . $loan_rid);
        $notifier->queueNotification((int)$cid, (string)$custRow['mobileno'], 'loan_disbursed', $vars, 'loan_disbursed:' . $ldid);
        AppPushHelper::notifyCustomer(
            $db_class,
            (int)$cid,
            'Loan Approved & Disbursed (₹' . number_format($da, 0) . ')',
            'Your loan #' . $lid . ' of ₹' . number_format($da, 2) . ' has been approved and disbursed. Check your Repayment Schedule in the Devasena app.',
            'loan'
        );
    }
} catch (Throwable $e) {
    $db_class->rollback();
    error_log('approve-loan failed: ' . $e->getMessage());
    die('Unable to approve loan. Please try again.');
}

header("Location: loan-request2.php?lrid=" . urlencode($lrid));
exit();
