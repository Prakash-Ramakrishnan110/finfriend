<?php
session_start();
require_once("../library/databaseclass.php");
require_once("../library/auth_scope.php");
$db_class = new DatabaseClass();
$validation_class = new DataValidation_Class();
$privilege_class = new User_privilege();

if (!isset($_SESSION['admin_session'])) {
    header("Location: index.php");
    exit();
}

$uid = (int)$_SESSION['admin_session'];
$utype = "admin";
ff_ensure_must_change_password_columns($db_class);

$adminRow = $db_class->fetchOnePrepared(
    "SELECT admin_id, branch_id, district_id, users_type, users_active_sts, must_change_password FROM admin WHERE admin_id = ? AND users_active_sts = 'Y' LIMIT 1",
    [$uid]
);
if ($adminRow === null) {
    session_destroy();
    header("Location: index.php");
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
$admin_district_branch_ids = $isSuperAdmin ? [] : ff_district_branch_ids($db_class, $admin_district_id);
if (!$isSuperAdmin && count($admin_district_branch_ids) === 0 && $admin_branch_id > 0) {
    $admin_district_branch_ids = [$admin_branch_id];
}
$_SESSION['admin_branch_id'] = $admin_branch_id;
$_SESSION['admin_district_id'] = $admin_district_id;
$_SESSION['admin_role'] = $adminRole;

$currentPage = basename($_SERVER['PHP_SELF'] ?? '');
if ((int)($adminRow['must_change_password'] ?? 0) === 1 && !in_array($currentPage, ['profile.php', 'logout.php'], true)) {
    header("Location: profile.php?force_pwd=1");
    exit();
}
