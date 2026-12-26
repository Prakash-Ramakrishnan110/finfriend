<?php
include("admin-session-header.php");

$partnerBranches = ff_partner_branch_ids($db_class, (int)$uid);
[$bScopeSql, $bScopeParams] = ff_branch_scope_clause('lc.branch_id', false, $partnerBranches);
$rows = $db_class->fetchAllPrepared(
    "SELECT c.customer_id, c.name AS customer_name, c.mobileno, b.name AS branch_name,
            COUNT(lc.loan_collection_id) AS pending_installments,
            COALESCE(SUM(lc.total_amount - lc.fine_amount), 0) AS due_sum,
            COALESCE(SUM(lc.fine_amount), 0) AS fine_sum,
            COALESCE(SUM(lc.total_amount), 0) AS total_outstanding
     FROM loan_collection lc
     INNER JOIN customer c ON c.customer_id = lc.customer_id
     LEFT JOIN branch b ON b.branch_id = c.branch_id
     WHERE lc.collection_status <> 'paid' AND {$bScopeSql}
     GROUP BY c.customer_id
     HAVING total_outstanding > 0
     ORDER BY total_outstanding DESC LIMIT 200",
    $bScopeParams
);

$grandOutstanding = 0.0;
foreach ($rows as $r) {
    $grandOutstanding += (float)$r['total_outstanding'];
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
                                    <h1>Outstanding Amount</h1>
                                    <p>Customer-wise pending dues and accumulated late fines</p>
                                </div>
                                <a href="loan-details.php" class="ff-btn ff-btn-outline ff-btn-sm">
                                    <i class="fe fe-arrow-left"></i> Loan Details
                                </a>
                            </div>

                            <div class="ff-grid-2 mb-4">
                                <div class="ff-card">
                                    <div class="text-muted small fw-semibold">Total Outstanding</div>
                                    <div class="fs-2 fw-bold text-danger mt-1">₹<?php echo number_format($grandOutstanding, 2); ?></div>
                                </div>
                                <div class="ff-card">
                                    <div class="text-muted small fw-semibold">Customers with Dues</div>
                                    <div class="fs-2 fw-bold text-dark mt-1"><?php echo count($rows); ?></div>
                                </div>
                            </div>

                            <div class="ff-card">
                                <div class="ff-card-header">
                                    <h3 class="ff-card-title">Outstanding Breakdown</h3>
                                </div>
                                <div class="ff-table-wrap">
                                    <table class="ff-table">
                                        <thead>
                                            <tr>
                                                <th>Customer</th>
                                                <th>Branch</th>
                                                <th class="text-center">Pending Dues</th>
                                                <th class="text-end">Principal/Due</th>
                                                <th class="text-end">Fine</th>
                                                <th class="text-end">Total Outstanding</th>
                                                <th class="text-end">Action</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php if (empty($rows)): ?>
                                                <tr><td colspan="7" class="text-center text-muted py-4">No outstanding dues found.</td></tr>
                                            <?php else: ?>
                                                <?php foreach ($rows as $r): ?>
                                                    <tr>
                                                        <td>
                                                            <div class="fw-semibold"><?php echo htmlspecialchars((string)$r['customer_name']); ?></div>
                                                            <div class="small text-muted"><?php echo htmlspecialchars((string)$r['mobileno']); ?></div>
                                                        </td>
                                                        <td><?php echo htmlspecialchars((string)($r['branch_name'] ?? 'Main')); ?></td>
                                                        <td class="text-center"><span class="ff-badge ff-badge-warning"><?php echo (int)$r['pending_installments']; ?></span></td>
                                                        <td class="text-end">₹<?php echo number_format((float)$r['due_sum'], 2); ?></td>
                                                        <td class="text-end text-warning fw-semibold">₹<?php echo number_format((float)$r['fine_sum'], 2); ?></td>
                                                        <td class="text-end text-danger fw-bold">₹<?php echo number_format((float)$r['total_outstanding'], 2); ?></td>
                                                        <td class="text-end">
                                                            <a href="view-customer.php?cid=<?php echo md5((string)$r['customer_id']); ?>" class="ff-btn ff-btn-outline ff-btn-sm">View</a>
                                                        </td>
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
