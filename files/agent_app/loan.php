<?php
include("admin-session-header.php");

$requests = $db_class->fetchAllPrepared(
    "SELECT lr.loan_request_id, lr.loan_id, lr.requested_date, lr.request_status, c.name AS customer_name, c.mobileno, l.amount
     FROM loan_request lr
     LEFT JOIN customer c ON c.customer_id = lr.customer_id
     LEFT JOIN loan l ON l.loan_id = lr.loan_id
     WHERE lr.requested_by = 'agent' AND lr.requested_by_id = ?
     ORDER BY lr.loan_request_id DESC LIMIT 100",
    [$uid]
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
        <?php if (($_GET['r'] ?? '') == 1): ?>
          <div class="ff-state ff-state-success" style="margin-bottom:14px;">Loan request submitted.</div>
        <?php endif; ?>
        <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px; margin-bottom:16px;">
          <h1 style="margin:0; font-size:20px; font-weight:700; color:var(--ff-black);">Loan Requests</h1>
          <a href="request-loan.php" class="ff-btn ff-btn-brand">+ New Loan Request</a>
        </div>
        <section class="ff-card">
          <?php if (count($requests) === 0): ?>
            <div class="ff-state ff-state-empty">No loan requests submitted yet.</div>
          <?php else: ?>
            <div class="ff-table-wrap">
              <table class="ff-table">
                <thead><tr><th>Req ID</th><th>Date</th><th>Customer</th><th>Mobile</th><th>Amount</th><th>Status</th></tr></thead>
                <tbody>
                  <?php foreach ($requests as $r):
                      $st = (string)$r['request_status'];
                      $badge = $st === 'Approved' ? 'ff-badge-success' : ($st === 'Rejected' ? 'ff-badge-danger' : 'ff-badge-warning');
                  ?>
                    <tr>
                      <td data-label="Req ID">#<?= (int)$r['loan_request_id'] ?></td>
                      <td data-label="Date"><?= htmlspecialchars((string)$r['requested_date']) ?></td>
                      <td data-label="Customer"><strong><?= htmlspecialchars((string)($r['customer_name'] ?? '-')) ?></strong></td>
                      <td data-label="Mobile"><?= htmlspecialchars((string)($r['mobileno'] ?? '-')) ?></td>
                      <td data-label="Amount">₹<?= number_format((float)($r['amount'] ?? 4500), 2) ?></td>
                      <td data-label="Status"><span class="ff-badge <?= $badge ?>"><?= htmlspecialchars($st) ?></span></td>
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
