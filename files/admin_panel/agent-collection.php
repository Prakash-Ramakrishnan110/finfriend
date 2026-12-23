<?php
include("admin-session-header.php");

$timezone = new DateTimeZone("Asia/Kolkata");
$todaySlash = (new DateTime('now', $timezone))->format('Y/m/d');

$collections = $db_class->fetchAllPrepared(
    "SELECT lc.loan_collection_id, lc.loan_paid_date, lc.loan_paid_time, lc.loan_payment_type, lc.total_amount, lc.collection_status,
            c.name AS customer_name, c.mobileno, a.name AS agent_name
     FROM loan_collection lc
     LEFT JOIN customer c ON c.customer_id = lc.customer_id
     LEFT JOIN agent a ON a.agent_id = lc.loan_paid_by_id AND lc.loan_paid_by = 'agent'
     WHERE lc.branch_id = ? AND lc.loan_paid_date = ?
     ORDER BY lc.loan_collection_id DESC",
    [$admin_branch_id, $todaySlash]
);
$totalToday = array_sum(array_map(fn($r) => (float)$r['total_amount'], $collections));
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
          <div>
            <h1 style="margin:0; font-size:20px; font-weight:700; color:var(--ff-black);">Today's Collections</h1>
            <div style="font-size:13px; color:var(--ff-muted);">Total Collected Today: <strong style="color:var(--ff-success);">₹<?= number_format($totalToday, 2) ?></strong></div>
          </div>
          <a href="agent-past-collection.php" class="ff-btn ff-btn-outline">Past Collections</a>
        </div>

        <section class="ff-card">
          <?php if (count($collections) === 0): ?>
            <div class="ff-state ff-state-empty">No collections recorded today in this branch.</div>
          <?php else: ?>
            <div class="ff-table-wrap">
              <table class="ff-table">
                <thead>
                  <tr><th>#</th><th>Time</th><th>Customer</th><th>Mobile</th><th>Collected By</th><th>Mode</th><th>Amount</th><th>Status</th></tr>
                </thead>
                <tbody>
                  <?php foreach ($collections as $idx => $row): ?>
                    <tr>
                      <td data-label="#"><?= $idx + 1 ?></td>
                      <td data-label="Time"><?= htmlspecialchars((string)$row['loan_paid_time']) ?></td>
                      <td data-label="Customer"><strong><?= htmlspecialchars((string)($row['customer_name'] ?? '-')) ?></strong></td>
                      <td data-label="Mobile"><?= htmlspecialchars((string)($row['mobileno'] ?? '-')) ?></td>
                      <td data-label="Collected By"><?= htmlspecialchars((string)($row['agent_name'] ?? 'Admin')) ?></td>
                      <td data-label="Mode"><?= htmlspecialchars(strtoupper((string)$row['loan_payment_type'])) ?></td>
                      <td data-label="Amount"><strong>₹<?= number_format((float)$row['total_amount'], 2) ?></strong></td>
                      <td data-label="Status"><span class="ff-badge ff-badge-success"><?= htmlspecialchars(ucfirst((string)$row['collection_status'])) ?></span></td>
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
