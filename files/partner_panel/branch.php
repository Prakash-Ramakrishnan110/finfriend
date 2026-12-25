<?php
include("admin-session-header.php");

$statusMsg = '';
$alertType = 'success';

if (isset($_GET['delete']) && $_GET['delete'] !== '') {
    $bidInt = $db_class->resolveHashedId('branch', 'branch_id', (string)$_GET['delete']);
    $bRow = $bidInt > 0 ? $db_class->fetchOnePrepared("SELECT branch_id FROM branch WHERE branch_id = ? AND created_by = 'partner' AND created_by_id = ? LIMIT 1", [$bidInt, (int)$uid]) : null;
    if ($bRow === null) {
        ff_deny_access($db_class, $utype, (int)$uid, 'Branch belongs to another partner.', 'branch', null);
    }
    $db_class->prepareAndExecute("UPDATE branch SET active_sts = 'N' WHERE branch_id = ?", [(int)$bRow['branch_id']]);
    ff_audit_log($db_class, $utype, (int)$uid, 'branch_deactivated', 'branch', (int)$bRow['branch_id'], []);
    $statusMsg = "Branch deactivated.";
    $alertType = 'error';
} elseif (isset($_GET['act']) && $_GET['act'] !== '') {
    $bidInt = $db_class->resolveHashedId('branch', 'branch_id', (string)$_GET['act']);
    $bRow = $bidInt > 0 ? $db_class->fetchOnePrepared("SELECT branch_id FROM branch WHERE branch_id = ? AND created_by = 'partner' AND created_by_id = ? LIMIT 1", [$bidInt, (int)$uid]) : null;
    if ($bRow === null) {
        ff_deny_access($db_class, $utype, (int)$uid, 'Branch belongs to another partner.', 'branch', null);
    }
    $db_class->prepareAndExecute("UPDATE branch SET active_sts = 'Y' WHERE branch_id = ?", [(int)$bRow['branch_id']]);
    ff_audit_log($db_class, $utype, (int)$uid, 'branch_activated', 'branch', (int)$bRow['branch_id'], []);
    $statusMsg = "Branch activated.";
} elseif (isset($_GET['status']) && $_GET['status'] !== '') {
    $statusMsg = (string)$_GET['status'];
}

$branches = $db_class->fetchAllPrepared(
    "SELECT branch_id, name, mobileno, address, lat, log, photo, active_sts FROM branch WHERE created_by = 'partner' AND created_by_id = ? ORDER BY branch_id DESC",
    [(int)$uid]
);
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
                                    <h1>Branches</h1>
                                    <p>Manage branch locations, contacts, and operational status</p>
                                </div>
                                <a href="add-branch.php" class="ff-btn ff-btn-brand ff-btn-sm">
                                    <i class="fe fe-plus"></i> Add Branch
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
                                    <h3 class="ff-card-title">All Branches (<?php echo count($branches); ?>)</h3>
                                </div>
                                <div class="ff-table-wrap">
                                    <table class="ff-table">
                                        <thead>
                                            <tr>
                                                <th>Branch Name</th>
                                                <th>Phone</th>
                                                <th>Address</th>
                                                <th>Geo</th>
                                                <th>Photo</th>
                                                <th>Status</th>
                                                <th class="text-end">Actions</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php if (empty($branches)): ?>
                                                <tr><td colspan="7" class="text-center text-muted py-4">No branches found.</td></tr>
                                            <?php else: ?>
                                                <?php foreach ($branches as $b):
                                                    $bidHash = md5((string)$b['branch_id']);
                                                    $isActive = ($b['active_sts'] ?? '') === 'Y';
                                                    $photoPath = (string)($b['photo'] ?? '');
                                                    $hasPhoto = $photoPath !== '' && file_exists($photoPath);
                                                ?>
                                                    <tr>
                                                        <td class="fw-semibold"><?php echo htmlspecialchars((string)$b['name']); ?></td>
                                                        <td><?php echo htmlspecialchars((string)$b['mobileno']); ?></td>
                                                        <td><?php echo htmlspecialchars((string)$b['address']); ?></td>
                                                        <td class="small text-muted"><?php echo htmlspecialchars((string)$b['lat']); ?><br><?php echo htmlspecialchars((string)$b['log']); ?></td>
                                                        <td>
                                                            <?php if ($hasPhoto): ?>
                                                                <img src="<?php echo htmlspecialchars($photoPath); ?>" alt="Branch" style="width:48px; height:48px; border-radius:8px; object-fit:cover; border:1px solid var(--ff-border);">
                                                            <?php else: ?>
                                                                <span class="text-muted small">No Photo</span>
                                                            <?php endif; ?>
                                                        </td>
                                                        <td>
                                                            <span class="ff-badge <?php echo $isActive ? 'ff-badge-success' : 'ff-badge-danger'; ?>">
                                                                <?php echo $isActive ? 'Active' : 'Inactive'; ?>
                                                            </span>
                                                        </td>
                                                        <td class="text-end">
                                                            <div class="d-inline-flex gap-2">
                                                                <a href="edit-branch.php?bid=<?php echo $bidHash; ?>" class="ff-btn ff-btn-outline ff-btn-sm">
                                                                    <i class="fe fe-edit-2"></i> Edit
                                                                </a>
                                                                <?php if ($isActive): ?>
                                                                    <a href="branch.php?delete=<?php echo $bidHash; ?>" class="ff-btn ff-btn-outline ff-btn-sm" onclick="return confirm('Deactivate this branch?');">
                                                                        Deactivate
                                                                    </a>
                                                                <?php else: ?>
                                                                    <a href="branch.php?act=<?php echo $bidHash; ?>" class="ff-btn ff-btn-success ff-btn-sm" onclick="return confirm('Activate this branch?');">
                                                                        Activate
                                                                    </a>
                                                                <?php endif; ?>
                                                            </div>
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
