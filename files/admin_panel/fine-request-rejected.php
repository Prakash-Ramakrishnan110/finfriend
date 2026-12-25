<?php
include("admin-session-header.php");

$lsid = (int)($_REQUEST["lsid"] ?? 0);
$ls = $db_class->fetchOnePrepared("SELECT loan_schedule_id, branch_id FROM loan_schedule WHERE loan_schedule_id = ? LIMIT 1", [$lsid]);
if ($ls === null || (!$isSuperAdmin && (int)$ls['branch_id'] !== $admin_branch_id)) {
    ff_deny_access($db_class, $utype, $uid, 'Fine request belongs to another branch.', 'loan_schedule', $lsid);
}

$timezone = new DateTimeZone("Asia/Kolkata");
$date = new DateTime('now', $timezone);
$t = $date->format('H:i:s');
$d = $date->format('Y/m/d');

$db_class->prepareAndExecute(
    "UPDATE loan_schedule SET fine_request_status = 'Rejected', fine_approved_by = ?, fine_approved_by_id = ?, fine_approved_date = ?, fine_approved_time = ? WHERE loan_schedule_id = ?",
    [$utype, $uid, $d, $t, $lsid]
);
ff_audit_log($db_class, $utype, $uid, 'fine_request_rejected', 'loan_schedule', $lsid, []);

echo "<center><span style='color:red'>Fine Request Rejected</span></center>";
