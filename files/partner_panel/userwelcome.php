<?php
include("admin-session-header.php");

$timezone = new DateTimeZone("Asia/Kolkata");
$now = new DateTime('now', $timezone);
$todaySlash = $now->format('Y/m/d');

$depRow = $db_class->fetchOnePrepared(
    "SELECT COALESCE(SUM(amount), 0) AS total, COALESCE(SUM(no_loans), 0) AS slots FROM partner_investment WHERE partner_id = ?",
    [$uid]
);
$totalDeposited = (float)($depRow['total'] ?? 0);
$totalSlots = (int)($depRow['slots'] ?? 0);

$lentRow = $db_class->fetchOnePrepared(
    "SELECT COALESCE(SUM(ld.disbursed_amount), 0) AS total
     FROM loan_disbursed ld
     INNER JOIN loan l ON l.loan_id = ld.loan_id
     WHERE l.partner_id = ?",
    [$uid]
);
$amountLent = (float)($lentRow['total'] ?? 0);

$availRow = $db_class->fetchOnePrepared(
    "SELECT COALESCE(SUM(amount), 0) AS total, COUNT(*) AS cnt FROM loan WHERE partner_id = ? AND loan_status IN ('Sales', 'Re-Sales')",
    [$uid]
);
$availableBalance = (float)($availRow['total'] ?? 0);
$availableSlots = (int)($availRow['cnt'] ?? 0);

$collectedRow = $db_class->fetchOnePrepared(
    "SELECT COALESCE(SUM(lc.total_amount), 0) AS total
     FROM loan_collection lc
     INNER JOIN loan l ON l.loan_id = lc.loan_id
     WHERE l.partner_id = ?",
    [$uid]
);
$totalCollected = (float)($collectedRow['total'] ?? 0);

$outstandingRow = $db_class->fetchOnePrepared(
    "SELECT COALESCE(SUM(ls.loan_due_amount), 0) AS total
     FROM loan_schedule ls
     INNER JOIN loan l ON l.loan_id = ls.loan_id
     WHERE l.partner_id = ? AND ls.loan_payment_status = 'pending'",
    [$uid]
);
$outstanding = (float)($outstandingRow['total'] ?? 0);

$paidCountRow = $db_class->fetchOnePrepared(
    "SELECT COUNT(*) AS cnt
     FROM loan_collection lc
     INNER JOIN loan l ON l.loan_id = lc.loan_id
     WHERE l.partner_id = ?",
    [$uid]
);
$returnsEarned = max(0.0, $totalCollected - (2250.0 * (int)($paidCountRow['cnt'] ?? 0)));

$recentDeposits = $db_class->fetchAllPrepared(
    "SELECT pi.batch_id, pi.amount, pi.no_loans, pi.deposit_method, pi.status, b.name AS branch_name
     FROM partner_investment pi
     LEFT JOIN branch b ON b.branch_id = pi.branch_id
     WHERE pi.partner_id = ?
     ORDER BY pi.partner_investment_id DESC
     LIMIT 10",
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
        <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px; margin-bottom:16px;">
          <h1 style="margin:0; font-size:20px; font-weight:700; color:var(--ff-black);">Partner Summary</h1>
          <div style="display:flex; gap:8px; flex-wrap:wrap;">
            <a href="add-deposit.php" class="ff-btn ff-btn-brand" style="min-height:38px;">+ Add Deposit</a>
            <a href="daily-report.php" class="ff-btn ff-btn-outline" style="min-height:38px;">Daily Report</a>
          </div>
        </div>

        <section class="ff-kpi-grid" style="margin-bottom:16px;">
          <a href="deposit.php" class="ff-card" style="text-decoration:none; color:inherit;">
            <div class="ff-kpi-label">Total Deposited (<?= $totalSlots ?> slots)</div>
            <div class="ff-kpi-value">₹<?= number_format($totalDeposited, 2) ?></div>
          </a>
          <a href="loan-request.php" class="ff-card" style="text-decoration:none; color:inherit;">
            <div class="ff-kpi-label">Amount Lent</div>
            <div class="ff-kpi-value">₹<?= number_format($amountLent, 2) ?></div>
          </a>
          <a href="deposit.php" class="ff-card" style="text-decoration:none; color:inherit;">
            <div class="ff-kpi-label">Available Balance (<?= $availableSlots ?> slots)</div>
            <div class="ff-kpi-value" style="color:var(--ff-success);">₹<?= number_format($availableBalance, 2) ?></div>
          </a>
          <a href="daily-report.php" class="ff-card" style="text-decoration:none; color:inherit;">
            <div class="ff-kpi-label">Collected</div>
            <div class="ff-kpi-value" style="color:var(--ff-success);">₹<?= number_format($totalCollected, 2) ?></div>
          </a>
          <a href="outstanding-amount.php" class="ff-card" style="text-decoration:none; color:inherit;">
            <div class="ff-kpi-label">Outstanding</div>
            <div class="ff-kpi-value">₹<?= number_format($outstanding, 2) ?></div>
          </a>
          <div class="ff-card">
            <div class="ff-kpi-label">Returns Earned</div>
            <div class="ff-kpi-value" style="color:var(--ff-brand);">₹<?= number_format($returnsEarned, 2) ?></div>
          </div>
        </section>

        <section class="ff-card">
          <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px; margin-bottom:12px;">
            <h2 style="margin:0; font-size:16px; font-weight:700;">Recent Deposits</h2>
            <a href="deposit.php" class="ff-btn ff-btn-outline" style="min-height:36px;">View All Deposits</a>
          </div>
          <?php if (count($recentDeposits) === 0): ?>
            <div class="ff-state ff-state-empty">No deposits recorded yet.</div>
          <?php else: ?>
            <div class="ff-table-wrap">
              <table class="ff-table">
                <thead>
                  <tr><th>Batch ID</th><th>Branch</th><th>Method</th><th>Loan Slots</th><th>Amount</th><th>Status</th></tr>
                </thead>
                <tbody>
                  <?php foreach ($recentDeposits as $dep): ?>
                    <tr>
                      <td data-label="Batch ID">#<?= htmlspecialchars((string)$dep['batch_id']) ?></td>
                      <td data-label="Branch"><?= htmlspecialchars((string)($dep['branch_name'] ?? 'Branch')) ?></td>
                      <td data-label="Method"><?= htmlspecialchars((string)($dep['deposit_method'] ?? '-')) ?></td>
                      <td data-label="Loan Slots"><?= (int)$dep['no_loans'] ?></td>
                      <td data-label="Amount">₹<?= number_format((float)$dep['amount'], 2) ?></td>
                      <td data-label="Status"><span class="ff-badge ff-badge-success"><?= htmlspecialchars((string)($dep['status'] ?: 'Active')) ?></span></td>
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
