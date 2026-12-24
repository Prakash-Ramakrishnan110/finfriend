<?php
include("admin-session-header.php");

$msg = '';
$err = '';
$today = (new DateTime('now', new DateTimeZone('Asia/Kolkata')))->format('Y-m-d');

$cashStats = $db_class->fetchOnePrepared(
    "SELECT
        COALESCE(SUM(total_amount), 0) AS total_cash,
        COALESCE(SUM(CASE WHEN loan_paid_date = ? THEN total_amount ELSE 0 END), 0) AS today_cash
     FROM loan_collection
     WHERE loan_paid_by = 'agent' AND loan_paid_by_id = ? AND loan_payment_type = 'cash' AND collection_status = 'paid'",
    [$today, $uid]
);
$handoverStats = $db_class->fetchOnePrepared(
    "SELECT
        COALESCE(SUM(CASE WHEN status = 'Approved' THEN amount ELSE 0 END), 0) AS approved_sum,
        COALESCE(SUM(CASE WHEN status = 'Pending' THEN amount ELSE 0 END), 0) AS pending_sum
     FROM cash_handovers WHERE agent_id = ?",
    [$uid]
);

$totalCash = (float)($cashStats['total_cash'] ?? 0);
$todayCash = (float)($cashStats['today_cash'] ?? 0);
$approvedSum = (float)($handoverStats['approved_sum'] ?? 0);
$pendingSum = (float)($handoverStats['pending_sum'] ?? 0);
$cashInHand = max(0.0, $totalCash - $approvedSum);

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $hDate = trim((string)($_POST['handover_date'] ?? $today));
    $amt = round((float)($_POST['amount'] ?? 0), 2);
    $notes = $validation_class->test_input(trim((string)($_POST['notes'] ?? '')));

    if ($amt <= 0) {
        $err = "Enter a valid handover amount greater than 0.";
    } else {
        $db_class->prepareAndExecute(
            "INSERT INTO cash_handovers (agent_id, branch_id, handover_date, amount, notes, status) VALUES (?, ?, ?, ?, ?, 'Pending')",
            [$uid, $agent_branch_id, $hDate, $amt, $notes]
        );
        header("Location: cash-handover.php?status=" . urlencode("Handover request submitted for ₹" . number_format($amt, 2)));
        exit();
    }
}

if (isset($_GET['status']) && $_GET['status'] !== '') {
    $msg = (string)$_GET['status'];
}

$history = $db_class->fetchAllPrepared(
    "SELECT handover_id, handover_date, amount, notes, status, created_at FROM cash_handovers WHERE agent_id = ? ORDER BY handover_id DESC LIMIT 100",
    [$uid]
);
?>
<!doctype html>
<html lang="en" dir="ltr">
<?php include("header.php"); ?>
<body class="app sidebar-mini ltr light-mode">
<div id="global-loader"><img src="../assets/images/loader.svg" class="loader-img" alt="Loader"></div>
<div class="page">
  <div class="page-main">
    <?php include("topbar.php"); ?>
    <?php include("sidebar.php"); ?>
    <div class="main-content app-content">
      <div class="container-fluid ff-center-wrap">
        <div class="ff-page-head">
          <div>
            <h1>Cash Handover</h1>
            <p>Track cash collected and submit branch/admin cash settlements</p>
          </div>
          <a href="collection.php" class="ff-btn ff-btn-outline ff-btn-sm">Today's Collections</a>
        </div>

        <?php if ($msg !== ''): ?><div class="ff-state-success mb-3"><?= htmlspecialchars($msg) ?></div><?php endif; ?>
        <?php if ($err !== ''): ?><div class="ff-state-error mb-3"><?= htmlspecialchars($err) ?></div><?php endif; ?>

        <div class="ff-grid-4 mb-4">
          <div class="ff-card"><div class="ff-kpi-label">Cash Collected Today</div><div class="ff-kpi-value text-success">&#8377;<?= number_format($todayCash, 2) ?></div></div>
          <div class="ff-card"><div class="ff-kpi-label">Cash in Hand (Unsettled)</div><div class="ff-kpi-value text-danger">&#8377;<?= number_format($cashInHand, 2) ?></div></div>
          <div class="ff-card"><div class="ff-kpi-label">Pending Approval</div><div class="ff-kpi-value text-warning">&#8377;<?= number_format($pendingSum, 2) ?></div></div>
          <div class="ff-card"><div class="ff-kpi-label">Total Settled</div><div class="ff-kpi-value">&#8377;<?= number_format($approvedSum, 2) ?></div></div>
        </div>

        <div class="ff-grid-2">
          <div class="ff-card">
            <div class="ff-card-header"><h3 class="ff-card-title">Submit Cash Handover</h3></div>
            <form method="post" action="cash-handover.php">
              <div class="form-group mb-3">
                <label class="form-label fw-semibold">Handover Date *</label>
                <input type="date" name="handover_date" class="form-control" value="<?= htmlspecialchars($today) ?>" required>
              </div>
              <div class="form-group mb-3">
                <label class="form-label fw-semibold">Amount (&#8377;) *</label>
                <input type="number" step="0.01" min="1" name="amount" class="form-control" value="<?= $cashInHand > 0 ? htmlspecialchars((string)$cashInHand) : '' ?>" placeholder="Enter cash amount" required>
              </div>
              <div class="form-group mb-3">
                <label class="form-label fw-semibold">Notes / Reference</label>
                <input type="text" name="notes" class="form-control" placeholder="e.g. Handed to branch admin">
              </div>
              <button type="submit" class="ff-btn ff-btn-brand ff-btn-block">Submit Handover</button>
            </form>
          </div>

          <div class="ff-card">
            <div class="ff-card-header"><h3 class="ff-card-title">Handover History</h3></div>
            <div class="ff-table-wrap">
              <table class="ff-table">
                <thead>
                  <tr><th>Date</th><th class="text-end">Amount</th><th>Notes</th><th>Status</th></tr>
                </thead>
                <tbody>
                  <?php if (empty($history)): ?>
                    <tr><td colspan="4" class="text-center text-muted py-4">No handovers submitted yet.</td></tr>
                  <?php else: ?>
                    <?php foreach ($history as $h):
                        $st = (string)$h['status'];
                        $badge = $st === 'Approved' ? 'ff-badge-success' : ($st === 'Rejected' ? 'ff-badge-danger' : 'ff-badge-warning');
                    ?>
                      <tr>
                        <td><?= htmlspecialchars((string)$h['handover_date']) ?></td>
                        <td class="text-end fw-semibold">&#8377;<?= number_format((float)$h['amount'], 2) ?></td>
                        <td class="small text-muted"><?= htmlspecialchars((string)($h['notes'] ?: '-')) ?></td>
                        <td><span class="ff-badge <?= $badge ?>"><?= htmlspecialchars($st) ?></span></td>
                      </tr>
                    <?php endforeach; ?>
                  <?php endif; ?>
                </tbody>
              </table>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
  <?php include("footer.php"); ?>
</div>
</body>
</html>
