<?php
include("admin-session-header.php");
ff_deny_access($db_class, $utype, (int)$uid, 'This page is not available for Partner accounts.');

$q = trim((string)($_GET['q'] ?? ''));
$where = "c.deleted_at IS NULL";
$params = [];
if ($q !== '') {
    $where .= " AND (c.name LIKE ? OR c.mobileno LIKE ?)";
    $params[] = "%$q%";
    $params[] = "%$q%";
}

$customers = $db_class->fetchAllPrepared(
    "SELECT c.customer_id, c.name, c.mobileno, c.active_sts, c.aadhar_card_verification_status,
            c.pan_verification_status, c.bank_verification_status, b.name AS branch_name
     FROM customer c
     LEFT JOIN branch b ON b.branch_id = c.branch_id
     WHERE $where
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
                                    <h1>Customers</h1>
                                    <p>Customer directory and KYC verification status across branches</p>
                                </div>
                                <form method="get" action="customer.php" class="d-flex gap-2">
                                    <input type="text" name="q" class="ff-search-input" value="<?php echo htmlspecialchars($q); ?>" placeholder="Search name or mobile...">
                                    <button type="submit" class="ff-btn ff-btn-primary ff-btn-sm">Search</button>
                                </form>
                            </div>

                            <div class="ff-card">
                                <div class="ff-card-header">
                                    <h3 class="ff-card-title">Customer List (<?php echo count($customers); ?>)</h3>
                                </div>
                                <div class="ff-table-wrap">
                                    <table class="ff-table">
                                        <thead>
                                            <tr>
                                                <th>Name</th>
                                                <th>Mobile</th>
                                                <th>Branch</th>
                                                <th>KYC Status</th>
                                                <th>Account</th>
                                                <th class="text-end">Action</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php if (empty($customers)): ?>
                                                <tr><td colspan="6" class="text-center text-muted py-4">No customers found.</td></tr>
                                            <?php else: ?>
                                                <?php foreach ($customers as $c):
                                                    $kycOk = ($c['aadhar_card_verification_status'] === 'Y' && $c['pan_verification_status'] === 'Y' && $c['bank_verification_status'] === 'Y');
                                                    $isActive = ($c['active_sts'] ?? '') === 'Y';
                                                ?>
                                                    <tr>
                                                        <td class="fw-semibold"><?php echo htmlspecialchars((string)$c['name']); ?></td>
                                                        <td><?php echo htmlspecialchars((string)$c['mobileno']); ?></td>
                                                        <td><?php echo htmlspecialchars((string)($c['branch_name'] ?? 'Main')); ?></td>
                                                        <td>
                                                            <span class="ff-badge <?php echo $kycOk ? 'ff-badge-success' : 'ff-badge-warning'; ?>">
                                                                <?php echo $kycOk ? 'Verified' : 'Pending'; ?>
                                                            </span>
                                                        </td>
                                                        <td>
                                                            <span class="ff-badge <?php echo $isActive ? 'ff-badge-success' : 'ff-badge-danger'; ?>">
                                                                <?php echo $isActive ? 'Active' : 'Inactive'; ?>
                                                            </span>
                                                        </td>
                                                        <td class="text-end">
                                                            <a href="view-customer.php?cid=<?php echo md5((string)$c['customer_id']); ?>" class="ff-btn ff-btn-outline ff-btn-sm">
                                                                View Profile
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
