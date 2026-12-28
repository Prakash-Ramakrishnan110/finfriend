<?php
include("admin-session-header.php");
require_once("../library/AppPushHelper.php");

$lrid = (string)($_REQUEST["lrid"] ?? '');
$lridInt = $db_class->resolveHashedId('loan_request', 'loan_request_id', $lrid);
$req = $lridInt > 0 ? $db_class->fetchOnePrepared(
    "SELECT loan_request_id, loan_id, customer_id, branch_id FROM loan_request WHERE loan_request_id = ? LIMIT 1",
    [$lridInt]
) : null;
if ($req === null || !ff_can_access_branch($db_class, $utype, (int)$uid, $admin_district_id, $isSuperAdmin, (int)$req['branch_id'])) {
    ff_deny_access($db_class, $utype, $uid, 'Loan request belongs to another district.', 'loan_request', $req ? (int)$req['loan_request_id'] : null);
}

$timezone = new DateTimeZone("Asia/Kolkata");
$date = new DateTime('now', $timezone);
$t = $date->format('H:i:s');
$d = $date->format('Y/m/d');

$db_class->prepareAndExecute(
    "UPDATE loan_request SET request_status = 'Rejected', reason = 'Admin', status_by = ?, status_by_id = ?, status_date = ?, status_time = ? WHERE loan_request_id = ?",
    [$utype, $uid, $d, $t, (int)$req['loan_request_id']]
);
$db_class->prepareAndExecute(
    "UPDATE loan SET loan_status = 'Re-Sales' WHERE loan_id = ?",
    [(int)$req['loan_id']]
);
ff_audit_log($db_class, $utype, $uid, 'loan_rejected', 'loan_request', (int)$req['loan_request_id'], ['loan_id' => (int)$req['loan_id']]);
if ((int)($req['customer_id'] ?? 0) > 0) {
    AppPushHelper::notifyCustomer(
        $db_class,
        (int)$req['customer_id'],
        'Loan Request Update',
        'Your loan request #' . (int)$req['loan_request_id'] . ' could not be approved at this time. Please contact your branch for details.',
        'loan',
        false
    );
}

header("Location: loan-request2.php?lrid=" . urlencode($lrid));
exit();
