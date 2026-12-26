<?php
include("admin-session-header.php");

$timezone = new DateTimeZone("Asia/Kolkata");
$now = new DateTime('now', $timezone);
$todaySlash = $now->format('Y/m/d');

$scopeKey = $isSuperAdmin ? 'sa' : ('d_' . md5(implode(',', $admin_district_branch_ids)));
$cacheFile = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'ff_dash_v1_' . $scopeKey . '.json';
$cached = null;
if (is_file($cacheFile) && (time() - (int)@filemtime($cacheFile)) < 15) {
    $rawCache = @file_get_contents($cacheFile);
    if (is_string($rawCache) && $rawCache !== '') {
        $decoded = json_decode($rawCache, true);
        if (is_array($decoded)) {
            $cached = $decoded;
        }
    }
}

if ($cached !== null) {
    $totalDisbursed = (float)($cached['totalDisbursed'] ?? 0);
    $collectedToday = (float)($cached['collectedToday'] ?? 0);
    $outstanding = (float)($cached['outstanding'] ?? 0);
    $overdue = (float)($cached['overdue'] ?? 0);
    $pendingKyc = (int)($cached['pendingKyc'] ?? 0);
    $pendingReq = (int)($cached['pendingReq'] ?? 0);
    $availFunds = (float)($cached['availFunds'] ?? 0);
    $availSlots = (int)($cached['availSlots'] ?? 0);
    $fineReq = (int)($cached['fineReq'] ?? 0);
    $months = is_array($cached['months'] ?? null) ? $cached['months'] : [];
    $maxChartVal = (float)($cached['maxChartVal'] ?? 1.0);
    $todaysDues = is_array($cached['todaysDues'] ?? null) ? $cached['todaysDues'] : [];
} else {
    [$bSql, $bParams] = ff_branch_scope_clause('branch_id', $isSuperAdmin, $admin_district_branch_ids);

    $disbursedRow = $db_class->fetchOnePrepared(
        "SELECT COALESCE(SUM(disbursed_amount), 0) AS total FROM loan_disbursed WHERE {$bSql}",
        $bParams
    );
    $totalDisbursed = (float)($disbursedRow['total'] ?? 0);

    $collectedTodayRow = $db_class->fetchOnePrepared(
        "SELECT COALESCE(SUM(total_amount), 0) AS total FROM loan_collection WHERE {$bSql} AND loan_paid_date = ?",
        array_merge($bParams, [$todaySlash])
    );
    $collectedToday = (float)($collectedTodayRow['total'] ?? 0);

    // Combine outstanding, overdue, and fine requests into 1 loan_schedule scan
    $schedRow = $db_class->fetchOnePrepared(
        "SELECT
            COALESCE(SUM(CASE WHEN loan_payment_status = 'pending' THEN loan_due_amount ELSE 0 END), 0) AS outstanding,
            COALESCE(SUM(CASE WHEN loan_payment_status = 'pending' AND loan_due_date < ? THEN loan_due_amount ELSE 0 END), 0) AS overdue,
            COALESCE(SUM(CASE WHEN fine_request_status = 'Requested' THEN 1 ELSE 0 END), 0) AS fine_req
         FROM loan_schedule
         WHERE {$bSql}",
        array_merge([$todaySlash], $bParams)
    );
    $outstanding = (float)($schedRow['outstanding'] ?? 0);
    $overdue = (float)($schedRow['overdue'] ?? 0);
    $fineReq = (int)($schedRow['fine_req'] ?? 0);

    $pendingKycRow = $db_class->fetchOnePrepared(
        "SELECT COUNT(*) AS cnt FROM customer WHERE {$bSql} AND (aadhar_card_verification_status = 'N' OR pan_verification_status = 'N' OR bank_verification_status = 'N')",
        $bParams
    );
    $pendingKyc = (int)($pendingKycRow['cnt'] ?? 0);

    $pendingReqRow = $db_class->fetchOnePrepared(
        "SELECT COUNT(*) AS cnt FROM loan_request WHERE {$bSql} AND request_status = 'Requested'",
        $bParams
    );
    $pendingReq = (int)($pendingReqRow['cnt'] ?? 0);

    $availFundsRow = $db_class->fetchOnePrepared(
        "SELECT COALESCE(SUM(amount), 0) AS total, COUNT(*) AS cnt FROM loan WHERE {$bSql} AND loan_status IN ('Sales', 'Re-Sales')",
        $bParams
    );
    $availFunds = (float)($availFundsRow['total'] ?? 0);
    $availSlots = (int)($availFundsRow['cnt'] ?? 0);

    // Last 4 months Disbursed vs Collected in 2 grouped queries instead of 8 loop queries
    $minPrefix = (clone $now)->modify('-3 months')->format('Y/m') . '/01';
    $dGrouped = $db_class->fetchAllPrepared(
        "SELECT LEFT(disbursed_date, 7) AS ym, COALESCE(SUM(disbursed_amount), 0) AS total
         FROM loan_disbursed
         WHERE {$bSql} AND disbursed_date >= ?
         GROUP BY LEFT(disbursed_date, 7)",
        array_merge($bParams, [$minPrefix])
    );
    $cGrouped = $db_class->fetchAllPrepared(
        "SELECT LEFT(loan_paid_date, 7) AS ym, COALESCE(SUM(total_amount), 0) AS total
         FROM loan_collection
         WHERE {$bSql} AND loan_paid_date >= ?
         GROUP BY LEFT(loan_paid_date, 7)",
        array_merge($bParams, [$minPrefix])
    );
    $dMap = [];
    foreach ($dGrouped as $r) {
        $dMap[(string)$r['ym']] = (float)$r['total'];
    }
    $cMap = [];
    foreach ($cGrouped as $r) {
        $cMap[(string)$r['ym']] = (float)$r['total'];
    }

    $months = [];
    $maxChartVal = 1.0;
    for ($i = 3; $i >= 0; $i--) {
        $mDate = (clone $now)->modify("-{$i} months");
        $prefix = $mDate->format('Y/m');
        $label = $mDate->format('M');
        $dVal = $dMap[$prefix] ?? 0.0;
        $cVal = $cMap[$prefix] ?? 0.0;
        $maxChartVal = max($maxChartVal, $dVal, $cVal);
        $months[] = ['label' => $label, 'disbursed' => $dVal, 'collected' => $cVal];
    }

    [$lsScopeSql, $lsScopeParams] = ff_branch_scope_clause('ls.branch_id', $isSuperAdmin, $admin_district_branch_ids);
    $todaysDues = $db_class->fetchAllPrepared(
        "SELECT ls.loan_schedule_id, ls.loan_due_date, ls.loan_due_amount, c.name AS customer_name, c.mobileno
         FROM loan_schedule ls
         LEFT JOIN customer c ON c.customer_id = ls.customer_id
         WHERE {$lsScopeSql} AND ls.loan_payment_status = 'pending' AND ls.loan_due_date <= ?
         ORDER BY ls.loan_due_date ASC
         LIMIT 10",
        array_merge($lsScopeParams, [$todaySlash])
    );

    @file_put_contents($cacheFile, json_encode([
        'totalDisbursed' => $totalDisbursed,
        'collectedToday' => $collectedToday,
        'outstanding' => $outstanding,
        'overdue' => $overdue,
        'pendingKyc' => $pendingKyc,
        'pendingReq' => $pendingReq,
        'availFunds' => $availFunds,
        'availSlots' => $availSlots,
        'fineReq' => $fineReq,
        'months' => $months,
        'maxChartVal' => $maxChartVal,
        'todaysDues' => $todaysDues,
    ]), LOCK_EX);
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
          <h1 style="margin:0; font-size:20px; font-weight:700; color:var(--ff-black);">Admin Summary</h1>
          <div style="display:flex; gap:8px; flex-wrap:wrap;">
            <a href="loan-request.php?request_type=Requested" class="ff-btn ff-btn-outline" style="min-height:38px;">Loan Requests (<?= $pendingReq ?>)</a>
            <a href="customer-verify.php" class="ff-btn ff-btn-outline" style="min-height:38px;">KYC Queue (<?= $pendingKyc ?>)</a>
          </div>
        </div>

        <section class="ff-kpi-grid" style="margin-bottom:16px;">
          <a href="loan-details.php?request_type=Allocated" class="ff-card" style="text-decoration:none; color:inherit;">
            <div class="ff-kpi-label">Total Disbursed</div>
            <div class="ff-kpi-value">₹<?= number_format($totalDisbursed, 2) ?></div>
          </a>
          <a href="agent-collection.php" class="ff-card" style="text-decoration:none; color:inherit;">
            <div class="ff-kpi-label">Collected Today</div>
            <div class="ff-kpi-value" style="color:var(--ff-success);">₹<?= number_format($collectedToday, 2) ?></div>
          </a>
          <a href="outstanding-amount.php?request_type=Outstanding Amount" class="ff-card" style="text-decoration:none; color:inherit;">
            <div class="ff-kpi-label">Outstanding</div>
            <div class="ff-kpi-value">₹<?= number_format($outstanding, 2) ?></div>
          </a>
          <a href="outstanding-amount.php?request_type=Dues not paid before or on due date" class="ff-card" style="text-decoration:none; color:inherit;">
            <div class="ff-kpi-label">Overdue</div>
            <div class="ff-kpi-value" style="color:var(--ff-danger);">₹<?= number_format($overdue, 2) ?></div>
          </a>
          <a href="customer-verify.php" class="ff-card" style="text-decoration:none; color:inherit;">
            <div class="ff-kpi-label">Pending KYC</div>
            <div class="ff-kpi-value" style="color:var(--ff-warning);"><?= $pendingKyc ?></div>
          </a>
          <a href="loan-request.php?request_type=Requested" class="ff-card" style="text-decoration:none; color:inherit;">
            <div class="ff-kpi-label">Pending Requests</div>
            <div class="ff-kpi-value" style="color:var(--ff-warning);"><?= $pendingReq ?></div>
          </a>
          <a href="deposit.php" class="ff-card" style="text-decoration:none; color:inherit;">
            <div class="ff-kpi-label">Available Funds (<?= $availSlots ?> slots)</div>
            <div class="ff-kpi-value">₹<?= number_format($availFunds, 2) ?></div>
          </a>
          <a href="fine-request.php?request_type=Requested" class="ff-card" style="text-decoration:none; color:inherit;">
            <div class="ff-kpi-label">Fine Requests</div>
            <div class="ff-kpi-value"><?= $fineReq ?></div>
          </a>
        </section>

        <section class="ff-card" style="margin-bottom:16px;">
          <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:8px; margin-bottom:16px;">
            <h2 style="margin:0; font-size:16px; font-weight:700;">Disbursed vs Collected (Monthly)</h2>
            <div style="display:flex; align-items:center; gap:14px; font-size:12px; color:var(--ff-muted);">
              <span style="display:inline-flex; align-items:center; gap:6px;"><span style="width:10px; height:10px; border-radius:2px; background:#111; display:inline-block;"></span>Disbursed</span>
              <span style="display:inline-flex; align-items:center; gap:6px;"><span style="width:10px; height:10px; border-radius:2px; background:var(--ff-success); display:inline-block;"></span>Collected</span>
              <span class="ff-badge ff-badge-neutral">Last 4 Months</span>
            </div>
          </div>
          <div style="display:grid; grid-template-columns:repeat(4,1fr); gap:16px; align-items:end; height:140px; padding:12px 8px 0; border-bottom:1px solid var(--ff-border);">
            <?php foreach ($months as $m):
                $dH = $m['disbursed'] > 0 ? max(8, (int)round(($m['disbursed'] / $maxChartVal) * 96)) : 4;
                $cH = $m['collected'] > 0 ? max(8, (int)round(($m['collected'] / $maxChartVal) * 96)) : 4;
            ?>
              <div style="display:flex; flex-direction:column; align-items:center; gap:6px;">
                <div style="display:flex; align-items:end; gap:6px; height:100px;" title="Disbursed: ₹<?= number_format($m['disbursed'], 0) ?> | Collected: ₹<?= number_format($m['collected'], 0) ?>">
                  <div style="width:20px; height:<?= $dH ?>px; background:#111; border-radius:4px 4px 0 0;"></div>
                  <div style="width:20px; height:<?= $cH ?>px; background:var(--ff-success); border-radius:4px 4px 0 0;"></div>
                </div>
                <small style="color:var(--ff-muted); font-weight:600;"><?= htmlspecialchars($m['label']) ?></small>
              </div>
            <?php endforeach; ?>
          </div>
        </section>

        <section class="ff-card">
          <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px; margin-bottom:12px;">
            <h2 style="margin:0; font-size:16px; font-weight:700;">Today's &amp; Overdue Dues</h2>
            <a href="outstanding-amount.php?request_type=Outstanding Amount" class="ff-btn ff-btn-outline" style="min-height:36px;">View All Outstanding</a>
          </div>
          <?php if (count($todaysDues) === 0): ?>
            <div class="ff-state ff-state-empty">No pending dues for today in this branch.</div>
          <?php else: ?>
            <div class="ff-table-wrap">
              <table class="ff-table">
                <thead>
                  <tr><th>Customer</th><th>Mobile</th><th>Due Date</th><th>Due Amount</th><th>Status</th><th>Action</th></tr>
                </thead>
                <tbody>
                  <?php foreach ($todaysDues as $due):
                      $isOverdue = ($due['loan_due_date'] < $todaySlash);
                  ?>
                    <tr>
                      <td data-label="Customer"><?= htmlspecialchars((string)($due['customer_name'] ?? 'Customer')) ?></td>
                      <td data-label="Mobile"><?= htmlspecialchars((string)($due['mobileno'] ?? '-')) ?></td>
                      <td data-label="Due Date"><?= htmlspecialchars(date('d M Y', strtotime(str_replace('/', '-', $due['loan_due_date'])))) ?></td>
                      <td data-label="Due Amount">₹<?= number_format((float)$due['loan_due_amount'], 2) ?></td>
                      <td data-label="Status">
                        <span class="ff-badge <?= $isOverdue ? 'ff-badge-danger' : 'ff-badge-warning' ?>">
                          <?= $isOverdue ? 'Overdue' : 'Due Today' ?>
                        </span>
                      </td>
                      <td data-label="Action"><a href="customer.php" class="ff-btn ff-btn-primary" style="min-height:36px;">View</a></td>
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
