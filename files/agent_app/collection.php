<?php
include("admin-session-header.php");
require_once("../library/LoanCalculator.php");

$timezone = new DateTimeZone("Asia/Kolkata");
$now = new DateTime('now', $timezone);
$todaySlash = $now->format('Y/m/d');
$todayIso = $now->format('Y-m-d');

$filter = (string)($_GET['r'] ?? 'all');
$sql = "SELECT ls.loan_schedule_id, ls.loan_id, ls.loan_due_date, ls.loan_due_amount, ls.fine_request_status, ls.fine_approved_amount,
               c.name AS customer_name, c.mobileno
        FROM loan_schedule ls
        INNER JOIN customer c ON c.customer_id = ls.customer_id
        WHERE c.agent_id = ? AND ls.loan_payment_status = 'pending'";
$params = [$uid];
if ($filter === 'today') {
    $sql .= " AND ls.loan_due_date = ?";
    $params[] = $todaySlash;
} elseif ($filter === 'overdue') {
    $sql .= " AND ls.loan_due_date < ?";
    $params[] = $todaySlash;
}
$sql .= " ORDER BY ls.loan_due_date ASC LIMIT 100";
$dues = $db_class->fetchAllPrepared($sql, $params);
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
          <div class="ff-state ff-state-success" style="margin-bottom:14px;">Collection confirmed successfully.</div>
        <?php endif; ?>
        <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px; margin-bottom:16px;">
          <h1 style="margin:0; font-size:20px; font-weight:700; color:var(--ff-black);">Collections</h1>
          <div style="display:flex; gap:8px; flex-wrap:wrap;">
            <a href="collection.php" class="ff-btn <?= $filter === 'all' || $filter === '1' ? 'ff-btn-brand' : 'ff-btn-outline' ?>" style="min-height:36px;">All Pending</a>
            <a href="collection.php?r=today" class="ff-btn <?= $filter === 'today' ? 'ff-btn-brand' : 'ff-btn-outline' ?>" style="min-height:36px;">Due Today</a>
            <a href="collection.php?r=overdue" class="ff-btn <?= $filter === 'overdue' ? 'ff-btn-brand' : 'ff-btn-outline' ?>" style="min-height:36px;">Overdue</a>
          </div>
        </div>
        <section class="ff-card">
          <?php if (count($dues) === 0): ?>
            <div class="ff-state ff-state-empty">No pending collections found.</div>
          <?php else: ?>
            <div class="ff-table-wrap">
              <table class="ff-table">
                <thead><tr><th>Customer</th><th>Mobile</th><th>Due Date</th><th>Base</th><th>Fine</th><th>Total</th><th>Action</th></tr></thead>
                <tbody>
                  <?php foreach ($dues as $d):
                      $dueIso = str_replace('/', '-', $d['loan_due_date']);
                      $calc = LoanCalculator::calculateOverdueFine($dueIso, $todayIso, LoanCalculator::DEFAULT_FINE_PER_DAY, (float)$d['loan_due_amount']);
                      $totalPayable = ($d['fine_request_status'] === 'Approved' && (float)$d['fine_approved_amount'] >= 2500)
                          ? (float)$d['fine_approved_amount']
                          : $calc['total_amount'];
                  ?>
                    <tr>
                      <td data-label="Customer"><strong><?= htmlspecialchars((string)$d['customer_name']) ?></strong></td>
                      <td data-label="Mobile"><?= htmlspecialchars((string)$d['mobileno']) ?></td>
                      <td data-label="Due Date"><?= htmlspecialchars(date('d M Y', strtotime($dueIso))) ?></td>
                      <td data-label="Base">₹<?= number_format((float)$d['loan_due_amount'], 2) ?></td>
                      <td data-label="Fine">₹<?= number_format($calc['fine_amount'], 2) ?></td>
                      <td data-label="Total"><strong>₹<?= number_format($totalPayable, 2) ?></strong></td>
                      <td data-label="Action">
                        <a href="collection-confirm.php?lsid=<?= (int)$d['loan_schedule_id'] ?>&fd=<?= (int)$calc['fine_days'] ?>&fa=<?= $calc['fine_amount'] ?>&ta=<?= $totalPayable ?>&pt=cash&tid=" class="ff-btn ff-btn-success" style="min-height:34px; font-size:13px;" onclick="return confirm('Confirm Cash collection of ₹<?= number_format($totalPayable, 2) ?>?');">Collect Cash</a>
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
