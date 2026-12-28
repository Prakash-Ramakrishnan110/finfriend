<?php
include("admin-session-header.php");
require_once("../library/security_helper.php");
require_once("../library/account_delete_helper.php");
require_once("../library/AppPushHelper.php");
require_once("../library/agreement_helper.php");
require_once("../library/field_visit_helper.php");
ff_ensure_loan_agreements_table($db_class);
ff_ensure_field_visits_schema($db_class);

$db_class->prepareAndExecute(
    "CREATE TABLE IF NOT EXISTS account_requests (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(150) NOT NULL,
        mobileno VARCHAR(20) NOT NULL,
        whatsapp_no VARCHAR(20) NOT NULL DEFAULT '',
        email_id VARCHAR(150) NOT NULL DEFAULT '',
        aadhar_no VARCHAR(20) NOT NULL DEFAULT '',
        pan_no VARCHAR(20) NOT NULL DEFAULT '',
        address TEXT NOT NULL,
        pincode VARCHAR(10) NOT NULL,
        work VARCHAR(120) NOT NULL DEFAULT '',
        district_id INT NOT NULL DEFAULT 0,
        branch_id INT NOT NULL DEFAULT 0,
        status VARCHAR(20) NOT NULL DEFAULT 'pending',
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
    )"
);
try {
    $db_class->prepareAndExecute("ALTER TABLE account_requests ADD COLUMN district_id INT NOT NULL DEFAULT 0 AFTER work");
} catch (Throwable $e) {
}
try {
    $db_class->prepareAndExecute("ALTER TABLE account_requests ADD COLUMN branch_id INT NOT NULL DEFAULT 0 AFTER district_id");
} catch (Throwable $e) {
}

[$scopeAgentsSql, $scopeAgentsParams] = ff_branch_scope_clause('branch_id', $isSuperAdmin, $admin_district_branch_ids);
$branchAgents = $db_class->fetchAllPrepared(
    "SELECT agent_id, name, branch_id FROM agent WHERE active_sts = 'Y' AND {$scopeAgentsSql} ORDER BY name ASC",
    $scopeAgentsParams
);

$reqNotice = '';
if (!empty($_SESSION['ff_new_cust_notice'])) {
    $reqNotice = (string)$_SESSION['ff_new_cust_notice'];
    unset($_SESSION['ff_new_cust_notice']);
}
$reqErr = '';
$errReqId = 0;
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['request_loan_cid'])) {
    if (!ff_verify_csrf()) {
        $reqErr = 'Invalid or expired form token. Please refresh and try again.';
    } else {
        $lcid = (int)$_POST['request_loan_cid'];
        $lcRow = $db_class->fetchOnePrepared(
            "SELECT customer_id, name, mobileno, branch_id, active_sts FROM customer WHERE customer_id = ? AND deleted_at IS NULL LIMIT 1",
            [$lcid]
        );
        if ($lcRow === null || !ff_can_access_branch($db_class, $utype, (int)$uid, $admin_district_id, $isSuperAdmin, (int)$lcRow['branch_id'])) {
            ff_deny_access($db_class, $utype, (int)$uid, 'Cannot request loan for customer outside your district.', 'customer', $lcid);
        } elseif (($lcRow['active_sts'] ?? '') !== 'Y') {
            $reqErr = 'Customer account must be active to request a loan.';
        } else {
            $existingReq = $db_class->fetchOnePrepared(
                "SELECT loan_request_id FROM loan_request WHERE customer_id = ? AND request_status = 'Requested' LIMIT 1",
                [$lcid]
            );
            if ($existingReq !== null) {
                $reqErr = htmlspecialchars((string)$lcRow['name']) . ' already has a pending loan request (#' . (int)$existingReq['loan_request_id'] . ').';
            } else {
                $db_class->beginTransaction();
                try {
                    $loanSlot = $db_class->fetchOnePrepared(
                        "SELECT loan_id FROM loan WHERE branch_id = ? AND loan_status IN ('Sales', 'Re-Sales') ORDER BY loan_id ASC LIMIT 1 FOR UPDATE",
                        [(int)$lcRow['branch_id']]
                    );
                    if ($loanSlot === null) {
                        throw new RuntimeException('No available loan slots right now in this branch.');
                    }
                    $tz = new DateTimeZone('Asia/Kolkata');
                    $now = new DateTimeImmutable('now', $tz);
                    $d = $now->format('Y/m/d');
                    $t = $now->format('H:i:s');
                    $db_class->prepareAndExecute(
                        "INSERT INTO loan_request (loan_id, customer_id, requested_by, requested_by_id, requested_date, requested_time, request_status, status_by, status_by_id, status_date, status_time, reason, latitude, longitude, branch_id)
                         VALUES (?, ?, ?, ?, ?, ?, 'Requested', '', 0, ?, ?, 'Admin request', '', '', ?)",
                        [(int)$loanSlot['loan_id'], $lcid, $utype, (int)$uid, $d, $t, $d, $t, (int)$lcRow['branch_id']]
                    );
                    $newReqId = (int)$db_class->getPdo()->lastInsertId();
                    $latestAgr = $db_class->fetchOnePrepared(
                        "SELECT agreement_id FROM loan_agreements WHERE customer_id = ? ORDER BY agreement_id DESC LIMIT 1",
                        [$lcid]
                    );
                    if ($latestAgr !== null) {
                        $db_class->prepareAndExecute(
                            "UPDATE loan_agreements SET loan_request_id = ?, loan_id = ? WHERE agreement_id = ?",
                            [$newReqId, (int)$loanSlot['loan_id'], (int)$latestAgr['agreement_id']]
                        );
                    }
                    $db_class->prepareAndExecute("UPDATE loan SET loan_status = 'Requested' WHERE loan_id = ?", [(int)$loanSlot['loan_id']]);
                    $db_class->commit();
                    ff_audit_log($db_class, $utype, (int)$uid, 'admin_loan_requested', 'loan_request', $newReqId, ['customer_id' => $lcid, 'loan_id' => (int)$loanSlot['loan_id']]);
                    $agrWarn = ($latestAgr === null)
                        ? ' <strong>Warning:</strong> Agreement not signed yet &mdash; please get the customer signature in the app before approving.'
                        : '';
                    $reqNotice = "Loan request <strong>#{$newReqId}</strong> created for <strong>" . htmlspecialchars((string)$lcRow['name']) . "</strong>! Review it in <a href='loan-request.php'><strong>Loans &rarr; Loan Requests</strong></a>.{$agrWarn}";
                } catch (Throwable $e) {
                    $db_class->rollback();
                    $reqErr = $e->getMessage();
                }
            }
        }
    }
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reset_customer_pwd_id'])) {
    if (!ff_verify_csrf()) {
        $reqErr = 'Invalid or expired form token. Please refresh and try again.';
    } else {
        $rcid = (int)$_POST['reset_customer_pwd_id'];
        $cRow = $db_class->fetchOnePrepared("SELECT customer_id, name, mobileno, branch_id FROM customer WHERE customer_id = ? AND deleted_at IS NULL LIMIT 1", [$rcid]);
        if ($cRow === null || !ff_can_access_branch($db_class, $utype, (int)$uid, $admin_district_id, $isSuperAdmin, (int)$cRow['branch_id'])) {
            ff_deny_access($db_class, $utype, (int)$uid, 'Cannot reset password for customer outside your district.', 'customer', $rcid);
        }
        $tempPwd = bin2hex(random_bytes(4));
        $pwdHash = DatabaseClass::hashPassword($tempPwd);
        $db_class->prepareAndExecute(
            "UPDATE customer SET password = ?, must_change_password = 1, session_version = session_version + 1 WHERE customer_id = ?",
            [$pwdHash, $rcid]
        );
        $db_class->prepareAndExecute("DELETE FROM api_tokens WHERE user_type = 'customer' AND user_id = ?", [$rcid]);
        ff_audit_log($db_class, $utype, (int)$uid, 'customer_temp_password_reset', 'customer', $rcid, ['mobileno' => (string)$cRow['mobileno']]);
        $emRes = AppPushHelper::notifyCustomer(
            $db_class,
            $rcid,
            'Devasena — Temporary Password Reset',
            "Your Devasena Passbook password has been reset.\nUsername (Mobile): {$cRow['mobileno']}\nTemporary Password: {$tempPwd}\nPlease sign in on the Devasena Android app and set your new password.",
            'account',
            true
        );
        $emStatus = !empty($emRes['email_ok'])
            ? 'Email sent successfully.'
            : 'Email NOT sent: ' . htmlspecialchars((string)($emRes['email_error'] ?? 'unknown error'));
        $reqNotice = "Temporary password reset for <strong>" . htmlspecialchars((string)$cRow['name']) . "</strong> &mdash; "
            . "App Username (Mobile): <code>" . htmlspecialchars((string)$cRow['mobileno']) . "</code> | "
            . "Temporary Password: <code>" . htmlspecialchars($tempPwd) . "</code> ({$emStatus})";
    }
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_customer_id'])) {
    if (!ff_verify_csrf()) {
        $reqErr = 'Invalid or expired form token. Please refresh and try again.';
    } else {
        $res = ff_delete_or_deactivate_account($db_class, 'customer', (int)$_POST['delete_customer_id'], (int)$uid, $isSuperAdmin);
        if ($res['ok']) {
            $reqNotice = htmlspecialchars($res['message']);
        } else {
            $reqErr = $res['message'];
        }
    }
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reassign_cid'], $_POST['new_agent_id'])) {
    if (!ff_verify_csrf()) {
        $reqErr = 'Invalid or expired form token. Please refresh and try again.';
    } else {
        $rCid = (int)$_POST['reassign_cid'];
        $newAgentId = (int)$_POST['new_agent_id'];
        $custRow = $db_class->fetchOnePrepared("SELECT customer_id, branch_id FROM customer WHERE customer_id = ? AND deleted_at IS NULL LIMIT 1", [$rCid]);
        if ($custRow === null || !ff_can_access_branch($db_class, $utype, (int)$uid, $admin_district_id, $isSuperAdmin, (int)$custRow['branch_id'])) {
            ff_deny_access($db_class, $utype, (int)$uid, 'Cannot reassign customer outside your district.', 'customer', $rCid);
        }
        $agRow = $db_class->fetchOnePrepared(
            "SELECT agent_id, name, branch_id FROM agent WHERE agent_id = ? AND active_sts = 'Y' LIMIT 1",
            [$newAgentId]
        );
        if ($agRow === null || !ff_can_access_branch($db_class, $utype, (int)$uid, $admin_district_id, $isSuperAdmin, (int)$agRow['branch_id'])) {
            $reqErr = 'Selected agent is invalid or outside your district.';
        } else {
            $db_class->prepareAndExecute("UPDATE customer SET agent_id = ? WHERE customer_id = ?", [$newAgentId, $rCid]);
            ff_audit_log($db_class, $utype, (int)$uid, 'customer_agent_reassigned', 'customer', $rCid, ['agent_id' => $newAgentId]);
            $reqNotice = "Customer #$rCid assigned to Agent " . htmlspecialchars((string)$agRow['name']) . ".";
        }
    }
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['req_id'], $_POST['req_action'])) {
    if (!ff_verify_csrf()) {
        $reqErr = 'Invalid or expired form token. Please refresh and try again.';
    } else {
        $reqId = (int)$_POST['req_id'];
        $reqAction = (string)$_POST['req_action'];
        $reqRow = $db_class->fetchOnePrepared("SELECT * FROM account_requests WHERE id = ? AND status = 'pending' LIMIT 1", [$reqId]);
        if ($reqRow !== null && !$isSuperAdmin) {
            $rBid = (int)($reqRow['branch_id'] ?? 0);
            $rDid = (int)($reqRow['district_id'] ?? 0);
            $allowedByBranch = ($rBid > 0 && in_array($rBid, $admin_district_branch_ids, true));
            $allowedByDist = ($rBid === 0 && $rDid > 0 && $rDid === (int)$admin_district_id);
            $unassigned = ($rBid === 0 && $rDid === 0);
            if (!$allowedByBranch && !$allowedByDist && !$unassigned) {
                ff_deny_access($db_class, $utype, (int)$uid, 'Account request belongs to another district.', 'account_requests', $reqId);
            }
        }
        if ($reqRow === null) {
            $reqErr = "Account request #REQ-{$reqId} was not found or has already been processed.";
        } else {
            if ($reqAction === 'reject') {
                $db_class->prepareAndExecute("UPDATE account_requests SET status = 'rejected' WHERE id = ?", [$reqId]);
                ff_audit_log($db_class, $utype, $uid, 'account_request_rejected', 'account_requests', $reqId, []);
                $reqNotice = "Account request #REQ-{$reqId} marked as rejected.";
            } elseif ($reqAction === 'approve') {
                $mob = (string)$reqRow['mobileno'];
                $dup = $db_class->fetchOnePrepared("SELECT customer_id, name FROM customer WHERE mobileno = ? AND deleted_at IS NULL LIMIT 1", [$mob]);
                $selectedAgentId = (int)($_POST['agent_id'] ?? 0);
                $agentRow = $selectedAgentId > 0
                    ? $db_class->fetchOnePrepared(
                        "SELECT agent_id, branch_id FROM agent WHERE agent_id = ? AND active_sts = 'Y' AND {$scopeAgentsSql} LIMIT 1",
                        array_merge([$selectedAgentId], $scopeAgentsParams)
                    )
                    : null;
                if ($dup !== null) {
                    $errReqId = $reqId;
                    $dupName = trim((string)($dup['name'] ?? 'an existing customer'));
                    $reqErr = "Cannot approve: Mobile {$mob} is already registered to {$dupName}. Click Reject to remove this duplicate request.";
                } elseif ($agentRow === null) {
                    $errReqId = $reqId;
                    $reqErr = "Please select a valid active Agent in your district before approving.";
                } else {
                    try {
                        $tz = new DateTimeZone('Asia/Kolkata');
                        $now = new DateTime('now', $tz);
                        $tempPwd = bin2hex(random_bytes(6));
                        $pwdHash = DatabaseClass::hashPassword($tempPwd);
                        $agentId = (int)$agentRow['agent_id'];
                        $targetBranchId = (int)$agentRow['branch_id'];

                        $db_class->prepareAndExecute(
                            "INSERT INTO customer (company_id, company_name, name, mobileno, whatsapp_no, email_id, address, pincode, dob, password, must_change_password, original_password, profile_photo, bank_name, bank_ac_no, bank_ifsc_code, upi_id, bank_proof, bank_verification_status, pan_card_no, pan_proof, pan_verification_status, aadhar_card_no, aadhar_card_proof, aadhar_card_verification_status, latitude, longitude, active_sts, performance_color, created_date, created_time, created_by, created_by_id, edited_date, edited_time, edited_by, edited_by_id, last_login_date, last_login_time, agent_id, otp, work, nominee, cibil_score, alternative_mn, nominee_aadhar_image, current_address, current_pincode, prime, branch_id, google_map_link)
                             VALUES (1, 'Devasena', ?, ?, ?, ?, ?, ?, '', ?, 1, '', '', '', '', '', '', '', 'N', ?, '', 'N', ?, '', 'N', '', '', 'Y', '', ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, '', ?, '', 0, '', '', '', '', 'N', ?, '')",
                            [
                                (string)$reqRow['name'],
                                $mob,
                                (string)$reqRow['whatsapp_no'],
                                (string)$reqRow['email_id'],
                                (string)$reqRow['address'],
                                (string)$reqRow['pincode'],
                                $pwdHash,
                                (string)$reqRow['pan_no'],
                                (string)$reqRow['aadhar_no'],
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
                                $agentId,
                                (string)$reqRow['work'],
                                $targetBranchId,
                            ]
                        );
                        $newCid = (int)$db_class->getPdo()->lastInsertId();
                        if (!empty($reqRow['signup_lat']) && !empty($reqRow['signup_lng'])) {
                            $db_class->prepareAndExecute(
                                "UPDATE customer SET signup_lat = ?, signup_lng = ? WHERE customer_id = ?",
                                [(string)$reqRow['signup_lat'], (string)$reqRow['signup_lng'], $newCid]
                            );
                        }
                        $db_class->prepareAndExecute("UPDATE account_requests SET status = 'approved' WHERE id = ?", [$reqId]);
                        ff_audit_log($db_class, $utype, $uid, 'account_request_approved', 'customer', $newCid, ['req_id' => $reqId, 'agent_id' => $agentId, 'branch_id' => $targetBranchId, 'must_change_password' => 1]);
                        $emRes = AppPushHelper::notifyCustomer(
                            $db_class,
                            $newCid,
                            'Welcome to Devasena — Account Activated',
                            "Your Devasena Passbook account is ready.\nUsername (Mobile): {$mob}\nTemporary Password: {$tempPwd}\nPlease sign in on the Devasena Android app and set your new password.",
                            'account',
                            true
                        );
                        $emStatus = !empty($emRes['email_ok'])
                            ? 'Welcome email sent.'
                            : 'Email NOT sent: ' . htmlspecialchars((string)($emRes['email_error'] ?? 'unknown error'));
                        $reqNotice = "Customer account created for <strong>" . htmlspecialchars((string)$reqRow['name']) . "</strong> &mdash; "
                            . "App Username (Mobile): <code>" . htmlspecialchars($mob) . "</code> | "
                            . "Temporary Password: <code>" . htmlspecialchars($tempPwd) . "</code> "
                            . "(Assigned to Agent #$agentId. {$emStatus})";
                    } catch (Throwable $e) {
                        $reqErr = 'Could not approve request: ' . $e->getMessage();
                    }
                }
            }
        }
    }
}

$q = trim((string)($_GET['q'] ?? ''));
$kycFilter = (string)($_GET['kyc'] ?? 'all');

$appRequests = [];
if (in_array($kycFilter, ['all', 'app_requests'], true)) {
    if ($isSuperAdmin) {
        $appRequests = $db_class->fetchAllPrepared(
            "SELECT ar.*, d.name AS district_name, b.name AS branch_name
             FROM account_requests ar
             LEFT JOIN districts d ON d.district_id = ar.district_id
             LEFT JOIN branch b ON b.branch_id = ar.branch_id
             WHERE ar.status = 'pending'
             ORDER BY ar.id DESC
             LIMIT 50"
        );
    } else {
        [$arBrSql, $arBrParams] = ff_branch_scope_clause('ar.branch_id', false, $admin_district_branch_ids);
        $appRequests = $db_class->fetchAllPrepared(
            "SELECT ar.*, d.name AS district_name, b.name AS branch_name
             FROM account_requests ar
             LEFT JOIN districts d ON d.district_id = ar.district_id
             LEFT JOIN branch b ON b.branch_id = ar.branch_id
             WHERE ar.status = 'pending'
               AND (
                 {$arBrSql}
                 OR (ar.branch_id = 0 AND ar.district_id = ?)
                 OR (ar.branch_id = 0 AND ar.district_id = 0)
               )
             ORDER BY ar.id DESC
             LIMIT 50",
            array_merge($arBrParams, [(int)$admin_district_id])
        );
    }
    if ($q !== '') {
        $qLower = strtolower($q);
        $appRequests = array_values(array_filter($appRequests, static function (array $ar) use ($qLower): bool {
            return str_contains(strtolower((string)$ar['name']), $qLower)
                || str_contains(strtolower((string)$ar['mobileno']), $qLower)
                || str_contains(strtolower((string)$ar['aadhar_no']), $qLower);
        }));
    }
}

$customers = [];
if ($kycFilter !== 'app_requests') {
    [$custScopeSql, $params] = ff_branch_scope_clause('c.branch_id', $isSuperAdmin, $admin_district_branch_ids);
    $sql = "SELECT c.customer_id, c.name, c.mobileno, c.aadhar_card_no, c.performance_color,
                   c.aadhar_card_verification_status, c.pan_verification_status, c.bank_verification_status,
                   c.active_sts, c.agent_id, c.must_change_password, c.last_login_date, a.name AS agent_name,
                   (SELECT MAX(la.agreement_id) FROM loan_agreements la WHERE la.customer_id = c.customer_id) AS agreement_id,
                   (SELECT MAX(lr.loan_request_id) FROM loan_request lr WHERE lr.customer_id = c.customer_id AND lr.request_status = 'Requested') AS pending_loan_req_id,
                   (SELECT COUNT(*) FROM api_tokens tok WHERE tok.user_type = 'customer' AND tok.user_id = c.customer_id) AS app_token_cnt
            FROM customer c
            LEFT JOIN agent a ON a.agent_id = c.agent_id
            WHERE {$custScopeSql} AND c.deleted_at IS NULL";

    if ($kycFilter === 'pending') {
        $sql .= " AND (c.aadhar_card_verification_status = 'N' OR c.pan_verification_status = 'N' OR c.bank_verification_status = 'N')";
    } elseif ($kycFilter === 'approved') {
        $sql .= " AND c.aadhar_card_verification_status = 'Y' AND c.pan_verification_status = 'Y' AND c.bank_verification_status = 'Y'";
    } elseif ($kycFilter === 'rejected') {
        $sql .= " AND (c.aadhar_card_verification_status = 'R' OR c.pan_verification_status = 'R' OR c.bank_verification_status = 'R')";
    }

    if ($q !== '') {
        $sql .= " AND (c.name LIKE ? OR c.mobileno LIKE ? OR c.aadhar_card_no LIKE ?)";
        $like = '%' . $q . '%';
        $params[] = $like;
        $params[] = $like;
        $params[] = $like;
    }

    $sql .= " ORDER BY c.customer_id DESC LIMIT 100";
    $customers = $db_class->fetchAllPrepared($sql, $params);
}

function ff_mask_aadhaar(string $aadhaar): string
{
    $digits = preg_replace('/\D+/', '', $aadhaar);
    if (strlen($digits) < 4) {
        return $digits !== '' ? $digits : '-';
    }
    return 'XXXX-XXXX-' . substr($digits, -4);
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
      <div class="container-fluid" style="max-width:1360px;">
        <?php if (($_GET['r'] ?? '') == 1): ?>
          <div class="ff-state ff-state-success" style="margin-bottom:14px;">Customer saved successfully.</div>
        <?php elseif (($_GET['r'] ?? '') == 2): ?>
          <div class="ff-state ff-state-success" style="margin-bottom:14px;">Documents updated successfully.</div>
        <?php endif; ?>
        <?php if ($reqNotice !== ''): ?>
          <div class="ff-state ff-state-success" style="margin-bottom:14px;"><?= $reqNotice ?></div>
        <?php endif; ?>
        <?php if ($reqErr !== ''): ?>
          <div class="ff-state ff-state-danger" style="margin-bottom:14px;"><?= htmlspecialchars($reqErr) ?></div>
        <?php endif; ?>

        <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px; margin-bottom:16px;">
          <div>
            <h1 style="margin:0; font-size:20px; font-weight:700; color:var(--ff-black);">Customers &amp; KYC</h1>
            <div style="font-size:13px; color:var(--ff-muted);">
              Showing <?= count($customers) ?> customer(s)<?php if (count($appRequests) > 0): ?> &middot; <strong><?= count($appRequests) ?> pending app request(s)</strong><?php endif; ?>
            </div>
          </div>
          <a href="add-customer.php" class="ff-btn ff-btn-brand">+ Add Customer</a>
        </div>

        <section class="ff-card" style="margin-bottom:16px;">
          <form method="get" action="" style="display:flex; gap:10px; flex-wrap:wrap; align-items:center;">
            <input type="text" name="q" value="<?= htmlspecialchars($q) ?>" placeholder="Search name, mobile, or Aadhaar..." class="form-control" style="flex:1; min-width:200px;">
            <select name="kyc" class="form-select" style="width:auto; min-width:170px;">
              <option value="all" <?= $kycFilter === 'all' ? 'selected' : '' ?>>All Status</option>
              <option value="app_requests" <?= $kycFilter === 'app_requests' ? 'selected' : '' ?>>App Requests (New)</option>
              <option value="pending" <?= $kycFilter === 'pending' ? 'selected' : '' ?>>Pending KYC</option>
              <option value="approved" <?= $kycFilter === 'approved' ? 'selected' : '' ?>>Approved KYC</option>
              <option value="rejected" <?= $kycFilter === 'rejected' ? 'selected' : '' ?>>Rejected KYC</option>
            </select>
            <button type="submit" class="ff-btn ff-btn-primary">Filter</button>
            <?php if ($q !== '' || $kycFilter !== 'all'): ?>
              <a href="customer.php" class="ff-btn ff-btn-outline">Reset</a>
            <?php endif; ?>
          </form>
        </section>

        <?php if (count($appRequests) > 0): ?>
          <section class="ff-card" style="margin-bottom:16px; border:1px solid #FECACA; background:#FFFDFD;">
            <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:8px; margin-bottom:12px;">
              <h2 style="margin:0; font-size:15px; font-weight:700; color:var(--ff-black);">Pending App Account Requests (<?= count($appRequests) ?>)</h2>
              <span class="ff-badge ff-badge-warning">Action Required</span>
            </div>
            <div style="display:flex; flex-direction:column; gap:10px;">
              <?php foreach ($appRequests as $ar): ?>
                <div style="border:1px solid var(--ff-border); border-radius:10px; padding:12px 14px; background:#FFFFFF;">
                  <div style="display:flex; justify-content:space-between; align-items:flex-start; flex-wrap:wrap; gap:10px;">
                    <div style="min-width:200px; flex:1;">
                      <div style="font-size:14px; font-weight:700; color:var(--ff-black);">
                        #REQ-<?= (int)$ar['id'] ?> &middot; <?= htmlspecialchars((string)$ar['name']) ?>
                      </div>
                      <div style="font-size:12px; color:var(--ff-muted); margin-top:3px;">
                        Mobile: <strong><?= htmlspecialchars((string)$ar['mobileno']) ?></strong> &middot; Aadhaar: <?= htmlspecialchars(ff_mask_aadhaar((string)$ar['aadhar_no'])) ?>
                        <?php if (!empty($ar['email_id'])): ?> &middot; <?= htmlspecialchars((string)$ar['email_id']) ?><?php endif; ?>
                      </div>
                      <div style="font-size:12px; color:var(--ff-muted); margin-top:2px;">
                        <?php if (!empty($ar['district_name'])): ?>
                          <?= htmlspecialchars((string)$ar['district_name']) ?><?php if (!empty($ar['branch_name']) && $ar['branch_name'] !== $ar['district_name']): ?> (<?= htmlspecialchars((string)$ar['branch_name']) ?>)<?php endif; ?> &middot;
                        <?php endif; ?>
                        <?= htmlspecialchars((string)$ar['address']) ?> (<?= htmlspecialchars((string)$ar['pincode']) ?>)
                        <?php if (!empty($ar['signup_lat']) && !empty($ar['signup_lng'])): ?>
                          &middot; <a href="https://maps.google.com/?q=<?= urlencode((string)$ar['signup_lat'] . ',' . (string)$ar['signup_lng']) ?>" target="_blank" rel="noopener" style="color:#B45309; font-weight:600;">Signup GPS &nearr;</a>
                        <?php endif; ?>
                      </div>
                    </div>
                    <div style="display:flex; gap:8px; flex-wrap:wrap; align-items:center;">
                      <form method="post" action="customer.php" style="display:flex; gap:8px; flex-wrap:wrap; align-items:center;">
                        <?= ff_csrf_field() ?>
                        <input type="hidden" name="req_id" value="<?= (int)$ar['id'] ?>">
                        <input type="hidden" name="req_action" value="approve">
                        <select name="agent_id" class="form-select" style="width:auto; min-width:155px; min-height:36px; font-size:13px;" required>
                          <option value="">-- Assign Agent --</option>
                          <?php foreach ($branchAgents as $ag): ?>
                            <option value="<?= (int)$ag['agent_id'] ?>"><?= htmlspecialchars((string)$ag['name']) ?></option>
                          <?php endforeach; ?>
                        </select>
                        <button type="submit" class="ff-btn ff-btn-success" style="min-height:36px; padding:6px 14px; font-size:13px; white-space:nowrap;">Approve</button>
                      </form>
                      <form method="post" action="customer.php" style="display:inline;" onsubmit="return confirm('Reject this account request?');">
                        <?= ff_csrf_field() ?>
                        <input type="hidden" name="req_id" value="<?= (int)$ar['id'] ?>">
                        <input type="hidden" name="req_action" value="reject">
                        <button type="submit" class="ff-btn ff-btn-outline" style="min-height:36px; padding:6px 12px; font-size:13px; color:var(--ff-danger); white-space:nowrap;">Reject</button>
                      </form>
                    </div>
                  </div>
                  <?php if ($errReqId === (int)$ar['id'] && $reqErr !== ''): ?>
                    <div class="ff-state ff-state-danger" style="margin-top:10px; padding:8px 12px; font-size:13px;"><?= htmlspecialchars($reqErr) ?></div>
                  <?php endif; ?>
                </div>
              <?php endforeach; ?>
            </div>
          </section>
        <?php endif; ?>

        <section class="ff-card">
          <?php if (count($customers) === 0): ?>
            <div class="ff-state ff-state-empty"><?= count($appRequests) > 0 ? 'No approved customers match your filter yet.' : 'No customers or app requests match your filter.' ?></div>
          <?php else: ?>
            <div class="ff-table-wrap">
              <table class="ff-table">
                <thead>
                  <tr>
                    <th style="width:44px;">#</th>
                    <th>Customer</th>
                    <th style="width:210px;">Agent</th>
                    <th style="width:230px;">Status</th>
                    <th style="width:290px;">Actions</th>
                  </tr>
                </thead>
                <tbody>
                  <?php foreach ($customers as $idx => $c):
                      $aSts = $c['aadhar_card_verification_status'];
                      $pSts = $c['pan_verification_status'];
                      $bSts = $c['bank_verification_status'];
                      if ($aSts === 'Y' && $pSts === 'Y' && $bSts === 'Y') {
                          $kycLabel = 'Approved';
                          $kycCls = 'ff-badge-success';
                      } elseif ($aSts === 'R' || $pSts === 'R' || $bSts === 'R') {
                          $kycLabel = 'Rejected';
                          $kycCls = 'ff-badge-danger';
                      } else {
                          $kycLabel = 'Pending';
                          $kycCls = 'ff-badge-warning';
                      }
                      $cidHash = md5((string)$c['customer_id']);
                      $hasLoggedIn = ((int)($c['app_token_cnt'] ?? 0) > 0) || ((int)($c['must_change_password'] ?? 1) === 0);
                      $hasAgreement = (int)($c['agreement_id'] ?? 0) > 0;
                      $hasPendingLoan = (int)($c['pending_loan_req_id'] ?? 0) > 0;
                      $loanConfirmMsg = $hasAgreement
                          ? 'Submit a new loan request for this customer?'
                          : 'WARNING: Agreement is NOT signed yet. Submit loan request anyway?';
                  ?>
                    <tr>
                      <td data-label="#" style="color:var(--ff-muted); font-size:13px;"><?= $idx + 1 ?></td>
                      <td data-label="Customer">
                        <div>
                          <strong style="font-size:14px; color:var(--ff-black); display:block;"><?= htmlspecialchars((string)$c['name']) ?></strong>
                          <div style="font-size:12px; color:var(--ff-muted); margin-top:3px; white-space:nowrap;">
                            <?= htmlspecialchars((string)$c['mobileno']) ?> &middot; <?= htmlspecialchars(ff_mask_aadhaar((string)$c['aadhar_card_no'])) ?>
                          </div>
                        </div>
                      </td>
                      <td data-label="Agent">
                        <form method="post" action="" style="display:flex; gap:6px; align-items:center; flex-wrap:nowrap;">
                          <?= ff_csrf_field() ?>
                          <input type="hidden" name="reassign_cid" value="<?= (int)$c['customer_id'] ?>">
                          <select name="new_agent_id" class="form-select" style="flex:1; min-width:110px; min-height:34px; font-size:12px; padding:4px 24px 4px 8px;">
                            <?php foreach ($branchAgents as $ag): ?>
                              <option value="<?= (int)$ag['agent_id'] ?>" <?= (int)($c['agent_id'] ?? 0) === (int)$ag['agent_id'] ? 'selected' : '' ?>><?= htmlspecialchars((string)$ag['name']) ?></option>
                            <?php endforeach; ?>
                          </select>
                          <button type="submit" class="ff-btn ff-btn-outline" style="min-height:34px; padding:4px 10px; font-size:12px; white-space:nowrap;">Save</button>
                        </form>
                      </td>
                      <td data-label="Status">
                        <div style="display:grid; grid-template-columns:46px auto; row-gap:4px; column-gap:6px; align-items:center; font-size:11px;">
                          <span style="color:var(--ff-muted); font-weight:600;">KYC</span>
                          <div><span class="ff-badge <?= $kycCls ?>" style="font-size:11px; padding:2px 8px;"><?= $kycLabel ?></span></div>
                          <span style="color:var(--ff-muted); font-weight:600;">App</span>
                          <div><span class="ff-badge <?= $hasLoggedIn ? 'ff-badge-success' : 'ff-badge-warning' ?>" style="font-size:11px; padding:2px 8px;"><?= $hasLoggedIn ? 'Logged In' : 'Pending' ?></span></div>
                          <span style="color:var(--ff-muted); font-weight:600;">Agree</span>
                          <div>
                            <?php if ($hasAgreement): ?>
                              <a href="view-agreement.php?cid=<?= (int)$c['customer_id'] ?>" class="ff-badge ff-badge-success" style="font-size:11px; padding:2px 8px; text-decoration:none;">Signed &nearr;</a>
                            <?php else: ?>
                              <span class="ff-badge ff-badge-warning" style="font-size:11px; padding:2px 8px;">Not Signed</span>
                            <?php endif; ?>
                          </div>
                        </div>
                      </td>
                      <td data-label="Actions">
                        <div style="display:flex; gap:6px; flex-wrap:nowrap; align-items:center;">
                          <a href="view-customer.php?cid=<?= $cidHash ?>" class="ff-btn ff-btn-outline" style="min-height:34px; padding:4px 10px; font-size:12px; white-space:nowrap;">View</a>
                          <a href="edit-customer.php?cid=<?= $cidHash ?>" class="ff-btn ff-btn-primary" style="min-height:34px; padding:4px 10px; font-size:12px; white-space:nowrap;">Edit</a>
                          <?php if (($c['active_sts'] ?? '') === 'Y'): ?>
                            <?php if ($hasPendingLoan): ?>
                              <a href="loan-request.php" class="ff-btn ff-btn-outline" style="min-height:34px; padding:4px 10px; font-size:12px; white-space:nowrap;">Pending</a>
                            <?php else: ?>
                              <form method="post" action="" style="display:inline;" onsubmit="return confirm(<?= htmlspecialchars(json_encode($loanConfirmMsg), ENT_QUOTES, 'UTF-8') ?>);">
                                <?= ff_csrf_field() ?>
                                <input type="hidden" name="request_loan_cid" value="<?= (int)$c['customer_id'] ?>">
                                <button type="submit" class="ff-btn ff-btn-success" style="min-height:34px; padding:4px 10px; font-size:12px; white-space:nowrap;">+ Loan</button>
                              </form>
                            <?php endif; ?>
                          <?php endif; ?>
                          <form method="post" action="" style="display:inline;" onsubmit="return confirm('Generate a new temporary password for this customer?');">
                            <?= ff_csrf_field() ?>
                            <input type="hidden" name="reset_customer_pwd_id" value="<?= (int)$c['customer_id'] ?>">
                            <button type="submit" class="ff-btn ff-btn-outline" title="Reset Password" style="min-height:34px; padding:4px 10px; font-size:12px; white-space:nowrap;">Reset</button>
                          </form>
                          <?php if ($isSuperAdmin): ?>
                            <form method="post" action="" style="display:inline;" onsubmit="return confirm('Delete this customer? If they have loan history, they will be deactivated instead.');">
                              <?= ff_csrf_field() ?>
                              <input type="hidden" name="delete_customer_id" value="<?= (int)$c['customer_id'] ?>">
                              <button type="submit" class="ff-btn ff-btn-outline" style="min-height:34px; padding:4px 10px; font-size:13px; color:var(--ff-danger);">Delete</button>
                            </form>
                          <?php endif; ?>
                        </div>
                      </td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          <?php endif; ?>
        </section>
      </div>
    </div>
  </div>
  <?php include("footer.php"); ?>
</div>
</body>
</html>
