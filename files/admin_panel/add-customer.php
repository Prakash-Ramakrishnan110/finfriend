<?php
include("admin-session-header.php");
require_once("../library/kyc_draft_helper.php");
require_once("../library/upload_helper.php");

if (isset($_GET['reset']) && $_GET['reset'] == '1') {
    ff_clear_kyc_draft($db_class, 'admin', (int)$uid);
    header("Location: add-customer.php");
    exit();
}

$draft = ff_load_kyc_draft($db_class, 'admin', (int)$uid);
$data = $draft['data'];
$step = isset($_GET['step']) ? max(1, min(4, (int)$_GET['step'])) : $draft['step'];

$agents = $db_class->fetchAllPrepared(
    "SELECT agent_id, name FROM agent WHERE branch_id = ? AND active_sts = 'Y' ORDER BY name ASC",
    [$admin_branch_id]
);

$err = '';

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $postedStep = max(1, min(4, (int)($_POST['current_step'] ?? $step)));
    $step = $postedStep;

    if ($postedStep === 1) {
        $data['agent_id'] = trim((string)($_POST['agent_id'] ?? ''));
        $data['name'] = trim((string)($_POST['name'] ?? ''));
        $data['aadhar'] = preg_replace('/\D+/', '', (string)($_POST['aadhar'] ?? ''));

        if (!empty($_POST['aadhar_img_b64'])) {
            $data['aadhar_proof'] = ff_handle_base64_image_upload((string)$_POST['aadhar_img_b64'], '../uploads/');
        }

        ff_save_kyc_draft($db_class, 'admin', (int)$uid, 1, $data);

        if ($data['agent_id'] === '' || $data['name'] === '' || strlen($data['aadhar']) !== 12) {
            $err = "Please select an Agent, enter Customer Name, and enter a 12-digit Aadhaar Number.";
        } else {
            ff_save_kyc_draft($db_class, 'admin', (int)$uid, 2, $data);
            header("Location: add-customer.php?step=2");
            exit();
        }
    } elseif ($postedStep === 2) {
        $data['mobileno'] = preg_replace('/\D+/', '', (string)($_POST['mobileno'] ?? ''));
        $data['wano'] = preg_replace('/\D+/', '', (string)($_POST['wano'] ?? ''));
        $data['email'] = trim((string)($_POST['email'] ?? ''));
        $data['dob'] = trim((string)($_POST['dob'] ?? ''));
        $data['address'] = trim((string)($_POST['address'] ?? ''));
        $data['pincode'] = preg_replace('/\D+/', '', (string)($_POST['pincode'] ?? ''));
        $data['city'] = trim((string)($_POST['city'] ?? ''));
        $data['state'] = trim((string)($_POST['state'] ?? ''));
        $data['work'] = trim((string)($_POST['work'] ?? ''));
        $data['nominee'] = trim((string)($_POST['nominee'] ?? ''));

        if (!empty($_POST['profile_img_b64'])) {
            $data['profile_photo'] = ff_handle_base64_image_upload((string)$_POST['profile_img_b64'], '../profile/');
        }

        ff_save_kyc_draft($db_class, 'admin', (int)$uid, 2, $data);

        if (strlen($data['mobileno']) !== 10 || $data['address'] === '' || strlen($data['pincode']) !== 6) {
            $err = "Please enter a 10-digit Mobile Number, Address, and 6-digit PIN Code.";
        } else {
            $dup = $db_class->fetchOnePrepared("SELECT customer_id, name FROM customer WHERE mobileno = ? AND deleted_at IS NULL LIMIT 1", [$data['mobileno']]);
            if ($dup !== null) {
                $dupName = trim((string)($dup['name'] ?? 'an existing customer'));
                $err = "Mobile {$data['mobileno']} is already registered to {$dupName}. Please use a different mobile number.";
            } else {
                ff_save_kyc_draft($db_class, 'admin', (int)$uid, 3, $data);
                header("Location: add-customer.php?step=3");
                exit();
            }
        }
    } elseif ($postedStep === 3) {
        $data['bank_ifsc'] = strtoupper(trim((string)($_POST['bank_ifsc'] ?? '')));
        $data['bank_name'] = trim((string)($_POST['bank_name'] ?? ''));
        $data['bank_acno'] = trim((string)($_POST['bank_acno'] ?? ''));
        $data['upi'] = trim((string)($_POST['upi'] ?? ''));

        if (!empty($_POST['bank_img_b64'])) {
            $data['bank_proof'] = ff_handle_base64_image_upload((string)$_POST['bank_img_b64'], '../uploads/');
        }

        ff_save_kyc_draft($db_class, 'admin', (int)$uid, 3, $data);

        if ($data['bank_name'] === '' || $data['bank_acno'] === '' || !preg_match('/^[A-Z]{4}0[A-Z0-9]{6}$/', $data['bank_ifsc'])) {
            $err = "Please enter a valid 11-character IFSC Code, Bank Name, and Account Number.";
        } else {
            ff_save_kyc_draft($db_class, 'admin', (int)$uid, 4, $data);
            header("Location: add-customer.php?step=4");
            exit();
        }
    } elseif ($postedStep === 4) {
        $data['pan'] = strtoupper(trim((string)($_POST['pan'] ?? '')));
        $data['pwd'] = (string)($_POST['pwd'] ?? '');

        if (!empty($_POST['pan_img_b64'])) {
            $data['pan_proof'] = ff_handle_base64_image_upload((string)$_POST['pan_img_b64'], '../uploads/');
        }

        ff_save_kyc_draft($db_class, 'admin', (int)$uid, 4, $data);

        if (!preg_match('/^[A-Z]{5}[0-9]{4}[A-Z]$/', $data['pan'])) {
            $err = "Please enter a valid 10-character PAN Card Number (e.g. ABCDE1234F).";
        } else {
            $timezone = new DateTimeZone("Asia/Kolkata");
            $now = new DateTime('now', $timezone);
            $hasCustomPwd = ($data['pwd'] !== '');
            $rawPwd = $hasCustomPwd ? $data['pwd'] : bin2hex(random_bytes(6));
            $mustChange = $hasCustomPwd ? 0 : 1;
            $pwdHash = DatabaseClass::hashPassword($rawPwd);

            $fullAddr = trim(($data['address'] ?? '') . (!empty($data['city']) ? ', ' . $data['city'] : '') . (!empty($data['state']) ? ', ' . $data['state'] : ''));

            $db_class->prepareAndExecute(
                "INSERT INTO customer (company_id, company_name, name, mobileno, whatsapp_no, email_id, address, pincode, dob, password, must_change_password, original_password, profile_photo, bank_name, bank_ac_no, bank_ifsc_code, upi_id, bank_proof, bank_verification_status, pan_card_no, pan_proof, pan_verification_status, aadhar_card_no, aadhar_card_proof, aadhar_card_verification_status, latitude, longitude, active_sts, performance_color, created_date, created_time, created_by, created_by_id, edited_date, edited_time, edited_by, edited_by_id, last_login_date, last_login_time, agent_id, otp, work, nominee, cibil_score, alternative_mn, nominee_aadhar_image, current_address, current_pincode, prime, branch_id, google_map_link)
                 VALUES (1, 'Devasena', ?, ?, ?, ?, ?, ?, ?, ?, ?, '', ?, ?, ?, ?, ?, ?, 'N', ?, ?, 'N', ?, ?, 'N', '', '', 'Y', '', ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, '', ?, ?, 0, '', '', '', '', 'N', ?, '')",
                [
                    (string)($data['name'] ?? ''),
                    (string)($data['mobileno'] ?? ''),
                    (string)($data['wano'] ?? ''),
                    (string)($data['email'] ?? ''),
                    $fullAddr,
                    (string)($data['pincode'] ?? ''),
                    (string)($data['dob'] ?? ''),
                    $pwdHash,
                    $mustChange,
                    (string)($data['profile_photo'] ?? ''),
                    (string)($data['bank_name'] ?? ''),
                    (string)($data['bank_acno'] ?? ''),
                    (string)($data['bank_ifsc'] ?? ''),
                    (string)($data['upi'] ?? ''),
                    (string)($data['bank_proof'] ?? ''),
                    (string)($data['pan'] ?? ''),
                    (string)($data['pan_proof'] ?? ''),
                    (string)($data['aadhar'] ?? ''),
                    (string)($data['aadhar_proof'] ?? ''),
                    $now->format('Y-m-d'),
                    $now->format('H:i:s'),
                    $utype,
                    $uid,
                    $now->format('Y-m-d'),
                    $now->format('H:i:s'),
                    $utype,
                    $uid,
                    $now->format('Y-m-d'),
                    $now->format('H:i:s'),
                    (int)($data['agent_id'] ?? 1),
                    (string)($data['work'] ?? ''),
                    (string)($data['nominee'] ?? ''),
                    $admin_branch_id,
                ]
            );
            $newCid = (int)$db_class->getPdo()->lastInsertId();
            require_once("../library/audit_helper.php");
            require_once("../library/AppPushHelper.php");
            ff_audit_log($db_class, $utype, (int)$uid, 'customer_created', 'customer', $newCid, ['must_change_password' => $mustChange]);

            $custMob = (string)($data['mobileno'] ?? '');
            $custEmail = trim((string)($data['email'] ?? ''));
            $custName = (string)($data['name'] ?? '');
            $pwdNote = $hasCustomPwd
                ? "Please sign in on the Devasena Android app using your password."
                : "Please sign in on the Devasena Android app and set your new password.";
            $emRes = AppPushHelper::notifyCustomer(
                $db_class,
                $newCid,
                'Welcome to Devasena — Account Activated',
                "Your Devasena Passbook account is ready.\nUsername (Mobile): {$custMob}\nDefault Password: {$rawPwd}\n{$pwdNote}",
                'account',
                true
            );
            $emailMsg = !empty($emRes['email_ok'])
                ? "Emailed to <code>" . htmlspecialchars($custEmail) . "</code>."
                : "<strong>Email NOT sent:</strong> " . htmlspecialchars((string)($emRes['email_error'] ?? 'unknown error')) . " &mdash; share these login details manually.";
            $_SESSION['ff_new_cust_notice'] = "Customer account created for <strong>" . htmlspecialchars($custName) . "</strong> &mdash; "
                . "App Username (Mobile): <code>" . htmlspecialchars($custMob) . "</code> | "
                . "Default Password: <code>" . htmlspecialchars($rawPwd) . "</code> ({$emailMsg})";

            ff_clear_kyc_draft($db_class, 'admin', (int)$uid);
            header("Location: customer.php?r=1");
            exit();
        }
    }
}

$progressPct = $step * 25;
$stepLabels = [1 => 'Aadhaar & Agent', 2 => 'Personal & PIN', 3 => 'Bank & IFSC', 4 => 'PAN & Finish'];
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
      <div class="container-fluid ff-center-wrap">
        <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px; margin-bottom:14px;">
          <div>
            <h1 style="margin:0; font-size:20px; font-weight:700; color:var(--ff-black);">Create Customer (KYC Wizard)</h1>
            <div style="font-size:13px; color:var(--ff-muted);">Draft auto-saved on server after each step</div>
          </div>
          <div style="display:flex; gap:8px;">
            <a href="add-customer.php?reset=1" class="ff-btn ff-btn-outline" style="min-height:36px;">Start Fresh</a>
            <a href="customer.php" class="ff-btn ff-btn-outline" style="min-height:36px;">Back</a>
          </div>
        </div>

        <section class="ff-card" style="margin-bottom:16px;">
          <div style="display:flex; justify-content:space-between; font-size:12px; font-weight:700; margin-bottom:8px;">
            <span>Step <?= $step ?> of 4: <?= htmlspecialchars($stepLabels[$step]) ?></span>
            <span><?= $progressPct ?>%</span>
          </div>
          <div style="height:8px; background:var(--ff-bg); border-radius:999px; overflow:hidden; margin-bottom:12px;">
            <div style="height:100%; width:<?= $progressPct ?>%; background:var(--ff-brand); transition:width 0.2s;"></div>
          </div>
          <div style="display:flex; gap:8px; flex-wrap:wrap;">
            <?php foreach ($stepLabels as $sNum => $sLabel): ?>
              <a href="add-customer.php?step=<?= $sNum ?>" class="ff-badge <?= $sNum === $step ? 'ff-badge-danger' : ($sNum < $step ? 'ff-badge-success' : 'ff-badge-neutral') ?>" style="text-decoration:none;">
                <?= $sNum ?>. <?= htmlspecialchars($sLabel) ?>
              </a>
            <?php endforeach; ?>
          </div>
        </section>

        <section class="ff-card">
          <?php if ($err !== ''): ?>
            <div class="ff-state ff-state-error" style="margin-bottom:14px;"><?= htmlspecialchars($err) ?></div>
          <?php endif; ?>

          <form method="post" action="" onsubmit="var b=this.querySelector('button[type=submit]');b.disabled=true;b.textContent='Saving Step...';">
            <input type="hidden" name="current_step" value="<?= $step ?>">

            <?php if ($step === 1): ?>
              <div class="ff-grid-2">
                <div>
                  <label style="display:block; font-size:13px; font-weight:600; margin-bottom:6px;">Assign Agent *</label>
                  <select name="agent_id" class="form-select" required>
                    <option value="">Choose Agent</option>
                    <?php foreach ($agents as $ag): ?>
                      <option value="<?= (int)$ag['agent_id'] ?>" <?= ((string)($data['agent_id'] ?? '')) === (string)$ag['agent_id'] ? 'selected' : '' ?>><?= htmlspecialchars((string)$ag['name']) ?></option>
                    <?php endforeach; ?>
                  </select>
                </div>
                <div>
                  <label style="display:block; font-size:13px; font-weight:600; margin-bottom:6px;">Customer Full Name *</label>
                  <input type="text" name="name" class="form-control" value="<?= htmlspecialchars((string)($data['name'] ?? '')) ?>" required>
                </div>
                <div>
                  <label style="display:block; font-size:13px; font-weight:600; margin-bottom:6px;">Aadhaar Number (12 digits) *</label>
                  <input type="tel" name="aadhar" maxlength="12" inputmode="numeric" class="form-control" value="<?= htmlspecialchars((string)($data['aadhar'] ?? '')) ?>" required>
                </div>
                <div>
                  <label style="display:block; font-size:13px; font-weight:600; margin-bottom:6px;">Aadhaar Photo (Camera / File)</label>
                  <input type="file" accept="image/*" capture="environment" class="form-control" onchange="ffCompressImage(this, document.getElementById('aadharB64'), document.getElementById('aadharPrev'))">
                  <input type="hidden" name="aadhar_img_b64" id="aadharB64">
                  <?php if (!empty($data['aadhar_proof'])): ?>
                    <img id="aadharPrev" src="<?= htmlspecialchars((string)$data['aadhar_proof']) ?>" alt="Aadhaar" style="margin-top:8px; max-height:110px; border-radius:8px; border:1px solid var(--ff-border);">
                  <?php else: ?>
                    <img id="aadharPrev" src="" alt="Preview" style="display:none; margin-top:8px; max-height:110px; border-radius:8px; border:1px solid var(--ff-border);">
                  <?php endif; ?>
                </div>
              </div>

            <?php elseif ($step === 2): ?>
              <div class="ff-grid-2">
                <div>
                  <label style="display:block; font-size:13px; font-weight:600; margin-bottom:6px;">Mobile Number (10 digits) *</label>
                  <input type="tel" name="mobileno" maxlength="10" inputmode="numeric" class="form-control" value="<?= htmlspecialchars((string)($data['mobileno'] ?? '')) ?>" required>
                </div>
                <div>
                  <label style="display:block; font-size:13px; font-weight:600; margin-bottom:6px;">WhatsApp Number</label>
                  <input type="tel" name="wano" maxlength="10" inputmode="numeric" class="form-control" value="<?= htmlspecialchars((string)($data['wano'] ?? '')) ?>">
                </div>
                <div>
                  <label style="display:block; font-size:13px; font-weight:600; margin-bottom:6px;">Email ID <span style="font-weight:400; color:var(--ff-muted);">(for login password &amp; alerts)</span></label>
                  <input type="email" name="email" class="form-control" placeholder="customer@email.com" value="<?= htmlspecialchars((string)($data['email'] ?? '')) ?>">
                </div>
                <div>
                  <label style="display:block; font-size:13px; font-weight:600; margin-bottom:6px;">Date of Birth</label>
                  <input type="date" name="dob" class="form-control" value="<?= htmlspecialchars((string)($data['dob'] ?? '')) ?>">
                </div>
                <div>
                  <label style="display:block; font-size:13px; font-weight:600; margin-bottom:6px;">PIN Code (auto-fills City &amp; State) *</label>
                  <input type="tel" name="pincode" maxlength="6" inputmode="numeric" class="form-control" value="<?= htmlspecialchars((string)($data['pincode'] ?? '')) ?>" oninput="ffLookupPin(this.value, document.getElementById('ffCity'), document.getElementById('ffState'), document.getElementById('ffPinStatus'))" required>
                  <small id="ffPinStatus" style="color:var(--ff-muted);"></small>
                </div>
                <div>
                  <label style="display:block; font-size:13px; font-weight:600; margin-bottom:6px;">City / District</label>
                  <input id="ffCity" type="text" name="city" class="form-control" value="<?= htmlspecialchars((string)($data['city'] ?? '')) ?>">
                </div>
                <div>
                  <label style="display:block; font-size:13px; font-weight:600; margin-bottom:6px;">State</label>
                  <input id="ffState" type="text" name="state" class="form-control" value="<?= htmlspecialchars((string)($data['state'] ?? '')) ?>">
                </div>
                <div>
                  <label style="display:block; font-size:13px; font-weight:600; margin-bottom:6px;">Address *</label>
                  <input type="text" name="address" class="form-control" value="<?= htmlspecialchars((string)($data['address'] ?? '')) ?>" required>
                </div>
                <div>
                  <label style="display:block; font-size:13px; font-weight:600; margin-bottom:6px;">Work / Occupation</label>
                  <input type="text" name="work" class="form-control" value="<?= htmlspecialchars((string)($data['work'] ?? '')) ?>">
                </div>
                <div>
                  <label style="display:block; font-size:13px; font-weight:600; margin-bottom:6px;">Nominee Name</label>
                  <input type="text" name="nominee" class="form-control" value="<?= htmlspecialchars((string)($data['nominee'] ?? '')) ?>">
                </div>
                <div>
                  <label style="display:block; font-size:13px; font-weight:600; margin-bottom:6px;">Customer Photo</label>
                  <input type="file" accept="image/*" capture="user" class="form-control" onchange="ffCompressImage(this, document.getElementById('profB64'), document.getElementById('profPrev'))">
                  <input type="hidden" name="profile_img_b64" id="profB64">
                  <img id="profPrev" src="<?= htmlspecialchars((string)($data['profile_photo'] ?? '')) ?>" alt="Photo" style="<?= empty($data['profile_photo']) ? 'display:none;' : '' ?> margin-top:8px; max-height:110px; border-radius:8px; border:1px solid var(--ff-border);">
                </div>
              </div>

            <?php elseif ($step === 3): ?>
              <div class="ff-grid-2">
                <div>
                  <label style="display:block; font-size:13px; font-weight:600; margin-bottom:6px;">IFSC Code (auto-fills Bank Name) *</label>
                  <input type="text" name="bank_ifsc" maxlength="11" class="form-control" style="text-transform:uppercase;" value="<?= htmlspecialchars((string)($data['bank_ifsc'] ?? '')) ?>" oninput="ffLookupIfsc(this.value, document.getElementById('ffBankName'), document.getElementById('ffIfscStatus'))" required>
                  <small id="ffIfscStatus" style="color:var(--ff-muted);"></small>
                </div>
                <div>
                  <label style="display:block; font-size:13px; font-weight:600; margin-bottom:6px;">Bank Name *</label>
                  <input id="ffBankName" type="text" name="bank_name" class="form-control" value="<?= htmlspecialchars((string)($data['bank_name'] ?? '')) ?>" required>
                </div>
                <div>
                  <label style="display:block; font-size:13px; font-weight:600; margin-bottom:6px;">Account Number *</label>
                  <input type="text" name="bank_acno" inputmode="numeric" class="form-control" value="<?= htmlspecialchars((string)($data['bank_acno'] ?? '')) ?>" required>
                </div>
                <div>
                  <label style="display:block; font-size:13px; font-weight:600; margin-bottom:6px;">UPI ID</label>
                  <input type="text" name="upi" class="form-control" value="<?= htmlspecialchars((string)($data['upi'] ?? '')) ?>">
                </div>
                <div>
                  <label style="display:block; font-size:13px; font-weight:600; margin-bottom:6px;">Bank Passbook Photo</label>
                  <input type="file" accept="image/*" capture="environment" class="form-control" onchange="ffCompressImage(this, document.getElementById('bankB64'), document.getElementById('bankPrev'))">
                  <input type="hidden" name="bank_img_b64" id="bankB64">
                  <img id="bankPrev" src="<?= htmlspecialchars((string)($data['bank_proof'] ?? '')) ?>" alt="Bank" style="<?= empty($data['bank_proof']) ? 'display:none;' : '' ?> margin-top:8px; max-height:110px; border-radius:8px; border:1px solid var(--ff-border);">
                </div>
              </div>

            <?php else: ?>
              <div class="ff-grid-2">
                <div>
                  <label style="display:block; font-size:13px; font-weight:600; margin-bottom:6px;">PAN Card Number *</label>
                  <input type="text" name="pan" maxlength="10" class="form-control" style="text-transform:uppercase;" value="<?= htmlspecialchars((string)($data['pan'] ?? '')) ?>" placeholder="ABCDE1234F" required>
                </div>
                <div>
                  <label style="display:block; font-size:13px; font-weight:600; margin-bottom:6px;">Customer Portal Password (optional)</label>
                  <input type="password" name="pwd" class="form-control" placeholder="Defaults to last 6 digits of mobile">
                </div>
                <div>
                  <label style="display:block; font-size:13px; font-weight:600; margin-bottom:6px;">PAN Card Photo</label>
                  <input type="file" accept="image/*" capture="environment" class="form-control" onchange="ffCompressImage(this, document.getElementById('panB64'), document.getElementById('panPrev'))">
                  <input type="hidden" name="pan_img_b64" id="panB64">
                  <img id="panPrev" src="<?= htmlspecialchars((string)($data['pan_proof'] ?? '')) ?>" alt="PAN" style="<?= empty($data['pan_proof']) ? 'display:none;' : '' ?> margin-top:8px; max-height:110px; border-radius:8px; border:1px solid var(--ff-border);">
                </div>
              </div>
              <div style="margin-top:16px; background:var(--ff-bg); padding:12px; border-radius:10px; font-size:13px;">
                <strong>Summary:</strong> <?= htmlspecialchars((string)($data['name'] ?? '-')) ?> |
                Mobile: <?= htmlspecialchars((string)($data['mobileno'] ?? '-')) ?> |
                Aadhaar: XXXX-XXXX-<?= htmlspecialchars(substr((string)($data['aadhar'] ?? '0000'), -4)) ?> |
                Bank: <?= htmlspecialchars((string)($data['bank_name'] ?? '-')) ?>
              </div>
            <?php endif; ?>

            <div style="margin-top:20px; display:flex; justify-content:space-between; gap:10px; flex-wrap:wrap;">
              <div>
                <?php if ($step > 1): ?>
                  <a href="add-customer.php?step=<?= $step - 1 ?>" class="ff-btn ff-btn-outline">Previous Step</a>
                <?php endif; ?>
              </div>
              <button type="submit" class="ff-btn ff-btn-brand"><?= $step < 4 ? 'Save &amp; Continue' : 'Create Customer' ?></button>
            </div>
          </form>
        </section>
      </div>
    </div>
  </div>
  <?php include("footer.php"); ?>
  <script src="../assets/js/finfriend-kyc.js"></script>
</div>
</body>
</html>
