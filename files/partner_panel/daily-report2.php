<?php
include("admin-session-header.php");

$agent = trim((string)($_REQUEST['agent'] ?? ''));
$fd = trim((string)($_REQUEST['fd'] ?? date('Y-m-d')));
$td = trim((string)($_REQUEST['td'] ?? date('Y-m-d')));

$partnerBranches = ff_partner_branch_ids($db_class, (int)$uid);
[$bScopeSql, $bScopeParams] = ff_branch_scope_clause('lc.branch_id', false, $partnerBranches);
$where = "lc.collection_status = 'paid' AND lc.loan_paid_date BETWEEN ? AND ? AND {$bScopeSql}";
$params = array_merge([$fd, $td], $bScopeParams);
if ($agent !== '') {
    $where .= " AND lc.loan_paid_by_id = ?";
    $params[] = $agent;
}

$rows = $db_class->fetchAllPrepared(
    "SELECT lc.loan_collection_id, lc.loan_id, lc.loan_paid_date, lc.loan_paid_time,
            lc.loan_payment_type, lc.total_amount, c.name AS customer_name, c.mobileno
     FROM loan_collection lc
     LEFT JOIN customer c ON c.customer_id = lc.customer_id
     WHERE $where
     ORDER BY lc.loan_collection_id DESC LIMIT 300",
    $params
);

$totalCollected = 0.0;
foreach ($rows as $r) {
    $totalCollected += (float)$r['total_amount'];
}

if (($_GET['export'] ?? '') === 'csv') {
    require_once("../library/csv_helper.php");
    $csvRows = array_map(static fn($r) => [
        $r['loan_paid_date'],
        $r['loan_paid_time'],
        '#' . $r['loan_id'],
        $r['customer_name'] ?? 'Customer',
        $r['mobileno'] ?? '',
        strtoupper((string)$r['loan_payment_type']),
        number_format((float)$r['total_amount'], 2, '.', ''),
    ], $rows);
    ff_send_csv("partner-collections-{$fd}-to-{$td}.csv", ['Date', 'Time', 'Loan', 'Customer', 'Mobile', 'Method', 'Amount'], $csvRows);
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
                                    <h1>Collection Report Results</h1>
                                    <p>From <?php echo htmlspecialchars($fd); ?> to <?php echo htmlspecialchars($td); ?></p>
                                </div>
                                <div class="d-flex gap-2">
                                    <a href="daily-report2.php?agent=<?php echo urlencode($agent); ?>&amp;fd=<?php echo urlencode($fd); ?>&amp;td=<?php echo urlencode($td); ?>&amp;export=csv" class="ff-btn ff-btn-primary ff-btn-sm">Export CSV</a>
                                    <a href="daily-report.php?agent=<?php echo urlencode($agent); ?>&fd=<?php echo urlencode($fd); ?>&td=<?php echo urlencode($td); ?>" class="ff-btn ff-btn-outline ff-btn-sm">
                                        <i class="fe fe-filter"></i> Change Filters
                                    </a>
                                </div>
                            </div>

                            <div class="ff-grid-2 mb-4">
                                <div class="ff-card">
                                    <div class="text-muted small fw-semibold">Total Collected</div>
                                    <div class="fs-2 fw-bold text-success mt-1">₹<?php echo number_format($totalCollected, 2); ?></div>
                                </div>
                                <div class="ff-card">
                                    <div class="text-muted small fw-semibold">Receipts Count</div>
                                    <div class="fs-2 fw-bold text-dark mt-1"><?php echo count($rows); ?></div>
                                </div>
                            </div>

                            <div class="ff-card">
                                <div class="ff-card-header">
                                    <h3 class="ff-card-title">Collections</h3>
                                </div>
                                <div class="ff-table-wrap">
                                    <table class="ff-table">
                                        <thead>
                                            <tr>
                                                <th>Date</th>
                                                <th>Loan #</th>
                                                <th>Customer</th>
                                                <th>Method</th>
                                                <th class="text-end">Amount</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php if (empty($rows)): ?>
                                                <tr><td colspan="5" class="text-center text-muted py-4">No collections found for this date range.</td></tr>
                                            <?php else: ?>
                                                <?php foreach ($rows as $r): ?>
                                                    <tr>
                                                        <td><?php echo htmlspecialchars((string)$r['loan_paid_date']); ?><div class="small text-muted"><?php echo htmlspecialchars((string)$r['loan_paid_time']); ?></div></td>
                                                        <td class="fw-semibold">#<?php echo (int)$r['loan_id']; ?></td>
                                                        <td>
                                                            <div class="fw-semibold"><?php echo htmlspecialchars((string)($r['customer_name'] ?? 'Customer')); ?></div>
                                                            <div class="small text-muted"><?php echo htmlspecialchars((string)($r['mobileno'] ?? '')); ?></div>
                                                        </td>
                                                        <td><span class="ff-badge ff-badge-info"><?php echo htmlspecialchars(strtoupper((string)$r['loan_payment_type'])); ?></span></td>
                                                        <td class="text-end fw-bold text-success">₹<?php echo number_format((float)$r['total_amount'], 2); ?></td>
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
