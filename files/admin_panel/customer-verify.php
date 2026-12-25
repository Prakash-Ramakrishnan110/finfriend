<?php
include("admin-session-header.php");

$lrid = (string)($_REQUEST["lrid"] ?? '');
$cid = (int)($_REQUEST["cid"] ?? 0);
$card = (string)($_REQUEST["card"] ?? '');
$status = (string)($_REQUEST["status"] ?? '');

if ($cid <= 0 || !in_array($status, ['Y', 'N', 'R'], true)) {
    ff_deny_access($db_class, $utype, $uid, 'Invalid verification parameters.', 'customer', $cid);
}

$cust = $db_class->fetchOnePrepared("SELECT customer_id, branch_id, agent_id FROM customer WHERE customer_id = ? LIMIT 1", [$cid]);
if ($cust === null || !ff_can_access_customer($db_class, $utype, $uid, $admin_branch_id, $isSuperAdmin, $cust)) {
    ff_deny_access($db_class, $utype, $uid, 'Customer belongs to another branch.', 'customer', $cid);
}

$colMap = [
    'aadhar' => 'aadhar_card_verification_status',
    'pan' => 'pan_verification_status',
    'bank' => 'bank_verification_status',
];
if (!isset($colMap[$card])) {
    ff_deny_access($db_class, $utype, $uid, 'Invalid KYC document type.', 'customer', $cid);
}

$col = $colMap[$card];
$db_class->prepareAndExecute("UPDATE customer SET {$col} = ? WHERE customer_id = ?", [$status, $cid]);
ff_audit_log($db_class, $utype, $uid, 'kyc_verification_updated', 'customer', $cid, ['card' => $card, 'status' => $status]);

header("Location: loan-request2.php?lrid=" . urlencode($lrid));
exit();
