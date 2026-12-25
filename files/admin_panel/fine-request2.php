<?php
include("admin-session-header.php");
require_once("../library/LoanCalculator.php");

$lrid = (string)($_REQUEST['lrid'] ?? $_REQUEST['lsid'] ?? '');
$lsidInt = $db_class->resolveHashedId('loan_schedule', 'loan_schedule_id', $lrid);
$schedule = $lsidInt > 0
    ? $db_class->fetchOnePrepared(
        "SELECT ls.*, c.name AS customer_name, c.mobileno, a.name AS agent_name
         FROM loan_schedule ls
         LEFT JOIN customer c ON c.customer_id = ls.customer_id
         LEFT JOIN agent a ON a.agent_id = ls.fine__request_by_id AND ls.fine_request_by = 'agent'
         WHERE ls.loan_schedule_id = ? LIMIT 1",
        [$lsidInt]
    )
    : null;

$timezone = new DateTimeZone("Asia/Kolkata");
$todayIso = (new DateTime('now', $timezone))->format('Y-m-d');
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
        <?php if (($_GET['r'] ?? '') == 1): ?>
          <div class="ff-state ff-state-success" style="margin-bottom:14px;">Fine request updated successfully.</div>
        <?php endif; ?>

        <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px; margin-bottom:16px;">
          <h1 style="margin:0; font-size:20px; font-weight:700; color:var(--ff-black);">Fine Request Details</h1>
          <a href="fine-request.php?request_type=Requested" class="ff-btn ff-btn-outline">Back to Fine Requests</a>
        </div>

        <?php if ($schedule === null): ?>
          <div class="ff-card">
            <div class="ff-state ff-state-empty">Fine request not found. Please select a request from <a href="fine-request.php?request_type=Requested">Fine Requests</a>.</div>
          </div>
        <?php else:
            $calc = LoanCalculator::calculateOverdueFine(
                str_replace('/', '-', $schedule['loan_due_date']),
                $todayIso,
                LoanCalculator::DEFAULT_FINE_PER_DAY,
                (float)$schedule['loan_due_amount']
            );
            $status = (string)$schedule['fine_request_status'];
            $badge = $status === 'Approved' ? 'ff-badge-success' : ($status === 'Rejected' ? 'ff-badge-danger' : 'ff-badge-warning');
        ?>
          <section class="ff-card">
            <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:8px; margin-bottom:16px;">
              <div>
                <h2 style="margin:0; font-size:18px; font-weight:700;"><?= htmlspecialchars((string)($schedule['customer_name'] ?? 'Customer')) ?></h2>
                <div style="font-size:13px; color:var(--ff-muted);">Mobile: <?= htmlspecialchars((string)($schedule['mobileno'] ?? '-')) ?> | Agent: <?= htmlspecialchars((string)($schedule['agent_name'] ?? '-')) ?></div>
              </div>
              <span class="ff-badge <?= $badge ?>"><?= htmlspecialchars($status ?: 'Pending') ?></span>
            </div>

            <div class="ff-kpi-grid" style="margin-bottom:16px;">
              <div style="background:var(--ff-bg); padding:12px; border-radius:10px;"><div class="ff-kpi-label">Due Date</div><div class="ff-kpi-value" style="font-size:16px;"><?= htmlspecialchars((string)$schedule['loan_due_date']) ?></div></div>
              <div style="background:var(--ff-bg); padding:12px; border-radius:10px;"><div class="ff-kpi-label">Calculated Fine (<?= $calc['fine_days'] ?> days)</div><div class="ff-kpi-value" style="font-size:16px; color:var(--ff-danger);">₹<?= number_format($calc['fine_amount'], 2) ?></div></div>
              <div style="background:var(--ff-bg); padding:12px; border-radius:10px;"><div class="ff-kpi-label">Total With Fine</div><div class="ff-kpi-value" style="font-size:16px;">₹<?= number_format($calc['total_amount'], 2) ?></div></div>
              <div style="background:var(--ff-bg); padding:12px; border-radius:10px;"><div class="ff-kpi-label">Agent Requested Amt</div><div class="ff-kpi-value" style="font-size:16px; color:var(--ff-brand);">₹<?= number_format((float)$schedule['fine_request_amount'], 2) ?></div></div>
            </div>

            <?php if ($status === 'Requested'): ?>
              <form method="post" action="fine-request-approved.php" style="border-top:1px solid var(--ff-border); padding-top:16px;">
                <input type="hidden" name="lrid" value="<?= htmlspecialchars($lrid) ?>">
                <div style="max-width:320px; margin-bottom:12px;">
                  <label style="display:block; font-size:13px; font-weight:600; margin-bottom:6px;">Approved Total Amount (min ₹2,500)</label>
                  <input type="number" name="aa" min="2500" step="0.01" class="form-control" value="<?= htmlspecialchars((string)$schedule['fine_request_amount']) ?>" required>
                </div>
                <div style="display:flex; gap:10px; flex-wrap:wrap;">
                  <button type="submit" class="ff-btn ff-btn-success">Approve Fine Reduction</button>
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
