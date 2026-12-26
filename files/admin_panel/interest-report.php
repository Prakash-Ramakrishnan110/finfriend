<?php
include("admin-session-header.php");
require_once("../library/LoanCalculator.php");

$fd = trim((string)($_GET['fd'] ?? date('Y-m-01')));
$td = trim((string)($_GET['td'] ?? date('Y-m-t')));
$fdSql = str_replace('-', '/', $fd);
$tdSql = str_replace('-', '/', $td);

$flatRate = LoanCalculator::calculateFlatInterestRatePercent();

[$bScopeSql, $bScopeParams] = ff_branch_scope_clause('branch_id', $isSuperAdmin, $admin_district_branch_ids);
$branches = $db_class->fetchAllPrepared(
    "SELECT branch_id, name FROM branch WHERE active_sts = 'Y' AND {$bScopeSql} ORDER BY branch_id ASC",
    $bScopeParams
);
$rows = [];
foreach ($branches as $b) {
    $bid = (int)$b['branch_id'];
    $dRow = $db_class->fetchOnePrepared(
        "SELECT COALESCE(SUM(disbursed_amount), 0) AS total, COUNT(*) AS cnt FROM loan_disbursed WHERE branch_id = ? AND disbursed_date BETWEEN ? AND ?",
        [$bid, $fdSql, $tdSql]
    );
    $cRow = $db_class->fetchOnePrepared(
        "SELECT COALESCE(SUM(total_amount), 0) AS total, COUNT(*) AS cnt, COALESCE(SUM(fine_amount), 0) AS fines
         FROM loan_collection WHERE branch_id = ? AND loan_paid_date BETWEEN ? AND ?",
        [$bid, $fdSql, $tdSql]
    );
    $disbursed = (float)($dRow['total'] ?? 0);
    $projectedInterest = round($disbursed * (LoanCalculator::calculateScheduledInterest() / LoanCalculator::DEFAULT_UNIT_AMOUNT), 2);
    $collected = (float)($cRow['total'] ?? 0);
    $fines = (float)($cRow['fines'] ?? 0);
    $principalReturned = 2250.0 * (int)($cRow['cnt'] ?? 0);
    $interestEarned = max(0.0, round($collected - $principalReturned - $fines, 2));

    $rows[] = [
        'branch' => $b['name'],
        'disbursed' => $disbursed,
        'projected' => $projectedInterest,
        'collected' => $collected,
        'fines' => $fines,
        'earned' => $interestEarned,
    ];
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
            <h1 style="margin:0; font-size:20px; font-weight:700; color:var(--ff-black);">Interest &amp; Fine Report</h1>
            <div style="font-size:13px; color:var(--ff-muted);">Calculated using shared LoanCalculator (<?= $flatRate ?>% flat scheduled interest)</div>
          </div>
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
            <button type="submit" class="ff-btn ff-btn-primary">Apply</button>
            <a href="interest-report.php" class="ff-btn ff-btn-outline">Reset</a>
          </form>
        </section>

        <section class="ff-card">
          <?php if (count($rows) === 0): ?>
            <div class="ff-state ff-state-empty">No active branches found.</div>
          <?php else: ?>
            <div class="ff-table-wrap">
              <table class="ff-table">
                <thead>
                  <tr><th>Branch</th><th>Disbursed</th><th>Projected Interest</th><th>Collected</th><th>Late Fines</th><th>Interest Earned</th></tr>
                </thead>
                <tbody>
                  <?php foreach ($rows as $r): ?>
                    <tr>
                      <td data-label="Branch"><strong><?= htmlspecialchars((string)$r['branch']) ?></strong></td>
                      <td data-label="Disbursed">₹<?= number_format($r['disbursed'], 2) ?></td>
                      <td data-label="Projected Interest">₹<?= number_format($r['projected'], 2) ?></td>
                      <td data-label="Collected">₹<?= number_format($r['collected'], 2) ?></td>
                      <td data-label="Late Fines">₹<?= number_format($r['fines'], 2) ?></td>
                      <td data-label="Interest Earned"><strong style="color:var(--ff-success);">₹<?= number_format($r['earned'], 2) ?></strong></td>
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
