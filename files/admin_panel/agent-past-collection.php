<?php
include("admin-session-header.php");

$fd = trim((string)($_GET['fd'] ?? date('Y-m-01')));
$td = trim((string)($_GET['td'] ?? date('Y-m-t')));
$agentFilter = trim((string)($_GET['agent'] ?? ''));

$fdSql = str_replace('-', '/', $fd);
$tdSql = str_replace('-', '/', $td);

$agents = $db_class->fetchAllPrepared("SELECT agent_id, name FROM agent WHERE branch_id = ? AND active_sts = 'Y' ORDER BY name ASC", [$admin_branch_id]);

$sql = "SELECT lc.loan_collection_id, lc.loan_paid_date, lc.loan_paid_time, lc.loan_payment_type, lc.total_amount, lc.collection_status,
               c.name AS customer_name, c.mobileno, a.name AS agent_name
        FROM loan_collection lc
        LEFT JOIN customer c ON c.customer_id = lc.customer_id
        LEFT JOIN agent a ON a.agent_id = lc.loan_paid_by_id AND lc.loan_paid_by = 'agent'
        WHERE lc.branch_id = ? AND lc.loan_paid_date BETWEEN ? AND ?";
$params = [$admin_branch_id, $fdSql, $tdSql];
if ($agentFilter !== '') {
    $sql .= " AND lc.loan_paid_by = 'agent' AND lc.loan_paid_by_id = ?";
    $params[] = (int)$agentFilter;
}
$sql .= " ORDER BY lc.loan_collection_id DESC LIMIT 200";

$collections = $db_class->fetchAllPrepared($sql, $params);
$totalSum = array_sum(array_map(fn($r) => (float)$r['total_amount'], $collections));

if (($_GET['export'] ?? '') === 'csv') {
    require_once("../library/csv_helper.php");
    $csvRows = array_map(static fn($r) => [
        $r['loan_paid_date'],
        $r['customer_name'] ?? '-',
        $r['mobileno'] ?? '-',
        $r['agent_name'] ?? 'Admin',
        strtoupper((string)$r['loan_payment_type']),
        number_format((float)$r['total_amount'], 2, '.', ''),
        $r['collection_status'],
    ], $collections);
    ff_send_csv("collections-{$fd}-to-{$td}.csv", ['Date', 'Customer', 'Mobile', 'Agent', 'Mode', 'Amount', 'Status'], $csvRows);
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
        <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px; margin-bottom:16px;">
          <div>
            <h1 style="margin:0; font-size:20px; font-weight:700; color:var(--ff-black);">Past Collections</h1>
            <div style="font-size:13px; color:var(--ff-muted);">Total in Range: <strong style="color:var(--ff-success);">₹<?= number_format($totalSum, 2) ?></strong></div>
          </div>
          <a href="agent-collection.php" class="ff-btn ff-btn-outline">Today's Collections</a>
        </div>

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
            <div style="min-width:180px;">
              <label style="display:block; font-size:12px; font-weight:600; color:var(--ff-muted); margin-bottom:4px;">Agent</label>
              <select name="agent" class="form-select">
                <option value="">All Agents</option>
                <?php foreach ($agents as $ag): ?>
                  <option value="<?= (int)$ag['agent_id'] ?>" <?= $agentFilter == (string)$ag['agent_id'] ? 'selected' : '' ?>><?= htmlspecialchars((string)$ag['name']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <button type="submit" class="ff-btn ff-btn-primary">Filter</button>
            <a href="agent-past-collection.php" class="ff-btn ff-btn-outline">Reset</a>
            <a href="agent-past-collection.php?fd=<?= urlencode($fd) ?>&amp;td=<?= urlencode($td) ?>&amp;agent=<?= urlencode($agentFilter) ?>&amp;export=csv" class="ff-btn ff-btn-outline">Export CSV</a>
          </form>
        </section>

        <section class="ff-card">
          <?php if (count($collections) === 0): ?>
            <div class="ff-state ff-state-empty">No collections found for the selected date range.</div>
          <?php else: ?>
            <div class="ff-table-wrap">
              <table class="ff-table">
                <thead>
                  <tr><th>Date</th><th>Customer</th><th>Mobile</th><th>Agent</th><th>Mode</th><th>Amount</th><th>Status</th><th>Receipt</th></tr>
                </thead>
                <tbody>
                  <?php foreach ($collections as $row): ?>
                    <tr>
                      <td data-label="Date"><?= htmlspecialchars((string)$row['loan_paid_date']) ?></td>
                      <td data-label="Customer"><strong><?= htmlspecialchars((string)($row['customer_name'] ?? '-')) ?></strong></td>
                      <td data-label="Mobile"><?= htmlspecialchars((string)($row['mobileno'] ?? '-')) ?></td>
                      <td data-label="Agent"><?= htmlspecialchars((string)($row['agent_name'] ?? 'Admin')) ?></td>
                      <td data-label="Mode"><?= htmlspecialchars(strtoupper((string)$row['loan_payment_type'])) ?></td>
                      <td data-label="Amount"><strong>₹<?= number_format((float)$row['total_amount'], 2) ?></strong></td>
                      <td data-label="Status"><span class="ff-badge ff-badge-success"><?= htmlspecialchars(ucfirst((string)$row['collection_status'])) ?></span></td>
                      <td data-label="Receipt"><a href="../receipt.php?collection_id=<?= (int)$row['loan_collection_id'] ?>" target="_blank" class="ff-btn ff-btn-outline ff-btn-sm">Receipt</a></td>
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
