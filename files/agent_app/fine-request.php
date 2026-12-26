<?php
include("admin-session-header.php");
require_once("../library/LoanCalculator.php");
require_once("../library/audit_helper.php");
require_once("../library/security_helper.php");

$timezone = new DateTimeZone("Asia/Kolkata");
$now = new DateTime('now', $timezone);
$todayIso = $now->format('Y-m-d');
$nowTime = $now->format('H:i:s');

$msg = '';
$err = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!ff_verify_csrf()) {
        $err = 'Invalid or expired form token. Please refresh and try again.';
    } else {
        $lsid = (int)($_POST['loan_schedule_id'] ?? 0);
    $reqAmt = (float)($_POST['fine_request_amount'] ?? -1);
    $reason = trim((string)($_POST['reason'] ?? ''));

    if ($lsid <= 0 || $reqAmt < 0 || $reason === '') {
        $err = 'Please select an installment, enter a valid requested amount, and provide a reason.';
    } else {
        $row = $db_class->fetchOnePrepared(
            "SELECT ls.loan_schedule_id, ls.loan_id, ls.loan_due_date, ls.loan_due_amount,
                    ls.loan_payment_status, ls.fine_request_status, c.customer_id, c.agent_id
             FROM loan_schedule ls
             INNER JOIN customer c ON c.customer_id = ls.customer_id
             WHERE ls.loan_schedule_id = ? AND c.agent_id = ? AND ls.loan_payment_status = 'pending'",
            [$lsid, $uid]
        );

        if (!$row) {
            $err = 'Invalid installment or customer is not assigned to you.';
        } elseif ((string)$row['fine_request_status'] === 'Requested') {
            $err = 'A fine request is already pending for this installment. Duplicate pending requests are not allowed.';
        } else {
            $dueIso = str_replace('/', '-', (string)$row['loan_due_date']);
            $calc = LoanCalculator::calculateOverdueFine(
                $dueIso,
                $todayIso,
                LoanCalculator::DEFAULT_FINE_PER_DAY,
                (float)$row['loan_due_amount']
            );
            if ($reqAmt < (float)$row['loan_due_amount'] || $reqAmt > $calc['total_amount']) {
                $err = 'Requested total amount must be between ₹' . number_format((float)$row['loan_due_amount'], 2) . ' and ₹' . number_format($calc['total_amount'], 2) . '.';
            } else {
                $db_class->prepareAndExecute(
                    "UPDATE loan_schedule
                     SET fine_request_amount = ?,
                         fine_request_date = ?,
                         fine_request_time = ?,
                         fine_request_by = 'agent',
                         fine__request_by_id = ?,
                         fine_request_status = 'Requested',
                         content = ?,
                         content_date = ?,
                         content_time = ?,
                         content_by = 'agent',
                         content_by_id = ?
                     WHERE loan_schedule_id = ?",
                    [$reqAmt, $todayIso, $nowTime, $uid, $reason, $todayIso, $nowTime, $uid, $lsid]
                );
                ff_audit_log($db_class, 'Agent', $uid, 'fine_request_submitted', 'loan_schedule', $lsid, [
                    'loan_id' => (int)$row['loan_id'],
                    'requested_amount' => $reqAmt,
                ]);
                $msg = "Fine request submitted for installment #$lsid. Admin approval is required.";
            }
        }
    }
    }
}

$eligibleDues = $db_class->fetchAllPrepared(
    "SELECT ls.loan_schedule_id, ls.loan_id, ls.loan_due_date, ls.loan_due_amount, ls.fine_request_status,
            c.name AS customer_name, c.mobileno
     FROM loan_schedule ls
     INNER JOIN customer c ON c.customer_id = ls.customer_id
     WHERE c.agent_id = ?
       AND ls.loan_payment_status = 'pending'
       AND (ls.fine_request_status IS NULL OR ls.fine_request_status = '' OR ls.fine_request_status <> 'Requested')
     ORDER BY ls.loan_due_date ASC
     LIMIT 100",
    [$uid]
);

$myRequests = $db_class->fetchAllPrepared(
    "SELECT ls.loan_schedule_id, ls.loan_id, ls.loan_due_date, ls.loan_due_amount,
            ls.fine_request_amount, ls.fine_approved_amount, ls.fine_request_date,
            ls.fine_request_status, ls.content, c.name AS customer_name, c.mobileno
     FROM loan_schedule ls
     INNER JOIN customer c ON c.customer_id = ls.customer_id
     WHERE c.agent_id = ?
       AND ls.fine_request_by = 'agent'
       AND ls.fine__request_by_id = ?
       AND ls.fine_request_status IN ('Requested', 'Approved', 'Rejected')
     ORDER BY ls.loan_schedule_id DESC
     LIMIT 100",
    [$uid, $uid]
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
        <h1 style="margin:0 0 16px; font-size:20px; font-weight:700; color:var(--ff-black);">Fine Reduction Requests</h1>

        <?php if ($msg !== ''): ?>
          <div class="ff-state ff-state-success" style="margin-bottom:14px;"><?= htmlspecialchars($msg) ?></div>
        <?php endif; ?>
        <?php if ($err !== ''): ?>
          <div class="ff-state ff-state-danger" style="margin-bottom:14px;"><?= htmlspecialchars($err) ?></div>
        <?php endif; ?>

        <section class="ff-card" style="margin-bottom:16px;">
          <h2 style="margin:0 0 12px; font-size:16px; font-weight:700;">New Fine Request (Assigned Customers Only)</h2>
          <p style="margin:0 0 12px; font-size:13px; color:var(--ff-muted);">
            Standard fine rule: ₹<?= (int)LoanCalculator::DEFAULT_FINE_PER_DAY ?>/day overdue. Agents can submit requests only; Admin approval is required.
          </p>
          <?php if (count($eligibleDues) === 0): ?>
            <div class="ff-state ff-state-empty">No eligible pending installments for your assigned customers.</div>
          <?php else: ?>
            <form method="post" action="" class="row g-3">
              <?= ff_csrf_field() ?>
              <div class="col-md-5">
                <label class="form-label">Customer Installment</label>
                <select name="loan_schedule_id" class="form-select" required>
                  <option value="">-- Select Installment --</option>
                  <?php foreach ($eligibleDues as $d):
                      $dueIso = str_replace('/', '-', (string)$d['loan_due_date']);
                      $calc = LoanCalculator::calculateOverdueFine($dueIso, $todayIso, LoanCalculator::DEFAULT_FINE_PER_DAY, (float)$d['loan_due_amount']);
                  ?>
                    <option value="<?= (int)$d['loan_schedule_id'] ?>">
                      <?= htmlspecialchars((string)$d['customer_name']) ?> (<?= htmlspecialchars((string)$d['mobileno']) ?>) — Due <?= htmlspecialchars($dueIso) ?> | Total ₹<?= number_format($calc['total_amount'], 2) ?>
                    </option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div class="col-md-3">
                <label class="form-label">Requested Payable Amount (₹)</label>
                <input type="number" step="0.01" min="0" name="fine_request_amount" class="form-control" required placeholder="e.g. 2500">
              </div>
              <div class="col-md-4">
                <label class="form-label">Reason</label>
                <input type="text" name="reason" class="form-control" required placeholder="Reason for fine reduction">
              </div>
              <div class="col-12">
                <button type="submit" class="ff-btn ff-btn-brand">Submit Fine Request</button>
              </div>
            </form>
          <?php endif; ?>
        </section>

        <section class="ff-card">
          <h2 style="margin:0 0 12px; font-size:16px; font-weight:700;">My Fine Request Status (<?= count($myRequests) ?>)</h2>
          <?php if (count($myRequests) === 0): ?>
            <div class="ff-state ff-state-empty">No fine requests submitted yet.</div>
          <?php else: ?>
            <div class="ff-table-wrap">
              <table class="ff-table">
                <thead>
                  <tr><th>Req Date</th><th>Customer</th><th>Due Date</th><th>Requested</th><th>Approved</th><th>Reason</th><th>Status</th></tr>
                </thead>
                <tbody>
                  <?php foreach ($myRequests as $r):
                      $st = (string)$r['fine_request_status'];
                      $badge = $st === 'Approved' ? 'ff-badge-success' : ($st === 'Rejected' ? 'ff-badge-danger' : 'ff-badge-warning');
                  ?>
                    <tr>
                      <td data-label="Req Date"><?= htmlspecialchars((string)($r['fine_request_date'] ?? '-')) ?></td>
                      <td data-label="Customer"><strong><?= htmlspecialchars((string)$r['customer_name']) ?></strong><br><small><?= htmlspecialchars((string)$r['mobileno']) ?></small></td>
                      <td data-label="Due Date"><?= htmlspecialchars((string)$r['loan_due_date']) ?></td>
                      <td data-label="Requested">₹<?= number_format((float)$r['fine_request_amount'], 2) ?></td>
                      <td data-label="Approved"><?= $st === 'Approved' ? '₹' . number_format((float)$r['fine_approved_amount'], 2) : '-' ?></td>
                      <td data-label="Reason"><?= htmlspecialchars((string)($r['content'] ?? '-')) ?></td>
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
