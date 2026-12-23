<?php
include("admin-session-header.php");

$q = trim((string)($_GET['q'] ?? ''));
$sql = "SELECT customer_id, name, mobileno, aadhar_card_no, aadhar_card_verification_status, pan_verification_status, bank_verification_status
        FROM customer
        WHERE agent_id = ? AND deleted_at IS NULL";
$params = [$uid];
if ($q !== '') {
    $sql .= " AND (name LIKE ? OR mobileno LIKE ?)";
    $like = '%' . $q . '%';
    $params[] = $like;
    $params[] = $like;
}
$sql .= " ORDER BY customer_id DESC LIMIT 100";
$customers = $db_class->fetchAllPrepared($sql, $params);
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
        <?php endif; ?>
        <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px; margin-bottom:16px;">
          <h1 style="margin:0; font-size:20px; font-weight:700; color:var(--ff-black);">My Customers</h1>
          <a href="add-customer.php" class="ff-btn ff-btn-brand">+ Add Customer</a>
        </div>
        <section class="ff-card" style="margin-bottom:16px;">
          <form method="get" action="" style="display:flex; gap:10px; flex-wrap:wrap;">
            <input type="text" name="q" value="<?= htmlspecialchars($q) ?>" placeholder="Search name or mobile..." class="form-control" style="flex:1; min-width:200px;">
            <button type="submit" class="ff-btn ff-btn-primary">Search</button>
          </form>
        </section>
        <section class="ff-card">
          <?php if (count($customers) === 0): ?>
            <div class="ff-state ff-state-empty">No customers assigned to you yet.</div>
          <?php else: ?>
            <div class="ff-table-wrap">
              <table class="ff-table">
                <thead><tr><th>Name</th><th>Mobile</th><th>Aadhaar</th><th>KYC Status</th><th>Action</th></tr></thead>
                <tbody>
                  <?php foreach ($customers as $c):
                      $ok = ($c['aadhar_card_verification_status'] === 'Y' && $c['pan_verification_status'] === 'Y' && $c['bank_verification_status'] === 'Y');
                      $digits = preg_replace('/\D+/', '', (string)$c['aadhar_card_no']);
                      $masked = strlen($digits) >= 4 ? 'XXXX-XXXX-' . substr($digits, -4) : '-';
                  ?>
                    <tr>
                      <td data-label="Name"><strong><?= htmlspecialchars((string)$c['name']) ?></strong></td>
                      <td data-label="Mobile"><?= htmlspecialchars((string)$c['mobileno']) ?></td>
                      <td data-label="Aadhaar"><?= htmlspecialchars($masked) ?></td>
                      <td data-label="KYC Status"><span class="ff-badge <?= $ok ? 'ff-badge-success' : 'ff-badge-warning' ?>"><?= $ok ? 'Verified' : 'Pending' ?></span></td>
                      <td data-label="Action"><a href="view-customer.php?cid=<?= md5((string)$c['customer_id']) ?>" class="ff-btn ff-btn-outline" style="min-height:34px;">View</a></td>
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
