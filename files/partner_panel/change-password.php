<?php
include("admin-session-header.php");

$current_pwd = '';
$new_pwd = '';
$confirm_pwd = '';

$current_pwdErr = '';
$new_pwdErr = '';
$confirm_pwdErr = '';

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $current_pwd = (string)($_POST["current_pwd"] ?? '');
    $new_pwd = (string)($_POST["new_pwd"] ?? '');
    $confirm_pwd = (string)($_POST["confirm_pwd"] ?? '');

    if (trim($current_pwd) === '') {
        $current_pwdErr = "Enter your current password";
    } else {
        $partnerRow = $db_class->fetchOnePrepared(
            "SELECT login_password FROM partner WHERE partner_id = ? AND active_sts = 'Y' LIMIT 1",
            [$uid]
        );
        if (!$partnerRow || !DatabaseClass::verifyPassword($current_pwd, (string)$partnerRow['login_password'])) {
            $current_pwdErr = "Current password is incorrect";
        }
    }

    if (trim($new_pwd) === '') {
        $new_pwdErr = "Enter new password";
    } elseif (strlen($new_pwd) < 6) {
        $new_pwdErr = "Password must be at least 6 characters";
    }

    if (trim($confirm_pwd) === '') {
        $confirm_pwdErr = "Enter confirm password";
    } elseif ($new_pwd !== $confirm_pwd) {
        $confirm_pwdErr = "Passwords do not match";
    }

    if ($current_pwdErr === '' && $new_pwdErr === '' && $confirm_pwdErr === '') {
        $hashed = DatabaseClass::hashPassword($new_pwd);
        $db_class->prepareAndExecute(
            "UPDATE partner SET login_password = ?, original_password = '', must_change_password = 0, session_version = session_version + 1 WHERE partner_id = ? AND active_sts = 'Y'",
            [$hashed, $uid]
        );
        $_SESSION['ff_session_version'] = (int)($_SESSION['ff_session_version'] ?? 1) + 1;
        header("Location: change-password.php?status=" . urlencode("Password successfully updated"));
        exit();
    }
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
                        <div class="ff-center-wrap" style="max-width: 560px; margin: 0 auto;">
                            <div class="ff-page-head">
                                <div>
                                    <h1>Change Password</h1>
                                    <p>Update your Partner Portal login password</p>
                                </div>
                                <a href="userwelcome.php" class="ff-btn ff-btn-outline ff-btn-sm">
                                    <i class="fe fe-arrow-left"></i> Dashboard
                                </a>
                            </div>

                            <?php if (isset($_GET['status']) && $_GET['status'] !== ''): ?>
                                <div class="ff-state-success mb-3">
                                    <i class="fe fe-check-circle"></i> <?php echo htmlspecialchars($_GET['status']); ?>
                                </div>
                            <?php endif; ?>

                            <div class="ff-card">
                                <div class="ff-card-header">
                                    <h3 class="ff-card-title">Security Credentials</h3>
                                </div>
                                <form method="post" action="change-password.php">
                                    <div class="form-group mb-3">
                                        <label class="form-label fw-semibold">Current Password <span class="text-danger">*</span></label>
                                        <input type="password" class="form-control" name="current_pwd" placeholder="Enter current password" required>
                                        <?php if ($current_pwdErr !== ''): ?><span class="text-danger small"><?php echo htmlspecialchars($current_pwdErr); ?></span><?php endif; ?>
                                    </div>

                                    <div class="form-group mb-3">
                                        <label class="form-label fw-semibold">New Password <span class="text-danger">*</span></label>
                                        <input type="password" class="form-control" name="new_pwd" minlength="6" placeholder="At least 6 characters" required>
                                        <?php if ($new_pwdErr !== ''): ?><span class="text-danger small"><?php echo htmlspecialchars($new_pwdErr); ?></span><?php endif; ?>
                                    </div>

                                    <div class="form-group mb-3">
                                        <label class="form-label fw-semibold">Confirm New Password <span class="text-danger">*</span></label>
                                        <input type="password" class="form-control" name="confirm_pwd" minlength="6" placeholder="Re-enter new password" required>
                                        <?php if ($confirm_pwdErr !== ''): ?><span class="text-danger small"><?php echo htmlspecialchars($confirm_pwdErr); ?></span><?php endif; ?>
                                    </div>

                                    <div class="d-flex justify-content-end gap-2 mt-4">
                                        <a href="userwelcome.php" class="ff-btn ff-btn-outline">Cancel</a>
                                        <button type="submit" class="ff-btn ff-btn-brand">
                                            <i class="fe fe-lock"></i> Update Password
                                        </button>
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
