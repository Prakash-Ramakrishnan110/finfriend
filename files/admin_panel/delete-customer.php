<?php
include("admin-session-header.php");

$cid = (int)($_REQUEST["customer_id"] ?? 0);
if ($cid <= 0) {
    ff_deny_access($db_class, $utype, $uid, 'Invalid customer ID.', 'customer', $cid);
}

$cust = $db_class->fetchOnePrepared("SELECT customer_id, branch_id, agent_id, name FROM customer WHERE customer_id = ? LIMIT 1", [$cid]);
if ($cust === null || !ff_can_access_customer($db_class, $utype, $uid, $admin_branch_id, $isSuperAdmin, $cust)) {
    ff_deny_access($db_class, $utype, $uid, 'Customer belongs to another branch.', 'customer', $cid);
}

$now = (new DateTime('now', new DateTimeZone('Asia/Kolkata')))->format('Y-m-d H:i:s');
$db_class->prepareAndExecute(
    "UPDATE customer SET active_sts = 'N', deleted_at = ? WHERE customer_id = ?",
    [$now, $cid]
);
ff_audit_log($db_class, $utype, $uid, 'customer_soft_deleted', 'customer', $cid, ['name' => (string)$cust['name']]);

header("Location: customer.php?status=" . urlencode("Customer deactivated (records preserved)."));
exit();
