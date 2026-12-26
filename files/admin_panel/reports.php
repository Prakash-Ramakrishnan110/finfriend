<?php
include("admin-session-header.php");
ff_require_super_admin($isSuperAdmin, $db_class, $utype, $uid);
require_once("../library/LoanCalculator.php");

$tz = new DateTimeZone('Asia/Kolkata');
$todayIso = (new DateTime('now', $tz))->format('Y-m-d');
$todaySlash = str_replace('-', '/', $todayIso);

$fDistrict = (int)($_GET['district_id'] ?? 0);
$fBranch = (int)($_GET['branch_id'] ?? 0);
$fPartner = (int)($_GET['partner_id'] ?? 0);
$fAgent = (int)($_GET['agent_id'] ?? 0);
$fFrom = trim((string)($_GET['from'] ?? ''));
$fTo = trim((string)($_GET['to'] ?? ''));

$districts = $db_class->fetchAllPrepared("SELECT district_id, name FROM districts ORDER BY name ASC");
$branchesAll = $db_class->fetchAllPrepared(
    "SELECT b.branch_id, b.name, b.district_id, b.partner_id, b.outlet_code, d.name AS district_name, p.contact_name AS partner_name
     FROM branch b
     LEFT JOIN districts d ON d.district_id = b.district_id
     LEFT JOIN partner p ON p.partner_id = b.partner_id
     ORDER BY d.name ASC, b.name ASC"
);
$partners = $db_class->fetchAllPrepared("SELECT partner_id, contact_name FROM partner ORDER BY contact_name ASC");
$agents = $db_class->fetchAllPrepared("SELECT agent_id, name, branch_id FROM agent ORDER BY name ASC");

$filteredBranches = array_values(array_filter($branchesAll, static function (array $b) use ($fDistrict, $fBranch, $fPartner): bool {
    if ($fDistrict > 0 && (int)$b['district_id'] !== $fDistrict) return false;
    if ($fBranch > 0 && (int)$b['branch_id'] !== $fBranch) return false;
    if ($fPartner > 0 && (int)$b['partner_id'] !== $fPartner) return false;
    return true;
}));

$branchIds = array_map(static fn(array $b): int => (int)$b['branch_id'], $filteredBranches);
if ($fAgent > 0) {
    $agRow = $db_class->fetchOnePrepared("SELECT branch_id FROM agent WHERE agent_id = ? LIMIT 1", [$fAgent]);
    $agBranch = $agRow ? (int)$agRow['branch_id'] : 0;
    $branchIds = in_array($agBranch, $branchIds, true) ? [$agBranch] : [];
}

$rows = [];
$totals = [
    'deposits' => 0.0,
    'disbursed' => 0.0,
    'collected' => 0.0,
    'outstanding' => 0.0,
    'overdue' => 0.0,
    'fines' => 0.0,
    'handover_verified' => 0.0,
    'handover_pending' => 0.0,
];

foreach ($filteredBranches as $b) {
    $bid = (int)$b['branch_id'];
    if (!in_array($bid, $branchIds, true)) {
        continue;
    }

    // 1. Deposits (partner_investment)
    $depSql = "SELECT COALESCE(SUM(amount), 0) AS s FROM partner_investment WHERE branch_id = ?";
    $depParams = [$bid];
    if ($fPartner > 0) {
        $depSql .= " AND partner_id = ?";
        $depParams[] = $fPartner;
    }
    if ($fFrom !== '') {
        $depSql .= " AND created_date >= ?";
        $depParams[] = $fFrom;
    }
    if ($fTo !== '') {
        $depSql .= " AND created_date <= ?";
        $depParams[] = $fTo;
    }
    $deposits = ($fAgent > 0) ? 0.0 : (float)($db_class->fetchOnePrepared($depSql, $depParams)['s'] ?? 0);

    // 2. Disbursed (loan_disbursed)
    $disbSql = "SELECT COALESCE(SUM(ld.disbursed_amount), 0) AS s
                FROM loan_disbursed ld
                LEFT JOIN customer c ON c.customer_id = ld.customer_id
                WHERE ld.branch_id = ? AND ld.deleted_at IS NULL";
    $disbParams = [$bid];
    if ($fAgent > 0) {
        $disbSql .= " AND c.agent_id = ?";
        $disbParams[] = $fAgent;
    }
    if ($fFrom !== '') {
        $disbSql .= " AND ld.disbursed_date >= ?";
        $disbParams[] = $fFrom;
    }
    if ($fTo !== '') {
        $disbSql .= " AND ld.disbursed_date <= ?";
        $disbParams[] = $fTo;
    }
    $disbursed = (float)($db_class->fetchOnePrepared($disbSql, $disbParams)['s'] ?? 0);

    // 3. Collected & Collected Fines (loan_collection)
    $colSql = "SELECT COALESCE(SUM(lc.total_amount), 0) AS s, COALESCE(SUM(lc.fine_amount), 0) AS f
               FROM loan_collection lc
               LEFT JOIN customer c ON c.customer_id = lc.customer_id
               WHERE lc.branch_id = ?";
    $colParams = [$bid];
    if ($fAgent > 0) {
        $colSql .= " AND c.agent_id = ?";
        $colParams[] = $fAgent;
    }
    if ($fFrom !== '') {
        $colSql .= " AND lc.loan_paid_date >= ?";
        $colParams[] = $fFrom;
    }
    if ($fTo !== '') {
        $colSql .= " AND lc.loan_paid_date <= ?";
        $colParams[] = $fTo;
    }
    $colRow = $db_class->fetchOnePrepared($colSql, $colParams);
    $collected = (float)($colRow['s'] ?? 0);
    $collectedFines = (float)($colRow['f'] ?? 0);

    // 4. Outstanding, Overdue & Pending Fines (loan_schedule)
    $schSql = "SELECT ls.loan_due_date, ls.loan_due_amount, ls.fine_request_status, ls.fine_approved_amount
               FROM loan_schedule ls
               LEFT JOIN customer c ON c.customer_id = ls.customer_id
               WHERE ls.branch_id = ? AND ls.loan_payment_status = 'pending'";
    $schParams = [$bid];
    if ($fAgent > 0) {
        $schSql .= " AND c.agent_id = ?";
        $schParams[] = $fAgent;
    }
    $schRows = $db_class->fetchAllPrepared($schSql, $schParams);
    $outstanding = 0.0;
    $overdue = 0.0;
    $pendingFines = 0.0;
    foreach ($schRows as $sr) {
        $dueIso = str_replace('/', '-', (string)$sr['loan_due_date']);
        $baseAmt = (float)$sr['loan_due_amount'];
        $outstanding += $baseAmt;
        if ($dueIso < $todayIso) {
            $overdue += $baseAmt;
            $calc = LoanCalculator::calculateOverdueFine($dueIso, $todayIso, LoanCalculator::DEFAULT_FINE_PER_DAY, $baseAmt);
            $pendingFines += $calc['fine_amount'];
        }
    }
    $finesTotal = $collectedFines + $pendingFines;

    // 5. Cash Handover (cash_handovers)
    $chSql = "SELECT
                COALESCE(SUM(CASE WHEN LOWER(status) IN ('approved', 'verified') THEN amount ELSE 0 END), 0) AS v_sum,
                COALESCE(SUM(CASE WHEN LOWER(status) = 'pending' THEN amount ELSE 0 END), 0) AS p_sum
              FROM cash_handovers
              WHERE branch_id = ?";
    $chParams = [$bid];
    if ($fAgent > 0) {
        $chSql .= " AND agent_id = ?";
        $chParams[] = $fAgent;
    }
    if ($fFrom !== '') {
        $chSql .= " AND handover_date >= ?";
        $chParams[] = $fFrom;
    }
    if ($fTo !== '') {
        $chSql .= " AND handover_date <= ?";
        $chParams[] = $fTo;
    }
    $chRow = $db_class->fetchOnePrepared($chSql, $chParams);
    $hvVerified = (float)($chRow['v_sum'] ?? 0);
    $hvPending = (float)($chRow['p_sum'] ?? 0);

    $rowItem = [
        'branch_id' => $bid,
        'outlet' => $b['name'] . (!empty($b['outlet_code']) ? ' (' . $b['outlet_code'] . ')' : ''),
        'district' => (string)($b['district_name'] ?? 'Unassigned'),
        'partner' => (string)($b['partner_name'] ?? 'Head Office'),
        'deposits' => $deposits,
        'disbursed' => $disbursed,
        'collected' => $collected,
        'outstanding' => $outstanding,
        'overdue' => $overdue,
        'fines' => $finesTotal,
        'handover_verified' => $hvVerified,
        'handover_pending' => $hvPending,
    ];
    $rows[] = $rowItem;

    foreach ($totals as $k => $_) {
        $totals[$k] += $rowItem[$k];
    }
}

if (($_GET['export'] ?? '') === 'csv') {
    ff_audit_log($db_class, $utype, (int)$uid, 'master_report_exported', 'reports', null, [
        'district_id' => $fDistrict, 'branch_id' => $fBranch, 'partner_id' => $fPartner, 'agent_id' => $fAgent,
    ]);
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="devasena-master-report-' . $todayIso . '.csv"');
    $out = fopen('php://output', 'w');
    fputcsv($out, ['District', 'Branch / Outlet', 'Partner', 'Deposits', 'Disbursed', 'Collected', 'Outstanding', 'Overdue', 'Fines', 'Handover Verified', 'Handover Pending']);
    foreach ($rows as $r) {
        fputcsv($out, [$r['district'], $r['outlet'], $r['partner'], $r['deposits'], $r['disbursed'], $r['collected'], $r['outstanding'], $r['overdue'], $r['fines'], $r['handover_verified'], $r['handover_pending']]);
    }
    fputcsv($out, ['TOTAL', '', '', $totals['deposits'], $totals['disbursed'], $totals['collected'], $totals['outstanding'], $totals['overdue'], $totals['fines'], $totals['handover_verified'], $totals['handover_pending']]);
    fclose($out);
    exit();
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
      <div class="container-fluid" style="max-width:1400px;">
        <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px; margin-bottom:16px;">
          <h1 style="margin:0; font-size:20px; font-weight:700; color:var(--ff-black);">Super Admin Master Reports</h1>
          <a href="reports.php?<?= htmlspecialchars(http_build_query(array_merge($_GET, ['export' => 'csv']))) ?>" class="ff-btn ff-btn-success" style="min-height:36px;">Export CSV</a>
        </div>

        <section class="ff-card" style="margin-bottom:16px;">
          <form method="get" action="" class="row g-2 align-items-end">
            <div class="col-md-2">
              <label class="form-label">District</label>
              <select name="district_id" class="form-select">
                <option value="0">All Districts</option>
                <?php foreach ($districts as $d): ?>
                  <option value="<?= (int)$d['district_id'] ?>" <?= $fDistrict === (int)$d['district_id'] ? 'selected' : '' ?>><?= htmlspecialchars((string)$d['name']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-md-2">
              <label class="form-label">Branch</label>
              <select name="branch_id" class="form-select">
                <option value="0">All Branches</option>
                <?php foreach ($branchesAll as $b): ?>
                  <option value="<?= (int)$b['branch_id'] ?>" <?= $fBranch === (int)$b['branch_id'] ? 'selected' : '' ?>><?= htmlspecialchars((string)$b['name']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-md-2">
              <label class="form-label">Partner</label>
              <select name="partner_id" class="form-select">
                <option value="0">All Partners</option>
                <?php foreach ($partners as $p): ?>
                  <option value="<?= (int)$p['partner_id'] ?>" <?= $fPartner === (int)$p['partner_id'] ? 'selected' : '' ?>><?= htmlspecialchars((string)$p['contact_name']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-md-2">
              <label class="form-label">Agent</label>
              <select name="agent_id" class="form-select">
                <option value="0">All Agents</option>
                <?php foreach ($agents as $ag): ?>
                  <option value="<?= (int)$ag['agent_id'] ?>" <?= $fAgent === (int)$ag['agent_id'] ? 'selected' : '' ?>><?= htmlspecialchars((string)$ag['name']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-md-2">
              <label class="form-label">From</label>
              <input type="date" name="from" value="<?= htmlspecialchars($fFrom) ?>" class="form-control">
            </div>
            <div class="col-md-2">
              <label class="form-label">To</label>
              <input type="date" name="to" value="<?= htmlspecialchars($fTo) ?>" class="form-control">
            </div>
            <div class="col-12 d-flex gap-2 mt-2">
              <button type="submit" class="ff-btn ff-btn-brand">Apply Filters</button>
              <a href="reports.php" class="ff-btn ff-btn-outline">Reset</a>
            </div>
          </form>
        </section>

        <section class="ff-card">
          <div class="ff-table-wrap">
            <table class="ff-table">
              <thead>
                <tr>
                  <th>District</th><th>Branch</th><th>Partner</th><th>Deposits</th><th>Disbursed</th>
                  <th>Collected</th><th>Outstanding</th><th>Overdue</th><th>Fines</th><th>Handover (Verified / Pending)</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($rows as $r): ?>
                  <tr>
                    <td data-label="District"><?= htmlspecialchars($r['district']) ?></td>
                    <td data-label="Branch"><strong><?= htmlspecialchars($r['outlet']) ?></strong></td>
                    <td data-label="Partner"><?= htmlspecialchars($r['partner']) ?></td>
                    <td data-label="Deposits">₹<?= number_format($r['deposits'], 2) ?></td>
                    <td data-label="Disbursed">₹<?= number_format($r['disbursed'], 2) ?></td>
                    <td data-label="Collected">₹<?= number_format($r['collected'], 2) ?></td>
                    <td data-label="Outstanding">₹<?= number_format($r['outstanding'], 2) ?></td>
                    <td data-label="Overdue">₹<?= number_format($r['overdue'], 2) ?></td>
                    <td data-label="Fines">₹<?= number_format($r['fines'], 2) ?></td>
                    <td data-label="Handover">₹<?= number_format($r['handover_verified'], 2) ?> / ₹<?= number_format($r['handover_pending'], 2) ?></td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
              <tfoot>
                <tr style="font-weight:700; background:var(--ff-bg);">
                  <td colspan="3">TOTAL (<?= count($rows) ?> branch(es))</td>
                  <td>₹<?= number_format($totals['deposits'], 2) ?></td>
                  <td>₹<?= number_format($totals['disbursed'], 2) ?></td>
                  <td>₹<?= number_format($totals['collected'], 2) ?></td>
                  <td>₹<?= number_format($totals['outstanding'], 2) ?></td>
                  <td>₹<?= number_format($totals['overdue'], 2) ?></td>
                  <td>₹<?= number_format($totals['fines'], 2) ?></td>
                  <td>₹<?= number_format($totals['handover_verified'], 2) ?> / ₹<?= number_format($totals['handover_pending'], 2) ?></td>
                </tr>
              </tfoot>
            </table>
          </div>
        </section>
      </div>
    </div>
  </div>
  <?php include("footer.php"); ?>
</div>
</body>
</html>
