<?php
include("admin-session-header.php");
require_once("../library/totp_helper.php");

$profileMsg = '';
$profileErr = '';
$pwdMsg = '';
$pwdErr = '';
$secMsg = '';
$secErr = '';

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
    } elseif ($action === 'update_username' && $isSuperAdmin) {
        $newUn = trim((string)($_POST['new_username'] ?? ''));
        $currPw = (string)($_POST['curr_pwd_un'] ?? '');
        $row = $db_class->fetchOnePrepared("SELECT users_login_username, users_login_password FROM admin WHERE admin_id = ? LIMIT 1", [$uid]);
        if (!$row || !DatabaseClass::verifyPassword($currPw, (string)$row['users_login_password'])) {
            $secErr = "Current password is incorrect.";
        } elseif (!preg_match('/^[a-zA-Z0-9_.-]{4,40}$/', $newUn)) {
            $secErr = "Username must be 4-40 characters (letters, digits, _, ., -).";
        } elseif (strcasecmp($newUn, (string)$row['users_login_username']) !== 0 && ff_is_staff_username_taken($db_class, $newUn)) {
            $secErr = "That username is already used by another staff account.";
        } else {
            $db_class->prepareAndExecute(
                "UPDATE admin SET users_login_username = ?, session_version = session_version + 1 WHERE admin_id = ?",
                [$newUn, $uid]
            );
            $_SESSION['ff_session_version'] = (int)($_SESSION['ff_session_version'] ?? 1) + 1;
            $secMsg = "Super Admin username updated to " . $newUn . ".";
        }
    } elseif ($action === 'generate_totp' && $isSuperAdmin) {
        $newSecret = ff_totp_generate_secret();
        $db_class->prepareAndExecute("UPDATE admin SET totp_secret = ?, totp_enabled = 0 WHERE admin_id = ?", [$newSecret, $uid]);
        $secMsg = "New Authenticator secret generated. Scan or enter it in your Authenticator app, then enter the 6-digit code below to enable 2FA.";
    } elseif ($action === 'enable_totp' && $isSuperAdmin) {
        $code = (string)($_POST['totp_code'] ?? '');
        $row = $db_class->fetchOnePrepared("SELECT totp_secret FROM admin WHERE admin_id = ? LIMIT 1", [$uid]);
        $secret = (string)($row['totp_secret'] ?? '');
        if ($secret === '' || !ff_totp_verify_code($secret, $code)) {
            $secErr = "Invalid 6-digit Authenticator code. Please try again.";
        } else {
            $db_class->prepareAndExecute("UPDATE admin SET totp_enabled = 1 WHERE admin_id = ?", [$uid]);
            $secMsg = "Two-Factor Authentication (2FA) is now ENABLED for Super Admin.";
        }
    } elseif ($action === 'disable_totp' && $isSuperAdmin) {
        $currPw = (string)($_POST['curr_pwd_2fa'] ?? '');
        $row = $db_class->fetchOnePrepared("SELECT users_login_password FROM admin WHERE admin_id = ? LIMIT 1", [$uid]);
        if (!$row || !DatabaseClass::verifyPassword($currPw, (string)$row['users_login_password'])) {
            $secErr = "Current password is incorrect.";
        } else {
            $db_class->prepareAndExecute("UPDATE admin SET totp_enabled = 0, totp_secret = NULL WHERE admin_id = ?", [$uid]);
            $secMsg = "Two-Factor Authentication (2FA) disabled.";
        }
    }
}

$admin = $db_class->fetchOnePrepared(
    "SELECT admin_id, users_contact_name, users_contact_mobileno, users_email_id, users_address, users_login_username, users_type, users_active_sts, users_created_date, totp_secret, totp_enabled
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

                            <?php if ($isSuperAdmin): ?>
                            <div class="ff-card mt-4">
                                <div class="ff-card-header">
                                    <h3 class="ff-card-title">Super Admin High Security (Private Username &amp; 2FA)</h3>
                                </div>
                                <?php if ($secMsg !== ''): ?><div class="ff-state ff-state-success mb-3"><?php echo htmlspecialchars($secMsg); ?></div><?php endif; ?>
                                <?php if ($secErr !== ''): ?><div class="ff-state ff-state-danger mb-3"><?php echo htmlspecialchars($secErr); ?></div><?php endif; ?>
                                <div class="ff-grid-2">
                                    <form method="post" action="profile.php">
                                        <input type="hidden" name="action" value="update_username">
                                        <div class="form-group mb-2">
                                            <label class="form-label fw-semibold">Private Super Admin Username</label>
                                            <input type="text" name="new_username" class="form-control" value="<?php echo htmlspecialchars((string)($admin['users_login_username'] ?? '')); ?>" required>
                                        </div>
                                        <div class="form-group mb-3">
                                            <label class="form-label fw-semibold">Current Password *</label>
                                            <input type="password" name="curr_pwd_un" class="form-control" required>
                                        </div>
                                        <button type="submit" class="ff-btn ff-btn-primary">Update Username</button>
                                    </form>

                                    <div>
                                        <?php
                                            $tEnabled = (int)($admin['totp_enabled'] ?? 0) === 1;
                                            $tSecret = (string)($admin['totp_secret'] ?? '');
                                            $tUri = $tSecret !== '' ? ff_totp_provisioning_uri('Devasena', (string)($admin['users_login_username'] ?? 'superadmin'), $tSecret) : '';
                                        ?>
                                        <div style="margin-bottom:10px; font-weight:600;">
                                            Authenticator 2FA Status:
                                            <span class="ff-badge <?= $tEnabled ? 'ff-badge-success' : 'ff-badge-warning' ?>"><?= $tEnabled ? 'Enabled' : 'Not Enabled' ?></span>
                                        </div>
                                        <?php if (!$tEnabled): ?>
                                            <form method="post" action="profile.php" style="margin-bottom:12px;">
                                                <input type="hidden" name="action" value="generate_totp">
                                                <button type="submit" class="ff-btn ff-btn-outline">Generate 2FA Secret</button>
                                            </form>
                                            <?php if ($tSecret !== ''): ?>
                                                <div style="background:var(--ff-bg); padding:10px; border-radius:8px; margin-bottom:10px; font-size:12px;">
                                                    <div><strong>Manual Secret Key:</strong> <code><?= htmlspecialchars($tSecret) ?></code></div>
                                                    <div style="margin-top:4px; word-break:break-all;"><strong>OTPAuth URI:</strong> <code><?= htmlspecialchars($tUri) ?></code></div>
                                                </div>
                                                <form method="post" action="profile.php">
                                                    <input type="hidden" name="action" value="enable_totp">
                                                    <div class="form-group mb-2">
                                                        <label class="form-label fw-semibold">Enter 6-Digit Code from Authenticator App</label>
                                                        <input type="text" name="totp_code" maxlength="6" class="form-control" placeholder="123456" required>
                                                    </div>
                                                    <button type="submit" class="ff-btn ff-btn-success">Verify &amp; Enable 2FA</button>
                                                </form>
                                            <?php endif; ?>
                                        <?php else: ?>
                                            <form method="post" action="profile.php">
                                                <input type="hidden" name="action" value="disable_totp">
                                                <div class="form-group mb-2">
                                                    <label class="form-label fw-semibold">Current Password to Disable 2FA</label>
                                                    <input type="password" name="curr_pwd_2fa" class="form-control" required>
                                                </div>
                                                <button type="submit" class="ff-btn ff-btn-outline" style="color:var(--ff-danger);">Disable 2FA</button>
                                            </form>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <?php include("footer.php"); ?>
</body>
</html>
