<?php
session_start();
require_once("../library/databaseclass.php");
require_once("../library/auth_scope.php");
require_once("../library/security_helper.php");
ff_send_no_cache_headers();
$db_class = new DatabaseClass();
$validation_class = new DataValidation_Class();
$privilege_class = new User_privilege();

if (!isset($_SESSION['partner_session']) || !ff_enforce_staff_idle_timeout(1800)) {
    header("Location: ../index.php?timeout=1");
    exit();
}

$uid = (int)$_SESSION['partner_session'];
$utype = "partner";
ff_ensure_must_change_password_columns($db_class);

$partnerRow = $db_class->fetchOnePrepared(
    "SELECT partner_id, contact_name, active_sts, must_change_password, session_version FROM partner WHERE partner_id = ? AND active_sts = 'Y' LIMIT 1",
    [$uid]
);
if ($partnerRow === null || (isset($_SESSION['ff_session_version']) && (int)$_SESSION['ff_session_version'] !== (int)$partnerRow['session_version'])) {
    ff_destroy_web_session();
    header("Location: ../index.php");
    exit();
}

$_SESSION['ff_session_version'] = (int)$partnerRow['session_version'];
$_SESSION['ff_display_name'] = (string)($partnerRow['contact_name'] ?? 'Partner');
$_SESSION['ff_role_label'] = 'Partner';
$pDists = $db_class->fetchAllPrepared(
    "SELECT DISTINCT d.name FROM branch b INNER JOIN districts d ON d.district_id = b.district_id WHERE b.partner_id = ? OR (b.created_by = 'partner' AND b.created_by_id = ?) ORDER BY d.name",
    [$uid, $uid]
);
$_SESSION['ff_district_label'] = count($pDists) > 0 ? implode(', ', array_column($pDists, 'name')) : 'No District';

$currentPage = basename($_SERVER['PHP_SELF'] ?? '');
if ((int)($partnerRow['must_change_password'] ?? 0) === 1 && !in_array($currentPage, ['change-password.php', 'logout.php'], true)) {
    header("Location: change-password.php?force_pwd=1");
    exit();
}
