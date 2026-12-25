<?php
include("admin-session-header.php");
ff_require_super_admin($isSuperAdmin, $db_class, $utype, $uid);
require_once("../library/password_reset_helper.php");

$statusMsg = '';
$alertType = 'success';
$resetLink = '';
$resetPartnerName = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reset_partner_id'])) {
    $pid = (int)$_POST['reset_partner_id'];
    $pRow = $db_class->fetchOnePrepared("SELECT partner_id, contact_name FROM partner WHERE partner_id = ? LIMIT 1", [$pid]);
    if ($pRow !== null) {
        $tok = ff_create_password_reset_token($db_class, 'partner', (int)$pRow['partner_id'], $utype, (int)$uid);
        $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
        $host = (string)($_SERVER['HTTP_HOST'] ?? 'devasena.fusionengine.in');
        $resetLink = $scheme . '://' . $host . '/partner_panel/reset-password.php?token=' . urlencode($tok);
        $resetPartnerName = (string)$pRow['contact_name'];
    }
}

if (isset($_GET['delete']) && $_GET['delete'] !== '') {
    $pidInt = $db_class->resolveHashedId('partner', 'partner_id', (string)$_GET['delete']);
    if ($pidInt > 0) {
        $db_class->prepareAndExecute("UPDATE partner SET active_sts = 'N' WHERE partner_id = ?", [$pidInt]);
        ff_audit_log($db_class, $utype, $uid, 'partner_deactivated', 'partner', $pidInt, []);
    }
    $statusMsg = "Partner deactivated.";
    $alertType = 'error';
} elseif (isset($_GET['act']) && $_GET['act'] !== '') {
    $pidInt = $db_class->resolveHashedId('partner', 'partner_id', (string)$_GET['act']);
    if ($pidInt > 0) {
        $db_class->prepareAndExecute("UPDATE partner SET active_sts = 'Y' WHERE partner_id = ?", [$pidInt]);
        ff_audit_log($db_class, $utype, $uid, 'partner_activated', 'partner', $pidInt, []);
    }
    $statusMsg = "Partner activated.";
} elseif (isset($_GET['status']) && $_GET['status'] !== '') {
    $statusMsg = (string)$_GET['status'];
}

$partners = $db_class->fetchAllPrepared(
    "SELECT partner_id, company_name, contact_name, contact_mobileno, login_username, active_sts, created_date
     FROM partner ORDER BY partner_id DESC"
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
                                    <h1>Partners</h1>
                                    <p>Create and manage Partner Portal accounts</p>
                                </div>
                                <a href="add-partner.php" class="ff-btn ff-btn-brand ff-btn-sm">
                                    <i class="fe fe-plus"></i> Add Partner
                                </a>
                            </div>

                            <?php if ($statusMsg !== ''): ?>
                                <div class="<?php echo $alertType === 'error' ? 'ff-state-error' : 'ff-state-success'; ?> mb-3">
                                    <i class="fe <?php echo $alertType === 'error' ? 'fe-alert-circle' : 'fe-check-circle'; ?>"></i>
                                    <?php echo htmlspecialchars($statusMsg); ?>
                                </div>
                            <?php endif; ?>

                            <?php if ($resetLink !== ''): ?>
                                <div class="ff-state ff-state-success mb-3">
                                    <strong>15-Minute Reset Link for <?php echo htmlspecialchars($resetPartnerName); ?>:</strong>
                                    <div style="margin-top:8px; display:flex; gap:8px; flex-wrap:wrap; align-items:center;">
                                        <input type="text" readonly value="<?php echo htmlspecialchars($resetLink); ?>" id="ffPartnerResetUrl" class="form-control" style="flex:1; min-width:220px;" onclick="this.select();">
                                        <button type="button" class="ff-btn ff-btn-primary ff-btn-sm" onclick="navigator.clipboard.writeText(document.getElementById('ffPartnerResetUrl').value); this.textContent='Copied!';">Copy Link</button>
                                    </div>
                                    <div style="font-size:12px; margin-top:6px;">Send this single-use link to the partner on WhatsApp. It expires in 15 minutes.</div>
                                </div>
                            <?php endif; ?>

                            <div class="ff-card">
                                <div class="ff-card-header">
                                    <h3 class="ff-card-title">All Partners (<?php echo count($partners); ?>)</h3>
                                </div>
                                <div class="ff-table-wrap">
                                    <table class="ff-table">
                                        <thead>
                                            <tr>
                                                <th>Company</th>
                                                <th>Contact Name</th>
                                                <th>Mobile</th>
                                                <th>Username</th>
                                                <th>Status</th>
                                                <th class="text-end">Action</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php if (empty($partners)): ?>
                                                <tr><td colspan="6" class="text-center text-muted py-4">No partners found. Click <strong>Add Partner</strong> to create one.</td></tr>
                                            <?php else: ?>
                                                <?php foreach ($partners as $p):
                                                    $pidHash = md5((string)$p['partner_id']);
                                                    $isActive = ($p['active_sts'] ?? '') === 'Y';
                                                ?>
                                                    <tr>
                                                        <td class="fw-semibold"><?php echo htmlspecialchars((string)$p['company_name']); ?></td>
                                                        <td><?php echo htmlspecialchars((string)$p['contact_name']); ?></td>
                                                        <td><?php echo htmlspecialchars((string)$p['contact_mobileno']); ?></td>
                                                        <td><?php echo htmlspecialchars((string)$p['login_username']); ?></td>
                                                        <td>
                                                            <span class="ff-badge <?php echo $isActive ? 'ff-badge-success' : 'ff-badge-danger'; ?>">
                                                                <?php echo $isActive ? 'Active' : 'Inactive'; ?>
                                                            </span>
                                                        </td>
                                                        <td class="text-end">
                                                            <form method="post" action="" style="display:inline; margin-right:6px;">
                                                                <input type="hidden" name="reset_partner_id" value="<?php echo (int)$p['partner_id']; ?>">
                                                                <button type="submit" class="ff-btn ff-btn-outline ff-btn-sm">Reset Password</button>
                                                            </form>
                                                            <?php if ($isActive): ?>
                                                                <a href="partner.php?delete=<?php echo $pidHash; ?>" class="ff-btn ff-btn-outline ff-btn-sm" onclick="return confirm('Deactivate this partner?');">Deactivate</a>
                                                            <?php else: ?>
                                                                <a href="partner.php?act=<?php echo $pidHash; ?>" class="ff-btn ff-btn-success ff-btn-sm" onclick="return confirm('Activate this partner?');">Activate</a>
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
