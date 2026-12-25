<?php
include("admin-session-header.php");

$ownBranchIds = ff_partner_branch_ids($db_class, (int)$uid);
$statusMsg = '';
$alertType = 'success';

if (isset($_GET['delete']) && $_GET['delete'] !== '') {
    $adInt = $db_class->resolveHashedId('admin', 'admin_id', (string)$_GET['delete']);
    $targetRow = $adInt > 0 ? $db_class->fetchOnePrepared("SELECT admin_id, branch_id, users_type FROM admin WHERE admin_id = ? LIMIT 1", [$adInt]) : null;
    if ($targetRow === null || strcasecmp((string)$targetRow['users_type'], 'Admin') !== 0 || !in_array((int)$targetRow['branch_id'], $ownBranchIds, true)) {
        ff_deny_access($db_class, $utype, (int)$uid, 'Cannot deactivate Super Admin or an Admin outside your branches.', 'admin', $targetRow ? (int)$targetRow['admin_id'] : null);
    }
    $db_class->prepareAndExecute("UPDATE admin SET users_active_sts = 'N' WHERE admin_id = ?", [(int)$targetRow['admin_id']]);
    ff_audit_log($db_class, $utype, (int)$uid, 'branch_admin_deactivated', 'admin', (int)$targetRow['admin_id'], ['branch_id' => (int)$targetRow['branch_id']]);
    $statusMsg = "Branch Admin deactivated.";
    $alertType = 'error';
} elseif (isset($_GET['act']) && $_GET['act'] !== '') {
    $adInt = $db_class->resolveHashedId('admin', 'admin_id', (string)$_GET['act']);
    $targetRow = $adInt > 0 ? $db_class->fetchOnePrepared("SELECT admin_id, branch_id, users_type FROM admin WHERE admin_id = ? LIMIT 1", [$adInt]) : null;
    if ($targetRow === null || strcasecmp((string)$targetRow['users_type'], 'Admin') !== 0 || !in_array((int)$targetRow['branch_id'], $ownBranchIds, true)) {
        ff_deny_access($db_class, $utype, (int)$uid, 'Cannot activate Super Admin or an Admin outside your branches.', 'admin', $targetRow ? (int)$targetRow['admin_id'] : null);
    }
    $db_class->prepareAndExecute("UPDATE admin SET users_active_sts = 'Y' WHERE admin_id = ?", [(int)$targetRow['admin_id']]);
    ff_audit_log($db_class, $utype, (int)$uid, 'branch_admin_activated', 'admin', (int)$targetRow['admin_id'], ['branch_id' => (int)$targetRow['branch_id']]);
    $statusMsg = "Branch Admin activated.";
} elseif (isset($_GET['status']) && $_GET['status'] !== '') {
    $statusMsg = (string)$_GET['status'];
}

$admins = [];
if (count($ownBranchIds) > 0) {
    $ph = implode(',', array_fill(0, count($ownBranchIds), '?'));
    $admins = $db_class->fetchAllPrepared(
        "SELECT a.admin_id, a.users_contact_name, a.users_contact_mobileno, a.users_email_id, a.users_address, a.users_login_username, a.users_active_sts, a.users_type, b.name AS branch_name
         FROM admin a
         LEFT JOIN branch b ON b.branch_id = a.branch_id
         WHERE a.branch_id IN ($ph) AND a.users_type = 'Admin'
         ORDER BY a.admin_id DESC",
        $ownBranchIds
    );
}
?>
<!doctype html>
<html lang="en" dir="ltr">
<?php include("header.php"); ?>
<body class="app sidebar-mini ltr light-mode">

    <div id="global-loader">
        <img src="../assets/images/loader.svg" class="loader-img" alt="Loader">
    </div>

    <div class="page">
        <div class="page-main">
            <?php include("topbar.php"); ?>
            <?php include("sidebar.php"); ?>

            <div class="main-content app-content">
                <div class="side-app">
                    <div class="main-container container-fluid">
                        <div class="ff-center-wrap">
                            <div class="ff-page-head">
                                <div>
                                    <h1>Branch Admins</h1>
                                    <p>Manage administrator accounts across branches</p>
                                </div>
                                <a href="add-admin.php" class="ff-btn ff-btn-brand ff-btn-sm">
                                    <i class="fe fe-plus"></i> Add Admin
                                </a>
                            </div>

                            <?php if ($statusMsg !== ''): ?>
                                <div class="<?php echo $alertType === 'error' ? 'ff-state-error' : 'ff-state-success'; ?> mb-3">
                                    <i class="fe <?php echo $alertType === 'error' ? 'fe-alert-circle' : 'fe-check-circle'; ?>"></i>
                                    <?php echo htmlspecialchars($statusMsg); ?>
                                </div>
                            <?php endif; ?>

                            <div class="ff-card">
                                <div class="ff-card-header">
                                    <h3 class="ff-card-title">Admin Users (<?php echo count($admins); ?>)</h3>
                                </div>
                                <div class="ff-table-wrap">
                                    <table class="ff-table">
                                        <thead>
                                            <tr>
                                                <th>Name</th>
                                                <th>Mobile</th>
                                                <th>Email</th>
                                                <th>Username</th>
                                                <th>Role</th>
                                                <th>Status</th>
                                                <th class="text-end">Action</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php if (empty($admins)): ?>
                                                <tr><td colspan="7" class="text-center text-muted py-4">No admin users found.</td></tr>
                                            <?php else: ?>
                                                <?php foreach ($admins as $a):
                                                    $aidHash = md5((string)$a['admin_id']);
                                                    $isActive = ($a['users_active_sts'] ?? '') === 'Y';
                                                ?>
                                                    <tr>
                                                        <td class="fw-semibold"><?php echo htmlspecialchars((string)$a['users_contact_name']); ?></td>
                                                        <td><?php echo htmlspecialchars((string)$a['users_contact_mobileno']); ?></td>
                                                        <td><?php echo htmlspecialchars((string)$a['users_email_id']); ?></td>
                                                        <td><?php echo htmlspecialchars((string)$a['users_login_username']); ?></td>
                                                        <td><?php echo htmlspecialchars((string)($a['users_type'] ?: 'Admin')); ?></td>
                                                        <td>
                                                            <span class="ff-badge <?php echo $isActive ? 'ff-badge-success' : 'ff-badge-danger'; ?>">
                                                                <?php echo $isActive ? 'Active' : 'Inactive'; ?>
                                                            </span>
                                                        </td>
                                                        <td class="text-end">
                                                            <?php if ($isActive): ?>
                                                                <a href="admin.php?delete=<?php echo $aidHash; ?>" class="ff-btn ff-btn-outline ff-btn-sm" onclick="return confirm('Deactivate this admin?');">Deactivate</a>
                                                            <?php else: ?>
                                                                <a href="admin.php?act=<?php echo $aidHash; ?>" class="ff-btn ff-btn-success ff-btn-sm" onclick="return confirm('Activate this admin?');">Activate</a>
                                                            <?php endif; ?>
                                                        </td>
                                                    </tr>
                                                <?php endforeach; ?>
                                            <?php endif; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <?php include("footer.php"); ?>
</body>
</html>
