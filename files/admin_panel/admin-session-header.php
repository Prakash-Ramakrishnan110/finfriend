<?php
session_start();
require_once("../library/databaseclass.php");
require_once("../library/auth_scope.php");
require_once("../library/security_helper.php");
ff_send_no_cache_headers();
$db_class = new DatabaseClass();
$validation_class = new DataValidation_Class();
$privilege_class = new User_privilege();

if (!isset($_SESSION['admin_session']) || !ff_enforce_staff_idle_timeout(1800)) {
    header("Location: ../index.php?timeout=1");
    exit();
}

$uid = (int)$_SESSION['admin_session'];
$utype = "admin";
ff_ensure_must_change_password_columns($db_class);

$adminRow = $db_class->fetchOnePrepared(
    "SELECT admin_id, users_contact_name, branch_id, district_id, users_type, users_active_sts, must_change_password, session_version FROM admin WHERE admin_id = ? AND users_active_sts = 'Y' LIMIT 1",
    [$uid]
);
if ($adminRow === null || (isset($_SESSION['ff_session_version']) && (int)$_SESSION['ff_session_version'] !== (int)$adminRow['session_version'])) {
    ff_destroy_web_session();
    header("Location: ../index.php");
    exit();
}

$admin_branch_id = (int)$adminRow['branch_id'];
$admin_district_id = (int)($adminRow['district_id'] ?? 0);
$adminRole = (string)$adminRow['users_type'];
$isSuperAdmin = (strcasecmp($adminRole, 'Super Admin') === 0);
if (!$isSuperAdmin && $admin_district_id <= 0 && $admin_branch_id > 0) {
    $bDist = $db_class->fetchOnePrepared("SELECT district_id FROM branch WHERE branch_id = ? LIMIT 1", [$admin_branch_id]);
    $admin_district_id = $bDist ? (int)$bDist['district_id'] : 0;
}
$admin_district_branch_ids = $isSuperAdmin ? [] : ff_admin_branch_ids($db_class, $uid, $admin_district_id, $admin_branch_id);
$admin_allowed_branch_ids = $admin_district_branch_ids;
$_SESSION['admin_branch_id'] = $admin_branch_id;
$_SESSION['admin_district_id'] = $admin_district_id;
$_SESSION['admin_role'] = $adminRole;
$_SESSION['ff_session_version'] = (int)$adminRow['session_version'];
$_SESSION['ff_display_name'] = (string)($adminRow['users_contact_name'] ?? 'Admin');
$_SESSION['ff_role_label'] = $isSuperAdmin ? 'Super Admin' : 'Admin';
if ($isSuperAdmin) {
    $_SESSION['ff_district_label'] = 'All Districts';
} else {
    $dRow = $admin_district_id > 0 ? $db_class->fetchOnePrepared("SELECT name FROM districts WHERE district_id = ? LIMIT 1", [$admin_district_id]) : null;
    $_SESSION['ff_district_label'] = $dRow ? (string)$dRow['name'] : ('Branch #' . $admin_branch_id);
}

$currentPage = basename($_SERVER['PHP_SELF'] ?? '');
if ((int)($adminRow['must_change_password'] ?? 0) === 1 && !in_array($currentPage, ['profile.php', 'logout.php'], true)) {
    header("Location: profile.php?force_pwd=1");
    exit();
}
