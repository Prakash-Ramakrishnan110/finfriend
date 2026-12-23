<?php
include("admin-session-header.php");
require_once("../library/LoanCalculator.php");

$timezone = new DateTimeZone("Asia/Kolkata");
$now = new DateTime('now', $timezone);
$todaySlash = $now->format('Y/m/d');
$todayIso = $now->format('Y-m-d');

$dueTodayRow = $db_class->fetchOnePrepared(
    "SELECT COUNT(*) AS cnt
     FROM loan_schedule ls
     INNER JOIN customer c ON c.customer_id = ls.customer_id
     WHERE c.agent_id = ? AND ls.loan_payment_status = 'pending' AND ls.loan_due_date = ?",
    [$uid, $todaySlash]
);
$dueTodayCount = (int)($dueTodayRow['cnt'] ?? 0);

$overdueRow = $db_class->fetchOnePrepared(
    "SELECT COUNT(*) AS cnt
     FROM loan_schedule ls
     INNER JOIN customer c ON c.customer_id = ls.customer_id
     WHERE c.agent_id = ? AND ls.loan_payment_status = 'pending' AND ls.loan_due_date < ?",
    [$uid, $todaySlash]
);
$overdueCount = (int)($overdueRow['cnt'] ?? 0);

$collectedTodayRow = $db_class->fetchOnePrepared(
    "SELECT COALESCE(SUM(total_amount), 0) AS total
     FROM loan_collection
     WHERE loan_paid_by = 'agent' AND loan_paid_by_id = ? AND loan_paid_date = ? AND collection_status = 'paid'",
    [$uid, $todaySlash]
);
$collectedToday = (float)($collectedTodayRow['total'] ?? 0);

$cashRow = $db_class->fetchOnePrepared(
    "SELECT COALESCE(SUM(total_amount), 0) AS total
     FROM loan_collection
     WHERE loan_paid_by = 'agent' AND loan_paid_by_id = ? AND loan_payment_type = 'cash' AND collection_status = 'paid'",
    [$uid]
);
$cashToHandover = (float)($cashRow['total'] ?? 0);

$pendingKycRow = $db_class->fetchOnePrepared(
    "SELECT COUNT(*) AS cnt
     FROM customer
     WHERE agent_id = ? AND (aadhar_card_verification_status = 'N' OR pan_verification_status = 'N' OR bank_verification_status = 'N')",
    [$uid]
);
$pendingKyc = (int)($pendingKycRow['cnt'] ?? 0);

$dueList = $db_class->fetchAllPrepared(
    "SELECT ls.loan_schedule_id, ls.loan_due_date, ls.loan_due_amount, c.name AS customer_name, c.mobileno
     FROM loan_schedule ls
     INNER JOIN customer c ON c.customer_id = ls.customer_id
     WHERE c.agent_id = ? AND ls.loan_payment_status = 'pending' AND ls.loan_due_date <= ?
     ORDER BY ls.loan_due_date ASC
     LIMIT 10",
    [$uid, $todaySlash]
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
          <h1 style="margin:0; font-size:20px; font-weight:700; color:var(--ff-black);">Today's Work</h1>
          <div style="display:flex; gap:8px; flex-wrap:wrap;">
            <a href="add-customer.php" class="ff-btn ff-btn-brand" style="min-height:38px;">+ Add Customer</a>
            <a href="collection.php" class="ff-btn ff-btn-success" style="min-height:38px;">Collect Payment</a>
          </div>
        </div>

        <section class="ff-kpi-grid" style="margin-bottom:16px;">
          <a href="collection.php" class="ff-card" style="text-decoration:none; color:inherit;">
            <div class="ff-kpi-label">Due Today</div>
            <div class="ff-kpi-value"><?= $dueTodayCount ?></div>
          </a>
          <a href="daily-collection.php?type=cash" class="ff-card" style="text-decoration:none; color:inherit;">
            <div class="ff-kpi-label">Collected Today</div>
            <div class="ff-kpi-value" style="color:var(--ff-success);">₹<?= number_format($collectedToday, 2) ?></div>
          </a>
          <a href="collection.php" class="ff-card" style="text-decoration:none; color:inherit;">
            <div class="ff-kpi-label">Overdue Customers</div>
            <div class="ff-kpi-value" style="color:var(--ff-danger);"><?= $overdueCount ?></div>
          </a>
          <a href="daily-collection.php?type=cash" class="ff-card" style="text-decoration:none; color:inherit;">
            <div class="ff-kpi-label">Cash Collected</div>
            <div class="ff-kpi-value" style="color:var(--ff-warning);">₹<?= number_format($cashToHandover, 2) ?></div>
          </a>
          <a href="customer.php" class="ff-card" style="text-decoration:none; color:inherit;">
            <div class="ff-kpi-label">Pending KYC</div>
            <div class="ff-kpi-value"><?= $pendingKyc ?></div>
          </a>
        </section>

        <section class="ff-card">
          <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px; margin-bottom:12px;">
            <h2 style="margin:0; font-size:16px; font-weight:700;">Due Today &amp; Overdue</h2>
            <a href="collection.php" class="ff-btn ff-btn-outline" style="min-height:36px;">Open Full Collection List</a>
          </div>
          <?php if (count($dueList) === 0): ?>
            <div class="ff-state ff-state-empty">No pending dues assigned to you for today.</div>
          <?php else: ?>
            <div class="ff-table-wrap">
              <table class="ff-table">
                <thead>
                  <tr><th>Customer</th><th>Mobile</th><th>Due Date</th><th>Base</th><th>Fine</th><th>Total</th><th>Action</th></tr>
                </thead>
                <tbody>
                  <?php foreach ($dueList as $due):
                      $dueIso = str_replace('/', '-', $due['loan_due_date']);
                      $calc = LoanCalculator::calculateOverdueFine($dueIso, $todayIso, LoanCalculator::DEFAULT_FINE_PER_DAY, (float)$due['loan_due_amount']);
                  ?>
                    <tr>
                      <td data-label="Customer"><?= htmlspecialchars((string)$due['customer_name']) ?></td>
                      <td data-label="Mobile"><?= htmlspecialchars((string)$due['mobileno']) ?></td>
                      <td data-label="Due Date"><?= htmlspecialchars(date('d M Y', strtotime($dueIso))) ?></td>
                      <td data-label="Base">₹<?= number_format((float)$due['loan_due_amount'], 2) ?></td>
                      <td data-label="Fine">₹<?= number_format($calc['fine_amount'], 2) ?></td>
                      <td data-label="Total"><strong>₹<?= number_format($calc['total_amount'], 2) ?></strong></td>
                      <td data-label="Action"><a href="collection.php" class="ff-btn ff-btn-success" style="min-height:36px;">Collect</a></td>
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
