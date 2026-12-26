<?php
include("admin-session-header.php");
ff_require_super_admin($isSuperAdmin, $db_class, $utype, $uid);

[$bScopeSql, $bScopeParams] = ff_branch_scope_clause('branch_id', $isSuperAdmin, $admin_district_branch_ids);
$allowedBranches = $db_class->fetchAllPrepared(
    "SELECT branch_id, name FROM branch WHERE active_sts = 'Y' AND {$bScopeSql} ORDER BY name ASC",
    $bScopeParams
);
$assignBranchId = (int)($_POST['branch_id'] ?? 0);

$company_name = 'Devasena';
$contact_name = '';
$mobileno = '';
$username = '';

$companyErr = '';
$nameErr = '';
$mobileErr = '';
$usernameErr = '';
$pwdErr = '';

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $company_name = $validation_class->test_input(trim((string)($_POST["company_name"] ?? 'Devasena')));
    $contact_name = $validation_class->test_input(trim((string)($_POST["contact_name"] ?? '')));
    $mobileno = $validation_class->test_input(trim((string)($_POST["mobileno"] ?? '')));
    $username = $validation_class->test_input(trim((string)($_POST["username"] ?? '')));
    $pwd = (string)($_POST["pwd"] ?? '');

    if ($company_name === '') $companyErr = "Enter company name";
    if ($contact_name === '') $nameErr = "Enter contact name";
    if (!preg_match("/^[0-9]{10}$/", $mobileno)) {
        $mobileErr = "Enter a valid 10-digit mobile number";
    }
    if ($username === '') {
        $usernameErr = "Enter login username";
    } else {
        $dup = $db_class->fetchOnePrepared("SELECT partner_id FROM partner WHERE login_username = ? LIMIT 1", [$username]);
        if ($dup) $usernameErr = "Username already exists";
    }
    if (strlen($pwd) < 6) {
        $pwdErr = "Password must be at least 6 characters";
    }

    if ($companyErr === '' && $nameErr === '' && $mobileErr === '' && $usernameErr === '' && $pwdErr === '') {
        if ($assignBranchId > 0 && !ff_can_access_branch($db_class, $utype, (int)$uid, $admin_district_id, $isSuperAdmin, $assignBranchId)) {
            ff_deny_access($db_class, $utype, (int)$uid, 'Cannot assign Partner to a branch outside your access.', 'branch', $assignBranchId);
        }
        $timezone = new DateTimeZone("Asia/Kolkata");
        $now = new DateTime("now", $timezone);
        $d = $now->format("Y-m-d");
        $t = $now->format("H:i:s");
        $pwdHash = DatabaseClass::hashPassword($pwd);

        $db_class->prepareAndExecute(
            "INSERT INTO partner (company_id, company_name, contact_name, contact_mobileno, login_username, login_password, profile_photo, active_sts, created_date, created_time, created_by, created_by_id, edited_date, edited_time, edited_by, edited_by_id, original_password, last_login_date, last_login_time)
             VALUES (1, ?, ?, ?, ?, ?, '', 'Y', ?, ?, ?, ?, ?, ?, ?, ?, '', ?, ?)",
            [$company_name, $contact_name, $mobileno, $username, $pwdHash, $d, $t, $utype, $uid, $d, $t, $utype, $uid, $d, $t]
        );
        $newPartnerId = (int)$db_class->lastInsertId();
        if ($assignBranchId > 0) {
            $db_class->prepareAndExecute("UPDATE branch SET partner_id = ? WHERE branch_id = ?", [$newPartnerId, $assignBranchId]);
        }
        ff_audit_log($db_class, $utype, (int)$uid, 'partner_created', 'partner', $newPartnerId, ['branch_id' => $assignBranchId]);

        header("Location: partner.php?status=" . urlencode("Partner Created - " . $contact_name));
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
                        <div class="ff-center-wrap" style="max-width: 760px; margin: 0 auto;">
                            <div class="ff-page-head">
                                <div>
                                    <h1>Create Partner</h1>
                                    <p>Add a new Partner Portal login account</p>
                                </div>
                                <a href="partner.php" class="ff-btn ff-btn-outline ff-btn-sm">
                                    <i class="fe fe-arrow-left"></i> Back to Partners
                                </a>
                            </div>

                            <div class="ff-card">
                                <div class="ff-card-header">
                                    <h3 class="ff-card-title">Partner Details</h3>
                                </div>
                                <form method="post" action="add-partner.php" autocomplete="off">
                                    <div class="ff-grid-2">
                                        <div class="form-group mb-3">
                                            <label class="form-label fw-semibold">Company Name <span class="text-danger">*</span></label>
                                            <input type="text" class="form-control" name="company_name" value="<?php echo htmlspecialchars($company_name); ?>" required>
                                            <?php if ($companyErr !== ''): ?><span class="text-danger small"><?php echo htmlspecialchars($companyErr); ?></span><?php endif; ?>
                                        </div>

                                        <div class="form-group mb-3">
                                            <label class="form-label fw-semibold">Contact Name <span class="text-danger">*</span></label>
                                            <input type="text" class="form-control" name="contact_name" value="<?php echo htmlspecialchars($contact_name); ?>" placeholder="Partner full name" required>
                                            <?php if ($nameErr !== ''): ?><span class="text-danger small"><?php echo htmlspecialchars($nameErr); ?></span><?php endif; ?>
                                        </div>
                                    </div>

                                    <div class="form-group mb-3">
                                        <label class="form-label fw-semibold">Mobile Number <span class="text-danger">*</span></label>
                                        <input type="tel" class="form-control" name="mobileno" maxlength="10" value="<?php echo htmlspecialchars($mobileno); ?>" placeholder="10-digit mobile number" required>
                                        <?php if ($mobileErr !== ''): ?><span class="text-danger small"><?php echo htmlspecialchars($mobileErr); ?></span><?php endif; ?>
                                    </div>

                                    <div class="ff-grid-2">
                                        <div class="form-group mb-3">
                                            <label class="form-label fw-semibold">Username <span class="text-danger">*</span></label>
                                            <input type="text" class="form-control" name="username" autocomplete="off" readonly onfocus="this.removeAttribute('readonly');" value="<?php echo htmlspecialchars($username); ?>" placeholder="Partner login username" required>
                                            <?php if ($usernameErr !== ''): ?><span class="text-danger small"><?php echo htmlspecialchars($usernameErr); ?></span><?php endif; ?>
                                        </div>

                                        <div class="form-group mb-3">
                                            <label class="form-label fw-semibold">Password <span class="text-danger">*</span></label>
                                            <input type="password" class="form-control" name="pwd" autocomplete="new-password" readonly onfocus="this.removeAttribute('readonly');" minlength="6" placeholder="At least 6 characters" required>
                                            <?php if ($pwdErr !== ''): ?><span class="text-danger small"><?php echo htmlspecialchars($pwdErr); ?></span><?php endif; ?>
                                        </div>
                                    </div>

                                    <div class="form-group mb-3">
                                        <label class="form-label fw-semibold">Assign Branch (Optional)</label>
                                        <select class="form-select" name="branch_id">
                                            <option value="0">-- Assign Later --</option>
                                            <?php foreach ($allowedBranches as $ab): ?>
                                                <option value="<?= (int)$ab['branch_id'] ?>" <?= $assignBranchId === (int)$ab['branch_id'] ? 'selected' : '' ?>><?= htmlspecialchars((string)$ab['name']) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>

                                    <div class="d-flex justify-content-end gap-2 mt-4">
                                        <a href="partner.php" class="ff-btn ff-btn-outline">Cancel</a>
                                        <button type="submit" class="ff-btn ff-btn-brand">
                                            <i class="fe fe-user-plus"></i> Create Partner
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
