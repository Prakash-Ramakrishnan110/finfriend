<?php
include("admin-session-header.php");
require_once("../library/LoanCalculator.php");

$timezone = new DateTimeZone("Asia/Kolkata");
$now = new DateTime('now', $timezone);
$todaySlash = $now->format('Y/m/d');
$todayIso = $now->format('Y-m-d');

$filter = (string)($_GET['r'] ?? 'all');
$dues = [];
$collectedToday = [];
$collectedTodayTotal = 0.0;

if ($filter === 'collected_today') {
    $collectedToday = $db_class->fetchAllPrepared(
        "SELECT lc.loan_collection_id, lc.loan_id, lc.loan_schedule_id, lc.loan_payment_type,
                lc.fine_amount, lc.total_amount, lc.loan_paid_date, lc.loan_paid_time, lc.transaction_id,
                c.name AS customer_name, c.mobileno
         FROM loan_collection lc
         INNER JOIN customer c ON c.customer_id = lc.customer_id
         WHERE c.agent_id = ? AND lc.loan_paid_date = ?
         ORDER BY lc.loan_collection_id DESC",
        [$uid, $todayIso]
    );
    $sumRow = $db_class->fetchOnePrepared(
        "SELECT COALESCE(SUM(lc.total_amount), 0) AS total_sum
         FROM loan_collection lc
         INNER JOIN customer c ON c.customer_id = lc.customer_id
         WHERE c.agent_id = ? AND lc.loan_paid_date = ?",
        [$uid, $todayIso]
    );
    $collectedTodayTotal = (float)($sumRow['total_sum'] ?? 0);
} else {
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
        <?php if (($_GET['r'] ?? '') == 1): ?>
          <div class="ff-state ff-state-success" style="margin-bottom:14px;">Collection confirmed successfully.</div>
        <?php endif; ?>
        <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px; margin-bottom:16px;">
          <h1 style="margin:0; font-size:20px; font-weight:700; color:var(--ff-black);">Collections</h1>
          <div style="display:flex; gap:8px; flex-wrap:wrap;">
            <a href="collection.php" class="ff-btn <?= $filter === 'all' || $filter === '1' ? 'ff-btn-brand' : 'ff-btn-outline' ?>" style="min-height:36px;">All Pending</a>
            <a href="collection.php?r=today" class="ff-btn <?= $filter === 'today' ? 'ff-btn-brand' : 'ff-btn-outline' ?>" style="min-height:36px;">Due Today</a>
            <a href="collection.php?r=overdue" class="ff-btn <?= $filter === 'overdue' ? 'ff-btn-brand' : 'ff-btn-outline' ?>" style="min-height:36px;">Overdue</a>
            <a href="collection.php?r=collected_today" class="ff-btn <?= $filter === 'collected_today' ? 'ff-btn-brand' : 'ff-btn-outline' ?>" style="min-height:36px;">Collected Today</a>
          </div>
        </div>
        <?php if ($filter === 'collected_today'): ?>
          <section class="ff-card" style="margin-bottom:14px;">
            <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px;">
              <div>
                <div style="font-size:13px; color:var(--ff-muted);">Collected Today (IST: <?= htmlspecialchars($now->format('d M Y')) ?>)</div>
                <div style="font-size:24px; font-weight:700; color:var(--ff-black);">₹<?= number_format($collectedTodayTotal, 2) ?></div>
              </div>
              <div style="font-size:13px; color:var(--ff-muted);"><?= count($collectedToday) ?> record(s)</div>
            </div>
          </section>
          <section class="ff-card">
            <?php if (count($collectedToday) === 0): ?>
              <div class="ff-state ff-state-empty">No collections recorded today (IST).</div>
            <?php else: ?>
              <div class="ff-table-wrap">
                <table class="ff-table">
                  <thead><tr><th>Receipt #</th><th>Customer</th><th>Mobile</th><th>Loan</th><th>Method</th><th>Fine</th><th>Total Paid</th><th>Time (IST)</th></tr></thead>
                  <tbody>
                    <?php foreach ($collectedToday as $ct): ?>
                      <tr>
                        <td data-label="Receipt #">#<?= (int)$ct['loan_collection_id'] ?></td>
                        <td data-label="Customer"><strong><?= htmlspecialchars((string)$ct['customer_name']) ?></strong></td>
                        <td data-label="Mobile"><?= htmlspecialchars((string)$ct['mobileno']) ?></td>
                        <td data-label="Loan">LN-<?= (int)$ct['loan_id'] ?></td>
                        <td data-label="Method"><?= htmlspecialchars(ucfirst((string)$ct['loan_payment_type'])) ?></td>
                        <td data-label="Fine">₹<?= number_format((float)$ct['fine_amount'], 2) ?></td>
                        <td data-label="Total Paid"><strong>₹<?= number_format((float)$ct['total_amount'], 2) ?></strong></td>
                        <td data-label="Time (IST)"><?= htmlspecialchars((string)$ct['loan_paid_time']) ?></td>
                      </tr>
                    <?php endforeach; ?>
                  </tbody>
                </table>
              </div>
            <?php endif; ?>
          </section>
        <?php else: ?>
        <section class="ff-card">
          <?php if (count($dues) === 0): ?>
            <div class="ff-state ff-state-empty">No pending collections found.</div>
          <?php else: ?>
            <div class="ff-table-wrap">
              <table class="ff-table">
                <thead><tr><th>Customer</th><th>Mobile</th><th>Total (Base + Fine)</th><th>Collection</th><th>Notes</th></tr></thead>
                <tbody>
                  <?php foreach ($dues as $d):
                      $lsid = (int)$d['loan_schedule_id'];
                      $dueIso = str_replace('/', '-', $d['loan_due_date']);
                      $baseDue = (float)$d['loan_due_amount'];
                      $calc = LoanCalculator::calculateOverdueFine($dueIso, $todayIso, LoanCalculator::DEFAULT_FINE_PER_DAY, $baseDue);
                      $hasApprovedFine = ($d['fine_request_status'] === 'Approved' && (float)$d['fine_approved_amount'] >= $baseDue);
                      $effectiveFine = $hasApprovedFine ? max(0.0, round((float)$d['fine_approved_amount'] - $baseDue, 2)) : $calc['fine_amount'];
                      $totalPayable = round($baseDue + $effectiveFine, 2);
                  ?>
                    <tr>
                      <td data-label="Customer">
                        <strong><?= htmlspecialchars((string)$d['customer_name']) ?></strong>
                        <div style="font-size:11px; color:var(--ff-muted);">Due: <?= htmlspecialchars(date('d M Y', strtotime($dueIso))) ?></div>
                      </td>
                      <td data-label="Mobile"><?= htmlspecialchars((string)$d['mobileno']) ?></td>
                      <td data-label="Total (Base + Fine)">
                        <div style="display:flex; flex-direction:column; gap:4px;">
                          <div><strong id="totLabel<?= $lsid ?>">₹<?= number_format($totalPayable, 2) ?></strong> <span style="font-size:11px; color:var(--ff-muted);">(Base ₹<?= number_format($baseDue, 0) ?>)</span></div>
                          <div style="display:flex; align-items:center; gap:4px;">
                            <span style="font-size:11px; color:var(--ff-muted);">Fine ₹</span>
                            <input type="number" step="1" min="0" value="<?= (float)$effectiveFine ?>" data-base="<?= $baseDue ?>" data-lsid="<?= $lsid ?>" class="form-control ff-fine-input" style="width:84px; min-height:30px; padding:2px 6px; font-size:12px;">
                          </div>
                        </div>
                      </td>
                      <td data-label="Collection">
                        <form method="post" action="collection-confirm.php" class="ff-collect-form" data-lsid="<?= $lsid ?>" style="margin:0;">
                          <input type="hidden" name="lsid" value="<?= $lsid ?>">
                          <input type="hidden" name="fd" value="<?= (int)$calc['fine_days'] ?>">
                          <input type="hidden" name="fa" id="faIn<?= $lsid ?>" value="<?= $effectiveFine ?>">
                          <input type="hidden" name="ta" id="taIn<?= $lsid ?>" value="<?= $totalPayable ?>">
                          <input type="hidden" name="pt" value="cash">
                          <input type="hidden" name="tid" value="">
                          <input type="hidden" name="notes" id="notesHidden<?= $lsid ?>" value="">
                          <button type="submit" class="ff-btn ff-btn-success" style="min-height:34px; font-size:13px; white-space:nowrap;">Collect Cash</button>
                        </form>
                      </td>
                      <td data-label="Notes">
                        <input type="text" id="noteVis<?= $lsid ?>" class="form-control" placeholder="Add note..." style="width:100%; max-width:220px; min-height:34px; font-size:12px;">
                      </td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
            <script>
              (function () {
                document.querySelectorAll('.ff-fine-input').forEach(function (inp) {
                  inp.addEventListener('input', function () {
                    var lsid = inp.getAttribute('data-lsid');
                    var base = parseFloat(inp.getAttribute('data-base') || '0') || 0;
                    var fine = Math.max(0, parseFloat(inp.value || '0') || 0);
                    var tot = base + fine;
                    document.getElementById('faIn' + lsid).value = fine.toFixed(2);
                    document.getElementById('taIn' + lsid).value = tot.toFixed(2);
                    document.getElementById('totLabel' + lsid).textContent = '₹' + tot.toFixed(2);
                  });
                });
                document.querySelectorAll('.ff-collect-form').forEach(function (f) {
                  f.addEventListener('submit', function (e) {
                    var lsid = f.getAttribute('data-lsid');
                    var noteEl = document.getElementById('noteVis' + lsid);
                    document.getElementById('notesHidden' + lsid).value = noteEl ? noteEl.value.trim() : '';
                    var ta = document.getElementById('taIn' + lsid).value;
                    if (!confirm('Confirm Cash collection of ₹' + ta + '?')) {
                      e.preventDefault();
                    }
                  });
                });
              })();
            </script>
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
