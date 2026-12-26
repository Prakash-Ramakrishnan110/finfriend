<?php
session_start();
require_once("../library/databaseclass.php");
require_once("../library/auth_scope.php");
require_once("../library/security_helper.php");
ff_send_no_cache_headers();
$db_class = new DatabaseClass();
$validation_class = new DataValidation_Class();
$privilege_class = new User_privilege();

if (!isset($_SESSION['agent_session']) || !ff_enforce_staff_idle_timeout(1800)) {
    header("Location: ../index.php?timeout=1");
    exit();
}

$uid = (int)$_SESSION['agent_session'];
$agent_branch_id = (int)($_SESSION['agent_branch_id'] ?? 0);
$utype = "agent";
ff_ensure_must_change_password_columns($db_class);

$agentRow = $db_class->fetchOnePrepared(
    "SELECT agent_id, name, branch_id, active_sts, must_change_password, session_version FROM agent WHERE agent_id = ? AND active_sts = 'Y' LIMIT 1",
    [$uid]
);
if ($agentRow === null || (isset($_SESSION['ff_session_version']) && (int)$_SESSION['ff_session_version'] !== (int)$agentRow['session_version'])) {
    ff_destroy_web_session();
    header("Location: ../index.php");
    exit();
}

$agent_branch_id = (int)$agentRow['branch_id'];
$_SESSION['agent_branch_id'] = $agent_branch_id;
$_SESSION['ff_session_version'] = (int)$agentRow['session_version'];
$_SESSION['ff_display_name'] = (string)($agentRow['name'] ?? 'Agent');
$_SESSION['ff_role_label'] = 'Agent';
$aDist = $db_class->fetchOnePrepared("SELECT d.name FROM branch b LEFT JOIN districts d ON d.district_id = b.district_id WHERE b.branch_id = ? LIMIT 1", [$agent_branch_id]);
$_SESSION['ff_district_label'] = $aDist && !empty($aDist['name']) ? (string)$aDist['name'] : ('Branch #' . $agent_branch_id);

$currentPage = basename($_SERVER['PHP_SELF'] ?? '');
if ((int)($agentRow['must_change_password'] ?? 0) === 1 && !in_array($currentPage, ['change-password.php', 'logout.php'], true)) {
    header("Location: change-password.php?force_pwd=1");
    exit();
}
