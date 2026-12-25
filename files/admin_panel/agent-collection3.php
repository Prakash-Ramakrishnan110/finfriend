<?php
include("admin-session-header.php");

$aid = (string)($_REQUEST["aid"] ?? '');
$agentRow = $db_class->fetchOnePrepared("SELECT agent_id, branch_id FROM agent WHERE md5(agent_id) = ? LIMIT 1", [$aid]);
if ($agentRow === null || (!$isSuperAdmin && (int)$agentRow['branch_id'] !== $admin_branch_id)) {
    ff_deny_access($db_class, $utype, $uid, 'Agent belongs to another branch.', 'agent', $agentRow ? (int)$agentRow['agent_id'] : null);
}

$timezone = new DateTimeZone("Asia/Kolkata");
$date = new DateTime('now', $timezone);
$t = $date->format('H:i:s');
$d = $date->format('Y/m/d');

$db_class->prepareAndExecute(
    "UPDATE loan_collection SET collection_status = 'collected', collection_by = ?, collection_by_id = ?, collection_date = ?, collection_time = ? WHERE collection_status = 'paid' AND loan_paid_by_id = ? AND loan_paid_by = 'agent'",
    [$utype, $uid, $d, $t, (int)$agentRow['agent_id']]
);
ff_audit_log($db_class, $utype, $uid, 'agent_collection_received', 'agent', (int)$agentRow['agent_id'], []);

header("Location: agent-collection.php?status=" . urlencode("Amount Received!"));
exit();
