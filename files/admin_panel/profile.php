<?php
include("admin-session-header.php");

$profileMsg = '';
$profileErr = '';
$pwdMsg = '';
$pwdErr = '';

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $action = (string)($_POST['action'] ?? '');

    if ($action === 'update_profile') {
        $name = $validation_class->test_input(trim((string)($_POST['name'] ?? '')));
        $mobile = $validation_class->test_input(trim((string)($_POST['mobile'] ?? '')));
        $email = $validation_class->test_input(trim((string)($_POST['email'] ?? '')));
        $address = $validation_class->test_input(trim((string)($_POST['address'] ?? '')));

        if ($name === '' || !preg_match("/^[0-9]{10}$/", $mobile)) {
            $profileErr = "Enter a valid name and 10-digit mobile number.";
        } else {
            $db_class->prepareAndExecute(
                "UPDATE admin SET users_contact_name = ?, users_contact_mobileno = ?, users_email_id = ?, users_address = ? WHERE admin_id = ?",
                [$name, $mobile, $email, $address, $uid]
            );
            $profileMsg = "Profile updated successfully.";
        }
    } elseif ($action === 'change_password') {
        $curr = (string)($_POST['current_pwd'] ?? '');
        $new = (string)($_POST['new_pwd'] ?? '');
        $conf = (string)($_POST['confirm_pwd'] ?? '');

        $row = $db_class->fetchOnePrepared("SELECT users_login_password FROM admin WHERE admin_id = ? LIMIT 1", [$uid]);
        if (!$row || !DatabaseClass::verifyPassword($curr, (string)$row['users_login_password'])) {
            $pwdErr = "Current password is incorrect.";
        } elseif (strlen($new) < 6) {
            $pwdErr = "New password must be at least 6 characters.";
        } elseif ($new !== $conf) {
            $pwdErr = "New password and confirmation do not match.";
        } else {
            $hash = DatabaseClass::hashPassword($new);
            $db_class->prepareAndExecute(
                "UPDATE admin SET users_login_password = ?, users_original_password = '', must_change_password = 0, session_version = session_version + 1 WHERE admin_id = ?",
                [$hash, $uid]
            );
            $_SESSION['ff_session_version'] = (int)($_SESSION['ff_session_version'] ?? 1) + 1;
            $pwdMsg = "Password updated successfully.";
        }
    }
}

$admin = $db_class->fetchOnePrepared(
    "SELECT admin_id, users_contact_name, users_contact_mobileno, users_email_id, users_address, users_login_username, users_type, users_active_sts, users_created_date
     FROM admin WHERE admin_id = ? LIMIT 1",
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
                                    <h1>My Account &amp; Profile</h1>
                                    <p>Manage your administrator profile and login credentials</p>
                                </div>
                                <a href="userwelcome.php" class="ff-btn ff-btn-outline ff-btn-sm"><i class="fe fe-arrow-left"></i> Dashboard</a>
                            </div>

                            <div class="ff-grid-2">
                                <div class="ff-card">
                                    <div class="ff-card-header">
                                        <h3 class="ff-card-title">Admin Profile</h3>
                                        <span class="ff-badge ff-badge-success"><?php echo htmlspecialchars((string)($admin['users_type'] ?? 'Admin')); ?></span>
                                    </div>

                                    <?php if ($profileMsg !== ''): ?><div class="ff-state-success mb-3"><?php echo htmlspecialchars($profileMsg); ?></div><?php endif; ?>
                                    <?php if ($profileErr !== ''): ?><div class="ff-state-error mb-3"><?php echo htmlspecialchars($profileErr); ?></div><?php endif; ?>

                                    <form method="post" action="profile.php">
                                        <input type="hidden" name="action" value="update_profile">
                                        <div class="form-group mb-3">
                                            <label class="form-label fw-semibold">Username</label>
                                            <input type="text" class="form-control bg-light" value="<?php echo htmlspecialchars((string)($admin['users_login_username'] ?? '')); ?>" readonly>
                                        </div>
                                        <div class="form-group mb-3">
                                            <label class="form-label fw-semibold">Full Name *</label>
                                            <input type="text" name="name" class="form-control" value="<?php echo htmlspecialchars((string)($admin['users_contact_name'] ?? '')); ?>" required>
                                        </div>
                                        <div class="form-group mb-3">
                                            <label class="form-label fw-semibold">Mobile Number *</label>
                                            <input type="tel" name="mobile" maxlength="10" class="form-control" value="<?php echo htmlspecialchars((string)($admin['users_contact_mobileno'] ?? '')); ?>" required>
                                        </div>
                                        <div class="form-group mb-3">
                                            <label class="form-label fw-semibold">Email</label>
                                            <input type="email" name="email" class="form-control" value="<?php echo htmlspecialchars((string)($admin['users_email_id'] ?? '')); ?>">
                                        </div>
                                        <div class="form-group mb-3">
                                            <label class="form-label fw-semibold">Address</label>
                                            <input type="text" name="address" class="form-control" value="<?php echo htmlspecialchars((string)($admin['users_address'] ?? '')); ?>">
                                        </div>
                                        <div class="d-flex justify-content-end mt-3">
                                            <button type="submit" class="ff-btn ff-btn-primary">Save Profile</button>
                                        </div>
                                    </form>
                                </div>

                                <div class="ff-card">
                                    <div class="ff-card-header">
                                        <h3 class="ff-card-title">Change Password</h3>
                                    </div>

                                    <?php if ($pwdMsg !== ''): ?><div class="ff-state-success mb-3"><?php echo htmlspecialchars($pwdMsg); ?></div><?php endif; ?>
                                    <?php if ($pwdErr !== ''): ?><div class="ff-state-error mb-3"><?php echo htmlspecialchars($pwdErr); ?></div><?php endif; ?>

                                    <form method="post" action="profile.php">
                                        <input type="hidden" name="action" value="change_password">
                                        <div class="form-group mb-3">
                                            <label class="form-label fw-semibold">Current Password *</label>
                                            <input type="password" name="current_pwd" class="form-control" required>
                                        </div>
                                        <div class="form-group mb-3">
                                            <label class="form-label fw-semibold">New Password *</label>
                                            <input type="password" name="new_pwd" minlength="6" class="form-control" required>
                                        </div>
                                        <div class="form-group mb-3">
                                            <label class="form-label fw-semibold">Confirm New Password *</label>
                                            <input type="password" name="confirm_pwd" minlength="6" class="form-control" required>
                                        </div>
                                        <div class="d-flex justify-content-end mt-3">
                                            <button type="submit" class="ff-btn ff-btn-brand">Update Password</button>
                                        </div>
                                    </form>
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
