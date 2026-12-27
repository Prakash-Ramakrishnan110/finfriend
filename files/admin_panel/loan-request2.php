<?php
include("admin-session-header.php");

$lrid = (string)($_REQUEST['lrid'] ?? '');
$lridInt = $db_class->resolveHashedId('loan_request', 'loan_request_id', $lrid);
$req = $lridInt > 0
    ? $db_class->fetchOnePrepared(
        "SELECT lr.*, c.name AS customer_name, c.mobileno, c.aadhar_card_no, c.pan_card_no, l.amount
         FROM loan_request lr
         LEFT JOIN customer c ON c.customer_id = lr.customer_id
         LEFT JOIN loan l ON l.loan_id = lr.loan_id
         WHERE lr.loan_request_id = ? LIMIT 1",
        [$lridInt]
    )
    : null;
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
      <div class="container-fluid" style="max-width:960px;">
        <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px; margin-bottom:16px;">
          <h1 style="margin:0; font-size:20px; font-weight:700; color:var(--ff-black);">Loan Request Review</h1>
          <a href="loan-request.php?request_type=Requested" class="ff-btn ff-btn-outline">Back to Loan Requests</a>
        </div>

        <?php if ($req === null): ?>
          <div class="ff-card">
            <div class="ff-state ff-state-empty">Loan request not found. Please select one from <a href="loan-request.php?request_type=Requested">Loan Requests</a>.</div>
          </div>
        <?php else:
            $status = (string)$req['request_status'];
            $badge = $status === 'Approved' ? 'ff-badge-success' : ($status === 'Rejected' ? 'ff-badge-danger' : 'ff-badge-warning');
        ?>
          <section class="ff-card">
            <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:8px; margin-bottom:16px;">
              <div>
                <h2 style="margin:0; font-size:18px; font-weight:700;"><?= htmlspecialchars((string)($req['customer_name'] ?? 'Customer')) ?></h2>
                <div style="font-size:13px; color:var(--ff-muted);">Mobile: <?= htmlspecialchars((string)($req['mobileno'] ?? '-')) ?> | Request #<?= (int)$req['loan_request_id'] ?></div>
              </div>
              <span class="ff-badge <?= $badge ?>"><?= htmlspecialchars($status) ?></span>
            </div>

            <div class="ff-kpi-grid" style="margin-bottom:16px;">
              <div style="background:var(--ff-bg); padding:12px; border-radius:10px;"><div class="ff-kpi-label">Loan Amount</div><div class="ff-kpi-value" style="font-size:17px;">₹<?= number_format((float)($req['amount'] ?? 4500), 2) ?></div></div>
              <div style="background:var(--ff-bg); padding:12px; border-radius:10px;"><div class="ff-kpi-label">Requested Date</div><div class="ff-kpi-value" style="font-size:17px;"><?= htmlspecialchars((string)$req['requested_date']) ?></div></div>
              <div style="background:var(--ff-bg); padding:12px; border-radius:10px;"><div class="ff-kpi-label">Requested By</div><div class="ff-kpi-value" style="font-size:17px;"><?= htmlspecialchars(ucfirst((string)$req['requested_by'])) ?></div></div>
              <div style="background:var(--ff-bg); padding:12px; border-radius:10px;"><div class="ff-kpi-label">PAN</div><div class="ff-kpi-value" style="font-size:17px;"><?= htmlspecialchars((string)($req['pan_card_no'] ?: '-')) ?></div></div>
            </div>

            <div style="margin-bottom:16px;">
              <a href="view-agreement.php?lrid=<?= (int)$req['loan_request_id'] ?>" class="ff-btn ff-btn-outline">View Signed Agreement</a>
            </div>

            <?php if ($status === 'Requested'): ?>
              <form method="post" action="approve-loan.php" style="border-top:1px solid var(--ff-border); padding-top:16px;">
                <input type="hidden" name="lrid" value="<?= htmlspecialchars($lrid) ?>">
                <div class="ff-grid-2" style="margin-bottom:14px;">
                  <div>
                    <label style="display:block; font-size:13px; font-weight:600; margin-bottom:6px;">Disbursement Type</label>
                    <select name="dt" class="form-select" required>
                      <option value="GPay / UPI">GPay / UPI</option>
                      <option value="Bank Transfer">Bank Transfer</option>
                      <option value="Cash">Cash</option>
                    </select>
                  </div>
                  <div>
                    <label style="display:block; font-size:13px; font-weight:600; margin-bottom:6px;">Reference / UTR Number</label>
                    <input type="text" name="rn" class="form-control" placeholder="Enter transaction reference">
                  </div>
                </div>
                <div style="display:flex; gap:10px; flex-wrap:wrap;">
                  <button type="submit" class="ff-btn ff-btn-success">Approve &amp; Disburse ₹4,500</button>
                  <a href="reject-loan.php?lrid=<?= urlencode($lrid) ?>" class="ff-btn ff-btn-danger">Reject Request</a>
                </div>
              </form>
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
