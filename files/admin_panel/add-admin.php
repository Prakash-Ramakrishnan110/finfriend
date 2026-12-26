<?php
include("admin-session-header.php");
ff_require_super_admin($isSuperAdmin, $db_class, $utype, $uid);

$districts = $db_class->fetchAllPrepared("SELECT district_id, name FROM districts WHERE active_sts = 'Y' ORDER BY name ASC");
$districtId = (int)($_POST['district_id'] ?? 0);
$districtErr = '';

$clientname = '';
$mobileno = '';
$emailid = '';
$address = '';
$un = '';
$ut = 'Admin';

$clientnameErr = '';
$mobilenoErr = '';
$emailidErr = '';
$addressErr = '';
$unErr = '';
$pwdErr = '';
$utErr = '';

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    if (empty($_POST["clientname"])) {
        $clientnameErr = "Enter the name";
    } else {
        $clientname = $validation_class->test_input(trim($_POST["clientname"]));
        if (!preg_match("/^[a-zA-Z-' ]*$/", $clientname)) {
            $clientnameErr = "Only letters and spaces allowed";
        }
    }

    if (empty($_POST["mobileno"])) {
        $mobilenoErr = "Enter the mobile number";
    } else {
        $mobileno = $validation_class->test_input(trim($_POST["mobileno"]));
        $dupMob = $db_class->fetchOnePrepared(
            "SELECT admin_id FROM admin WHERE users_contact_mobileno = ? AND users_active_sts = 'Y' LIMIT 1",
            [$mobileno]
        );
        if ($dupMob) {
            $mobilenoErr = "Mobile number already exists";
        }
    }

    if (empty($_POST["emailid"])) {
        $emailidErr = "Enter the email address";
    } else {
        $emailid = $validation_class->test_input(trim($_POST["emailid"]));
    }

    if (empty($_POST["address"])) {
        $addressErr = "Enter the address";
    } else {
        $address = $validation_class->test_input(trim($_POST["address"]));
    }

    if (empty($_POST["un"])) {
        $unErr = "Enter username";
    } else {
        $un = $validation_class->test_input(trim($_POST["un"]));
        $dupUser = $db_class->fetchOnePrepared(
            "SELECT admin_id FROM admin WHERE users_login_username = ? LIMIT 1",
            [$un]
        );
        if ($dupUser) {
            $unErr = "Username already exists";
        }
    }

    $pwd = (string)($_POST["pwd"] ?? '');
    if (trim($pwd) === '') {
        $pwdErr = "Enter the password";
    } elseif (strlen($pwd) < 6) {
        $pwdErr = "Password must be at least 6 characters";
    }

    if (empty($_POST["ut"])) {
        $utErr = "Choose user type";
    } else {
        $ut = $validation_class->test_input(trim($_POST["ut"]));
    }

    if (strcasecmp($ut, 'Super Admin') !== 0 && $districtId <= 0) {
        $districtErr = "Choose a District";
    }

    if ($clientnameErr === '' && $mobilenoErr === '' && $emailidErr === '' && $addressErr === '' && $unErr === '' && $pwdErr === '' && $utErr === '' && $districtErr === '') {
        $timezone = new DateTimeZone("Asia/Kolkata");
        $date = new DateTime("now", $timezone);
        $t = $date->format('H:i:s');
        $d = $date->format("Y-m-d");
        $pwdHash = DatabaseClass::hashPassword($pwd);
        $firstBranch = 0;
        if (strcasecmp($ut, 'Super Admin') !== 0) {
            $bRow = $db_class->fetchOnePrepared("SELECT branch_id FROM branch WHERE district_id = ? ORDER BY branch_id ASC LIMIT 1", [$districtId]);
            $firstBranch = $bRow ? (int)$bRow['branch_id'] : 0;
        } else {
            $districtId = 0;
        }

        $db_class->prepareAndExecute(
            "INSERT INTO admin (
                users_company_id, users_company_name, users_contact_name, users_contact_mobileno,
                users_login_username, users_login_password, must_change_password, users_profile_photo, users_active_sts,
                users_created_date, users_created_time, users_created_by, users_created_by_id,
                users_edited_date, users_edited_time, users_edited_by, users_edited_by_id,
                users_original_password, users_last_login_date, users_last_login_time,
                users_email_id, users_address, users_type, branch_id, district_id
             ) VALUES (
                1, 'Devasena', ?, ?,
                ?, ?, 1, '', 'Y',
                ?, ?, ?, ?,
                ?, ?, ?, ?,
                '', ?, ?,
                ?, ?, ?, ?, ?
             )",
            [
                $clientname, $mobileno,
                $un, $pwdHash,
                $d, $t, $utype, $uid,
                $d, $t, $utype, $uid,
                $d, $t,
                $emailid, $address, $ut, $firstBranch, $districtId
            ]
        );
        $newAdmId = (int)$db_class->lastInsertId();
        ff_audit_log($db_class, $utype, (int)$uid, 'admin_created', 'admin', $newAdmId, ['role' => $ut, 'district_id' => $districtId]);

        header("Location: admin.php?status=" . urlencode("Admin Created - " . $clientname));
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
                        <div class="ff-center-wrap" style="max-width: 780px; margin: 0 auto;">
                            <div class="ff-page-head">
                                <div>
                                    <h1>Create Admin</h1>
                                    <p>Add a new administrator account for the Devasena Admin Portal</p>
                                </div>
                                <a href="admin.php" class="ff-btn ff-btn-outline ff-btn-sm">
                                    <i class="fe fe-arrow-left"></i> Back to Admins
                                </a>
                            </div>

                            <div class="ff-card">
                                <div class="ff-card-header">
                                    <h3 class="ff-card-title">Admin User Details</h3>
                                </div>
                                <form method="post" action="add-admin.php" autocomplete="off">
                                    <div class="ff-grid-2">
                                        <div class="form-group mb-3">
                                            <label class="form-label fw-semibold">Full Name <span class="text-danger">*</span></label>
                                            <input type="text" class="form-control" name="clientname" value="<?php echo htmlspecialchars($clientname); ?>" placeholder="Enter full name" required>
                                            <?php if ($clientnameErr !== ''): ?><span class="text-danger small"><?php echo htmlspecialchars($clientnameErr); ?></span><?php endif; ?>
                                        </div>

                                        <div class="form-group mb-3">
                                            <label class="form-label fw-semibold">Mobile Number <span class="text-danger">*</span></label>
                                            <input type="tel" class="form-control" name="mobileno" maxlength="10" value="<?php echo htmlspecialchars($mobileno); ?>" placeholder="10-digit mobile number" required>
                                            <?php if ($mobilenoErr !== ''): ?><span class="text-danger small"><?php echo htmlspecialchars($mobilenoErr); ?></span><?php endif; ?>
                                        </div>
                                    </div>

                                    <div class="ff-grid-2">
                                        <div class="form-group mb-3">
                                            <label class="form-label fw-semibold">Email Address <span class="text-danger">*</span></label>
                                            <input type="email" class="form-control" name="emailid" value="<?php echo htmlspecialchars($emailid); ?>" placeholder="email@example.com" required>
                                            <?php if ($emailidErr !== ''): ?><span class="text-danger small"><?php echo htmlspecialchars($emailidErr); ?></span><?php endif; ?>
                                        </div>

                                        <div class="form-group mb-3">
                                            <label class="form-label fw-semibold">User Type <span class="text-danger">*</span></label>
                                            <select class="form-control form-select" name="ut" required>
                                                <option value="Admin" <?php echo $ut === 'Admin' ? 'selected' : ''; ?>>Admin</option>
                                                <option value="Super Admin" <?php echo $ut === 'Super Admin' ? 'selected' : ''; ?>>Super Admin</option>
                                            </select>
                                            <?php if ($utErr !== ''): ?><span class="text-danger small"><?php echo htmlspecialchars($utErr); ?></span><?php endif; ?>
                                        </div>
                                    </div>

                                    <div class="ff-grid-2">
                                        <div class="form-group mb-3">
                                            <label class="form-label fw-semibold">District (for District Admin)</label>
                                            <select class="form-select" name="district_id">
                                                <option value="0">-- None (Super Admin only) --</option>
                                                <?php foreach ($districts as $dist): ?>
                                                    <option value="<?= (int)$dist['district_id'] ?>" <?= $districtId === (int)$dist['district_id'] ? 'selected' : '' ?>><?= htmlspecialchars((string)$dist['name']) ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                            <?php if ($districtErr !== ''): ?><span class="text-danger small"><?php echo htmlspecialchars($districtErr); ?></span><?php endif; ?>
                                        </div>
                                        <div class="form-group mb-3">
                                            <label class="form-label fw-semibold">Address <span class="text-danger">*</span></label>
                                            <input type="text" class="form-control" name="address" value="<?php echo htmlspecialchars($address); ?>" placeholder="Enter address" required>
                                            <?php if ($addressErr !== ''): ?><span class="text-danger small"><?php echo htmlspecialchars($addressErr); ?></span><?php endif; ?>
                                        </div>
                                    </div>

                                    <div class="ff-grid-2">
                                        <div class="form-group mb-3">
                                            <label class="form-label fw-semibold">Username <span class="text-danger">*</span></label>
                                            <input type="text" class="form-control" name="un" autocomplete="off" readonly onfocus="this.removeAttribute('readonly');" value="<?php echo htmlspecialchars($un); ?>" placeholder="Login username" required>
                                            <?php if ($unErr !== ''): ?><span class="text-danger small"><?php echo htmlspecialchars($unErr); ?></span><?php endif; ?>
                                        </div>

                                        <div class="form-group mb-3">
                                            <label class="form-label fw-semibold">Password <span class="text-danger">*</span></label>
                                            <input type="password" class="form-control" name="pwd" autocomplete="new-password" readonly onfocus="this.removeAttribute('readonly');" minlength="6" placeholder="At least 6 characters" required>
                                            <?php if ($pwdErr !== ''): ?><span class="text-danger small"><?php echo htmlspecialchars($pwdErr); ?></span><?php endif; ?>
                                        </div>
                                    </div>

                                    <div class="d-flex justify-content-end gap-2 mt-4">
                                        <a href="admin.php" class="ff-btn ff-btn-outline">Cancel</a>
                                        <button type="submit" class="ff-btn ff-btn-primary">
                                            <i class="fe fe-user-plus"></i> Create Admin User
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
