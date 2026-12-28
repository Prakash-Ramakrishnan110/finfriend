<?php
include("admin-session-header.php");
require_once("../library/AppPushHelper.php");

$lsid = (int)($_REQUEST["lsid"] ?? 0);
$lrid = trim((string)($_REQUEST["lrid"] ?? ''));
if ($lsid <= 0 && $lrid !== '') {
    $lsid = $db_class->resolveHashedId('loan_schedule', 'loan_schedule_id', $lrid);
}
$aa = round((float)($_REQUEST["aa"] ?? 0), 2);

$ls = $db_class->fetchOnePrepared("SELECT loan_schedule_id, customer_id, branch_id, loan_due_amount FROM loan_schedule WHERE loan_schedule_id = ? LIMIT 1", [$lsid]);
if ($ls === null || !ff_can_access_branch($db_class, $utype, (int)$uid, $admin_district_id, $isSuperAdmin, (int)$ls['branch_id'])) {
    ff_deny_access($db_class, $utype, $uid, 'Fine request belongs to another district.', 'loan_schedule', $lsid);
}
$minTotal = (float)($ls['loan_due_amount'] ?? 2500);
if ($aa < $minTotal) {
    $aa = $minTotal;
}

$timezone = new DateTimeZone("Asia/Kolkata");
$date = new DateTime('now', $timezone);
$t = $date->format('H:i:s');
$d = $date->format('Y/m/d');

$db_class->prepareAndExecute(
    "UPDATE loan_schedule SET fine_approved_amount = ?, fine_request_status = 'Approved', fine_approved_by = ?, fine_approved_by_id = ?, fine_approved_date = ?, fine_approved_time = ? WHERE loan_schedule_id = ?",
    [$aa, $utype, $uid, $d, $t, $lsid]
);
ff_audit_log($db_class, $utype, $uid, 'fine_request_approved', 'loan_schedule', $lsid, ['approved_amount' => $aa]);
if ((int)($ls['customer_id'] ?? 0) > 0) {
    AppPushHelper::notifyCustomer(
        $db_class,
        (int)$ls['customer_id'],
        'Fine Reduction Approved',
        'Your late fine reduction request was approved. Updated total payable for installment #' . $lsid . ' is ₹' . number_format($aa, 2) . '.',
        'payment',
        false
    );
}

if ($lrid !== '') {
    header("Location: fine-request2.php?lrid=" . urlencode($lrid) . "&r=1");
    exit();
}
echo "<center><span style='color:green'>Fine Request Approved</span></center>";
