<?php
include("admin-session-header.php");

$partnerBranches = ff_partner_branch_ids($db_class, (int)$uid);
[$bScopeSql, $bScopeParams] = ff_branch_scope_clause('c.branch_id', false, $partnerBranches);
$q = trim((string)($_GET['q'] ?? ''));
$where = "c.deleted_at IS NULL AND {$bScopeSql}";
$params = $bScopeParams;
if ($q !== '') {
    $where .= " AND (c.name LIKE ? OR c.mobileno LIKE ?)";
    $params[] = "%$q%";
    $params[] = "%$q%";
}

$rows = $db_class->fetchAllPrepared(
    "SELECT c.customer_id, c.name, c.mobileno, b.name AS branch_name,
            COALESCE(SUM(CASE WHEN lc.collection_status = 'paid' THEN lc.total_amount ELSE 0 END), 0) AS paid_total,
            COALESCE(SUM(CASE WHEN lc.collection_status <> 'paid' THEN lc.total_amount ELSE 0 END), 0) AS due_total
     FROM customer c
     LEFT JOIN branch b ON b.branch_id = c.branch_id
     LEFT JOIN loan_collection lc ON lc.customer_id = c.customer_id
     WHERE $where
     GROUP BY c.customer_id
     ORDER BY c.customer_id DESC LIMIT 200",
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
                                    <h1>Customer-wise Report</h1>
                                    <p>Repayment summary and pending balance by customer</p>
                                </div>
                                <form method="get" action="client-report.php" class="d-flex gap-2">
                                    <input type="text" name="q" class="ff-search-input" value="<?php echo htmlspecialchars($q); ?>" placeholder="Search name or mobile...">
                                    <button type="submit" class="ff-btn ff-btn-primary ff-btn-sm">Search</button>
                                </form>
                            </div>

                            <div class="ff-card">
                                <div class="ff-card-header">
                                    <h3 class="ff-card-title">Customers (<?php echo count($rows); ?>)</h3>
                                </div>
                                <div class="ff-table-wrap">
                                    <table class="ff-table">
                                        <thead>
                                            <tr>
                                                <th>Customer</th>
                                                <th>Branch</th>
                                                <th class="text-end">Total Paid</th>
                                                <th class="text-end">Pending Due</th>
                                                <th class="text-end">Action</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php if (empty($rows)): ?>
                                                <tr><td colspan="5" class="text-center text-muted py-4">No customers found.</td></tr>
                                            <?php else: ?>
                                                <?php foreach ($rows as $r): ?>
                                                    <tr>
                                                        <td>
                                                            <div class="fw-semibold"><?php echo htmlspecialchars((string)$r['name']); ?></div>
                                                            <div class="small text-muted"><?php echo htmlspecialchars((string)$r['mobileno']); ?></div>
                                                        </td>
                                                        <td><?php echo htmlspecialchars((string)($r['branch_name'] ?? 'Main')); ?></td>
                                                        <td class="text-end text-success fw-semibold">₹<?php echo number_format((float)$r['paid_total'], 2); ?></td>
                                                        <td class="text-end text-danger fw-semibold">₹<?php echo number_format((float)$r['due_total'], 2); ?></td>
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
