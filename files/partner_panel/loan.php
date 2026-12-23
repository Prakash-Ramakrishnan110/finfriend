<?php
include("admin-session-header.php");

$statusFilter = trim((string)($_GET['status_filter'] ?? ''));
$where = "l.partner_id = ?";
$params = [$uid];
if ($statusFilter !== '') {
    $where .= " AND l.loan_status = ?";
    $params[] = $statusFilter;
}

$loans = $db_class->fetchAllPrepared(
    "SELECT l.loan_id, l.amount, l.loan_status, l.created_date, b.name AS branch_name,
            c.name AS customer_name, c.mobileno AS customer_mobile
     FROM loan l
     LEFT JOIN branch b ON b.branch_id = l.branch_id
     LEFT JOIN loan_request lr ON lr.loan_id = l.loan_id AND lr.request_status = 'Approved'
     LEFT JOIN customer c ON c.customer_id = lr.customer_id
     WHERE $where
     ORDER BY l.loan_id DESC LIMIT 200",
    $params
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
                                    <h1>Loans</h1>
                                    <p>Track partner-funded loan slots, active disbursements, and closures</p>
                                </div>
                                <div class="d-flex gap-2 flex-wrap">
                                    <a href="loan.php" class="ff-btn ff-btn-sm <?php echo $statusFilter === '' ? 'ff-btn-primary' : 'ff-btn-outline'; ?>">All</a>
                                    <a href="loan.php?status_filter=Approved" class="ff-btn ff-btn-sm <?php echo $statusFilter === 'Approved' ? 'ff-btn-primary' : 'ff-btn-outline'; ?>">Active</a>
                                    <a href="loan.php?status_filter=Sales" class="ff-btn ff-btn-sm <?php echo $statusFilter === 'Sales' ? 'ff-btn-primary' : 'ff-btn-outline'; ?>">Available</a>
                                    <a href="loan.php?status_filter=Closed" class="ff-btn ff-btn-sm <?php echo $statusFilter === 'Closed' ? 'ff-btn-primary' : 'ff-btn-outline'; ?>">Closed</a>
                                </div>
                            </div>

                            <div class="ff-card">
                                <div class="ff-card-header">
                                    <h3 class="ff-card-title">Loan List (<?php echo count($loans); ?>)</h3>
                                </div>
                                <div class="ff-table-wrap">
                                    <table class="ff-table">
                                        <thead>
                                            <tr>
                                                <th>Loan #</th>
                                                <th>Branch</th>
                                                <th>Customer</th>
                                                <th class="text-end">Amount</th>
                                                <th>Created</th>
                                                <th>Status</th>
                                                <th class="text-end">Action</th>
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
                                                        <td class="text-end fw-semibold">₹<?php echo number_format((float)$l['amount'], 2); ?></td>
                                                        <td><?php echo htmlspecialchars((string)$l['created_date']); ?></td>
                                                        <td><span class="ff-badge <?php echo $badge; ?>"><?php echo htmlspecialchars($st); ?></span></td>
                                                        <td class="text-end">
                                                            <a href="loan-details.php?lid=<?php echo md5((string)$l['loan_id']); ?>" class="ff-btn ff-btn-outline ff-btn-sm">
                                                                Details
                                                            </a>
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
