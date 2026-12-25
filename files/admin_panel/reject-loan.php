<?php
include("admin-session-header.php");

$lrid = (string)($_REQUEST["lrid"] ?? '');
$req = $db_class->fetchOnePrepared(
    "SELECT loan_request_id, loan_id, branch_id FROM loan_request WHERE md5(loan_request_id) = ? LIMIT 1",
    [$lrid]
);
if ($req === null || (!$isSuperAdmin && (int)$req['branch_id'] !== $admin_branch_id)) {
    ff_deny_access($db_class, $utype, $uid, 'Loan request belongs to another branch.', 'loan_request', $req ? (int)$req['loan_request_id'] : null);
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

header("Location: loan-request2.php?lrid=" . urlencode($lrid));
exit();
