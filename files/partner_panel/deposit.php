<?php
include("admin-session-header.php");

$deposits = $db_class->fetchAllPrepared(
    "SELECT pi.partner_investment_id, pi.created_date, pi.amount, pi.no_loans, pi.deposit_method, b.name AS branch_name
     FROM partner_investment pi
     LEFT JOIN branch b ON b.branch_id = pi.branch_id
     WHERE pi.partner_id = ?
     ORDER BY pi.partner_investment_id DESC",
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
                                    <h1>Deposits</h1>
                                    <p>History of capital deposits and loan pool batches</p>
                                </div>
                                <a href="add-deposit.php" class="ff-btn ff-btn-brand ff-btn-sm">
                                    <i class="fe fe-plus"></i> Add Deposit
                                </a>
                            </div>

                            <?php if (isset($_GET['status']) && $_GET['status'] !== ''): ?>
                                <div class="ff-state-success mb-3">
                                    <i class="fe fe-check-circle"></i> <?php echo htmlspecialchars((string)$_GET['status']); ?>
                                </div>
                            <?php endif; ?>

                            <div class="ff-card">
                                <div class="ff-card-header">
                                    <h3 class="ff-card-title">Deposit History (<?php echo count($deposits); ?>)</h3>
                                </div>
                                <div class="ff-table-wrap">
                                    <table class="ff-table">
                                        <thead>
                                            <tr>
                                                <th>#</th>
                                                <th>Branch</th>
                                                <th>Date</th>
                                                <th class="text-end">Amount</th>
                                                <th class="text-center">No. of Loans</th>
                                                <th>Method</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php if (empty($deposits)): ?>
                                                <tr><td colspan="6" class="text-center text-muted py-4">No deposits found.</td></tr>
                                            <?php else: ?>
                                                <?php foreach ($deposits as $idx => $d): ?>
                                                    <tr>
                                                        <td><?php echo $idx + 1; ?></td>
                                                        <td class="fw-semibold"><?php echo htmlspecialchars((string)($d['branch_name'] ?? 'Main Branch')); ?></td>
                                                        <td><?php echo htmlspecialchars(date("d-m-Y", strtotime((string)$d['created_date']))); ?></td>
                                                        <td class="text-end fw-semibold">₹<?php echo number_format((float)$d['amount'], 2); ?></td>
                                                        <td class="text-center"><span class="ff-badge ff-badge-info"><?php echo (int)$d['no_loans']; ?></span></td>
                                                        <td><?php echo htmlspecialchars((string)$d['deposit_method']); ?></td>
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
