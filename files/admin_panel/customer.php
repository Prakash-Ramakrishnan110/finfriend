<?php
include("admin-session-header.php");
require_once("../library/security_helper.php");
require_once("../library/account_delete_helper.php");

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
$reqErr = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_customer_id'])) {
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
        if ($reqRow !== null) {
            if ($reqAction === 'reject') {
                $db_class->prepareAndExecute("UPDATE account_requests SET status = 'rejected' WHERE id = ?", [$reqId]);
                ff_audit_log($db_class, $utype, $uid, 'account_request_rejected', 'account_requests', $reqId, []);
                $reqNotice = "Account request #REQ-{$reqId} marked as rejected.";
            } elseif ($reqAction === 'approve') {
                $mob = (string)$reqRow['mobileno'];
                $dup = $db_class->fetchOnePrepared("SELECT customer_id FROM customer WHERE mobileno = ? AND deleted_at IS NULL LIMIT 1", [$mob]);
                $selectedAgentId = (int)($_POST['agent_id'] ?? 0);
                $agentRow = $selectedAgentId > 0
                    ? $db_class->fetchOnePrepared(
                        "SELECT agent_id, branch_id FROM agent WHERE agent_id = ? AND active_sts = 'Y' AND {$scopeAgentsSql} LIMIT 1",
                        array_merge([$selectedAgentId], $scopeAgentsParams)
                    )
                    : null;
                if ($dup !== null) {
                    $reqErr = "Customer with mobile {$mob} already exists.";
                } elseif ($agentRow === null) {
                    $reqErr = "Please select a valid active Agent in your district before approving.";
                } else {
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
                    $db_class->prepareAndExecute("UPDATE account_requests SET status = 'approved' WHERE id = ?", [$reqId]);
                    ff_audit_log($db_class, $utype, $uid, 'account_request_approved', 'customer', $newCid, ['req_id' => $reqId, 'agent_id' => $agentId, 'branch_id' => $targetBranchId, 'must_change_password' => 1]);
                    $reqNotice = "Customer account created for " . htmlspecialchars((string)$reqRow['name']) . " (Mobile: " . htmlspecialchars($mob) . ") and assigned to Agent #$agentId. Customer must set their password via OTP on first login.";
                }
            }
        }
    }
}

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

$q = trim((string)($_GET['q'] ?? ''));
$kycFilter = (string)($_GET['kyc'] ?? 'all');

[$custScopeSql, $params] = ff_branch_scope_clause('c.branch_id', $isSuperAdmin, $admin_district_branch_ids);
$sql = "SELECT c.customer_id, c.name, c.mobileno, c.aadhar_card_no, c.performance_color,
               c.aadhar_card_verification_status, c.pan_verification_status, c.bank_verification_status,
               c.active_sts, c.agent_id, a.name AS agent_name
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

        <?php if (count($appRequests) > 0): ?>
          <section class="ff-card" style="margin-bottom:16px; border-left:4px solid var(--ff-brand);">
            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:10px;">
              <div>
                <h2 style="margin:0; font-size:16px; font-weight:700; color:var(--ff-black);">New App Account Requests (<?= count($appRequests) ?>)</h2>
                <div style="font-size:12px; color:var(--ff-muted);">Submitted from the Devasena Passbook app — call customer to verify KYC, then approve</div>
              </div>
            </div>
            <div class="ff-table-wrap">
              <table class="ff-table">
                <thead>
                  <tr><th>Req #</th><th>Name</th><th>District / Branch</th><th>Mobile</th><th>Aadhaar</th><th>PAN</th><th>Address / PIN</th><th>Actions</th></tr>
                </thead>
                <tbody>
                  <?php foreach ($appRequests as $ar): ?>
                    <tr>
                      <td data-label="Req #"><strong>#REQ-<?= (int)$ar['id'] ?></strong></td>
                      <td data-label="Name"><strong><?= htmlspecialchars((string)$ar['name']) ?></strong><?php if (!empty($ar['work'])): ?><div style="font-size:12px; color:var(--ff-muted);"><?= htmlspecialchars((string)$ar['work']) ?></div><?php endif; ?></td>
                      <td data-label="District / Branch">
                        <?php if (!empty($ar['district_name'])): ?>
                          <strong><?= htmlspecialchars((string)$ar['district_name']) ?></strong>
                          <?php if (!empty($ar['branch_name']) && $ar['branch_name'] !== $ar['district_name']): ?>
                            <div style="font-size:12px; color:var(--ff-muted);"><?= htmlspecialchars((string)$ar['branch_name']) ?></div>
                          <?php endif; ?>
                        <?php else: ?>
                          <span style="color:var(--ff-muted);">Unassigned</span>
                        <?php endif; ?>
                      </td>
                      <td data-label="Mobile"><?= htmlspecialchars((string)$ar['mobileno']) ?></td>
                      <td data-label="Aadhaar"><?= htmlspecialchars(ff_mask_aadhaar((string)$ar['aadhar_no'])) ?></td>
                      <td data-label="PAN"><?= !empty($ar['pan_no']) ? htmlspecialchars((string)$ar['pan_no']) : '<span style="color:var(--ff-muted);">-</span>' ?></td>
                      <td data-label="Address"><?= htmlspecialchars((string)$ar['address']) ?> (<?= htmlspecialchars((string)$ar['pincode']) ?>)</td>
                      <td data-label="Actions">
                        <div style="display:flex; gap:6px; flex-wrap:wrap; align-items:center;">
                          <form method="post" action="" style="display:flex; gap:6px; align-items:center; flex-wrap:wrap;">
                            <?= ff_csrf_field() ?>
                            <input type="hidden" name="req_id" value="<?= (int)$ar['id'] ?>">
                            <input type="hidden" name="req_action" value="approve">
                            <select name="agent_id" class="form-select" style="width:auto; min-width:140px; min-height:32px; font-size:12px;" required>
                              <option value="">-- Assign Agent --</option>
                              <?php foreach ($branchAgents as $ag): ?>
                                <option value="<?= (int)$ag['agent_id'] ?>"><?= htmlspecialchars((string)$ag['name']) ?></option>
                              <?php endforeach; ?>
                            </select>
                            <button type="submit" class="ff-btn ff-btn-success" style="min-height:32px; padding:4px 10px; font-size:12px;">Approve &amp; Create</button>
                          </form>
                          <form method="post" action="" style="display:inline;">
                            <?= ff_csrf_field() ?>
                            <input type="hidden" name="req_id" value="<?= (int)$ar['id'] ?>">
                            <input type="hidden" name="req_action" value="reject">
                            <button type="submit" class="ff-btn ff-btn-outline" style="min-height:32px; padding:4px 10px; font-size:12px; color:var(--ff-danger);">Reject</button>
                          </form>
                        </div>
                      </td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          </section>
        <?php endif; ?>

        <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px; margin-bottom:16px;">
          <div>
            <h1 style="margin:0; font-size:20px; font-weight:700; color:var(--ff-black);">Customers &amp; KYC</h1>
            <div style="font-size:13px; color:var(--ff-muted);">Showing <?= count($customers) ?> customer(s) in branch</div>
          </div>
          <a href="add-customer.php" class="ff-btn ff-btn-brand">+ Add Customer</a>
        </div>

        <section class="ff-card" style="margin-bottom:16px;">
          <form method="get" action="" style="display:flex; gap:10px; flex-wrap:wrap; align-items:center;">
            <input type="text" name="q" value="<?= htmlspecialchars($q) ?>" placeholder="Search name, mobile, or Aadhaar..." class="form-control" style="flex:1; min-width:200px;">
            <select name="kyc" class="form-select" style="width:auto; min-width:160px;">
              <option value="all" <?= $kycFilter === 'all' ? 'selected' : '' ?>>All KYC Status</option>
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

        <section class="ff-card">
          <?php if (count($customers) === 0): ?>
            <div class="ff-state ff-state-empty">No customers match your filter.</div>
          <?php else: ?>
            <div class="ff-table-wrap">
              <table class="ff-table">
                <thead>
                  <tr><th>#</th><th>Customer</th><th>Agent</th><th>Mobile</th><th>Aadhaar</th><th>KYC Status</th><th>Actions</th></tr>
                </thead>
                <tbody>
                  <?php foreach ($customers as $idx => $c):
                      $aSts = $c['aadhar_card_verification_status'];
                      $pSts = $c['pan_verification_status'];
                      $bSts = $c['bank_verification_status'];
                      if ($aSts === 'Y' && $pSts === 'Y' && $bSts === 'Y') {
                          $kycBadge = '<span class="ff-badge ff-badge-success">Approved</span>';
                      } elseif ($aSts === 'R' || $pSts === 'R' || $bSts === 'R') {
                          $kycBadge = '<span class="ff-badge ff-badge-danger">Rejected</span>';
                      } else {
                          $kycBadge = '<span class="ff-badge ff-badge-warning">Pending</span>';
                      }
                      $cidHash = md5((string)$c['customer_id']);
                  ?>
                    <tr>
                      <td data-label="#"><?= $idx + 1 ?></td>
                      <td data-label="Customer"><strong><?= htmlspecialchars((string)$c['name']) ?></strong></td>
                      <td data-label="Agent">
                        <form method="post" action="" style="display:flex; gap:4px; align-items:center; flex-wrap:wrap;">
                          <?= ff_csrf_field() ?>
                          <input type="hidden" name="reassign_cid" value="<?= (int)$c['customer_id'] ?>">
                          <select name="new_agent_id" class="form-select" style="width:auto; min-width:130px; min-height:30px; font-size:12px;">
                            <?php foreach ($branchAgents as $ag): ?>
                              <option value="<?= (int)$ag['agent_id'] ?>" <?= (int)($c['agent_id'] ?? 0) === (int)$ag['agent_id'] ? 'selected' : '' ?>><?= htmlspecialchars((string)$ag['name']) ?></option>
                            <?php endforeach; ?>
                          </select>
                          <button type="submit" class="ff-btn ff-btn-outline" style="min-height:30px; padding:2px 8px; font-size:12px;">Assign</button>
                        </form>
                      </td>
                      <td data-label="Mobile"><?= htmlspecialchars((string)$c['mobileno']) ?></td>
                      <td data-label="Aadhaar"><?= htmlspecialchars(ff_mask_aadhaar((string)$c['aadhar_card_no'])) ?></td>
                      <td data-label="KYC Status"><?= $kycBadge ?></td>
                      <td data-label="Actions">
                        <div style="display:flex; gap:6px; flex-wrap:wrap;">
                          <a href="view-customer.php?cid=<?= $cidHash ?>" class="ff-btn ff-btn-outline" style="min-height:34px; padding:4px 10px; font-size:13px;">View</a>
                          <a href="edit-customer.php?cid=<?= $cidHash ?>" class="ff-btn ff-btn-primary" style="min-height:34px; padding:4px 10px; font-size:13px;">Edit</a>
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
