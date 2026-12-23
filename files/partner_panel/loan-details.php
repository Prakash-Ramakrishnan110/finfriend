<?php
include("admin-session-header.php");

$loans = $db_class->fetchAllPrepared(
    "SELECT l.loan_id, l.amount, l.loan_status, l.created_date, b.name AS branch_name,
            c.name AS customer_name, c.mobileno AS customer_mobile,
            COALESCE(SUM(CASE WHEN lc.collection_status = 'paid' THEN lc.total_amount ELSE 0 END), 0) AS paid_total,
            COALESCE(SUM(CASE WHEN lc.collection_status <> 'paid' THEN lc.total_amount ELSE 0 END), 0) AS balance_total
     FROM loan l
     LEFT JOIN branch b ON b.branch_id = l.branch_id
     LEFT JOIN loan_request lr ON lr.loan_id = l.loan_id AND lr.request_status = 'Approved'
     LEFT JOIN customer c ON c.customer_id = lr.customer_id
     LEFT JOIN loan_collection lc ON lc.loan_id = l.loan_id
     WHERE l.partner_id = ?
     GROUP BY l.loan_id
     ORDER BY l.loan_id DESC LIMIT 200",
    [$uid]
);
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
                                    <h1>Loan Details</h1>
                                    <p>All partner-funded loans with paid vs remaining balance</p>
                                </div>
                                <div class="d-flex gap-2">
                                    <a href="loan-request.php" class="ff-btn ff-btn-outline ff-btn-sm">Loan Requests</a>
                                    <a href="outstanding-amount.php" class="ff-btn ff-btn-primary ff-btn-sm">Outstanding Report</a>
                                </div>
                            </div>

                            <div class="ff-card">
                                <div class="ff-card-header">
                                    <h3 class="ff-card-title">Loan Portfolio (<?php echo count($loans); ?>)</h3>
                                </div>
                                <div class="ff-table-wrap">
                                    <table class="ff-table">
                                        <thead>
                                            <tr>
                                                <th>Loan #</th>
                                                <th>Branch</th>
                                                <th>Customer</th>
                                                <th class="text-end">Principal</th>
                                                <th class="text-end">Paid</th>
                                                <th class="text-end">Balance</th>
                                                <th>Status</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php if (empty($loans)): ?>
                                                <tr><td colspan="7" class="text-center text-muted py-4">No loans found.</td></tr>
                                            <?php else: ?>
                                                <?php foreach ($loans as $l):
                                                    $st = (string)$l['loan_status'];
                                                    $badge = $st === 'Approved' ? 'ff-badge-success' : ($st === 'Requested' ? 'ff-badge-warning' : ($st === 'Closed' ? 'ff-badge-info' : 'ff-badge-neutral'));
                                                ?>
                                                    <tr>
                                                        <td class="fw-semibold">#<?php echo (int)$l['loan_id']; ?></td>
                                                        <td><?php echo htmlspecialchars((string)($l['branch_name'] ?? 'Main')); ?></td>
                                                        <td>
                                                            <?php echo htmlspecialchars((string)($l['customer_name'] ?: '-')); ?>
                                                            <?php if (!empty($l['customer_mobile'])): ?>
                                                                <div class="small text-muted"><?php echo htmlspecialchars((string)$l['customer_mobile']); ?></div>
                                                            <?php endif; ?>
                                                        </td>
                                                        <td class="text-end">₹<?php echo number_format((float)$l['amount'], 2); ?></td>
                                                        <td class="text-end text-success fw-semibold">₹<?php echo number_format((float)$l['paid_total'], 2); ?></td>
                                                        <td class="text-end text-danger fw-semibold">₹<?php echo number_format((float)$l['balance_total'], 2); ?></td>
                                                        <td><span class="ff-badge <?php echo $badge; ?>"><?php echo htmlspecialchars($st); ?></span></td>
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
