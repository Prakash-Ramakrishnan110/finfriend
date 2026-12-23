<?php
include("admin-session-header.php");

$q = trim((string)($_GET['q'] ?? ''));
$kycFilter = (string)($_GET['kyc'] ?? 'all');

$sql = "SELECT c.customer_id, c.name, c.mobileno, c.aadhar_card_no, c.performance_color,
               c.aadhar_card_verification_status, c.pan_verification_status, c.bank_verification_status,
               c.active_sts, a.name AS agent_name
        FROM customer c
        LEFT JOIN agent a ON a.agent_id = c.agent_id
        WHERE c.branch_id = ? AND c.deleted_at IS NULL";
$params = [$admin_branch_id];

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
