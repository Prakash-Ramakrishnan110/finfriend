<?php
include("admin-session-header.php");
require_once("../library/accounts_helper.php");
ff_ensure_accounts_schema($db_class);

$timezone = new DateTimeZone("Asia/Kolkata");
$date = new DateTime('now', $timezone);
$t = $date->format('H:i:s');
$d = $date->format('Y-m-d');

$lsid = (int)($_REQUEST["lsid"] ?? 0);
$fd = (int)($_REQUEST["fd"] ?? 0);
$fa = round((float)($_REQUEST["fa"] ?? 0), 2);
$ta = round((float)($_REQUEST["ta"] ?? 0), 2);
$pt = (string)($_REQUEST["pt"] ?? '');
$tid = (string)($_REQUEST["tid"] ?? '');
$notes = substr(trim((string)($_REQUEST["notes"] ?? '')), 0, 250);

$db_class->beginTransaction();
try {
    $sched = $db_class->fetchOnePrepared(
        "SELECT loan_id, customer_id, loan_requested_by, loan_requested_by_id, loan_disbursed_id, loan_payment_status FROM loan_schedule WHERE loan_schedule_id = ? LIMIT 1",
        [$lsid]
    );
    if ($sched === null) {
        throw new RuntimeException('Loan schedule not found.');
    }
    if (strtolower((string)$sched['loan_payment_status']) === 'paid') {
        $db_class->rollback();
        header("Location: collection.php?r=1");
        exit();
    }

    $db_class->prepareAndExecute(
        "UPDATE loan_schedule SET loan_payment_status = 'Paid', loan_payment_type = ?, fine_days = ?, loan_fine_amount = ?, total_amount = ?, loan_paid_date = ?, loan_paid_time = ?, loan_paid_by = ?, loan_paid_by_id = ?, content = ? WHERE loan_schedule_id = ?",
        [$pt, $fd, $fa, $ta, $d, $t, $utype, $uid, $notes, $lsid]
    );

    $ldid = (int)$sched['loan_disbursed_id'];
    $pending = $db_class->fetchOnePrepared(
        "SELECT loan_schedule_id FROM loan_schedule WHERE loan_disbursed_id = ? AND loan_payment_status = 'pending' LIMIT 1",
        [$ldid]
    );
    if ($pending === null) {
        $db_class->prepareAndExecute(
            "UPDATE loan_disbursed SET status = 'Paid' WHERE loan_disbursed_id = ?",
            [$ldid]
        );
    }

    $db_class->prepareAndExecute(
        "INSERT INTO loan_collection (loan_schedule_id, loan_id, customer_id, loan_requested_by, loan_request_by_id, loan_disbursed_id, loan_payment_status, loan_payment_type, fine_days, fine_amount, total_amount, loan_paid_date, loan_paid_time, loan_paid_by, loan_paid_by_id, collection_status, collection_by, collection_by_id, collection_date, collection_time, transaction_id, branch_id, notes) VALUES (?, ?, ?, ?, ?, ?, 'Paid', ?, ?, ?, ?, ?, ?, ?, ?, 'paid', ?, ?, ?, ?, ?, ?, ?)",
        [
            $lsid,
            $sched['loan_id'],
            $sched['customer_id'],
            $sched['loan_requested_by'],
            $sched['loan_requested_by_id'],
            $ldid,
            $pt,
            $fd,
            $fa,
            $ta,
            $d,
            $t,
            $utype,
            $uid,
            $utype,
            $uid,
            $d,
            $t,
            $tid,
            $agent_branch_id,
            $notes
        ]
    );

    $db_class->commit();

    require_once("../library/audit_helper.php");
    ff_audit_log($db_class, $utype, (int)$uid, 'payment_collected', 'loan_schedule', $lsid, ['amount' => $ta, 'mode' => $pt]);

    require_once("../library/NotificationService.php");
    $custRow = $db_class->fetchOnePrepared("SELECT name, mobileno FROM customer WHERE customer_id = ? LIMIT 1", [$sched['customer_id']]);
    if ($custRow !== null) {
        $notifier = new NotificationService($db_class);
        $notifier->queueNotification(
            (int)$sched['customer_id'],
            (string)$custRow['mobileno'],
            'payment_receipt',
            ['name' => (string)$custRow['name'], 'amount' => number_format($ta, 2, '.', ''), 'date' => $d],
            'payment_receipt:' . $lsid
        );
        if ($pending === null) {
            $notifier->queueNotification(
                (int)$sched['customer_id'],
                (string)$custRow['mobileno'],
                'loan_closed',
                ['name' => (string)$custRow['name'], 'loan_id' => (string)$sched['loan_id']],
                'loan_closed:' . $ldid
            );
        }
    }
} catch (Throwable $e) {
    $db_class->rollback();
    error_log('collection-confirm failed: ' . $e->getMessage());
    die('Unable to confirm collection. Please try again.');
}

header("Location: collection.php?r=1");
exit();
