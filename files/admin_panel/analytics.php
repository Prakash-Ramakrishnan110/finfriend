<?php
include("admin-session-header.php");
ff_require_super_admin($isSuperAdmin, $db_class, $utype, $uid);

$tz = new DateTimeZone('Asia/Kolkata');
$now = new DateTimeImmutable('now', $tz);
$todayIso = $now->format('Y-m-d');

$granularity = ($_GET['granularity'] ?? 'monthly') === 'daily' ? 'daily' : 'monthly';
$fDistrict = (int)($_GET['district_id'] ?? 0);
$fBranch = (int)($_GET['branch_id'] ?? 0);

$defaultFrom = $granularity === 'daily'
    ? $now->modify('-29 days')->format('Y-m-d')
    : $now->modify('-5 months')->format('Y-m-01');
$fFrom = trim((string)($_GET['from'] ?? $defaultFrom));
$fTo = trim((string)($_GET['to'] ?? $todayIso));
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $fFrom)) {
    $fFrom = $defaultFrom;
}
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $fTo)) {
    $fTo = $todayIso;
}
if ($fFrom > $fTo) {
    [$fFrom, $fTo] = [$fTo, $fFrom];
}

$districts = $db_class->fetchAllPrepared("SELECT district_id, name FROM districts ORDER BY name ASC");
$branchesAll = $db_class->fetchAllPrepared(
    "SELECT b.branch_id, b.name, b.district_id, d.name AS district_name
     FROM branch b
     LEFT JOIN districts d ON d.district_id = b.district_id
     ORDER BY d.name ASC, b.name ASC"
);

$filteredBranches = array_values(array_filter($branchesAll, static function (array $b) use ($fDistrict, $fBranch): bool {
    if ($fDistrict > 0 && (int)$b['district_id'] !== $fDistrict) {
        return false;
    }
    if ($fBranch > 0 && (int)$b['branch_id'] !== $fBranch) {
        return false;
    }
    return true;
}));

$branchIds = array_map(static fn(array $b): int => (int)$b['branch_id'], $filteredBranches);
if (count($branchIds) === 0) {
    $branchScopeSql = '1=0';
    $branchScopeParams = [];
} else {
    $ph = implode(',', array_fill(0, count($branchIds), '?'));
    $branchScopeSql = "branch_id IN ({$ph})";
    $branchScopeParams = $branchIds;
}

// 1. KPI Summary
$kpiDisb = (float)($db_class->fetchOnePrepared(
    "SELECT COALESCE(SUM(disbursed_amount), 0) AS s FROM loan_disbursed
     WHERE {$branchScopeSql} AND REPLACE(LEFT(disbursed_date, 10), '/', '-') BETWEEN ? AND ?",
    array_merge($branchScopeParams, [$fFrom, $fTo])
)['s'] ?? 0);

$kpiColl = (float)($db_class->fetchOnePrepared(
    "SELECT COALESCE(SUM(total_amount), 0) AS s FROM loan_collection
     WHERE {$branchScopeSql} AND REPLACE(LEFT(loan_paid_date, 10), '/', '-') BETWEEN ? AND ?",
    array_merge($branchScopeParams, [$fFrom, $fTo])
)['s'] ?? 0);

$kpiOut = (float)($db_class->fetchOnePrepared(
    "SELECT COALESCE(SUM(loan_due_amount), 0) AS s FROM loan_schedule
     WHERE {$branchScopeSql} AND LOWER(loan_payment_status) = 'pending'",
    $branchScopeParams
)['s'] ?? 0);

$kpiOverdue = (float)($db_class->fetchOnePrepared(
    "SELECT COALESCE(SUM(loan_due_amount), 0) AS s FROM loan_schedule
     WHERE {$branchScopeSql} AND LOWER(loan_payment_status) = 'pending' AND REPLACE(LEFT(loan_due_date, 10), '/', '-') < ?",
    array_merge($branchScopeParams, [$todayIso])
)['s'] ?? 0);

$kpiPoolRow = $db_class->fetchOnePrepared(
    "SELECT COALESCE(SUM(amount), 0) AS s, COUNT(*) AS cnt FROM loan
     WHERE {$branchScopeSql} AND loan_status IN ('Sales', 'Re-Sales')",
    $branchScopeParams
);
$kpiPoolAmt = (float)($kpiPoolRow['s'] ?? 0);
$kpiPoolCnt = (int)($kpiPoolRow['cnt'] ?? 0);

// 2. Disbursed vs. Collected Trend (Monthly or Daily)
$trendLabels = [];
$trendDisbursed = [];
$trendCollected = [];

if ($granularity === 'daily') {
    $disbRows = $db_class->fetchAllPrepared(
        "SELECT REPLACE(LEFT(disbursed_date, 10), '/', '-') AS dt, COALESCE(SUM(disbursed_amount), 0) AS s
         FROM loan_disbursed
         WHERE {$branchScopeSql} AND REPLACE(LEFT(disbursed_date, 10), '/', '-') BETWEEN ? AND ?
         GROUP BY dt ORDER BY dt ASC",
        array_merge($branchScopeParams, [$fFrom, $fTo])
    );
    $collRows = $db_class->fetchAllPrepared(
        "SELECT REPLACE(LEFT(loan_paid_date, 10), '/', '-') AS dt, COALESCE(SUM(total_amount), 0) AS s
         FROM loan_collection
         WHERE {$branchScopeSql} AND REPLACE(LEFT(loan_paid_date, 10), '/', '-') BETWEEN ? AND ?
         GROUP BY dt ORDER BY dt ASC",
        array_merge($branchScopeParams, [$fFrom, $fTo])
    );
    $disbMap = [];
    foreach ($disbRows as $r) {
        $disbMap[(string)$r['dt']] = (float)$r['s'];
    }
    $collMap = [];
    foreach ($collRows as $r) {
        $collMap[(string)$r['dt']] = (float)$r['s'];
    }

    $cursor = new DateTimeImmutable($fFrom, $tz);
    $end = new DateTimeImmutable($fTo, $tz);
    $maxDays = 90;
    $step = 0;
    while ($cursor <= $end && $step < $maxDays) {
        $k = $cursor->format('Y-m-d');
        $trendLabels[] = $cursor->format('d M');
        $trendDisbursed[] = round($disbMap[$k] ?? 0.0, 2);
        $trendCollected[] = round($collMap[$k] ?? 0.0, 2);
        $cursor = $cursor->modify('+1 day');
        $step++;
    }
} else {
    $disbRows = $db_class->fetchAllPrepared(
        "SELECT REPLACE(LEFT(disbursed_date, 7), '/', '-') AS ym, COALESCE(SUM(disbursed_amount), 0) AS s
         FROM loan_disbursed
         WHERE {$branchScopeSql} AND REPLACE(LEFT(disbursed_date, 10), '/', '-') BETWEEN ? AND ?
         GROUP BY ym ORDER BY ym ASC",
        array_merge($branchScopeParams, [$fFrom, $fTo])
    );
    $collRows = $db_class->fetchAllPrepared(
        "SELECT REPLACE(LEFT(loan_paid_date, 7), '/', '-') AS ym, COALESCE(SUM(total_amount), 0) AS s
         FROM loan_collection
         WHERE {$branchScopeSql} AND REPLACE(LEFT(loan_paid_date, 10), '/', '-') BETWEEN ? AND ?
         GROUP BY ym ORDER BY ym ASC",
        array_merge($branchScopeParams, [$fFrom, $fTo])
    );
    $disbMap = [];
    foreach ($disbRows as $r) {
        $disbMap[(string)$r['ym']] = (float)$r['s'];
    }
    $collMap = [];
    foreach ($collRows as $r) {
        $collMap[(string)$r['ym']] = (float)$r['s'];
    }

    $cursor = new DateTimeImmutable(substr($fFrom, 0, 7) . '-01', $tz);
    $end = new DateTimeImmutable(substr($fTo, 0, 7) . '-01', $tz);
    $step = 0;
    while ($cursor <= $end && $step < 24) {
        $k = $cursor->format('Y-m');
        $trendLabels[] = $cursor->format('M Y');
        $trendDisbursed[] = round($disbMap[$k] ?? 0.0, 2);
        $trendCollected[] = round($collMap[$k] ?? 0.0, 2);
        $cursor = $cursor->modify('+1 month');
        $step++;
    }
}

// 3. District / Branch Performance Comparison (Horizontal Bar Chart)
$branchPerfLabels = [];
$branchPerfDisbursed = [];
$branchPerfCollected = [];
$branchPerfOutstanding = [];

$disbByBranch = [];
foreach ($db_class->fetchAllPrepared(
    "SELECT branch_id, COALESCE(SUM(disbursed_amount), 0) AS s FROM loan_disbursed
     WHERE {$branchScopeSql} AND REPLACE(LEFT(disbursed_date, 10), '/', '-') BETWEEN ? AND ?
     GROUP BY branch_id",
    array_merge($branchScopeParams, [$fFrom, $fTo])
) as $r) {
    $disbByBranch[(int)$r['branch_id']] = (float)$r['s'];
}

$collByBranch = [];
foreach ($db_class->fetchAllPrepared(
    "SELECT branch_id, COALESCE(SUM(total_amount), 0) AS s FROM loan_collection
     WHERE {$branchScopeSql} AND REPLACE(LEFT(loan_paid_date, 10), '/', '-') BETWEEN ? AND ?
     GROUP BY branch_id",
    array_merge($branchScopeParams, [$fFrom, $fTo])
) as $r) {
    $collByBranch[(int)$r['branch_id']] = (float)$r['s'];
}

$outByBranch = [];
foreach ($db_class->fetchAllPrepared(
    "SELECT branch_id, COALESCE(SUM(loan_due_amount), 0) AS s FROM loan_schedule
     WHERE {$branchScopeSql} AND LOWER(loan_payment_status) = 'pending'
     GROUP BY branch_id",
    $branchScopeParams
) as $r) {
    $outByBranch[(int)$r['branch_id']] = (float)$r['s'];
}

foreach ($filteredBranches as $b) {
    $bid = (int)$b['branch_id'];
    $dName = trim((string)($b['district_name'] ?? ''));
    $label = $dName !== '' ? ($b['name'] . ' (' . $dName . ')') : (string)$b['name'];
    $branchPerfLabels[] = $label;
    $branchPerfDisbursed[] = round($disbByBranch[$bid] ?? 0.0, 2);
    $branchPerfCollected[] = round($collByBranch[$bid] ?? 0.0, 2);
    $branchPerfOutstanding[] = round($outByBranch[$bid] ?? 0.0, 2);
}

// 4a. Portfolio Health Donut: Active (on-time), Overdue, Paid, Available Pool
$overdueLoanCount = (int)($db_class->fetchOnePrepared(
    "SELECT COUNT(DISTINCT loan_disbursed_id) AS cnt FROM loan_schedule
     WHERE {$branchScopeSql} AND LOWER(loan_payment_status) = 'pending' AND REPLACE(LEFT(loan_due_date, 10), '/', '-') < ?",
    array_merge($branchScopeParams, [$todayIso])
)['cnt'] ?? 0);

$disbursedTotalActive = (int)($db_class->fetchOnePrepared(
    "SELECT COUNT(*) AS cnt FROM loan_disbursed WHERE {$branchScopeSql} AND LOWER(status) = 'disbursed'",
    $branchScopeParams
)['cnt'] ?? 0);
$onTimeActiveCount = max(0, $disbursedTotalActive - $overdueLoanCount);

$paidLoanCount = (int)($db_class->fetchOnePrepared(
    "SELECT COUNT(*) AS cnt FROM loan_disbursed WHERE {$branchScopeSql} AND LOWER(status) = 'paid'",
    $branchScopeParams
)['cnt'] ?? 0);

$portfolioLabels = ['Active (On-Time)', 'Overdue', 'Paid / Closed', 'Available Pool'];
$portfolioValues = [$onTimeActiveCount, $overdueLoanCount, $paidLoanCount, $kpiPoolCnt];

// 4b. Collection Mode Split Donut: Cash vs UPI/GPay (Agent) vs Customer App Payment Proofs
$cashAmt = 0.0;
$upiGpayAmt = 0.0;
$appProofAmt = 0.0;

$collModeRows = $db_class->fetchAllPrepared(
    "SELECT LOWER(COALESCE(loan_payment_type, '')) AS ptype,
            CASE WHEN COALESCE(transaction_id, '') <> '' THEN 1 ELSE 0 END AS has_txn,
            COALESCE(SUM(total_amount), 0) AS s
     FROM loan_collection
     WHERE {$branchScopeSql} AND REPLACE(LEFT(loan_paid_date, 10), '/', '-') BETWEEN ? AND ?
     GROUP BY ptype, has_txn",
    array_merge($branchScopeParams, [$fFrom, $fTo])
);
foreach ($collModeRows as $r) {
    $ptype = (string)$r['ptype'];
    $hasTxn = (int)($r['has_txn'] ?? 0) === 1;
    $amt = (float)$r['s'];
    if ($ptype === 'cash') {
        $cashAmt += $amt;
    } elseif ($ptype === 'razorpay' || ($ptype === 'upi' && $hasTxn)) {
        $appProofAmt += $amt;
    } else {
        $upiGpayAmt += $amt;
    }
}

$modeLabels = ['Cash', 'UPI / GPay (Field)', 'Customer App Proofs'];
$modeValues = [round($cashAmt, 2), round($upiGpayAmt, 2), round($appProofAmt, 2)];

// 5a. Overdue Aging Buckets (0-7d, 8-15d, 16-30d, 30+d)
$agingRow = $db_class->fetchOnePrepared(
    "SELECT
        COALESCE(SUM(CASE WHEN DATEDIFF(?, REPLACE(LEFT(loan_due_date, 10), '/', '-')) BETWEEN 1 AND 7 THEN loan_due_amount ELSE 0 END), 0) AS b1,
        COALESCE(SUM(CASE WHEN DATEDIFF(?, REPLACE(LEFT(loan_due_date, 10), '/', '-')) BETWEEN 8 AND 15 THEN loan_due_amount ELSE 0 END), 0) AS b2,
        COALESCE(SUM(CASE WHEN DATEDIFF(?, REPLACE(LEFT(loan_due_date, 10), '/', '-')) BETWEEN 16 AND 30 THEN loan_due_amount ELSE 0 END), 0) AS b3,
        COALESCE(SUM(CASE WHEN DATEDIFF(?, REPLACE(LEFT(loan_due_date, 10), '/', '-')) > 30 THEN loan_due_amount ELSE 0 END), 0) AS b4,
        SUM(CASE WHEN DATEDIFF(?, REPLACE(LEFT(loan_due_date, 10), '/', '-')) BETWEEN 1 AND 7 THEN 1 ELSE 0 END) AS c1,
        SUM(CASE WHEN DATEDIFF(?, REPLACE(LEFT(loan_due_date, 10), '/', '-')) BETWEEN 8 AND 15 THEN 1 ELSE 0 END) AS c2,
        SUM(CASE WHEN DATEDIFF(?, REPLACE(LEFT(loan_due_date, 10), '/', '-')) BETWEEN 16 AND 30 THEN 1 ELSE 0 END) AS c3,
        SUM(CASE WHEN DATEDIFF(?, REPLACE(LEFT(loan_due_date, 10), '/', '-')) > 30 THEN 1 ELSE 0 END) AS c4
     FROM loan_schedule
     WHERE {$branchScopeSql} AND LOWER(loan_payment_status) = 'pending' AND REPLACE(LEFT(loan_due_date, 10), '/', '-') < ?",
    array_merge(
        [$todayIso, $todayIso, $todayIso, $todayIso, $todayIso, $todayIso, $todayIso, $todayIso],
        $branchScopeParams,
        [$todayIso]
    )
);
$agingLabels = ['1–7 Days', '8–15 Days', '16–30 Days', '30+ Days'];
$agingAmounts = [
    round((float)($agingRow['b1'] ?? 0), 2),
    round((float)($agingRow['b2'] ?? 0), 2),
    round((float)($agingRow['b3'] ?? 0), 2),
    round((float)($agingRow['b4'] ?? 0), 2),
];
$agingCounts = [
    (int)($agingRow['c1'] ?? 0),
    (int)($agingRow['c2'] ?? 0),
    (int)($agingRow['c3'] ?? 0),
    (int)($agingRow['c4'] ?? 0),
];

// 5b. Top Agents by Collection Amount
if (count($branchIds) === 0) {
    $agentRows = [];
} else {
    $ph = implode(',', array_fill(0, count($branchIds), '?'));
    $agentRows = $db_class->fetchAllPrepared(
        "SELECT a.agent_id, a.name AS agent_name, b.name AS branch_name,
                COALESCE(SUM(lc.total_amount), 0) AS collected_total,
                COUNT(lc.loan_collection_id) AS receipt_count
         FROM loan_collection lc
         INNER JOIN agent a ON a.agent_id = lc.collection_by_id AND LOWER(lc.collection_by) = 'agent'
         LEFT JOIN branch b ON b.branch_id = a.branch_id
         WHERE lc.branch_id IN ({$ph}) AND REPLACE(LEFT(lc.loan_paid_date, 10), '/', '-') BETWEEN ? AND ?
         GROUP BY a.agent_id, a.name, b.name
         ORDER BY collected_total DESC
         LIMIT 8",
        array_merge($branchIds, [$fFrom, $fTo])
    );
}
$topAgentLabels = array_map(static fn(array $r): string => (string)$r['agent_name'] . ($r['branch_name'] ? ' (' . $r['branch_name'] . ')' : ''), $agentRows);
$topAgentAmounts = array_map(static fn(array $r): float => round((float)$r['collected_total'], 2), $agentRows);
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
            <h1 style="margin:0; font-size:20px; font-weight:700; color:var(--ff-black);">Super Admin Analytics</h1>
            <div style="font-size:13px; color:var(--ff-muted);">Visual performance across districts, branches, agents, and portfolio health</div>
          </div>
          <a href="reports.php" class="ff-btn ff-btn-outline">Open Master Reports</a>
        </div>

        <section class="ff-card" style="margin-bottom:16px;">
          <form method="get" action="" style="display:grid; grid-template-columns:repeat(auto-fit, minmax(160px, 1fr)); gap:10px; align-items:end;">
            <div>
              <label style="display:block; font-size:12px; font-weight:600; color:var(--ff-muted); margin-bottom:4px;">Trend View</label>
              <select name="granularity" class="form-control">
                <option value="monthly" <?= $granularity === 'monthly' ? 'selected' : '' ?>>Monthly</option>
                <option value="daily" <?= $granularity === 'daily' ? 'selected' : '' ?>>Daily</option>
              </select>
            </div>
            <div>
              <label style="display:block; font-size:12px; font-weight:600; color:var(--ff-muted); margin-bottom:4px;">District</label>
              <select name="district_id" class="form-control">
                <option value="0">All Districts</option>
                <?php foreach ($districts as $d): ?>
                  <option value="<?= (int)$d['district_id'] ?>" <?= $fDistrict === (int)$d['district_id'] ? 'selected' : '' ?>><?= htmlspecialchars((string)$d['name']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div>
              <label style="display:block; font-size:12px; font-weight:600; color:var(--ff-muted); margin-bottom:4px;">Branch</label>
              <select name="branch_id" class="form-control">
                <option value="0">All Branches</option>
                <?php foreach ($branchesAll as $b): ?>
                  <option value="<?= (int)$b['branch_id'] ?>" <?= $fBranch === (int)$b['branch_id'] ? 'selected' : '' ?>><?= htmlspecialchars((string)$b['name']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div>
              <label style="display:block; font-size:12px; font-weight:600; color:var(--ff-muted); margin-bottom:4px;">From</label>
              <input type="date" name="from" value="<?= htmlspecialchars($fFrom) ?>" class="form-control">
            </div>
            <div>
              <label style="display:block; font-size:12px; font-weight:600; color:var(--ff-muted); margin-bottom:4px;">To</label>
              <input type="date" name="to" value="<?= htmlspecialchars($fTo) ?>" class="form-control">
            </div>
            <div style="display:flex; gap:8px;">
              <button type="submit" class="ff-btn ff-btn-primary">Apply</button>
              <a href="analytics.php" class="ff-btn ff-btn-outline">Reset</a>
            </div>
          </form>
        </section>

        <section class="ff-kpi-grid" style="margin-bottom:16px;">
          <div class="ff-card">
            <div class="ff-kpi-label">Disbursed (Period)</div>
            <div class="ff-kpi-value">₹<?= number_format($kpiDisb, 2) ?></div>
          </div>
          <div class="ff-card">
            <div class="ff-kpi-label">Collected (Period)</div>
            <div class="ff-kpi-value" style="color:var(--ff-success);">₹<?= number_format($kpiColl, 2) ?></div>
          </div>
          <div class="ff-card">
            <div class="ff-kpi-label">Total Outstanding</div>
            <div class="ff-kpi-value">₹<?= number_format($kpiOut, 2) ?></div>
          </div>
          <div class="ff-card">
            <div class="ff-kpi-label">Overdue Amount</div>
            <div class="ff-kpi-value" style="color:var(--ff-danger);">₹<?= number_format($kpiOverdue, 2) ?></div>
          </div>
          <div class="ff-card">
            <div class="ff-kpi-label">Available Pool (<?= $kpiPoolCnt ?> slots)</div>
            <div class="ff-kpi-value">₹<?= number_format($kpiPoolAmt, 2) ?></div>
          </div>
        </section>

        <!-- 1. Disbursed vs Collected Trend -->
        <section class="ff-card" style="margin-bottom:16px;">
          <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:8px; margin-bottom:12px;">
            <h2 class="ff-section-title" style="margin:0;">1. Disbursed vs. Collected Trend (<?= $granularity === 'daily' ? 'Daily' : 'Monthly' ?>)</h2>
            <span style="font-size:12px; color:var(--ff-muted);"><?= htmlspecialchars($fFrom) ?> to <?= htmlspecialchars($fTo) ?></span>
          </div>
          <div style="position:relative; height:320px;">
            <canvas id="trendChart"></canvas>
          </div>
        </section>

        <!-- 2. District / Branch Performance Comparison -->
        <section class="ff-card" style="margin-bottom:16px;">
          <h2 class="ff-section-title" style="margin:0 0 12px 0;">2. District / Branch Performance Comparison</h2>
          <?php if (count($branchPerfLabels) === 0): ?>
            <div class="ff-state ff-state-empty">No branches match the selected filter.</div>
          <?php else: ?>
            <div style="position:relative; height:<?= max(260, count($branchPerfLabels) * 48) ?>px;">
              <canvas id="branchChart"></canvas>
            </div>
          <?php endif; ?>
        </section>

        <!-- 3. Portfolio Health & Collection Mix (Donuts) -->
        <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(300px, 1fr)); gap:16px; margin-bottom:16px;">
          <section class="ff-card">
            <h2 class="ff-section-title" style="margin:0 0 12px 0;">3a. Loan Status Breakdown</h2>
            <div style="position:relative; height:280px;">
              <canvas id="portfolioChart"></canvas>
            </div>
          </section>
          <section class="ff-card">
            <h2 class="ff-section-title" style="margin:0 0 12px 0;">3b. Collection Mode Split (Period)</h2>
            <div style="position:relative; height:280px;">
              <canvas id="modeChart"></canvas>
            </div>
          </section>
        </div>

        <!-- 4. Overdue Aging & Top Agents -->
        <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(300px, 1fr)); gap:16px;">
          <section class="ff-card">
            <h2 class="ff-section-title" style="margin:0 0 12px 0;">4a. Overdue Aging Buckets</h2>
            <div style="position:relative; height:280px;">
              <canvas id="agingChart"></canvas>
            </div>
          </section>
          <section class="ff-card">
            <h2 class="ff-section-title" style="margin:0 0 12px 0;">4b. Top Agents by Collection (Period)</h2>
            <?php if (count($topAgentLabels) === 0): ?>
              <div class="ff-state ff-state-empty">No agent collections recorded in this period.</div>
            <?php else: ?>
              <div style="position:relative; height:280px;">
                <canvas id="agentChart"></canvas>
              </div>
            <?php endif; ?>
          </section>
        </div>
      </div>
    </div>
  </div>
  <?php include("footer.php"); ?>
</div>

<script src="../assets/plugins/chart/Chart.bundle.js"></script>
<script>
(function () {
  if (typeof Chart === 'undefined') return;

  var dashFont = "'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif";
  if (Chart.defaults && Chart.defaults.font) {
    Chart.defaults.font.family = dashFont;
    Chart.defaults.color = '#374151';
  } else if (Chart.defaults && Chart.defaults.global) {
    Chart.defaults.global.defaultFontFamily = dashFont;
    Chart.defaults.global.defaultFontColor = '#374151';
  }

  var fmtINR = function (v) {
    return '₹' + Number(v || 0).toLocaleString('en-IN', { maximumFractionDigits: 0 });
  };

  // 1. Trend Chart
  var trendEl = document.getElementById('trendChart');
  if (trendEl) {
    new Chart(trendEl, {
      type: 'bar',
      data: {
        labels: <?= json_encode($trendLabels) ?>,
        datasets: [
          {
            label: 'Disbursed (₹)',
            data: <?= json_encode($trendDisbursed) ?>,
            backgroundColor: 'rgba(37, 99, 235, 0.78)',
            borderColor: '#2563EB',
            borderWidth: 1,
            borderRadius: 6
          },
          {
            label: 'Collected (₹)',
            data: <?= json_encode($trendCollected) ?>,
            backgroundColor: 'rgba(22, 163, 74, 0.78)',
            borderColor: '#16A34A',
            borderWidth: 1,
            borderRadius: 6
          }
        ]
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
          legend: { position: 'top' },
          tooltip: {
            callbacks: {
              label: function (ctx) { return ctx.dataset.label + ': ' + fmtINR(ctx.parsed.y); }
            }
          }
        },
        scales: {
          y: { beginAtZero: true, ticks: { callback: fmtINR } }
        }
      }
    });
  }

  // 2. Branch Performance Horizontal Bar
  var branchEl = document.getElementById('branchChart');
  if (branchEl) {
    new Chart(branchEl, {
      type: 'bar',
      data: {
        labels: <?= json_encode($branchPerfLabels) ?>,
        datasets: [
          {
            label: 'Disbursed',
            data: <?= json_encode($branchPerfDisbursed) ?>,
            backgroundColor: '#2563EB',
            borderRadius: 4
          },
          {
            label: 'Collected',
            data: <?= json_encode($branchPerfCollected) ?>,
            backgroundColor: '#16A34A',
            borderRadius: 4
          },
          {
            label: 'Outstanding',
            data: <?= json_encode($branchPerfOutstanding) ?>,
            backgroundColor: '#F59E0B',
            borderRadius: 4
          }
        ]
      },
      options: {
        indexAxis: 'y',
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
          legend: { position: 'top' },
          tooltip: {
            callbacks: {
              label: function (ctx) { return ctx.dataset.label + ': ' + fmtINR(ctx.parsed.x); }
            }
          }
        },
        scales: {
          x: { beginAtZero: true, ticks: { callback: fmtINR } }
        }
      }
    });
  }

  // 3a. Loan Status Donut
  var portEl = document.getElementById('portfolioChart');
  if (portEl) {
    new Chart(portEl, {
      type: 'doughnut',
      data: {
        labels: <?= json_encode($portfolioLabels) ?>,
        datasets: [{
          data: <?= json_encode($portfolioValues) ?>,
          backgroundColor: ['#2563EB', '#DC2626', '#16A34A', '#9CA3AF'],
          borderWidth: 2
        }]
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: { legend: { position: 'bottom' } }
      }
    });
  }

  // 3b. Collection Mode Donut
  var modeEl = document.getElementById('modeChart');
  if (modeEl) {
    new Chart(modeEl, {
      type: 'doughnut',
      data: {
        labels: <?= json_encode($modeLabels) ?>,
        datasets: [{
          data: <?= json_encode($modeValues) ?>,
          backgroundColor: ['#16A34A', '#2563EB', '#FD1717'],
          borderWidth: 2
        }]
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
          legend: { position: 'bottom' },
          tooltip: {
            callbacks: {
              label: function (ctx) { return ctx.label + ': ' + fmtINR(ctx.parsed); }
            }
          }
        }
      }
    });
  }

  // 4a. Overdue Aging Bar
  var agingCounts = <?= json_encode($agingCounts) ?>;
  var agingEl = document.getElementById('agingChart');
  if (agingEl) {
    new Chart(agingEl, {
      type: 'bar',
      data: {
        labels: <?= json_encode($agingLabels) ?>,
        datasets: [{
          label: 'Overdue Amount (₹)',
          data: <?= json_encode($agingAmounts) ?>,
          backgroundColor: ['#F59E0B', '#EA580C', '#DC2626', '#7F1D1D'],
          borderRadius: 6
        }]
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
          legend: { display: false },
          tooltip: {
            callbacks: {
              label: function (ctx) {
                var cnt = agingCounts[ctx.dataIndex] || 0;
                return fmtINR(ctx.parsed.y) + ' (' + cnt + ' installments)';
              }
            }
          }
        },
        scales: {
          y: { beginAtZero: true, ticks: { callback: fmtINR } }
        }
      }
    });
  }

  // 4b. Top Agents Horizontal Bar
  var agentEl = document.getElementById('agentChart');
  if (agentEl) {
    new Chart(agentEl, {
      type: 'bar',
      data: {
        labels: <?= json_encode($topAgentLabels) ?>,
        datasets: [{
          label: 'Collected (₹)',
          data: <?= json_encode($topAgentAmounts) ?>,
          backgroundColor: '#16A34A',
          borderRadius: 6
        }]
      },
      options: {
        indexAxis: 'y',
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
          legend: { display: false },
          tooltip: {
            callbacks: {
              label: function (ctx) { return 'Collected: ' + fmtINR(ctx.parsed.x); }
            }
          }
        },
        scales: {
          x: { beginAtZero: true, ticks: { callback: fmtINR } }
        }
      }
    });
  }
})();
</script>
</body>
</html>
