<?php
include("admin-session-header.php");
require_once(__DIR__ . "/../library/kyc_draft_helper.php");
require_once(__DIR__ . "/../library/upload_helper.php");

$draftRole = 'agent';
$draftOwner = (int)$uid;

if (isset($_GET['clear_draft']) && $_GET['clear_draft'] === '1') {
    ff_clear_kyc_draft($db_class, $draftRole, $draftOwner);
    header("Location: add-customer.php");
    exit();
}

$draft = ff_load_kyc_draft($db_class, $draftRole, $draftOwner);
$draftData = $draft['data'] ?? [];
$currentStep = (int)($draft['step'] ?? 1);
if ($currentStep < 1 || $currentStep > 4) {
    $currentStep = 1;
}

$formErr = '';
$stepErr = [];

$fields = [
    'clientname', 'mobileno', 'whatsapp_no', 'alternative_mn', 'emailid', 'dob', 'work',
    'nominee', 'address', 'pincode', 'current_address', 'current_pincode',
    'aadhar_no', 'pan_no', 'bank_name', 'bank_ac_no', 'ifsc_code', 'upi_id',
    'latitude', 'longitude', 'google_map_link', 'profile_photo', 'aadhar_proof',
    'pan_proof', 'bank_proof', 'nominee_aadhar_image'
];
$v = [];
foreach ($fields as $f) {
    $v[$f] = (string)($draftData[$f] ?? '');
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $action = (string)($_POST['wizard_action'] ?? 'next');
    $postedStep = max(1, min(4, (int)($_POST['current_step'] ?? 1)));

    foreach ($fields as $f) {
        if (isset($_POST[$f]) && !in_array($f, ['profile_photo', 'aadhar_proof', 'pan_proof', 'bank_proof', 'nominee_aadhar_image'], true)) {
            $v[$f] = $validation_class->test_input(trim((string)$_POST[$f]));
        }
    }

    $uploadMap = [
        'profile_photo_data' => ['key' => 'profile_photo', 'dir' => '../profile/'],
        'aadhar_proof_data' => ['key' => 'aadhar_proof', 'dir' => '../profile/'],
        'pan_proof_data' => ['key' => 'pan_proof', 'dir' => '../profile/'],
        'bank_proof_data' => ['key' => 'bank_proof', 'dir' => '../profile/'],
        'nominee_aadhar_data' => ['key' => 'nominee_aadhar_image', 'dir' => '../profile/'],
    ];
    foreach ($uploadMap as $postKey => $cfg) {
        if (!empty($_POST[$postKey]) && strpos((string)$_POST[$postKey], 'data:image/') === 0) {
            $saved = ff_handle_base64_image_upload((string)$_POST[$postKey], $cfg['dir']);
            if ($saved !== '') {
                $v[$cfg['key']] = $saved;
            }
        }
    }

    if ($action === 'prev') {
        $currentStep = max(1, $postedStep - 1);
        ff_save_kyc_draft($db_class, $draftRole, $draftOwner, $currentStep, $v);
    } else {
        if ($postedStep === 1) {
            if ($v['clientname'] === '') $stepErr['clientname'] = "Enter customer full name";
            if (!preg_match("/^[0-9]{10}$/", $v['mobileno'])) $stepErr['mobileno'] = "Enter a valid 10-digit mobile number";
            if ($v['dob'] === '') $stepErr['dob'] = "Select date of birth";
            if ($v['address'] === '') $stepErr['address'] = "Enter permanent address";
            if ($v['pincode'] !== '' && !preg_match("/^[0-9]{6}$/", $v['pincode'])) $stepErr['pincode'] = "Enter a valid 6-digit PIN code";
        } elseif ($postedStep === 2) {
            if ($v['aadhar_no'] === '' || !preg_match("/^[0-9]{12}$/", preg_replace('/\s+/', '', $v['aadhar_no']))) {
                $stepErr['aadhar_no'] = "Enter a valid 12-digit Aadhaar number";
            }
            if ($v['pan_no'] !== '' && !preg_match("/^[A-Z]{5}[0-9]{4}[A-Z]{1}$/i", $v['pan_no'])) {
                $stepErr['pan_no'] = "Enter a valid PAN (e.g. ABCDE1234F)";
            }
        } elseif ($postedStep === 3) {
            if ($v['bank_name'] === '') $stepErr['bank_name'] = "Enter bank name";
            if ($v['bank_ac_no'] === '') $stepErr['bank_ac_no'] = "Enter bank account number";
            if ($v['ifsc_code'] === '' || !preg_match("/^[A-Z]{4}0[A-Z0-9]{6}$/i", $v['ifsc_code'])) {
                $stepErr['ifsc_code'] = "Enter a valid 11-character IFSC code";
            }
        }

        if (!empty($stepErr)) {
            $currentStep = $postedStep;
            ff_save_kyc_draft($db_class, $draftRole, $draftOwner, $currentStep, $v);
        } elseif ($postedStep < 4 && $action === 'next') {
            $currentStep = $postedStep + 1;
            ff_save_kyc_draft($db_class, $draftRole, $draftOwner, $currentStep, $v);
        } elseif ($postedStep === 4 && $action === 'submit') {
            $dup = $db_class->fetchOnePrepared(
                "SELECT customer_id, name FROM customer WHERE mobileno = ? AND deleted_at IS NULL LIMIT 1",
                [$v['mobileno']]
            );
            if ($dup) {
                $dupName = trim((string)($dup['name'] ?? 'an existing customer'));
                $formErr = "Mobile " . htmlspecialchars($v['mobileno']) . " is already registered to " . htmlspecialchars($dupName) . ". Please use a different mobile number.";
                $currentStep = 1;
            } else {
                $timezone = new DateTimeZone("Asia/Kolkata");
                $now = new DateTime("now", $timezone);
                $d = $now->format("Y-m-d");
                $t = $now->format("H:i:s");
                $defaultPwd = substr($v['mobileno'], -4) . "1234";
                $hashedPwd = DatabaseClass::hashPassword($defaultPwd);

                try {
                    $db_class->prepareAndExecute(
                        "INSERT INTO customer (
                            company_id, company_name, name, mobileno, whatsapp_no, email_id, address, pincode, dob,
                            password, profile_photo, bank_name, bank_ac_no, bank_ifsc_code, upi_id, bank_proof,
                            bank_verification_status, pan_card_no, pan_proof, pan_verification_status,
                            aadhar_card_no, aadhar_card_proof, aadhar_card_verification_status,
                            latitude, longitude, active_sts, performance_color,
                            created_date, created_time, created_by, created_by_id,
                            edited_date, edited_time, edited_by, edited_by_id,
                            original_password, last_login_date, last_login_time,
                            agent_id, otp, work, nominee, cibil_score, alternative_mn,
                            nominee_aadhar_image, current_address, current_pincode, prime, branch_id, google_map_link
                        ) VALUES (
                            1, 'Devasena', ?, ?, ?, ?, ?, ?, ?,
                            ?, ?, ?, ?, ?, ?, ?,
                            'Pending', ?, ?, 'Pending',
                            ?, ?, 'Pending',
                            ?, ?, 'Y', 'Green',
                            ?, ?, ?, ?,
                            ?, ?, ?, ?,
                            '', ?, ?,
                            ?, '', ?, ?, 0, ?,
                            ?, ?, ?, 'N', ?, ?
                        )",
                        [
                            $v['clientname'],
                            $v['mobileno'],
                            $v['whatsapp_no'] !== '' ? $v['whatsapp_no'] : $v['mobileno'],
                            $v['emailid'],
                            $v['address'],
                            $v['pincode'],
                            $v['dob'],
                            $hashedPwd,
                            $v['profile_photo'],
                            $v['bank_name'],
                            $v['bank_ac_no'],
                            strtoupper($v['ifsc_code']),
                            $v['upi_id'],
                            $v['bank_proof'],
                            strtoupper($v['pan_no']),
                            $v['pan_proof'],
                            preg_replace('/\s+/', '', $v['aadhar_no']),
                            $v['aadhar_proof'],
                            $v['latitude'],
                            $v['longitude'],
                            $d, $t, $utype, $uid,
                            $d, $t, $utype, $uid,
                            $d, $t,
                            $uid,
                            $v['work'],
                            $v['nominee'],
                            $v['alternative_mn'],
                            $v['nominee_aadhar_image'],
                            $v['current_address'] !== '' ? $v['current_address'] : $v['address'],
                            $v['current_pincode'] !== '' ? $v['current_pincode'] : $v['pincode'],
                            $agent_branch_id,
                            $v['google_map_link']
                        ]
                    );

                    $newCid = (int)$db_class->getPdo()->lastInsertId();
                    require_once("../library/AppPushHelper.php");
                    $emRes = AppPushHelper::notifyCustomer(
                        $db_class,
                        $newCid,
                        'Welcome to Devasena — Account Activated',
                        "Your Devasena Passbook account is ready.\nUsername (Mobile): {$v['mobileno']}\nDefault Password: {$defaultPwd}\nPlease sign in on the Devasena Android app and set your new password.",
                        'account',
                        true
                    );
                    $emMsg = !empty($emRes['email_ok'])
                        ? " (Welcome email sent)"
                        : " (Email not sent: " . ($emRes['email_error'] ?: 'no email') . ")";

                    ff_clear_kyc_draft($db_class, $draftRole, $draftOwner);
                    header("Location: customer.php?status=" . urlencode("Customer created - " . $v['clientname'] . " | Password: " . $defaultPwd . $emMsg));
                    exit();
                } catch (Throwable $e) {
                    $formErr = "Could not save customer: " . $e->getMessage();
                }
            }
        }
    }
}

$pct = (int)(($currentStep / 4) * 100);
$stepsLabels = [
    1 => 'Personal & Address',
    2 => 'Identity (Aadhaar / PAN)',
    3 => 'Bank & IFSC',
    4 => 'Photo & Review'
];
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
                        <div class="ff-center-wrap" style="max-width: 880px; margin: 0 auto;">
                            <div class="ff-page-head">
                                <div>
                                    <h1>Add Customer (KYC Wizard)</h1>
                                    <p>Step <?php echo $currentStep; ?> of 4: <?php echo $stepsLabels[$currentStep]; ?> — Draft auto-saved</p>
                                </div>
                                <div class="d-flex gap-2">
                                    <a href="add-customer.php?clear_draft=1" class="ff-btn ff-btn-outline ff-btn-sm">Reset Draft</a>
                                    <a href="customer.php" class="ff-btn ff-btn-outline ff-btn-sm"><i class="fe fe-arrow-left"></i> Customers</a>
                                </div>
                            </div>

                            <?php if ($formErr !== ''): ?>
                                <div class="ff-state-error mb-3"><i class="fe fe-alert-circle"></i> <?php echo htmlspecialchars($formErr); ?></div>
                            <?php endif; ?>

                            <div class="ff-card mb-3">
                                <div style="display:flex; justify-content:space-between; font-size:12px; font-weight:700; margin-bottom:8px;">
                                    <span>Step <?php echo $currentStep; ?> of 4: <?php echo htmlspecialchars($stepsLabels[$currentStep]); ?></span>
                                    <span><?php echo $pct; ?>%</span>
                                </div>
                                <div style="height:8px; background:var(--ff-bg); border-radius:999px; overflow:hidden; margin-bottom:12px;">
                                    <div style="height:100%; width:<?php echo $pct; ?>%; background:var(--ff-brand); transition:width 0.2s;"></div>
                                </div>
                                <div style="display:flex; gap:8px; flex-wrap:wrap;">
                                    <?php foreach ($stepsLabels as $num => $lbl): ?>
                                        <span class="ff-badge <?php echo $num === $currentStep ? 'ff-badge-danger' : ($num < $currentStep ? 'ff-badge-success' : 'ff-badge-neutral'); ?>">
                                            <?php echo $num . '. ' . htmlspecialchars($lbl); ?>
                                        </span>
                                    <?php endforeach; ?>
                                </div>
                            </div>

                            <div class="ff-card">
                                <form method="post" action="add-customer.php" id="kycWizardForm">
                                    <input type="hidden" name="current_step" value="<?php echo $currentStep; ?>">
                                    <input type="hidden" name="wizard_action" id="wizardAction" value="<?php echo $currentStep === 4 ? 'submit' : 'next'; ?>">

                                    <?php if ($currentStep === 1): ?>
                                        <div class="ff-grid-2">
                                            <div class="form-group mb-3">
                                                <label class="form-label fw-semibold">Full Name <span class="text-danger">*</span></label>
                                                <input type="text" class="form-control" name="clientname" value="<?php echo htmlspecialchars($v['clientname']); ?>" placeholder="Customer full name" required>
                                                <?php if (!empty($stepErr['clientname'])): ?><span class="text-danger small"><?php echo htmlspecialchars($stepErr['clientname']); ?></span><?php endif; ?>
                                            </div>
                                            <div class="form-group mb-3">
                                                <label class="form-label fw-semibold">Mobile Number <span class="text-danger">*</span></label>
                                                <input type="tel" class="form-control" name="mobileno" maxlength="10" value="<?php echo htmlspecialchars($v['mobileno']); ?>" placeholder="10-digit mobile" required>
                                                <?php if (!empty($stepErr['mobileno'])): ?><span class="text-danger small"><?php echo htmlspecialchars($stepErr['mobileno']); ?></span><?php endif; ?>
                                            </div>
                                        </div>

                                        <div class="ff-grid-3">
                                            <div class="form-group mb-3">
                                                <label class="form-label fw-semibold">WhatsApp Number</label>
                                                <input type="tel" class="form-control" name="whatsapp_no" maxlength="10" value="<?php echo htmlspecialchars($v['whatsapp_no']); ?>" placeholder="Same if blank">
                                            </div>
                                            <div class="form-group mb-3">
                                                <label class="form-label fw-semibold">Date of Birth <span class="text-danger">*</span></label>
                                                <input type="date" class="form-control" name="dob" value="<?php echo htmlspecialchars($v['dob']); ?>" required>
                                                <?php if (!empty($stepErr['dob'])): ?><span class="text-danger small"><?php echo htmlspecialchars($stepErr['dob']); ?></span><?php endif; ?>
                                            </div>
                                            <div class="form-group mb-3">
                                                <label class="form-label fw-semibold">Occupation / Work</label>
                                                <input type="text" class="form-control" name="work" value="<?php echo htmlspecialchars($v['work']); ?>" placeholder="e.g. Shopkeeper">
                                            </div>
                                        </div>

                                        <div class="ff-grid-2">
                                            <div class="form-group mb-3">
                                                <label class="form-label fw-semibold">Nominee Name</label>
                                                <input type="text" class="form-control" name="nominee" value="<?php echo htmlspecialchars($v['nominee']); ?>" placeholder="Nominee full name">
                                            </div>
                                            <div class="form-group mb-3">
                                                <label class="form-label fw-semibold">PIN Code</label>
                                                <input type="text" class="form-control" name="pincode" id="ff_pincode" maxlength="6" value="<?php echo htmlspecialchars($v['pincode']); ?>" placeholder="6-digit PIN" onblur="if(typeof ffLookupPin==='function')ffLookupPin(this.value,'ff_pin_hint')">
                                                <div id="ff_pin_hint" class="form-text"></div>
                                                <?php if (!empty($stepErr['pincode'])): ?><span class="text-danger small"><?php echo htmlspecialchars($stepErr['pincode']); ?></span><?php endif; ?>
                                            </div>
                                        </div>

                                        <div class="form-group mb-3">
                                            <label class="form-label fw-semibold">Permanent Address <span class="text-danger">*</span></label>
                                            <textarea class="form-control" name="address" rows="2" placeholder="Door no, street, area, city" required><?php echo htmlspecialchars($v['address']); ?></textarea>
                                            <?php if (!empty($stepErr['address'])): ?><span class="text-danger small"><?php echo htmlspecialchars($stepErr['address']); ?></span><?php endif; ?>
                                        </div>

                                    <?php elseif ($currentStep === 2): ?>
                                        <div class="ff-grid-2">
                                            <div class="form-group mb-3">
                                                <label class="form-label fw-semibold">Aadhaar Number <span class="text-danger">*</span></label>
                                                <input type="text" class="form-control" name="aadhar_no" maxlength="12" value="<?php echo htmlspecialchars($v['aadhar_no']); ?>" placeholder="12-digit Aadhaar" required>
                                                <?php if (!empty($stepErr['aadhar_no'])): ?><span class="text-danger small"><?php echo htmlspecialchars($stepErr['aadhar_no']); ?></span><?php endif; ?>
                                            </div>
                                            <div class="form-group mb-3">
                                                <label class="form-label fw-semibold">PAN Number</label>
                                                <input type="text" class="form-control text-uppercase" name="pan_no" maxlength="10" value="<?php echo htmlspecialchars($v['pan_no']); ?>" placeholder="ABCDE1234F">
                                                <?php if (!empty($stepErr['pan_no'])): ?><span class="text-danger small"><?php echo htmlspecialchars($stepErr['pan_no']); ?></span><?php endif; ?>
                                            </div>
                                        </div>

                                        <div class="ff-grid-2">
                                            <div class="form-group mb-3">
                                                <label class="form-label fw-semibold">Aadhaar Photo (Camera / Upload)</label>
                                                <input type="file" class="form-control" accept="image/*" capture="environment" onchange="ffCompressToInput(this, 'aadhar_proof_data', 'aadhar_preview')">
                                                <input type="hidden" name="aadhar_proof_data" id="aadhar_proof_data">
                                                <img id="aadhar_preview" src="<?php echo ($v['aadhar_proof'] !== '' && file_exists($v['aadhar_proof'])) ? htmlspecialchars($v['aadhar_proof']) : ''; ?>" style="<?php echo ($v['aadhar_proof'] !== '' && file_exists($v['aadhar_proof'])) ? 'display:block;' : 'display:none;'; ?> max-width:140px; margin-top:8px; border-radius:8px;">
                                            </div>
                                            <div class="form-group mb-3">
                                                <label class="form-label fw-semibold">PAN Photo (Camera / Upload)</label>
                                                <input type="file" class="form-control" accept="image/*" capture="environment" onchange="ffCompressToInput(this, 'pan_proof_data', 'pan_preview')">
                                                <input type="hidden" name="pan_proof_data" id="pan_proof_data">
                                                <img id="pan_preview" src="<?php echo ($v['pan_proof'] !== '' && file_exists($v['pan_proof'])) ? htmlspecialchars($v['pan_proof']) : ''; ?>" style="<?php echo ($v['pan_proof'] !== '' && file_exists($v['pan_proof'])) ? 'display:block;' : 'display:none;'; ?> max-width:140px; margin-top:8px; border-radius:8px;">
                                            </div>
                                        </div>

                                    <?php elseif ($currentStep === 3): ?>
                                        <div class="ff-grid-2">
                                            <div class="form-group mb-3">
                                                <label class="form-label fw-semibold">IFSC Code <span class="text-danger">*</span></label>
                                                <input type="text" class="form-control text-uppercase" name="ifsc_code" id="ff_ifsc" maxlength="11" value="<?php echo htmlspecialchars($v['ifsc_code']); ?>" placeholder="e.g. SBIN0001234" onblur="if(typeof ffLookupIfsc==='function')ffLookupIfsc(this.value,'ff_bank_name','ff_ifsc_hint')" required>
                                                <div id="ff_ifsc_hint" class="form-text"></div>
                                                <?php if (!empty($stepErr['ifsc_code'])): ?><span class="text-danger small"><?php echo htmlspecialchars($stepErr['ifsc_code']); ?></span><?php endif; ?>
                                            </div>
                                            <div class="form-group mb-3">
                                                <label class="form-label fw-semibold">Bank Name <span class="text-danger">*</span></label>
                                                <input type="text" class="form-control" name="bank_name" id="ff_bank_name" value="<?php echo htmlspecialchars($v['bank_name']); ?>" placeholder="Auto-filled from IFSC" required>
                                                <?php if (!empty($stepErr['bank_name'])): ?><span class="text-danger small"><?php echo htmlspecialchars($stepErr['bank_name']); ?></span><?php endif; ?>
                                            </div>
                                        </div>

                                        <div class="ff-grid-2">
                                            <div class="form-group mb-3">
                                                <label class="form-label fw-semibold">Account Number <span class="text-danger">*</span></label>
                                                <input type="text" class="form-control" name="bank_ac_no" value="<?php echo htmlspecialchars($v['bank_ac_no']); ?>" placeholder="Bank account number" required>
                                                <?php if (!empty($stepErr['bank_ac_no'])): ?><span class="text-danger small"><?php echo htmlspecialchars($stepErr['bank_ac_no']); ?></span><?php endif; ?>
                                            </div>
                                            <div class="form-group mb-3">
                                                <label class="form-label fw-semibold">UPI ID (Optional)</label>
                                                <input type="text" class="form-control" name="upi_id" value="<?php echo htmlspecialchars($v['upi_id']); ?>" placeholder="name@upi">
                                            </div>
                                        </div>

                                        <div class="form-group mb-3">
                                            <label class="form-label fw-semibold">Bank Passbook / Cheque Photo</label>
                                            <input type="file" class="form-control" accept="image/*" capture="environment" onchange="ffCompressToInput(this, 'bank_proof_data', 'bank_preview')">
                                            <input type="hidden" name="bank_proof_data" id="bank_proof_data">
                                            <img id="bank_preview" src="<?php echo ($v['bank_proof'] !== '' && file_exists($v['bank_proof'])) ? htmlspecialchars($v['bank_proof']) : ''; ?>" style="<?php echo ($v['bank_proof'] !== '' && file_exists($v['bank_proof'])) ? 'display:block;' : 'display:none;'; ?> max-width:140px; margin-top:8px; border-radius:8px;">
                                        </div>

                                    <?php else: ?>
                                        <div class="form-group mb-3">
                                            <label class="form-label fw-semibold">Customer Live Photo (Camera / Upload)</label>
                                            <input type="file" class="form-control" accept="image/*" capture="user" onchange="ffCompressToInput(this, 'profile_photo_data', 'profile_preview')">
                                            <input type="hidden" name="profile_photo_data" id="profile_photo_data">
                                            <img id="profile_preview" src="<?php echo ($v['profile_photo'] !== '' && file_exists($v['profile_photo'])) ? htmlspecialchars($v['profile_photo']) : ''; ?>" style="<?php echo ($v['profile_photo'] !== '' && file_exists($v['profile_photo'])) ? 'display:block;' : 'display:none;'; ?> max-width:140px; margin-top:8px; border-radius:10px;">
                                        </div>

                                        <div class="ff-card" style="background: var(--ff-surface-2); box-shadow: none;">
                                            <h4 class="mb-3 fw-bold">Review Customer Summary</h4>
                                            <div class="ff-grid-2 small">
                                                <div><strong>Name:</strong> <?php echo htmlspecialchars($v['clientname']); ?></div>
                                                <div><strong>Mobile:</strong> <?php echo htmlspecialchars($v['mobileno']); ?></div>
                                                <div><strong>DOB:</strong> <?php echo htmlspecialchars($v['dob']); ?></div>
                                                <div><strong>Aadhaar:</strong> <?php echo $v['aadhar_no'] !== '' ? 'XXXX-XXXX-' . htmlspecialchars(substr(preg_replace('/\s+/', '', $v['aadhar_no']), -4)) : '-'; ?></div>
                                                <div><strong>PAN:</strong> <?php echo htmlspecialchars($v['pan_no'] ?: '-'); ?></div>
                                                <div><strong>Bank:</strong> <?php echo htmlspecialchars($v['bank_name'] . ' (' . $v['ifsc_code'] . ')'); ?></div>
                                                <div><strong>Account:</strong> <?php echo htmlspecialchars($v['bank_ac_no']); ?></div>
                                                <div><strong>Address:</strong> <?php echo htmlspecialchars($v['address']); ?></div>
                                            </div>
                                        </div>
                                    <?php endif; ?>

                                    <div class="d-flex justify-content-between align-items-center mt-4">
                                        <div>
                                            <?php if ($currentStep > 1): ?>
                                                <button type="submit" class="ff-btn ff-btn-outline" onclick="document.getElementById('wizardAction').value='prev';" formnovalidate>
                                                    <i class="fe fe-arrow-left"></i> Previous
                                                </button>
                                            <?php else: ?>
                                                <a href="customer.php" class="ff-btn ff-btn-outline">Cancel</a>
                                            <?php endif; ?>
                                        </div>

                                        <div>
                                            <?php if ($currentStep < 4): ?>
                                                <button type="submit" class="ff-btn ff-btn-primary" onclick="document.getElementById('wizardAction').value='next';">
                                                    Save & Next <i class="fe fe-arrow-right"></i>
                                                </button>
                                            <?php else: ?>
                                                <button type="submit" class="ff-btn ff-btn-brand" onclick="document.getElementById('wizardAction').value='submit';">
                                                    <i class="fe fe-check-circle"></i> Submit Customer KYC
                                                </button>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="../assets/js/finfriend-kyc.js"></script>
    <script>
    function ffCompressToInput(fileInput, hiddenId, previewId) {
        if (!fileInput.files || !fileInput.files[0]) return;
        if (typeof ffCompressImage === 'function') {
            ffCompressImage(fileInput.files[0], function(dataUrl) {
                document.getElementById(hiddenId).value = dataUrl;
                var img = document.getElementById(previewId);
                if (img) {
                    img.src = dataUrl;
                    img.style.display = 'block';
                }
            });
        }
    }
    </script>
    <?php include("footer.php"); ?>
</body>
</html>
