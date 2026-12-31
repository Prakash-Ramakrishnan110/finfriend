<?php
include("admin-session-header.php");
require_once("../library/LoanCalculator.php");
require_once("../library/accounts_helper.php");
ff_ensure_accounts_schema($db_class);

$tz = new DateTimeZone('Asia/Kolkata');
$now = new DateTime('now', $tz);
$todayIso = $now->format('Y-m-d');

$msg = '';
$err = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$isSuperAdmin) {
    $action = (string)($_POST['action'] ?? '');
    if (!ff_verify_csrf()) {
        $err = 'Invalid or expired form token. Please refresh and try again.';
    } elseif ($action === 'add_bank_row') {
        $stmtDate = trim((string)($_POST['stmt_date'] ?? ''));
        $creditAmt = round((float)($_POST['credit_amount'] ?? 0), 2);
        $refNote = trim((string)($_POST['reference_note'] ?? ''));
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $stmtDate) || $creditAmt <= 0) {
            $err = 'Enter a valid date and credit amount greater than 0.';
        } else {
            $db_class->prepareAndExecute(
                "INSERT INTO bank_statement_entries (branch_id, stmt_date, credit_amount, reference_note, uploaded_by_id, created_at)
                 VALUES (?, ?, ?, ?, ?, ?)",
                [$admin_branch_id, $stmtDate, $creditAmt, $refNote, (int)$uid, $now->format('Y-m-d H:i:s')]
            );
            $msg = 'Bank statement entry saved for ' . htmlspecialchars($stmtDate) . '.';
        }
    } elseif ($action === 'upload_bank_csv') {
        if (empty($_FILES['bank_csv']['tmp_name']) || ($_FILES['bank_csv']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            $err = 'Please choose a CSV file to upload.';
        } else {
            $fh = @fopen((string)$_FILES['bank_csv']['tmp_name'], 'r');
            if (!$fh) {
                $err = 'Could not read uploaded CSV file.';
            } else {
                $imported = 0;
                $rowIdx = 0;
                while (($row = fgetcsv($fh)) !== false) {
                    $rowIdx++;
                    if (count($row) < 2) continue;
                    $rawDate = trim((string)$row[0]);
                    if ($rowIdx === 1 && !preg_match('/\d/', $rawDate)) continue; // skip header
                    $ts = strtotime(str_replace('/', '-', $rawDate));
                    if ($ts === false) continue;
                    $isoDate = date('Y-m-d', $ts);
                    $amtStr = preg_replace('/[^0-9.\-]/', '', (string)$row[1]);
                    $amt = round((float)$amtStr, 2);
                    if ($amt <= 0) continue;
                    $ref = isset($row[2]) ? trim((string)$row[2]) : 'CSV Import';
                    $db_class->prepareAndExecute(
                        "INSERT INTO bank_statement_entries (branch_id, stmt_date, credit_amount, reference_note, uploaded_by_id, created_at)
                         VALUES (?, ?, ?, ?, ?, ?)",
                        [$admin_branch_id, $isoDate, $amt, substr($ref, 0, 250), (int)$uid, $now->format('Y-m-d H:i:s')]
                    );
                    $imported++;
                }
                fclose($fh);
                $msg = "Imported {$imported} bank statement credit row(s).";
            }
        }
    } elseif ($action === 'delete_bank_row') {
        $sid = (int)($_POST['stmt_id'] ?? 0);
        if ($sid > 0) {
            $db_class->prepareAndExecute("DELETE FROM bank_statement_entries WHERE stmt_id = ? AND branch_id = ?", [$sid, $admin_branch_id]);
            $msg = 'Bank statement entry removed.';
        }
    }
}

if ($isSuperAdmin) {
    // Super Admin: Split page (Left: Today's finance collection; Right: Loaned customers ₹4,500 each)
    $selectedDate = trim((string)($_GET['date'] ?? $todayIso));
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $selectedDate)) {
        $selectedDate = $todayIso;
    }
    $fDistrict = (int)($_GET['district_id'] ?? 0);
    $fBranch = (int)($_GET['branch_id'] ?? 0);
    $fAgent = (int)($_GET['agent_id'] ?? 0);
    $fSearch = trim((string)($_GET['q'] ?? ''));

    $districts = $db_class->fetchAllPrepared("SELECT district_id, name FROM districts ORDER BY name ASC");
    $branchesAll = $db_class->fetchAllPrepared("SELECT branch_id, name, district_id FROM branch ORDER BY name ASC");
    $agentsAll = $db_class->fetchAllPrepared("SELECT agent_id, name, branch_id FROM agent ORDER BY name ASC");

    // Shared filter builder for customer/branch/agent/search
    $buildWhere = function (string $branchCol, string $agentCol, string $custAlias) use ($fDistrict, $fBranch, $fAgent, $fSearch): array {
        $conds = [];
        $params = [];
        if ($fDistrict > 0) {
            $conds[] = "EXISTS (SELECT 1 FROM branch fb WHERE fb.branch_id = {$branchCol} AND fb.district_id = ?)";
            $params[] = $fDistrict;
        }
        if ($fBranch > 0) {
            $conds[] = "{$branchCol} = ?";
            $params[] = $fBranch;
        }
        if ($fAgent > 0) {
            $conds[] = "{$agentCol} = ?";
            $params[] = $fAgent;
        }
        if ($fSearch !== '') {
            $like = '%' . $fSearch . '%';
            $conds[] = "({$custAlias}.name LIKE ? OR {$custAlias}.mobileno LIKE ?)";
            $params[] = $like;
            $params[] = $like;
        }
        return [empty($conds) ? '' : (' AND ' . implode(' AND ', $conds)), $params];
    };

    [$colWhere, $colParams] = $buildWhere('lc.branch_id', 'c.agent_id', 'c');
    $todayCols = $db_class->fetchAllPrepared(
        "SELECT lc.loan_collection_id, lc.loan_id, lc.total_amount, lc.fine_amount, lc.loan_payment_type, lc.loan_paid_time, lc.notes,
                c.name AS customer_name, c.mobileno, b.name AS branch_name
         FROM loan_collection lc
         LEFT JOIN customer c ON c.customer_id = lc.customer_id
         LEFT JOIN branch b ON b.branch_id = lc.branch_id
         WHERE lc.loan_paid_date = ?{$colWhere}
         ORDER BY lc.loan_collection_id DESC",
        array_merge([$selectedDate], $colParams)
    );

    [$aciWhere, $aciParams] = $buildWhere('aci.branch_id', 'aci.agent_id', 'c');
    $todayReloans = $db_class->fetchAllPrepared(
        "SELECT aci.*, c.name AS customer_name, c.mobileno, b.name AS branch_name
         FROM account_cash_in aci
         LEFT JOIN customer c ON c.customer_id = aci.customer_id
         LEFT JOIN branch b ON b.branch_id = aci.branch_id
         WHERE aci.entry_date = ?{$aciWhere}
         ORDER BY aci.cash_in_id DESC",
        array_merge([$selectedDate], $aciParams)
    );

    $todayCollectionAmt = 0.0;
    $todayPenaltyAmt = 0.0;
    $todayPrincipalAmt = 0.0;
    foreach ($todayCols as $tc) {
        $tot = (float)$tc['total_amount'];
        $fine = (float)$tc['fine_amount'];
        $todayCollectionAmt += $tot;
        $todayPenaltyAmt += $fine;
        $todayPrincipalAmt += max(0.0, $tot - $fine);
    }
    $todayReloanAmt = 0.0;
    foreach ($todayReloans as $tr) {
        $todayReloanAmt += (float)$tr['amount'];
    }
    $todayGrandTotal = $todayCollectionAmt + $todayReloanAmt;

    // Filtered Outstanding
    $outConds = ["ls.loan_payment_status = 'pending'"];
    $outParams = [];
    if ($fDistrict > 0) {
        $outConds[] = "EXISTS (SELECT 1 FROM branch fb WHERE fb.branch_id = ls.branch_id AND fb.district_id = ?)";
        $outParams[] = $fDistrict;
    }
    if ($fBranch > 0) {
        $outConds[] = "ls.branch_id = ?";
        $outParams[] = $fBranch;
    }
    if ($fAgent > 0) {
        $outConds[] = "c.agent_id = ?";
        $outParams[] = $fAgent;
    }
    if ($fSearch !== '') {
        $like = '%' . $fSearch . '%';
        $outConds[] = "(c.name LIKE ? OR c.mobileno LIKE ?)";
        $outParams[] = $like;
        $outParams[] = $like;
    }
    $outRow = $db_class->fetchOnePrepared(
        "SELECT COALESCE(SUM(ls.loan_due_amount), 0) AS pending_total
         FROM loan_schedule ls
         LEFT JOIN customer c ON c.customer_id = ls.customer_id
         WHERE " . implode(' AND ', $outConds),
        $outParams
    );
    $companyOutstanding = round((float)($outRow['pending_total'] ?? 0), 2);

    // Right side: Loaned customers (₹4,500 loan each, ₹5,000 receivable)
    [$ldWhere, $ldParams] = $buildWhere('ld.branch_id', 'c.agent_id', 'c');
    $loanedCustomers = $db_class->fetchAllPrepared(
        "SELECT ld.loan_disbursed_id, ld.loan_id, ld.disbursed_date, ld.disbursed_amount, ld.status,
                c.customer_id, c.name AS customer_name, c.mobileno, b.name AS branch_name,
                COALESCE((SELECT SUM(ls.loan_due_amount) FROM loan_schedule ls WHERE ls.loan_disbursed_id = ld.loan_disbursed_id AND ls.loan_payment_status = 'pending'), 0) AS remaining_due,
                COALESCE((SELECT SUM(ls.loan_due_amount) FROM loan_schedule ls WHERE ls.loan_disbursed_id = ld.loan_disbursed_id AND ls.loan_payment_status = 'Paid' AND ls.loan_payment_type <> 'reloan'), 0) AS paid_principal
         FROM loan_disbursed ld
         INNER JOIN customer c ON c.customer_id = ld.customer_id
         LEFT JOIN branch b ON b.branch_id = ld.branch_id
         WHERE ld.deleted_at IS NULL AND ld.status = 'disbursed'{$ldWhere}
         ORDER BY ld.loan_disbursed_id DESC
         LIMIT 200",
        $ldParams
    );
} else {
    // Normal / District Admin: All Cash-In entries + Date-wise Bank Statement Merge/Compare
    $fd = trim((string)($_GET['fd'] ?? date('Y-m-01')));
    $td = trim((string)($_GET['td'] ?? $todayIso));
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $fd)) $fd = date('Y-m-01');
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $td)) $td = $todayIso;

    [$scopeSql, $scopeParams] = ff_branch_scope_clause('branch_id', false, $admin_district_branch_ids);
    [$lcScopeSql, $lcScopeParams] = ff_branch_scope_clause('lc.branch_id', false, $admin_district_branch_ids);
    [$aciScopeSql, $aciScopeParams] = ff_branch_scope_clause('aci.branch_id', false, $admin_district_branch_ids);

    $colEntries = $db_class->fetchAllPrepared(
        "SELECT lc.loan_collection_id, lc.loan_id, lc.total_amount, lc.fine_amount, lc.loan_payment_type, lc.loan_paid_date, lc.loan_paid_time, lc.notes,
                c.name AS customer_name, c.mobileno
         FROM loan_collection lc
         LEFT JOIN customer c ON c.customer_id = lc.customer_id
         WHERE {$lcScopeSql} AND lc.loan_paid_date BETWEEN ? AND ?
         ORDER BY lc.loan_paid_date DESC, lc.loan_collection_id DESC",
        array_merge($lcScopeParams, [$fd, $td])
    );

    $extraCashIn = $db_class->fetchAllPrepared(
        "SELECT aci.*, c.name AS customer_name, c.mobileno
         FROM account_cash_in aci
         LEFT JOIN customer c ON c.customer_id = aci.customer_id
         WHERE {$aciScopeSql} AND aci.entry_date BETWEEN ? AND ?
         ORDER BY aci.entry_date DESC, aci.cash_in_id DESC",
        array_merge($aciScopeParams, [$fd, $td])
    );

    $cashInRows = [];
    $dailyMap = [];
    $sumCollections = 0.0;
    $sumPenalty = 0.0;
    $sumReloan = 0.0;

    foreach ($colEntries as $ce) {
        $dt = (string)$ce['loan_paid_date'];
        $tot = (float)$ce['total_amount'];
        $fine = (float)$ce['fine_amount'];
        $base = max(0.0, $tot - $fine);
        if (!isset($dailyMap[$dt])) {
            $dailyMap[$dt] = ['collections' => 0.0, 'penalty' => 0.0, 'reloan' => 0.0, 'bank' => 0.0];
        }
        if ($base > 0) {
            $sumCollections += $base;
            $dailyMap[$dt]['collections'] += $base;
            $cashInRows[] = [
                'date' => $dt,
                'time' => (string)$ce['loan_paid_time'],
                'type' => 'collection',
                'label' => 'Collection',
                'customer' => (string)($ce['customer_name'] ?: '-'),
                'mobile' => (string)($ce['mobileno'] ?: '-'),
                'amount' => $base,
                'mode' => strtoupper((string)($ce['loan_payment_type'] ?: 'cash')),
                'notes' => (string)($ce['notes'] ?? ''),
            ];
        }
        if ($fine > 0) {
            $sumPenalty += $fine;
            $dailyMap[$dt]['penalty'] += $fine;
            $cashInRows[] = [
                'date' => $dt,
                'time' => (string)$ce['loan_paid_time'],
                'type' => 'penalty',
                'label' => 'Penalty (₹70)',
                'customer' => (string)($ce['customer_name'] ?: '-'),
                'mobile' => (string)($ce['mobileno'] ?: '-'),
                'amount' => $fine,
                'mode' => strtoupper((string)($ce['loan_payment_type'] ?: 'cash')),
                'notes' => (string)($ce['notes'] ?? ''),
            ];
        }
    }

    foreach ($extraCashIn as $ex) {
        $dt = (string)$ex['entry_date'];
        $amt = (float)$ex['amount'];
        $sumReloan += $amt;
        if (!isset($dailyMap[$dt])) {
            $dailyMap[$dt] = ['collections' => 0.0, 'penalty' => 0.0, 'reloan' => 0.0, 'bank' => 0.0];
        }
        $dailyMap[$dt]['reloan'] += $amt;
        $cashInRows[] = [
            'date' => $dt,
            'time' => (string)$ex['entry_time'],
            'type' => 'reloan',
            'label' => 'Re-loan (₹500)',
            'customer' => (string)($ex['customer_name'] ?: '-'),
            'mobile' => (string)($ex['mobileno'] ?: '-'),
            'amount' => $amt,
            'mode' => strtoupper((string)($ex['payment_mode'] ?: 'cash')),
            'notes' => (string)($ex['notes'] ?? ''),
        ];
    }

    usort($cashInRows, static fn(array $a, array $b): int => strcmp($b['date'] . ' ' . $b['time'], $a['date'] . ' ' . $a['time']));

    $bankEntries = $db_class->fetchAllPrepared(
        "SELECT * FROM bank_statement_entries WHERE {$scopeSql} AND stmt_date BETWEEN ? AND ? ORDER BY stmt_date DESC, stmt_id DESC",
        array_merge($scopeParams, [$fd, $td])
    );
    $sumBank = 0.0;
    foreach ($bankEntries as $be) {
        $dt = (string)$be['stmt_date'];
        $amt = (float)$be['credit_amount'];
        $sumBank += $amt;
        if (!isset($dailyMap[$dt])) {
            $dailyMap[$dt] = ['collections' => 0.0, 'penalty' => 0.0, 'reloan' => 0.0, 'bank' => 0.0];
        }
        $dailyMap[$dt]['bank'] += $amt;
    }
    krsort($dailyMap);
    $totalSystemIn = $sumCollections + $sumPenalty + $sumReloan;
    $branchOutstanding = ff_get_company_outstanding($db_class, ff_branch_scope_clause('ls.branch_id', false, $admin_district_branch_ids)[0], ff_branch_scope_clause('ls.branch_id', false, $admin_district_branch_ids)[1]);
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
        <?php if ($msg !== ''): ?>
          <div class="ff-state ff-state-success" style="margin-bottom:14px;"><?= $msg ?></div>
        <?php endif; ?>
        <?php if ($err !== ''): ?>
          <div class="ff-state ff-state-danger" style="margin-bottom:14px;"><?= htmlspecialchars($err) ?></div>
        <?php endif; ?>

        <?php if ($isSuperAdmin): ?>
          <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px; margin-bottom:16px;">
            <div>
              <h1 style="margin:0; font-size:20px; font-weight:700; color:var(--ff-black);">Super Admin Accounts</h1>
              <div style="font-size:13px; color:var(--ff-muted);">Today's finance collection &amp; active ₹4,500 loaned customers</div>
            </div>
          </div>

          <section class="ff-card" style="margin-bottom:16px;">
            <form method="get" action="" style="display:flex; gap:10px; flex-wrap:wrap; align-items:end;">
              <div style="flex:1 1 140px;">
                <label style="display:block; font-size:12px; font-weight:600; color:var(--ff-muted); margin-bottom:4px;">Date</label>
                <input type="date" name="date" value="<?= htmlspecialchars($selectedDate) ?>" class="form-control">
              </div>
              <div style="flex:1 1 140px;">
                <label style="display:block; font-size:12px; font-weight:600; color:var(--ff-muted); margin-bottom:4px;">District</label>
                <select name="district_id" class="form-select">
                  <option value="0">All Districts</option>
                  <?php foreach ($districts as $dist): ?>
                    <option value="<?= (int)$dist['district_id'] ?>" <?= $fDistrict === (int)$dist['district_id'] ? 'selected' : '' ?>><?= htmlspecialchars((string)$dist['name']) ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div style="flex:1 1 140px;">
                <label style="display:block; font-size:12px; font-weight:600; color:var(--ff-muted); margin-bottom:4px;">Branch</label>
                <select name="branch_id" class="form-select">
                  <option value="0">All Branches</option>
                  <?php foreach ($branchesAll as $br): ?>
                    <option value="<?= (int)$br['branch_id'] ?>" <?= $fBranch === (int)$br['branch_id'] ? 'selected' : '' ?>><?= htmlspecialchars((string)$br['name']) ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div style="flex:1 1 140px;">
                <label style="display:block; font-size:12px; font-weight:600; color:var(--ff-muted); margin-bottom:4px;">Agent</label>
                <select name="agent_id" class="form-select">
                  <option value="0">All Agents</option>
                  <?php foreach ($agentsAll as $ag): ?>
                    <option value="<?= (int)$ag['agent_id'] ?>" <?= $fAgent === (int)$ag['agent_id'] ? 'selected' : '' ?>><?= htmlspecialchars((string)$ag['name']) ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div style="flex:2 1 180px;">
                <label style="display:block; font-size:12px; font-weight:600; color:var(--ff-muted); margin-bottom:4px;">Search Customer</label>
                <input type="text" name="q" value="<?= htmlspecialchars($fSearch) ?>" placeholder="Name or mobile..." class="form-control">
              </div>
              <div style="display:flex; gap:8px; flex-wrap:wrap;">
                <button type="submit" class="ff-btn ff-btn-primary">Filter</button>
                <a href="accounts.php" class="ff-btn ff-btn-outline">Reset</a>
              </div>
            </form>
          </section>

          <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(min(100%, 340px), 1fr)); gap:16px; align-items:start;">
            <!-- LEFT SIDE: Today's Finance Collection -->
            <section class="ff-card">
              <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:8px; margin-bottom:14px;">
                <h2 style="margin:0; font-size:16px; font-weight:700;">Today's Finance Collection (<?= htmlspecialchars(date('d M Y', strtotime($selectedDate))) ?>)</h2>
                <span class="ff-badge ff-badge-success" style="font-size:14px; padding:6px 12px;">₹<?= number_format($todayGrandTotal, 2) ?></span>
              </div>

              <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(140px, 1fr)); gap:10px; margin-bottom:16px;">
                <div style="padding:12px; border:1px solid var(--ff-border); border-radius:10px; background:#F9FAFB;">
                  <div style="font-size:12px; color:var(--ff-muted);">Installment Collections</div>
                  <div style="font-size:18px; font-weight:800; color:var(--ff-black);">₹<?= number_format($todayPrincipalAmt, 2) ?></div>
                </div>
                <div style="padding:12px; border:1px solid var(--ff-border); border-radius:10px; background:#F9FAFB;">
                  <div style="font-size:12px; color:var(--ff-muted);">Penalty / Fine</div>
                  <div style="font-size:18px; font-weight:800; color:#D97706;">₹<?= number_format($todayPenaltyAmt, 2) ?></div>
                </div>
                <div style="padding:12px; border:1px solid var(--ff-border); border-radius:10px; background:#F9FAFB;">
                  <div style="font-size:12px; color:var(--ff-muted);">Re-loan Cash (₹500)</div>
                  <div style="font-size:18px; font-weight:800; color:#2563EB;">₹<?= number_format($todayReloanAmt, 2) ?></div>
                </div>
                <div style="padding:12px; border:1px solid var(--ff-border); border-radius:10px; background:#FEF2F2;">
                  <div style="font-size:12px; color:#991B1B; font-weight:600;">Company Outstanding</div>
                  <div style="font-size:18px; font-weight:800; color:#DC2626;">₹<?= number_format($companyOutstanding, 2) ?></div>
                </div>
              </div>

              <?php if (count($todayCols) === 0 && count($todayReloans) === 0): ?>
                <div class="ff-state ff-state-empty">No finance collections recorded for this date.</div>
              <?php else: ?>
                <div class="ff-table-wrap">
                  <table class="ff-table">
                    <thead><tr><th>Customer</th><th>Type</th><th>Amount</th><th>Time</th></tr></thead>
                    <tbody>
                      <?php foreach ($todayCols as $tc): ?>
                        <tr>
                          <td data-label="Customer">
                            <strong><?= htmlspecialchars((string)($tc['customer_name'] ?: '-')) ?></strong>
                            <div style="font-size:11px; color:var(--ff-muted);"><?= htmlspecialchars((string)($tc['branch_name'] ?? '')) ?></div>
                          </td>
                          <td data-label="Type">
                            <span class="ff-badge ff-badge-success"><?= htmlspecialchars(strtoupper((string)($tc['loan_payment_type'] ?: 'CASH'))) ?></span>
                            <?php if ((float)$tc['fine_amount'] > 0): ?>
                              <div style="font-size:11px; color:#D97706;">Incl. Fine ₹<?= number_format((float)$tc['fine_amount'], 0) ?></div>
                            <?php endif; ?>
                          </td>
                          <td data-label="Amount"><strong>₹<?= number_format((float)$tc['total_amount'], 2) ?></strong></td>
                          <td data-label="Time" style="font-size:12px;"><?= htmlspecialchars((string)$tc['loan_paid_time']) ?></td>
                        </tr>
                      <?php endforeach; ?>
                      <?php foreach ($todayReloans as $tr): ?>
                        <tr>
                          <td data-label="Customer">
                            <strong><?= htmlspecialchars((string)($tr['customer_name'] ?: '-')) ?></strong>
                            <div style="font-size:11px; color:var(--ff-muted);"><?= htmlspecialchars((string)($tr['branch_name'] ?? '')) ?></div>
                          </td>
                          <td data-label="Type"><span class="ff-badge" style="background:#EFF6FF; color:#1D4ED8;">Re-loan Fee</span></td>
                          <td data-label="Amount"><strong>₹<?= number_format((float)$tr['amount'], 2) ?></strong></td>
                          <td data-label="Time" style="font-size:12px;"><?= htmlspecialchars((string)$tr['entry_time']) ?></td>
                        </tr>
                      <?php endforeach; ?>
                    </tbody>
                  </table>
                </div>
              <?php endif; ?>
            </section>

            <!-- RIGHT SIDE: List Loaned Customers (₹4,500 loan each) -->
            <section class="ff-card">
              <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:8px; margin-bottom:14px;">
                <h2 style="margin:0; font-size:16px; font-weight:700;">Loaned Customers (₹4,500 Each)</h2>
                <span class="ff-badge ff-badge-warning"><?= count($loanedCustomers) ?> Active</span>
              </div>
              <?php if (count($loanedCustomers) === 0): ?>
                <div class="ff-state ff-state-empty">No active loaned customers right now.</div>
              <?php else: ?>
                <div class="ff-table-wrap">
                  <table class="ff-table">
                    <thead><tr><th>Customer</th><th>Loan</th><th>Paid</th><th>Outstanding</th></tr></thead>
                    <tbody>
                      <?php foreach ($loanedCustomers as $lc):
                          $disbAmt = (float)$lc['disbursed_amount'];
                          $remDue = (float)$lc['remaining_due'];
                          $paidP = (float)$lc['paid_principal'];
                      ?>
                        <tr>
                          <td data-label="Customer">
                            <strong><?= htmlspecialchars((string)$lc['customer_name']) ?></strong>
                            <div style="font-size:12px; color:var(--ff-muted);"><?= htmlspecialchars((string)$lc['mobileno']) ?> &middot; <?= htmlspecialchars((string)($lc['branch_name'] ?? '')) ?></div>
                          </td>
                          <td data-label="Loan">
                            <div>#<?= (int)$lc['loan_id'] ?> (₹<?= number_format($disbAmt, 0) ?>)</div>
                            <div style="font-size:11px; color:var(--ff-muted);"><?= htmlspecialchars((string)$lc['disbursed_date']) ?></div>
                          </td>
                          <td data-label="Paid" style="color:var(--ff-success); font-weight:600;">₹<?= number_format($paidP, 0) ?></td>
                          <td data-label="Outstanding"><strong style="color:#DC2626;">₹<?= number_format($remDue, 0) ?></strong></td>
                        </tr>
                      <?php endforeach; ?>
                    </tbody>
                  </table>
                </div>
              <?php endif; ?>
            </section>
          </div>

        <?php else: ?>
          <!-- NORMAL / DISTRICT ADMIN ACCOUNTS PAGE -->
          <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px; margin-bottom:16px;">
            <div>
              <h1 style="margin:0; font-size:20px; font-weight:700; color:var(--ff-black);">Accounts &amp; Bank Reconciliation</h1>
              <div style="font-size:13px; color:var(--ff-muted);">All Cash-In entries (Collections, Penalty ₹70, Re-loan ₹500) &amp; date-wise bank statement compare</div>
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
              <button type="submit" class="ff-btn ff-btn-primary">Filter</button>
              <a href="accounts.php" class="ff-btn ff-btn-outline">Reset</a>
            </form>
          </section>

          <section class="ff-kpi-grid" style="margin-bottom:16px;">
            <div class="ff-card"><div class="ff-kpi-label">Collections</div><div class="ff-kpi-value" style="color:var(--ff-success);">₹<?= number_format($sumCollections, 2) ?></div></div>
            <div class="ff-card"><div class="ff-kpi-label">Penalty (₹70)</div><div class="ff-kpi-value" style="color:#D97706;">₹<?= number_format($sumPenalty, 2) ?></div></div>
            <div class="ff-card"><div class="ff-kpi-label">Re-loan (₹500)</div><div class="ff-kpi-value" style="color:#2563EB;">₹<?= number_format($sumReloan, 2) ?></div></div>
            <div class="ff-card"><div class="ff-kpi-label">System Total vs Bank</div><div class="ff-kpi-value">₹<?= number_format($totalSystemIn, 2) ?> <span style="font-size:13px; color:var(--ff-muted);">/ ₹<?= number_format($sumBank, 2) ?></span></div></div>
          </section>

          <!-- Bank Statement Merge / Compare -->
          <section class="ff-card" style="margin-bottom:16px;">
            <h2 style="margin:0 0 12px; font-size:16px; font-weight:700;">Bank Statement Merge &amp; Date-Wise Compare</h2>
            <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(min(100%, 280px), 1fr)); gap:14px; margin-bottom:16px;">
              <form method="post" action="" style="display:flex; gap:8px; flex-wrap:wrap; align-items:end; padding:12px; border:1px solid var(--ff-border); border-radius:10px;">
                <?= ff_csrf_field() ?>
                <input type="hidden" name="action" value="add_bank_row">
                <div>
                  <label style="display:block; font-size:11px; font-weight:600; color:var(--ff-muted); margin-bottom:3px;">Date</label>
                  <input type="date" name="stmt_date" value="<?= htmlspecialchars($todayIso) ?>" class="form-control" required>
                </div>
                <div>
                  <label style="display:block; font-size:11px; font-weight:600; color:var(--ff-muted); margin-bottom:3px;">Bank Credit (₹)</label>
                  <input type="number" step="0.01" name="credit_amount" class="form-control" placeholder="5000" required style="width:120px;">
                </div>
                <div style="flex:1; min-width:120px;">
                  <label style="display:block; font-size:11px; font-weight:600; color:var(--ff-muted); margin-bottom:3px;">Ref / Note</label>
                  <input type="text" name="reference_note" class="form-control" placeholder="Bank deposit / UTR">
                </div>
                <button type="submit" class="ff-btn ff-btn-primary">Add Bank Credit</button>
              </form>

              <form method="post" action="" enctype="multipart/form-data" style="display:flex; gap:8px; flex-wrap:wrap; align-items:end; padding:12px; border:1px solid var(--ff-border); border-radius:10px;">
                <?= ff_csrf_field() ?>
                <input type="hidden" name="action" value="upload_bank_csv">
                <div style="flex:1; min-width:180px;">
                  <label style="display:block; font-size:11px; font-weight:600; color:var(--ff-muted); margin-bottom:3px;">Upload Bank CSV (Date, Amount, Note)</label>
                  <input type="file" name="bank_csv" accept=".csv,text/csv" class="form-control" required>
                </div>
                <button type="submit" class="ff-btn ff-btn-brand">Import CSV</button>
              </form>
            </div>

            <?php if (empty($dailyMap)): ?>
              <div class="ff-state ff-state-empty">No cash-in or bank statement rows for this date range.</div>
            <?php else: ?>
              <div class="ff-table-wrap">
                <table class="ff-table">
                  <thead>
                    <tr>
                      <th>Date</th>
                      <th>Collections</th>
                      <th>Penalty</th>
                      <th>Re-loan</th>
                      <th>System Cash-In</th>
                      <th>Bank Statement</th>
                      <th>Difference</th>
                      <th>Status</th>
                    </tr>
                  </thead>
                  <tbody>
                    <?php foreach ($dailyMap as $dt => $dm):
                        $sysTot = $dm['collections'] + $dm['penalty'] + $dm['reloan'];
                        $bankTot = $dm['bank'];
                        $diff = $bankTot - $sysTot;
                        if ($bankTot <= 0) {
                            $stBadge = '<span class="ff-badge ff-badge-warning">Pending Bank</span>';
                        } elseif (abs($diff) < 0.01) {
                            $stBadge = '<span class="ff-badge ff-badge-success">Matched</span>';
                        } else {
                            $stBadge = '<span class="ff-badge ff-badge-danger">Mismatch</span>';
                        }
                    ?>
                      <tr>
                        <td data-label="Date"><strong><?= htmlspecialchars(date('d M Y', strtotime($dt))) ?></strong></td>
                        <td data-label="Collections">₹<?= number_format($dm['collections'], 2) ?></td>
                        <td data-label="Penalty">₹<?= number_format($dm['penalty'], 2) ?></td>
                        <td data-label="Re-loan">₹<?= number_format($dm['reloan'], 2) ?></td>
                        <td data-label="System Cash-In"><strong>₹<?= number_format($sysTot, 2) ?></strong></td>
                        <td data-label="Bank Statement"><strong>₹<?= number_format($bankTot, 2) ?></strong></td>
                        <td data-label="Difference" style="font-weight:700; color:<?= abs($diff) < 0.01 ? 'var(--ff-success)' : 'var(--ff-danger)' ?>;">
                          <?= ($diff >= 0 ? '+' : '') ?>₹<?= number_format($diff, 2) ?>
                        </td>
                        <td data-label="Status"><?= $stBadge ?></td>
                      </tr>
                    <?php endforeach; ?>
                  </tbody>
                </table>
              </div>
            <?php endif; ?>
          </section>

          <!-- All Cash-In Entries List -->
          <section class="ff-card">
            <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:8px; margin-bottom:12px;">
              <h2 style="margin:0; font-size:16px; font-weight:700;">All Cash-In Entries (<?= count($cashInRows) ?>)</h2>
              <span class="ff-badge ff-badge-warning">Branch Outstanding: ₹<?= number_format($branchOutstanding, 2) ?></span>
            </div>
            <?php if (empty($cashInRows)): ?>
              <div class="ff-state ff-state-empty">No cash-in entries found in this date range.</div>
            <?php else: ?>
              <div class="ff-table-wrap">
                <table class="ff-table">
                  <thead><tr><th>Date &amp; Time</th><th>Type</th><th>Customer</th><th>Mode</th><th>Notes</th><th>Amount</th></tr></thead>
                  <tbody>
                    <?php foreach ($cashInRows as $cr):
                        $badgeCls = $cr['type'] === 'collection' ? 'ff-badge-success' : ($cr['type'] === 'penalty' ? 'ff-badge-warning' : '');
                        $badgeStyle = $cr['type'] === 'reloan' ? 'background:#EFF6FF;color:#1D4ED8;' : '';
                    ?>
                      <tr>
                        <td data-label="Date & Time" style="font-size:12px; white-space:nowrap;">
                          <?= htmlspecialchars(date('d M Y', strtotime($cr['date']))) ?> &middot; <?= htmlspecialchars($cr['time']) ?>
                        </td>
                        <td data-label="Type"><span class="ff-badge <?= $badgeCls ?>" style="<?= $badgeStyle ?>"><?= htmlspecialchars($cr['label']) ?></span></td>
                        <td data-label="Customer">
                          <strong><?= htmlspecialchars($cr['customer']) ?></strong>
                          <div style="font-size:12px; color:var(--ff-muted);"><?= htmlspecialchars($cr['mobile']) ?></div>
                        </td>
                        <td data-label="Mode" style="font-size:12px;"><?= htmlspecialchars($cr['mode']) ?></td>
                        <td data-label="Notes" style="font-size:12px; color:var(--ff-muted);"><?= htmlspecialchars($cr['notes'] ?: '-') ?></td>
                        <td data-label="Amount"><strong style="color:var(--ff-success);">₹<?= number_format($cr['amount'], 2) ?></strong></td>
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
