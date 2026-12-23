<?php
include("admin-session-header.php");

$profileMsg = '';
$profileErr = '';

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $name = $validation_class->test_input(trim((string)($_POST['contact_name'] ?? '')));
    $company = $validation_class->test_input(trim((string)($_POST['company_name'] ?? '')));
    $mobile = $validation_class->test_input(trim((string)($_POST['contact_mobileno'] ?? '')));

    if ($name === '' || !preg_match("/^[0-9]{10}$/", $mobile)) {
        $profileErr = "Enter a valid contact name and 10-digit mobile number.";
    } else {
        $db_class->prepareAndExecute(
            "UPDATE partner SET contact_name = ?, company_name = ?, contact_mobileno = ? WHERE partner_id = ?",
            [$name, $company, $mobile, $uid]
        );
        $profileMsg = "Partner profile updated successfully.";
    }
}

$partner = $db_class->fetchOnePrepared(
    "SELECT partner_id, company_name, contact_name, contact_mobileno, login_username, active_sts, last_login_date, last_login_time
     FROM partner WHERE partner_id = ? LIMIT 1",
    [$uid]
);
$depStats = $db_class->fetchOnePrepared(
    "SELECT COUNT(*) AS batches, COALESCE(SUM(amount), 0) AS total_deposited FROM partner_investment WHERE partner_id = ?",
    [$uid]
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
                                    <h1>Partner Account &amp; Profile</h1>
                                    <p>Manage your partner profile, investment summary, and password</p>
                                </div>
                                <div class="d-flex gap-2">
                                    <a href="change-password.php" class="ff-btn ff-btn-outline ff-btn-sm"><i class="fe fe-lock"></i> Change Password</a>
                                    <a href="userwelcome.php" class="ff-btn ff-btn-primary ff-btn-sm">Dashboard</a>
                                </div>
                            </div>

                            <div class="ff-grid-2 mb-4">
                                <div class="ff-card">
                                    <div class="text-muted small fw-semibold">Total Capital Deposited</div>
                                    <div class="fs-2 fw-bold text-dark mt-1">₹<?php echo number_format((float)($depStats['total_deposited'] ?? 0), 2); ?></div>
                                </div>
                                <div class="ff-card">
                                    <div class="text-muted small fw-semibold">Deposit Batches</div>
                                    <div class="fs-2 fw-bold text-success mt-1"><?php echo (int)($depStats['batches'] ?? 0); ?></div>
                                </div>
                            </div>

                            <div class="ff-card" style="max-width: 760px;">
                                <div class="ff-card-header">
                                    <h3 class="ff-card-title">Partner Details</h3>
                                    <span class="ff-badge ff-badge-success">Active</span>
                                </div>

                                <?php if ($profileMsg !== ''): ?><div class="ff-state-success mb-3"><?php echo htmlspecialchars($profileMsg); ?></div><?php endif; ?>
                                <?php if ($profileErr !== ''): ?><div class="ff-state-error mb-3"><?php echo htmlspecialchars($profileErr); ?></div><?php endif; ?>

                                <form method="post" action="profile.php">
                                    <div class="ff-grid-2">
                                        <div class="form-group mb-3">
                                            <label class="form-label fw-semibold">Username</label>
                                            <input type="text" class="form-control bg-light" value="<?php echo htmlspecialchars((string)($partner['login_username'] ?? '')); ?>" readonly>
                                        </div>
                                        <div class="form-group mb-3">
                                            <label class="form-label fw-semibold">Company Name</label>
                                            <input type="text" name="company_name" class="form-control" value="<?php echo htmlspecialchars((string)($partner['company_name'] ?? 'FinFriend')); ?>">
                                        </div>
                                        <div class="form-group mb-3">
                                            <label class="form-label fw-semibold">Contact Name *</label>
                                            <input type="text" name="contact_name" class="form-control" value="<?php echo htmlspecialchars((string)($partner['contact_name'] ?? '')); ?>" required>
                                        </div>
                                        <div class="form-group mb-3">
                                            <label class="form-label fw-semibold">Mobile Number *</label>
                                            <input type="tel" name="contact_mobileno" maxlength="10" class="form-control" value="<?php echo htmlspecialchars((string)($partner['contact_mobileno'] ?? '')); ?>" required>
                                        </div>
                                    </div>

                                    <div class="d-flex justify-content-end gap-2 mt-3">
                                        <a href="userwelcome.php" class="ff-btn ff-btn-outline">Cancel</a>
                                        <button type="submit" class="ff-btn ff-btn-brand">Save Profile</button>
                                    </div>
                                </form>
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
