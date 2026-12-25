<?php
include("admin-session-header.php");

$cid = (int)($_REQUEST["customer_id"] ?? 0);
$status = (string)($_REQUEST["status"] ?? '');

$cust = $db_class->fetchOnePrepared("SELECT customer_id, branch_id, agent_id FROM customer WHERE customer_id = ? LIMIT 1", [$cid]);
if ($cust === null || !ff_can_access_customer($db_class, $utype, $uid, $admin_branch_id, $isSuperAdmin, $cust)) {
    ff_deny_access($db_class, $utype, $uid, 'Customer belongs to another branch.', 'customer', $cid);
}

$primeVal = ($status === 'Prime') ? 'Y' : 'N';
$db_class->prepareAndExecute("UPDATE customer SET prime = ? WHERE customer_id = ?", [$primeVal, $cid]);
ff_audit_log($db_class, $utype, $uid, 'customer_prime_updated', 'customer', $cid, ['prime' => $primeVal]);

if ($primeVal === 'Y') {
    echo '<span style="background-color:green; color:white; padding:3px; font-size:10px;" onclick="change_to_p_np(' . $cid . ',\'Non\')">P</span>';
} else {
    echo '<span style="background-color:orange; color:white; padding:3px; font-size:10px;" onclick="change_to_p_np(' . $cid . ',\'Prime\')">NP</span>';
}
