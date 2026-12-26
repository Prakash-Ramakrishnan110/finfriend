<?php
include("admin-session-header.php");
ff_deny_access($db_class, $utype, (int)$uid, 'This page is not available for Partner accounts.');

$clientname = '';
$mobileno = '';
$emailid = '';
$address = '';
$username = '';
$branch_id = '';

$clientnameErr = '';
$mobilenoErr = '';
$emailidErr = '';
$addressErr = '';
$usernameErr = '';
$pwdErr = '';
$branchErr = '';

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    if (empty($_POST["clientname"])) {
        $clientnameErr = "Enter agent name";
    } else {
        $clientname = $validation_class->test_input(trim($_POST["clientname"]));
    }

    if (empty($_POST["mobileno"])) {
        $mobilenoErr = "Enter mobile number";
    } else {
        $mobileno = $validation_class->test_input(trim($_POST["mobileno"]));
        $dup = $db_class->fetchOnePrepared("SELECT agent_id FROM agent WHERE mobileno = ? AND active_sts = 'Y' LIMIT 1", [$mobileno]);
        if ($dup) {
            $mobilenoErr = "Mobile number already exists";
        }
    }

    if (empty($_POST["emailid"])) {
        $emailidErr = "Enter email address";
    } else {
        $emailid = $validation_class->test_input(trim($_POST["emailid"]));
    }

    if (empty($_POST["address"])) {
        $addressErr = "Enter address";
    } else {
        $address = $validation_class->test_input(trim($_POST["address"]));
    }

    if (empty($_POST["username"])) {
        $usernameErr = "Enter username";
    } else {
        $username = $validation_class->test_input(trim($_POST["username"]));
        $dupU = $db_class->fetchOnePrepared("SELECT agent_id FROM agent WHERE username = ? LIMIT 1", [$username]);
        if ($dupU) {
            $usernameErr = "Username already exists";
        }
    }

    $pwd = (string)($_POST["pwd"] ?? '');
    if (trim($pwd) === '') {
        $pwdErr = "Enter password";
    } elseif (strlen($pwd) < 4) {
        $pwdErr = "Password must be at least 4 characters";
    }

    if (empty($_POST["branch_id"])) {
        $branchErr = "Choose branch";
    } else {
        $branch_id = $validation_class->test_input(trim($_POST["branch_id"]));
    }

    if ($clientnameErr === '' && $mobilenoErr === '' && $emailidErr === '' && $addressErr === '' && $usernameErr === '' && $pwdErr === '' && $branchErr === '') {
        $timezone = new DateTimeZone("Asia/Kolkata");
        $now = new DateTime("now", $timezone);
        $d = $now->format("Y-m-d");
        $t = $now->format("H:i:s");
        $pwdHash = DatabaseClass::hashPassword($pwd);

        $db_class->prepareAndExecute(
            "INSERT INTO agent (
                company_id, company_name, name, mobileno, whatsapp_no, email_id, address, dob,
                username, password, profile_photo, bank_name, bank_ac_no, bank_ifsc_code, upi_id,
                bank_proof, bank_verification_status, pan_card_no, pan_proof, pan_verification_status,
                aadhar_card_no, aadhar_card_proof, aadhar_card_verification_status,
                active_sts, created_date, created_time, created_by, created_by_id,
                edited_date, edited_time, edited_by, edited_by_id,
                original_password, last_login_date, last_login_time, branch_id
             ) VALUES (
                1, 'Devasena', ?, ?, ?, ?, ?, '',
                ?, ?, '', '', '', '', '',
                '', 'Pending', '', '', 'Pending',
                '', '', 'Pending',
                'Y', ?, ?, ?, ?,
                ?, ?, ?, ?,
                '', ?, ?, ?
             )",
            [
                $clientname, $mobileno, $mobileno, $emailid, $address,
                $username, $pwdHash,
                $d, $t, $utype, $uid,
                $d, $t, $utype, $uid,
                $d, $t, (int)$branch_id
            ]
        );

        header("Location: agent.php?status=" . urlencode("Agent Created - " . $clientname));
        exit();
    }
}

$branches = $db_class->fetchAllPrepared("SELECT branch_id, name FROM branch WHERE active_sts = 'Y' ORDER BY branch_id DESC");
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
                                    <h1>Create Agent</h1>
                                    <p>Register a new field agent and assign a branch</p>
                                </div>
                                <a href="agent.php" class="ff-btn ff-btn-outline ff-btn-sm">
                                    <i class="fe fe-arrow-left"></i> Back to Agents
                                </a>
                            </div>

                            <div class="ff-card">
                                <div class="ff-card-header">
                                    <h3 class="ff-card-title">Agent Details</h3>
                                </div>
                                <form method="post" action="add-agent.php" autocomplete="off">
                                    <div class="ff-grid-2">
                                        <div class="form-group mb-3">
                                            <label class="form-label fw-semibold">Full Name <span class="text-danger">*</span></label>
                                            <input type="text" class="form-control" name="clientname" value="<?php echo htmlspecialchars($clientname); ?>" placeholder="Agent full name" required>
                                            <?php if ($clientnameErr !== ''): ?><span class="text-danger small"><?php echo htmlspecialchars($clientnameErr); ?></span><?php endif; ?>
                                        </div>

                                        <div class="form-group mb-3">
                                            <label class="form-label fw-semibold">Mobile Number <span class="text-danger">*</span></label>
                                            <input type="tel" class="form-control" name="mobileno" maxlength="10" value="<?php echo htmlspecialchars($mobileno); ?>" placeholder="10-digit mobile" required>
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
                                            <label class="form-label fw-semibold">Branch <span class="text-danger">*</span></label>
                                            <select class="form-control form-select" name="branch_id" required>
                                                <option value="">Choose Branch</option>
                                                <?php foreach ($branches as $b): ?>
                                                    <option value="<?php echo (int)$b['branch_id']; ?>" <?php echo ((string)$b['branch_id'] === (string)$branch_id) ? 'selected' : ''; ?>>
                                                        <?php echo htmlspecialchars((string)$b['name']); ?>
                                                    </option>
                                                <?php endforeach; ?>
                                            </select>
                                            <?php if ($branchErr !== ''): ?><span class="text-danger small"><?php echo htmlspecialchars($branchErr); ?></span><?php endif; ?>
                                        </div>
                                    </div>

                                    <div class="form-group mb-3">
                                        <label class="form-label fw-semibold">Address <span class="text-danger">*</span></label>
                                        <input type="text" class="form-control" name="address" value="<?php echo htmlspecialchars($address); ?>" placeholder="Agent address" required>
                                        <?php if ($addressErr !== ''): ?><span class="text-danger small"><?php echo htmlspecialchars($addressErr); ?></span><?php endif; ?>
                                    </div>

                                    <div class="ff-grid-2">
                                        <div class="form-group mb-3">
                                            <label class="form-label fw-semibold">Username <span class="text-danger">*</span></label>
                                            <input type="text" class="form-control" name="username" autocomplete="off" readonly onfocus="this.removeAttribute('readonly');" value="<?php echo htmlspecialchars($username); ?>" placeholder="Login username" required>
                                            <?php if ($usernameErr !== ''): ?><span class="text-danger small"><?php echo htmlspecialchars($usernameErr); ?></span><?php endif; ?>
                                        </div>

                                        <div class="form-group mb-3">
                                            <label class="form-label fw-semibold">Password <span class="text-danger">*</span></label>
                                            <input type="password" class="form-control" name="pwd" autocomplete="new-password" readonly onfocus="this.removeAttribute('readonly');" minlength="6" placeholder="Enter password" required>
                                            <?php if ($pwdErr !== ''): ?><span class="text-danger small"><?php echo htmlspecialchars($pwdErr); ?></span><?php endif; ?>
                                        </div>
                                    </div>

                                    <div class="d-flex justify-content-end gap-2 mt-4">
                                        <a href="agent.php" class="ff-btn ff-btn-outline">Cancel</a>
                                        <button type="submit" class="ff-btn ff-btn-primary">
                                            <i class="fe fe-user-plus"></i> Create Agent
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
