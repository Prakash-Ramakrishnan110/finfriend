<?php
include("admin-session-header.php");

$statusFilter = trim((string)($_GET['request_type'] ?? 'Requested'));
$allowedStatuses = ['Requested', 'Approved', 'Rejected', 'All'];
if (!in_array($statusFilter, $allowedStatuses, true)) {
    $statusFilter = 'Requested';
}

$partnerBranches = ff_partner_branch_ids($db_class, (int)$uid);
[$bScopeSql, $bScopeParams] = ff_branch_scope_clause('lr.branch_id', false, $partnerBranches);
$where = $bScopeSql;
$params = $bScopeParams;
if ($statusFilter !== 'All') {
    $where .= " AND lr.request_status = ?";
    $params[] = $statusFilter;
}

$requests = $db_class->fetchAllPrepared(
    "SELECT lr.loan_request_id, lr.loan_id, lr.customer_id, lr.requested_date, lr.requested_time, lr.request_status,
            c.name AS customer_name, c.mobileno AS customer_mobile, b.name AS branch_name
     FROM loan_request lr
     LEFT JOIN customer c ON c.customer_id = lr.customer_id
     LEFT JOIN branch b ON b.branch_id = lr.branch_id
     WHERE $where
     ORDER BY lr.loan_request_id DESC LIMIT 200",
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
                                    <h1>Loan Requests &amp; Portfolio</h1>
                                    <p>Review loan requests, active loan details, and outstanding balances</p>
                                </div>
                                <div class="d-flex gap-2 flex-wrap">
                                    <a href="loan-details.php" class="ff-btn ff-btn-outline ff-btn-sm">Loan Details</a>
                                    <a href="outstanding-amount.php" class="ff-btn ff-btn-outline ff-btn-sm">Outstanding</a>
                                </div>
                            </div>

                            <div class="d-flex gap-2 flex-wrap mb-3">
                                <?php foreach ($allowedStatuses as $st): ?>
                                    <a href="loan-request.php?request_type=<?php echo urlencode($st); ?>"
                                       class="ff-btn ff-btn-sm <?php echo $statusFilter === $st ? 'ff-btn-primary' : 'ff-btn-outline'; ?>">
                                        <?php echo htmlspecialchars($st); ?>
                                    </a>
                                <?php endforeach; ?>
                            </div>

                            <div class="ff-card">
                                <div class="ff-card-header">
                                    <h3 class="ff-card-title"><?php echo htmlspecialchars($statusFilter); ?> Requests (<?php echo count($requests); ?>)</h3>
                                </div>
                                <div class="ff-table-wrap">
                                    <table class="ff-table">
                                        <thead>
                                            <tr>
                                                <th>Req #</th>
                                                <th>Branch</th>
                                                <th>Customer</th>
                                                <th>Requested Date</th>
                                                <th>Status</th>
                                                <th class="text-end">Action</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php if (empty($requests)): ?>
                                                <tr><td colspan="6" class="text-center text-muted py-4">No loan requests found.</td></tr>
                                            <?php else: ?>
                                                <?php foreach ($requests as $r):
                                                    $st = (string)$r['request_status'];
                                                    $badge = $st === 'Approved' ? 'ff-badge-success' : ($st === 'Rejected' ? 'ff-badge-danger' : 'ff-badge-warning');
                                                ?>
                                                    <tr>
                                                        <td class="fw-semibold">#<?php echo (int)$r['loan_request_id']; ?></td>
                                                        <td><?php echo htmlspecialchars((string)($r['branch_name'] ?? 'Main')); ?></td>
                                                        <td>
                                                            <div class="fw-semibold"><?php echo htmlspecialchars((string)($r['customer_name'] ?? 'Customer')); ?></div>
                                                            <div class="small text-muted"><?php echo htmlspecialchars((string)($r['customer_mobile'] ?? '')); ?></div>
                                                        </td>
                                                        <td><?php echo htmlspecialchars((string)$r['requested_date']); ?></td>
                                                        <td><span class="ff-badge <?php echo $badge; ?>"><?php echo htmlspecialchars($st); ?></span></td>
                                                        <td class="text-end">
                                                            <a href="view-customer.php?cid=<?php echo md5((string)$r['customer_id']); ?>" class="ff-btn ff-btn-outline ff-btn-sm">
                                                                View Customer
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
