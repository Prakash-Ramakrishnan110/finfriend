<?php
include("admin-session-header.php");

$fd = trim((string)($_GET['fd'] ?? date('Y-m-01')));
$td = trim((string)($_GET['td'] ?? date('Y-m-t')));
$fdSql = str_replace('-', '/', $fd);
$tdSql = str_replace('-', '/', $td);

$inRow = $db_class->fetchOnePrepared(
    "SELECT COALESCE(SUM(total_amount), 0) AS total FROM loan_collection WHERE branch_id = ? AND loan_paid_date BETWEEN ? AND ?",
    [$admin_branch_id, $fdSql, $tdSql]
);
$cashIn = (float)($inRow['total'] ?? 0);

$outRow = $db_class->fetchOnePrepared(
    "SELECT COALESCE(SUM(disbursed_amount), 0) AS total FROM loan_disbursed WHERE branch_id = ? AND disbursed_date BETWEEN ? AND ?",
    [$admin_branch_id, $fdSql, $tdSql]
);
$cashOut = (float)($outRow['total'] ?? 0);

$netBalance = $cashIn - $cashOut;

$dailyRows = $db_class->fetchAllPrepared(
    "SELECT dt, SUM(cash_in) AS cash_in, SUM(cash_out) AS cash_out
     FROM (
       SELECT loan_paid_date AS dt, total_amount AS cash_in, 0 AS cash_out FROM loan_collection WHERE branch_id = ? AND loan_paid_date BETWEEN ? AND ?
       UNION ALL
       SELECT disbursed_date AS dt, 0 AS cash_in, disbursed_amount AS cash_out FROM loan_disbursed WHERE branch_id = ? AND disbursed_date BETWEEN ? AND ?
     ) t
     GROUP BY dt
     ORDER BY dt DESC",
    [$admin_branch_id, $fdSql, $tdSql, $admin_branch_id, $fdSql, $tdSql]
);

if (($_GET['export'] ?? '') === 'csv') {
    require_once("../library/csv_helper.php");
    $csvRows = array_map(static fn($r) => [
        $r['dt'],
        number_format((float)$r['cash_in'], 2, '.', ''),
        number_format((float)$r['cash_out'], 2, '.', ''),
        number_format((float)$r['cash_in'] - (float)$r['cash_out'], 2, '.', ''),
    ], $dailyRows);
    ff_send_csv("cash-in-out-{$fd}-to-{$td}.csv", ['Date', 'Cash In', 'Cash Out', 'Net Balance'], $csvRows);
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
        <h1 style="margin:0 0 16px; font-size:20px; font-weight:700; color:var(--ff-black);">Cash In / Out Report</h1>

        <section class="ff-card" style="margin-bottom:16px;">
          <form method="get" action="" style="display:flex; gap:10px; flex-wrap:wrap; align-items:end;">
            <div>
              <label style="display:block; font-size:12px; font-weight:600; color:var(--ff-muted); margin-bottom:4px;">From Date</label>
              <input type="date" name="fd" value="<?= htmlspecialchars($fd) ?>" class="form-control">
            </div>
            <div>
              <label style="display:block; font-size:12px; font-weight:600; color:var(--ff-muted); margin-bottom:4px;">To Date</label>
              <input type="date" name="td" value="<?= htmlspecialchars($td) ?>" class="form-control">
            </div>
            <button type="submit" class="ff-btn ff-btn-primary">Apply</button>
            <a href="cash-in-out.php" class="ff-btn ff-btn-outline">Reset</a>
            <a href="cash-in-out.php?fd=<?= urlencode($fd) ?>&amp;td=<?= urlencode($td) ?>&amp;export=csv" class="ff-btn ff-btn-outline">Export CSV</a>
          </form>
        </section>

        <section class="ff-kpi-grid" style="margin-bottom:16px;">
          <div class="ff-card"><div class="ff-kpi-label">Total Cash In (Collected)</div><div class="ff-kpi-value" style="color:var(--ff-success);">₹<?= number_format($cashIn, 2) ?></div></div>
          <div class="ff-card"><div class="ff-kpi-label">Total Cash Out (Disbursed)</div><div class="ff-kpi-value" style="color:var(--ff-danger);">₹<?= number_format($cashOut, 2) ?></div></div>
          <div class="ff-card"><div class="ff-kpi-label">Net Cash Flow</div><div class="ff-kpi-value">₹<?= number_format($netBalance, 2) ?></div></div>
        </section>

        <section class="ff-card">
          <?php if (count($dailyRows) === 0): ?>
            <div class="ff-state ff-state-empty">No cash transactions in this date range.</div>
          <?php else: ?>
            <div class="ff-table-wrap">
              <table class="ff-table">
                <thead>
                  <tr><th>Date</th><th>Cash In</th><th>Cash Out</th><th>Net Balance</th></tr>
                </thead>
                <tbody>
                  <?php foreach ($dailyRows as $r):
                      $net = (float)$r['cash_in'] - (float)$r['cash_out'];
                  ?>
                    <tr>
                      <td data-label="Date"><?= htmlspecialchars((string)$r['dt']) ?></td>
                      <td data-label="Cash In" style="color:var(--ff-success);">₹<?= number_format((float)$r['cash_in'], 2) ?></td>
                      <td data-label="Cash Out" style="color:var(--ff-danger);">₹<?= number_format((float)$r['cash_out'], 2) ?></td>
                      <td data-label="Net Balance"><strong>₹<?= number_format($net, 2) ?></strong></td>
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
