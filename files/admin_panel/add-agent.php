<?php
include("admin-session-header.php");

$name = '';
$mn = '';
$email = '';
$address = '';
$dob = '';
$bank_name = '';
$bank_acno = '';
$bank_ifsc = '';
$pan = '';
$aadhar = '';
$un = '';
$upi = '';
$err = '';

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $name = trim((string)($_POST['name'] ?? ''));
    $mn = trim((string)($_POST['mn'] ?? ''));
    $email = trim((string)($_POST['email'] ?? ''));
    $address = trim((string)($_POST['address'] ?? ''));
    $dob = trim((string)($_POST['dob'] ?? ''));
    $bank_name = trim((string)($_POST['bank_name'] ?? ''));
    $bank_acno = trim((string)($_POST['bank_acno'] ?? ''));
    $bank_ifsc = trim((string)($_POST['bank_ifsc'] ?? ''));
    $pan = strtoupper(trim((string)($_POST['pan'] ?? '')));
    $aadhar = trim((string)($_POST['aadhar'] ?? ''));
    $un = trim((string)($_POST['un'] ?? ''));
    $pwd = (string)($_POST['pwd'] ?? '');
    $upi = trim((string)($_POST['upi'] ?? ''));

    if ($name === '' || !preg_match('/^\d{10}$/', $mn) || $un === '' || $pwd === '') {
        $err = "Name, 10-digit Mobile Number, Username, and Password are required.";
    } else {
        $existing = $db_class->fetchOnePrepared(
            "SELECT agent_id FROM agent WHERE username = ? OR mobileno = ? LIMIT 1",
            [$un, $mn]
        );
        if ($existing !== null) {
            $err = "An agent with this Username or Mobile Number already exists.";
        } else {
            $timezone = new DateTimeZone("Asia/Kolkata");
            $now = new DateTime('now', $timezone);
            $d = $now->format('Y-m-d');
            $t = $now->format('H:i:s');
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
                    1, 'FinFriend', ?, ?, ?, ?, ?, ?,
                    ?, ?, '', ?, ?, ?, ?,
                    '', 'Pending', ?, '', 'Pending',
                    ?, '', 'Pending',
                    'Y', ?, ?, ?, ?,
                    ?, ?, ?, ?,
                    '', ?, ?, ?
                 )",
                [
                    $name, $mn, $mn, $email, $address, $dob,
                    $un, $pwdHash, $bank_name, $bank_acno, $bank_ifsc, $upi,
                    $pan, $aadhar,
                    $d, $t, $utype, $uid,
                    $d, $t, $utype, $uid,
                    $d, $t, (int)$admin_branch_id
                ]
            );
            header("Location: agent.php?r=1");
            exit();
        }
    }
}
?>
<!doctype html>
<html lang="en" dir="ltr">
<?php include("header.php"); ?>
<body class="app sidebar-mini ltr light-mode">
<div class="page">
  <div class="page-main">
    <?php include("topbar.php"); ?>
    <?php include("sidebar.php"); ?>

    <div class="main-content app-content">
      <div class="container-fluid" style="max-width:960px;">
        <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px; margin-bottom:16px;">
          <h1 style="margin:0; font-size:20px; font-weight:700; color:var(--ff-black);">Create Agent</h1>
          <a href="agent.php" class="ff-btn ff-btn-outline">Back to Agents</a>
        </div>

        <section class="ff-card">
          <?php if ($err !== ''): ?>
            <div class="ff-state ff-state-error" style="margin-bottom:14px;"><?= htmlspecialchars($err) ?></div>
          <?php endif; ?>

          <form method="post" action="" onsubmit="var b=this.querySelector('button[type=submit]');b.disabled=true;b.textContent='Creating...';">
            <div class="ff-grid-2">
              <div>
                <label style="display:block; font-size:13px; font-weight:600; margin-bottom:6px;">Full Name *</label>
                <input type="text" name="name" class="form-control" value="<?= htmlspecialchars($name) ?>" required>
              </div>
              <div>
                <label style="display:block; font-size:13px; font-weight:600; margin-bottom:6px;">Mobile Number *</label>
                <input type="tel" name="mn" maxlength="10" class="form-control" value="<?= htmlspecialchars($mn) ?>" required>
              </div>
              <div>
                <label style="display:block; font-size:13px; font-weight:600; margin-bottom:6px;">Email Address</label>
                <input type="email" name="email" class="form-control" value="<?= htmlspecialchars($email) ?>">
              </div>
              <div>
                <label style="display:block; font-size:13px; font-weight:600; margin-bottom:6px;">Date of Birth</label>
                <input type="date" name="dob" class="form-control" value="<?= htmlspecialchars($dob) ?>">
              </div>
              <div>
                <label style="display:block; font-size:13px; font-weight:600; margin-bottom:6px;">Address</label>
                <input type="text" name="address" class="form-control" value="<?= htmlspecialchars($address) ?>">
              </div>
              <div>
                <label style="display:block; font-size:13px; font-weight:600; margin-bottom:6px;">Aadhaar Number</label>
                <input type="text" name="aadhar" maxlength="12" class="form-control" value="<?= htmlspecialchars($aadhar) ?>">
              </div>
              <div>
                <label style="display:block; font-size:13px; font-weight:600; margin-bottom:6px;">PAN Card Number</label>
                <input type="text" name="pan" maxlength="10" class="form-control" value="<?= htmlspecialchars($pan) ?>">
              </div>
              <div>
                <label style="display:block; font-size:13px; font-weight:600; margin-bottom:6px;">Bank Name</label>
                <input type="text" name="bank_name" class="form-control" value="<?= htmlspecialchars($bank_name) ?>">
              </div>
              <div>
                <label style="display:block; font-size:13px; font-weight:600; margin-bottom:6px;">Bank Account Number</label>
                <input type="text" name="bank_acno" class="form-control" value="<?= htmlspecialchars($bank_acno) ?>">
              </div>
              <div>
                <label style="display:block; font-size:13px; font-weight:600; margin-bottom:6px;">Bank IFSC Code</label>
                <input type="text" name="bank_ifsc" maxlength="11" class="form-control" value="<?= htmlspecialchars($bank_ifsc) ?>">
              </div>
              <div>
                <label style="display:block; font-size:13px; font-weight:600; margin-bottom:6px;">UPI ID</label>
                <input type="text" name="upi" class="form-control" value="<?= htmlspecialchars($upi) ?>">
              </div>
              <div>
                <label style="display:block; font-size:13px; font-weight:600; margin-bottom:6px;">Username *</label>
                <input type="text" name="un" class="form-control" autocomplete="off" readonly onfocus="this.removeAttribute('readonly');" value="<?= htmlspecialchars($un) ?>" required>
              </div>
              <div>
                <label style="display:block; font-size:13px; font-weight:600; margin-bottom:6px;">Password *</label>
                <input type="password" name="pwd" class="form-control" autocomplete="new-password" minlength="6" readonly onfocus="this.removeAttribute('readonly');" required>
              </div>
            </div>
            <div style="margin-top:18px; display:flex; gap:10px; flex-wrap:wrap;">
              <button type="submit" class="ff-btn ff-btn-brand">Create Agent</button>
              <a href="agent.php" class="ff-btn ff-btn-outline">Cancel</a>
            </div>
          </form>
        </section>
      </div>
    </div>
  </div>
  <?php include("footer.php"); ?>
</div>
</body>
</html>
