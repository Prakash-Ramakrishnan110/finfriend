<?php
include("admin-session-header.php");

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
        status VARCHAR(20) NOT NULL DEFAULT 'pending',
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
    )"
);

$reqNotice = '';
$reqErr = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['req_id'], $_POST['req_action'])) {
    $reqId = (int)$_POST['req_id'];
    $reqAction = (string)$_POST['req_action'];
    $reqRow = $db_class->fetchOnePrepared("SELECT * FROM account_requests WHERE id = ? AND status = 'pending' LIMIT 1", [$reqId]);
    if ($reqRow !== null) {
            if ($reqAction === 'reject') {
            $db_class->prepareAndExecute("UPDATE account_requests SET status = 'rejected' WHERE id = ?", [$reqId]);
            ff_audit_log($db_class, $utype, $uid, 'account_request_rejected', 'account_requests', $reqId, []);
            $reqNotice = "Account request #REQ-{$reqId} marked as rejected.";
        } elseif ($reqAction === 'approve') {
            $mob = (string)$reqRow['mobileno'];
            $dup = $db_class->fetchOnePrepared("SELECT customer_id FROM customer WHERE mobileno = ? AND deleted_at IS NULL LIMIT 1", [$mob]);
            if ($dup !== null) {
                $reqErr = "Customer with mobile {$mob} already exists.";
            } else {
                $tz = new DateTimeZone('Asia/Kolkata');
                $now = new DateTime('now', $tz);
                $tempPwd = bin2hex(random_bytes(6));
                $pwdHash = DatabaseClass::hashPassword($tempPwd);
                $agentRow = $db_class->fetchOnePrepared("SELECT agent_id FROM agent WHERE branch_id = ? AND active_sts = 'Y' ORDER BY agent_id ASC LIMIT 1", [$admin_branch_id]);
                $agentId = $agentRow ? (int)$agentRow['agent_id'] : 1;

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
                        $admin_branch_id,
                    ]
                );
                $newCid = (int)$db_class->getPdo()->lastInsertId();
                $db_class->prepareAndExecute("UPDATE account_requests SET status = 'approved' WHERE id = ?", [$reqId]);
                ff_audit_log($db_class, $utype, $uid, 'account_request_approved', 'customer', $newCid, ['req_id' => $reqId, 'must_change_password' => 1]);
                $reqNotice = "Customer account created for " . htmlspecialchars((string)$reqRow['name']) . " (Mobile: " . htmlspecialchars($mob) . "). Temporary random password set; customer must set their password via OTP on first login.";
            }
        }
    }
}

$appRequests = $db_class->fetchAllPrepared("SELECT * FROM account_requests WHERE status = 'pending' ORDER BY id DESC LIMIT 50");

$q = trim((string)($_GET['q'] ?? ''));
$kycFilter = (string)($_GET['kyc'] ?? 'all');

$sql = "SELECT c.customer_id, c.name, c.mobileno, c.aadhar_card_no, c.performance_color,
               c.aadhar_card_verification_status, c.pan_verification_status, c.bank_verification_status,
               c.active_sts, a.name AS agent_name
        FROM customer c
        LEFT JOIN agent a ON a.agent_id = c.agent_id
        WHERE " . ($isSuperAdmin ? "1=1" : "c.branch_id = ?") . " AND c.deleted_at IS NULL";
$params = $isSuperAdmin ? [] : [$admin_branch_id];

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
                  <tr><th>Req #</th><th>Name</th><th>Mobile</th><th>Aadhaar</th><th>PAN</th><th>Address / PIN</th><th>Actions</th></tr>
                </thead>
                <tbody>
                  <?php foreach ($appRequests as $ar): ?>
                    <tr>
                      <td data-label="Req #"><strong>#REQ-<?= (int)$ar['id'] ?></strong></td>
                      <td data-label="Name"><strong><?= htmlspecialchars((string)$ar['name']) ?></strong><?php if (!empty($ar['work'])): ?><div style="font-size:12px; color:var(--ff-muted);"><?= htmlspecialchars((string)$ar['work']) ?></div><?php endif; ?></td>
                      <td data-label="Mobile"><?= htmlspecialchars((string)$ar['mobileno']) ?></td>
                      <td data-label="Aadhaar"><?= htmlspecialchars(ff_mask_aadhaar((string)$ar['aadhar_no'])) ?></td>
                      <td data-label="PAN"><?= !empty($ar['pan_no']) ? htmlspecialchars((string)$ar['pan_no']) : '<span style="color:var(--ff-muted);">-</span>' ?></td>
                      <td data-label="Address"><?= htmlspecialchars((string)$ar['address']) ?> (<?= htmlspecialchars((string)$ar['pincode']) ?>)</td>
                      <td data-label="Actions">
                        <div style="display:flex; gap:6px; flex-wrap:wrap;">
                          <form method="post" action="" style="display:inline;">
                            <input type="hidden" name="req_id" value="<?= (int)$ar['id'] ?>">
                            <input type="hidden" name="req_action" value="approve">
                            <button type="submit" class="ff-btn ff-btn-success" style="min-height:32px; padding:4px 10px; font-size:12px;">Approve &amp; Create</button>
                          </form>
                          <form method="post" action="" style="display:inline;">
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
                      <td data-label="Agent"><?= htmlspecialchars((string)($c['agent_name'] ?? '-')) ?></td>
                      <td data-label="Mobile"><?= htmlspecialchars((string)$c['mobileno']) ?></td>
                      <td data-label="Aadhaar"><?= htmlspecialchars(ff_mask_aadhaar((string)$c['aadhar_card_no'])) ?></td>
                      <td data-label="KYC Status"><?= $kycBadge ?></td>
                      <td data-label="Actions">
                        <div style="display:flex; gap:6px; flex-wrap:wrap;">
                          <a href="view-customer.php?cid=<?= $cidHash ?>" class="ff-btn ff-btn-outline" style="min-height:34px; padding:4px 10px; font-size:13px;">View</a>
                          <a href="edit-customer.php?cid=<?= $cidHash ?>" class="ff-btn ff-btn-primary" style="min-height:34px; padding:4px 10px; font-size:13px;">Edit</a>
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
