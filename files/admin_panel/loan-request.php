<?php
include("admin-session-header.php");

$requestType = (string)($_REQUEST['request_type'] ?? 'Requested');
$allowedTypes = ['Requested', 'Approved', 'Rejected'];
if (!in_array($requestType, $allowedTypes, true)) {
    $requestType = 'Requested';
}

[$lrScopeSql, $lrScopeParams] = ff_branch_scope_clause('lr.branch_id', $isSuperAdmin, $admin_district_branch_ids);
$requests = $db_class->fetchAllPrepared(
    "SELECT lr.loan_request_id, lr.loan_id, lr.requested_date, lr.requested_time, lr.requested_by, lr.request_status, lr.reason,
            c.customer_id, c.name AS customer_name, c.mobileno, l.amount
     FROM loan_request lr
     LEFT JOIN customer c ON c.customer_id = lr.customer_id
     LEFT JOIN loan l ON l.loan_id = lr.loan_id
     WHERE {$lrScopeSql} AND lr.request_status = ? AND lr.deleted_at IS NULL
     ORDER BY lr.loan_request_id DESC
     LIMIT 100",
    array_merge($lrScopeParams, [$requestType])
);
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
        <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px; margin-bottom:16px;">
          <h1 style="margin:0; font-size:20px; font-weight:700; color:var(--ff-black);">Loan Requests — <?= htmlspecialchars($requestType) ?></h1>
          <div style="display:flex; gap:8px; flex-wrap:wrap;">
            <?php foreach ($allowedTypes as $tab): ?>
              <a href="loan-request.php?request_type=<?= urlencode($tab) ?>" class="ff-btn <?= $requestType === $tab ? 'ff-btn-brand' : 'ff-btn-outline' ?>" style="min-height:38px;"><?= htmlspecialchars($tab) ?></a>
            <?php endforeach; ?>
          </div>
        </div>

        <section class="ff-card">
          <?php if (count($requests) === 0): ?>
            <div class="ff-state ff-state-empty">No <?= htmlspecialchars(strtolower($requestType)) ?> loan requests in this branch.</div>
          <?php else: ?>
            <div class="ff-table-wrap">
              <table class="ff-table">
                <thead>
                  <tr><th>Req ID</th><th>Date</th><th>Customer</th><th>Mobile</th><th>Loan Amount</th><th>Requested By</th><th>Status</th><th>Action</th></tr>
                </thead>
                <tbody>
                  <?php foreach ($requests as $r):
                      $badge = $requestType === 'Approved' ? 'ff-badge-success' : ($requestType === 'Rejected' ? 'ff-badge-danger' : 'ff-badge-warning');
                      $lridHash = md5((string)$r['loan_request_id']);
                  ?>
                    <tr>
                      <td data-label="Req ID">#<?= (int)$r['loan_request_id'] ?></td>
                      <td data-label="Date"><?= htmlspecialchars((string)$r['requested_date']) ?></td>
                      <td data-label="Customer"><strong><?= htmlspecialchars((string)($r['customer_name'] ?? '-')) ?></strong></td>
                      <td data-label="Mobile"><?= htmlspecialchars((string)($r['mobileno'] ?? '-')) ?></td>
                      <td data-label="Loan Amount">₹<?= number_format((float)($r['amount'] ?? 4500), 2) ?></td>
                      <td data-label="Requested By"><?= htmlspecialchars(ucfirst((string)$r['requested_by'])) ?></td>
                      <td data-label="Status"><span class="ff-badge <?= $badge ?>"><?= htmlspecialchars($requestType) ?></span></td>
                      <td data-label="Action">
                        <a href="loan-request2.php?lrid=<?= $lridHash ?>" class="ff-btn ff-btn-primary" style="min-height:34px; padding:4px 12px; font-size:13px;">Review</a>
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
