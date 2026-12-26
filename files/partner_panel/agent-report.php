<?php
include("admin-session-header.php");

$fd = trim((string)($_GET['fd'] ?? date('Y-m-01')));
$td = trim((string)($_GET['td'] ?? date('Y-m-d')));

$partnerBranches = ff_partner_branch_ids($db_class, (int)$uid);
[$bScopeSql, $bScopeParams] = ff_branch_scope_clause('a.branch_id', false, $partnerBranches);
$rows = $db_class->fetchAllPrepared(
    "SELECT a.agent_id, a.name AS agent_name, a.mobileno, b.name AS branch_name,
            COUNT(lc.loan_collection_id) AS txn_count,
            COALESCE(SUM(CASE WHEN lc.loan_payment_type = 'cash' THEN lc.total_amount ELSE 0 END), 0) AS cash_total,
            COALESCE(SUM(CASE WHEN lc.loan_payment_type = 'gpay' THEN lc.total_amount ELSE 0 END), 0) AS gpay_total,
            COALESCE(SUM(lc.total_amount), 0) AS grand_total
     FROM agent a
     LEFT JOIN branch b ON b.branch_id = a.branch_id
     LEFT JOIN loan_collection lc ON lc.loan_paid_by_id = a.agent_id
           AND lc.collection_status = 'paid'
           AND lc.loan_paid_date BETWEEN ? AND ?
     WHERE a.active_sts = 'Y' AND {$bScopeSql}
     GROUP BY a.agent_id
     ORDER BY grand_total DESC",
    array_merge([$fd, $td], $bScopeParams)
);

if (($_GET['export'] ?? '') === 'csv') {
    require_once("../library/csv_helper.php");
    $csvRows = array_map(static fn($r) => [
        $r['agent_name'],
        $r['mobileno'],
        $r['branch_name'] ?? '-',
        (int)$r['txn_count'],
        number_format((float)$r['cash_total'], 2, '.', ''),
        number_format((float)$r['gpay_total'], 2, '.', ''),
        number_format((float)$r['grand_total'], 2, '.', ''),
    ], $rows);
    ff_send_csv("partner-agent-report-{$fd}-to-{$td}.csv", ['Agent', 'Mobile', 'Branch', 'Receipts', 'Cash', 'GPay/UPI', 'Total'], $csvRows);
}
?>
<!doctype html>
<html lang="en" dir="ltr">
<?php include("header.php"); ?>
<body class="app sidebar-mini ltr light-mode">

    <div id="global-loader">
        <img src="../assets/images/loader.svg" class="loader-img" alt="Loader">
    </div>

    <div class="page">
        <div class="page-main">
            <?php include("topbar.php"); ?>
            <?php include("sidebar.php"); ?>

            <div class="main-content app-content">
                <div class="side-app">
                    <div class="main-container container-fluid">
                        <div class="ff-center-wrap">
                            <div class="ff-page-head">
                                <div>
                                    <h1>Agent-wise Collection Report</h1>
                                    <p>Collections grouped by field agent (<?php echo htmlspecialchars($fd); ?> to <?php echo htmlspecialchars($td); ?>)</p>
                                </div>
                                <div class="d-flex gap-2">
                                    <a href="agent-report.php?fd=<?php echo urlencode($fd); ?>&amp;td=<?php echo urlencode($td); ?>&amp;export=csv" class="ff-btn ff-btn-primary ff-btn-sm">Export CSV</a>
                                    <a href="daily-report.php" class="ff-btn ff-btn-outline ff-btn-sm">
                                        <i class="fe fe-arrow-left"></i> Daily Report
                                    </a>
                                </div>
                            </div>

                            <div class="ff-card mb-3">
                                <form method="get" action="agent-report.php" class="ff-grid-3 align-items-end">
                                    <div>
                                        <label class="form-label fw-semibold">From Date</label>
                                        <input type="date" name="fd" class="form-control" value="<?php echo htmlspecialchars($fd); ?>">
                                    </div>
                                    <div>
                                        <label class="form-label fw-semibold">To Date</label>
                                        <input type="date" name="td" class="form-control" value="<?php echo htmlspecialchars($td); ?>">
                                    </div>
                                    <div>
                                        <button type="submit" class="ff-btn ff-btn-primary w-100">Apply Filter</button>
                                    </div>
                                </form>
                            </div>

                            <div class="ff-card">
                                <div class="ff-card-header">
                                    <h3 class="ff-card-title">Agent Performance</h3>
                                </div>
                                <div class="ff-table-wrap">
                                    <table class="ff-table">
                                        <thead>
                                            <tr>
                                                <th>Agent</th>
                                                <th>Branch</th>
                                                <th class="text-center">Receipts</th>
                                                <th class="text-end">Cash</th>
                                                <th class="text-end">GPay / UPI</th>
                                                <th class="text-end">Total</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php if (empty($rows)): ?>
                                                <tr><td colspan="6" class="text-center text-muted py-4">No agents found.</td></tr>
                                            <?php else: ?>
                                                <?php foreach ($rows as $r): ?>
                                                    <tr>
                                                        <td>
                                                            <div class="fw-semibold"><?php echo htmlspecialchars((string)$r['agent_name']); ?></div>
                                                            <div class="small text-muted"><?php echo htmlspecialchars((string)$r['mobileno']); ?></div>
                                                        </td>
                                                        <td><?php echo htmlspecialchars((string)($r['branch_name'] ?? '-')); ?></td>
                                                        <td class="text-center"><?php echo (int)$r['txn_count']; ?></td>
                                                        <td class="text-end">₹<?php echo number_format((float)$r['cash_total'], 2); ?></td>
                                                        <td class="text-end">₹<?php echo number_format((float)$r['gpay_total'], 2); ?></td>
                                                        <td class="text-end fw-bold text-success">₹<?php echo number_format((float)$r['grand_total'], 2); ?></td>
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
        </div>
    </div>

    <?php include("footer.php"); ?>
</body>
</html>
