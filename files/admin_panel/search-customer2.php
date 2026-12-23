<?php
include("admin-session-header.php");
require_once("../library/LoanCalculator.php");

$cid = (int)($_REQUEST['customer_id'] ?? $_SESSION['customer_id'] ?? 0);
$customer = $cid > 0
    ? $db_class->fetchOnePrepared("SELECT * FROM customer WHERE customer_id = ? LIMIT 1", [$cid])
    : null;

$timezone = new DateTimeZone("Asia/Kolkata");
$todayIso = (new DateTime('now', $timezone))->format('Y-m-d');

$loans = [];
$schedules = [];
if ($customer !== null) {
    $loans = $db_class->fetchAllPrepared(
        "SELECT lr.loan_request_id, lr.loan_id, lr.requested_date, lr.request_status, lr.requested_by
         FROM loan_request lr
         WHERE lr.customer_id = ?
         ORDER BY lr.loan_request_id DESC",
        [$cid]
    );
    $schedules = $db_class->fetchAllPrepared(
        "SELECT ls.loan_schedule_id, ls.loan_id, ls.loan_due_date, ls.loan_due_amount, ls.loan_payment_status, ls.loan_payment_type, ls.total_amount, ls.loan_paid_date
         FROM loan_schedule ls
         WHERE ls.customer_id = ?
         ORDER BY ls.loan_schedule_id DESC",
        [$cid]
    );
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
          <h1 style="margin:0; font-size:20px; font-weight:700; color:var(--ff-black);">Customer Search Result</h1>
          <a href="search-customer.php" class="ff-btn ff-btn-outline">New Search</a>
        </div>

        <?php if ($customer === null): ?>
          <div class="ff-card">
            <div class="ff-state ff-state-empty">No customer selected. Please <a href="search-customer.php">search for a customer</a> first.</div>
          </div>
        <?php else: ?>
          <section class="ff-card" style="margin-bottom:16px;">
            <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px; margin-bottom:12px;">
              <div>
                <h2 style="margin:0; font-size:18px; font-weight:700;"><?= htmlspecialchars((string)$customer['name']) ?></h2>
                <div style="font-size:13px; color:var(--ff-muted);">Mobile: <?= htmlspecialchars((string)$customer['mobileno']) ?> | Email: <?= htmlspecialchars((string)($customer['email_id'] ?: '-')) ?></div>
              </div>
              <a href="view-customer.php?cid=<?= md5((string)$customer['customer_id']) ?>" class="ff-btn ff-btn-primary" style="min-height:36px;">Full Profile</a>
            </div>
            <div class="ff-kpi-grid">
              <div style="background:var(--ff-bg); padding:12px; border-radius:10px;"><div class="ff-kpi-label">Address</div><div style="font-weight:600; margin-top:4px;"><?= htmlspecialchars((string)($customer['address'] ?: '-')) ?></div></div>
              <div style="background:var(--ff-bg); padding:12px; border-radius:10px;"><div class="ff-kpi-label">Work</div><div style="font-weight:600; margin-top:4px;"><?= htmlspecialchars((string)($customer['work'] ?: '-')) ?></div></div>
              <div style="background:var(--ff-bg); padding:12px; border-radius:10px;"><div class="ff-kpi-label">Nominee</div><div style="font-weight:600; margin-top:4px;"><?= htmlspecialchars((string)($customer['nominee'] ?: '-')) ?></div></div>
              <div style="background:var(--ff-bg); padding:12px; border-radius:10px;"><div class="ff-kpi-label">PAN / Bank</div><div style="font-weight:600; margin-top:4px;"><?= htmlspecialchars((string)($customer['pan_card_no'] ?: '-')) ?> / <?= htmlspecialchars((string)($customer['bank_name'] ?: '-')) ?></div></div>
            </div>
          </section>

          <section class="ff-card" style="margin-bottom:16px;">
            <h2 style="margin:0 0 12px; font-size:16px; font-weight:700;">Loan Requests</h2>
            <?php if (count($loans) === 0): ?>
              <div class="ff-state ff-state-empty">No loan requests found for this customer.</div>
            <?php else: ?>
              <div class="ff-table-wrap">
                <table class="ff-table">
                  <thead><tr><th>Loan ID</th><th>Requested Date</th><th>Requested By</th><th>Status</th><th>Action</th></tr></thead>
                  <tbody>
                    <?php foreach ($loans as $l): ?>
                      <tr>
                        <td data-label="Loan ID">#<?= (int)$l['loan_id'] ?></td>
                        <td data-label="Requested Date"><?= htmlspecialchars((string)$l['requested_date']) ?></td>
                        <td data-label="Requested By"><?= htmlspecialchars((string)$l['requested_by']) ?></td>
                        <td data-label="Status"><span class="ff-badge ff-badge-neutral"><?= htmlspecialchars((string)$l['request_status']) ?></span></td>
                        <td data-label="Action"><a href="loan-request2.php?lrid=<?= md5((string)$l['loan_request_id']) ?>" class="ff-btn ff-btn-outline" style="min-height:34px;">View</a></td>
                      </tr>
                    <?php endforeach; ?>
                  </tbody>
                </table>
              </div>
            <?php endif; ?>
          </section>

          <section class="ff-card">
            <h2 style="margin:0 0 12px; font-size:16px; font-weight:700;">Repayment Schedule</h2>
            <?php if (count($schedules) === 0): ?>
              <div class="ff-state ff-state-empty">No repayment schedule found.</div>
            <?php else: ?>
              <div class="ff-table-wrap">
                <table class="ff-table">
                  <thead><tr><th>Loan ID</th><th>Due Date</th><th>Status</th><th>Due Amount</th><th>Fine</th><th>Total</th></tr></thead>
                  <tbody>
                    <?php foreach ($schedules as $s):
                        $isPaid = ($s['loan_payment_status'] === 'Paid');
                        if ($isPaid) {
                            $fineAmt = max(0.0, (float)$s['total_amount'] - (float)$s['loan_due_amount']);
                            $totalAmt = (float)$s['total_amount'];
                        } else {
                            $calc = LoanCalculator::calculateOverdueFine(str_replace('/', '-', $s['loan_due_date']), $todayIso, LoanCalculator::DEFAULT_FINE_PER_DAY, (float)$s['loan_due_amount']);
                            $fineAmt = $calc['fine_amount'];
                            $totalAmt = $calc['total_amount'];
                        }
                    ?>
                      <tr>
                        <td data-label="Loan ID">#<?= (int)$s['loan_id'] ?></td>
                        <td data-label="Due Date"><?= htmlspecialchars((string)$s['loan_due_date']) ?></td>
                        <td data-label="Status"><span class="ff-badge <?= $isPaid ? 'ff-badge-success' : 'ff-badge-warning' ?>"><?= htmlspecialchars((string)$s['loan_payment_status']) ?></span></td>
                        <td data-label="Due Amount">₹<?= number_format((float)$s['loan_due_amount'], 2) ?></td>
                        <td data-label="Fine">₹<?= number_format($fineAmt, 2) ?></td>
                        <td data-label="Total"><strong>₹<?= number_format($totalAmt, 2) ?></strong></td>
                      </tr>
                    <?php endforeach; ?>
                  </tbody>
                </table>
              </div>
            <?php endif; ?>
          </section>
        <?php endif; ?>
      </div>
    </div>
  </div>
  <?php include("footer.php"); ?>
</div>
</body>
</html>
