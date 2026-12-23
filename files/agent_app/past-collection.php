<?php
include("admin-session-header.php");

$fd = trim((string)($_GET['fd'] ?? date('Y-m-01')));
$td = trim((string)($_GET['td'] ?? date('Y-m-t')));
$fdSql = str_replace('-', '/', $fd);
$tdSql = str_replace('-', '/', $td);

$rows = $db_class->fetchAllPrepared(
    "SELECT lc.loan_paid_date, lc.loan_paid_time, lc.loan_payment_type, lc.total_amount, lc.collection_status,
            c.name AS customer_name, c.mobileno
     FROM loan_collection lc
     LEFT JOIN customer c ON c.customer_id = lc.customer_id
     WHERE lc.loan_paid_by = 'agent' AND lc.loan_paid_by_id = ? AND lc.loan_paid_date BETWEEN ? AND ?
     ORDER BY lc.loan_collection_id DESC LIMIT 200",
    [$uid, $fdSql, $tdSql]
);
$sum = array_sum(array_map(fn($r) => (float)$r['total_amount'], $rows));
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
            <h1 style="margin:0; font-size:20px; font-weight:700; color:var(--ff-black);">Past Collections</h1>
            <div style="font-size:13px; color:var(--ff-muted);">Total: <strong style="color:var(--ff-success);">₹<?= number_format($sum, 2) ?></strong></div>
          </div>
        </div>
        <section class="ff-card" style="margin-bottom:16px;">
          <form method="get" action="" style="display:flex; gap:10px; flex-wrap:wrap; align-items:end;">
            <div>
              <label style="display:block; font-size:12px; font-weight:600; color:var(--ff-muted); margin-bottom:4px;">From</label>
              <input type="date" name="fd" value="<?= htmlspecialchars($fd) ?>" class="form-control">
            </div>
            <div>
              <label style="display:block; font-size:12px; font-weight:600; color:var(--ff-muted); margin-bottom:4px;">To</label>
              <input type="date" name="td" value="<?= htmlspecialchars($td) ?>" class="form-control">
            </div>
            <button type="submit" class="ff-btn ff-btn-primary">Filter</button>
          </form>
        </section>
        <section class="ff-card">
          <?php if (count($rows) === 0): ?>
            <div class="ff-state ff-state-empty">No past collections in this date range.</div>
          <?php else: ?>
            <div class="ff-table-wrap">
              <table class="ff-table">
                <thead><tr><th>Date</th><th>Customer</th><th>Mobile</th><th>Mode</th><th>Amount</th><th>Status</th></tr></thead>
                <tbody>
                  <?php foreach ($rows as $r): ?>
                    <tr>
                      <td data-label="Date"><?= htmlspecialchars((string)$r['loan_paid_date']) ?></td>
                      <td data-label="Customer"><strong><?= htmlspecialchars((string)($r['customer_name'] ?? '-')) ?></strong></td>
                      <td data-label="Mobile"><?= htmlspecialchars((string)($r['mobileno'] ?? '-')) ?></td>
                      <td data-label="Mode"><?= htmlspecialchars(strtoupper((string)$r['loan_payment_type'])) ?></td>
                      <td data-label="Amount"><strong>₹<?= number_format((float)$r['total_amount'], 2) ?></strong></td>
                      <td data-label="Status"><span class="ff-badge ff-badge-success"><?= htmlspecialchars(ucfirst((string)$r['collection_status'])) ?></span></td>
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
