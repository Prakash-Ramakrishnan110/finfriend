<?php
include("admin-session-header.php");

$q = trim((string)($_GET['q'] ?? ''));
$sql = "SELECT c.customer_id, c.name, c.mobileno,
               (SELECT COUNT(*) FROM loan_disbursed ld WHERE ld.customer_id = c.customer_id AND ld.status = 'disbursed' AND ld.deleted_at IS NULL) AS active_loans,
               (SELECT COUNT(*) FROM loan_request lr WHERE lr.customer_id = c.customer_id AND lr.request_status = 'Requested') AS pending_reqs
        FROM customer c
        WHERE c.agent_id = ? AND c.deleted_at IS NULL";
$params = [$uid];
if ($q !== '') {
    $sql .= " AND (c.name LIKE ? OR c.mobileno LIKE ?)";
    $like = '%' . $q . '%';
    $params[] = $like;
    $params[] = $like;
}
$sql .= " ORDER BY c.customer_id DESC LIMIT 100";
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
        <?php elseif (!empty($_GET['status'])): ?>
          <div class="ff-state ff-state-success" style="margin-bottom:14px;"><?= htmlspecialchars((string)$_GET['status']) ?></div>
        <?php elseif (!empty($_GET['err'])): ?>
          <div class="ff-state ff-state-danger" style="margin-bottom:14px;"><?= htmlspecialchars((string)$_GET['err']) ?></div>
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
                <thead><tr><th>Name</th><th>Mobile</th><th>Action</th></tr></thead>
                <tbody>
                  <?php foreach ($customers as $c):
                      $hasActiveLoan = (int)($c['active_loans'] ?? 0) > 0;
                      $hasPendingReq = (int)($c['pending_reqs'] ?? 0) > 0;
                  ?>
                    <tr>
                      <td data-label="Name"><strong><?= htmlspecialchars((string)$c['name']) ?></strong></td>
                      <td data-label="Mobile"><?= htmlspecialchars((string)$c['mobileno']) ?></td>
                      <td data-label="Action">
                        <div style="display:flex; gap:6px; flex-wrap:wrap; align-items:center;">
                          <a href="view-customer.php?cid=<?= md5((string)$c['customer_id']) ?>" class="ff-btn ff-btn-outline" style="min-height:34px; padding:4px 12px; font-size:13px;">View</a>
                          <?php if ($hasActiveLoan && !$hasPendingReq): ?>
                            <form method="post" action="reloan.php" style="display:inline;" onsubmit="return confirm('Trigger Re-loan for <?= htmlspecialchars((string)$c['name'], ENT_QUOTES) ?>? This closes pending dues, adds ₹500 to Cash-In, and creates a new ₹4,500 loan request.');">
                              <?= ff_csrf_field() ?>
                              <input type="hidden" name="customer_id" value="<?= (int)$c['customer_id'] ?>">
                              <button type="submit" class="ff-btn ff-btn-brand" style="min-height:34px; padding:4px 12px; font-size:13px;">Re-loan (₹500)</button>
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
