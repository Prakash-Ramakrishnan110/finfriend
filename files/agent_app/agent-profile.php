<?php
include("admin-session-header.php");

$profileMsg = '';
$profileErr = '';

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $mobile = $validation_class->test_input(trim((string)($_POST['mobileno'] ?? '')));
    $email = $validation_class->test_input(trim((string)($_POST['email_id'] ?? '')));
    $address = $validation_class->test_input(trim((string)($_POST['address'] ?? '')));
    $upi = $validation_class->test_input(trim((string)($_POST['upi_id'] ?? '')));

    if (!preg_match("/^[0-9]{10}$/", $mobile)) {
        $profileErr = "Enter a valid 10-digit mobile number.";
    } else {
        $db_class->prepareAndExecute(
            "UPDATE agent SET mobileno = ?, email_id = ?, address = ?, upi_id = ? WHERE agent_id = ?",
            [$mobile, $email, $address, $upi, $uid]
        );
        $profileMsg = "Profile updated successfully.";
    }
}

$agent = $db_class->fetchOnePrepared(
    "SELECT a.name, a.mobileno, a.email_id, a.address, a.username, a.bank_name, a.bank_ac_no, a.bank_ifsc_code, a.upi_id, b.name AS branch_name
     FROM agent a
     LEFT JOIN branch b ON b.branch_id = a.branch_id
     WHERE a.agent_id = ? LIMIT 1",
    [$uid]
);
?>
<!doctype html>
<html lang="en" dir="ltr">
<?php include("header.php"); ?>
<body class="app sidebar-mini ltr light-mode">
<div id="global-loader"><img src="../assets/images/loader.svg" class="loader-img" alt="Loader"></div>
<div class="page">
  <div class="page-main">
    <?php include("topbar.php"); ?>
    <?php include("sidebar.php"); ?>
    <div class="main-content app-content">
      <div class="container-fluid ff-center-wrap">
        <div class="ff-page-head">
          <div>
            <h1>Agent Profile</h1>
            <p>View and update your contact details and payout account</p>
          </div>
          <div class="d-flex gap-2">
            <a href="change-password.php" class="ff-btn ff-btn-outline ff-btn-sm"><i class="fe fe-lock"></i> Change Password</a>
            <a href="userwelcome.php" class="ff-btn ff-btn-primary ff-btn-sm">Dashboard</a>
          </div>
        </div>

        <?php if ($profileMsg !== ''): ?><div class="ff-state-success mb-3"><?php echo htmlspecialchars($profileMsg); ?></div><?php endif; ?>
        <?php if ($profileErr !== ''): ?><div class="ff-state-error mb-3"><?php echo htmlspecialchars($profileErr); ?></div><?php endif; ?>

        <?php if ($agent === null): ?>
          <div class="ff-card"><div class="ff-state-empty">Agent profile not found.</div></div>
        <?php else: ?>
          <div class="ff-grid-2">
            <div class="ff-card">
              <div class="ff-card-header">
                <h3 class="ff-card-title">Edit Contact Details</h3>
                <span class="ff-badge ff-badge-info"><?php echo htmlspecialchars((string)($agent['branch_name'] ?: 'Main Branch')); ?></span>
              </div>
              <form method="post" action="agent-profile.php">
                <div class="form-group mb-3">
                  <label class="form-label fw-semibold">Full Name</label>
                  <input type="text" class="form-control bg-light" value="<?= htmlspecialchars((string)$agent['name']) ?>" readonly>
                </div>
                <div class="form-group mb-3">
                  <label class="form-label fw-semibold">Username</label>
                  <input type="text" class="form-control bg-light" value="<?= htmlspecialchars((string)$agent['username']) ?>" readonly>
                </div>
                <div class="form-group mb-3">
                  <label class="form-label fw-semibold">Mobile Number *</label>
                  <input type="tel" name="mobileno" maxlength="10" class="form-control" value="<?= htmlspecialchars((string)$agent['mobileno']) ?>" required>
                </div>
                <div class="form-group mb-3">
                  <label class="form-label fw-semibold">Email</label>
                  <input type="email" name="email_id" class="form-control" value="<?= htmlspecialchars((string)($agent['email_id'] ?: '')) ?>">
                </div>
                <div class="form-group mb-3">
                  <label class="form-label fw-semibold">Address</label>
                  <input type="text" name="address" class="form-control" value="<?= htmlspecialchars((string)($agent['address'] ?: '')) ?>">
                </div>
                <div class="form-group mb-3">
                  <label class="form-label fw-semibold">UPI ID</label>
                  <input type="text" name="upi_id" class="form-control" value="<?= htmlspecialchars((string)($agent['upi_id'] ?: '')) ?>">
                </div>
                <div class="d-flex justify-content-end mt-3">
                  <button type="submit" class="ff-btn ff-btn-brand">Save Changes</button>
                </div>
              </form>
            </div>

            <div class="ff-card">
              <div class="ff-card-header"><h3 class="ff-card-title">Bank &amp; Account Summary</h3></div>
              <div class="ff-grid-2 small">
                <div><strong>Branch:</strong> <?= htmlspecialchars((string)($agent['branch_name'] ?: 'Main')) ?></div>
                <div><strong>Bank Name:</strong> <?= htmlspecialchars((string)($agent['bank_name'] ?: '-')) ?></div>
                <div><strong>Account No:</strong> <?= htmlspecialchars((string)($agent['bank_ac_no'] ?: '-')) ?></div>
                <div><strong>IFSC Code:</strong> <?= htmlspecialchars((string)($agent['bank_ifsc_code'] ?: '-')) ?></div>
                <div><strong>UPI ID:</strong> <?= htmlspecialchars((string)($agent['upi_id'] ?: '-')) ?></div>
                <div><strong>Status:</strong> <span class="ff-badge ff-badge-success">Active</span></div>
              </div>
            </div>
          </div>
        <?php endif; ?>
      </div>
    </div>
  </div>
  <?php include("footer.php"); ?>
</div>
</body>
</html>
