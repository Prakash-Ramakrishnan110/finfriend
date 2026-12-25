<?php
include("admin-session-header.php");

$aid = trim((string)($_REQUEST["aid"] ?? ''));
$aidInt = $db_class->resolveHashedId('agent', 'agent_id', $aid);

$agentRow = $aidInt > 0 ? $db_class->fetchOnePrepared(
    "SELECT agent_id, name, mobileno FROM agent WHERE agent_id = ? LIMIT 1",
    [$aidInt]
) : null;

$agentName = $agentRow ? (string)$agentRow['name'] : 'Agent';
$agentMobile = $agentRow ? (string)$agentRow['mobileno'] : '';

$totals = $aidInt > 0 ? $db_class->fetchOnePrepared(
    "SELECT
        COALESCE(SUM(CASE WHEN loan_payment_type = 'gpay' THEN total_amount ELSE 0 END), 0) AS gpay_total,
        COALESCE(SUM(CASE WHEN loan_payment_type = 'cash' THEN total_amount ELSE 0 END), 0) AS cash_total,
        COALESCE(SUM(total_amount), 0) AS grand_total
     FROM loan_collection
     WHERE collection_status = 'paid' AND loan_paid_by_id = ? AND loan_paid_by = 'agent'",
    [$aidInt]
) : null;

$gpayTotal = (float)($totals['gpay_total'] ?? 0);
$cashTotal = (float)($totals['cash_total'] ?? 0);
$grandTotal = (float)($totals['grand_total'] ?? 0);

$gpayRows = $aidInt > 0 ? $db_class->fetchAllPrepared(
    "SELECT lc.loan_paid_date, lc.loan_paid_time, lc.total_amount, lc.transaction_id, c.name AS customer_name
     FROM loan_collection lc
     LEFT JOIN customer c ON c.customer_id = lc.customer_id
     WHERE lc.collection_status = 'paid' AND lc.loan_payment_type = 'gpay' AND lc.loan_paid_by_id = ?
     ORDER BY lc.loan_collection_id DESC",
    [$aidInt]
) : [];

$cashRows = $aidInt > 0 ? $db_class->fetchAllPrepared(
    "SELECT lc.loan_paid_date, lc.loan_paid_time, lc.total_amount, c.name AS customer_name
     FROM loan_collection lc
     LEFT JOIN customer c ON c.customer_id = lc.customer_id
     WHERE lc.collection_status = 'paid' AND lc.loan_payment_type = 'cash' AND lc.loan_paid_by_id = ?
     ORDER BY lc.loan_collection_id DESC",
    [$aidInt]
) : [];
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
                                    <h1>Collection from <?php echo htmlspecialchars($agentName); ?></h1>
                                    <p><?php echo $agentMobile !== '' ? 'Mobile: ' . htmlspecialchars($agentMobile) : 'Agent payment breakdown'; ?></p>
                                </div>
                                <a href="agent-collection.php" class="ff-btn ff-btn-outline ff-btn-sm">
                                    <i class="fe fe-arrow-left"></i> Back to Collections
                                </a>
                            </div>

                            <div class="ff-grid-3 mb-4">
                                <div class="ff-card">
                                    <div class="text-muted small fw-semibold">GPay / UPI Total</div>
                                    <div class="fs-3 fw-bold text-dark mt-1">₹<?php echo number_format($gpayTotal, 2); ?></div>
                                </div>
                                <div class="ff-card">
                                    <div class="text-muted small fw-semibold">Cash Total</div>
                                    <div class="fs-3 fw-bold text-success mt-1">₹<?php echo number_format($cashTotal, 2); ?></div>
                                </div>
                                <div class="ff-card">
                                    <div class="text-muted small fw-semibold">Combined Collected</div>
                                    <div class="fs-3 fw-bold text-danger mt-1">₹<?php echo number_format($grandTotal, 2); ?></div>
                                </div>
                            </div>

                            <div class="ff-grid-2">
                                <div class="ff-card">
                                    <div class="ff-card-header">
                                        <h3 class="ff-card-title">GPay / UPI Collections</h3>
                                        <span class="ff-badge ff-badge-info"><?php echo count($gpayRows); ?></span>
                                    </div>
                                    <div class="ff-table-wrap">
                                        <table class="ff-table">
                                            <thead>
                                                <tr>
                                                    <th>Date</th>
                                                    <th>Customer</th>
                                                    <th>Txn ID</th>
                                                    <th class="text-end">Amount</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php if (empty($gpayRows)): ?>
                                                    <tr><td colspan="4" class="text-center text-muted py-4">No GPay collections found.</td></tr>
                                                <?php else: ?>
                                                    <?php foreach ($gpayRows as $r): ?>
                                                        <tr>
                                                            <td><?php echo htmlspecialchars((string)$r['loan_paid_date']); ?><div class="small text-muted"><?php echo htmlspecialchars((string)$r['loan_paid_time']); ?></div></td>
                                                            <td><?php echo htmlspecialchars((string)($r['customer_name'] ?? 'Customer')); ?></td>
                                                            <td class="small"><?php echo htmlspecialchars((string)($r['transaction_id'] ?: '-')); ?></td>
                                                            <td class="text-end fw-semibold">₹<?php echo number_format((float)$r['total_amount'], 2); ?></td>
                                                        </tr>
                                                    <?php endforeach; ?>
                                                <?php endif; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>

                                <div class="ff-card">
                                    <div class="ff-card-header">
                                        <h3 class="ff-card-title">Cash Collections</h3>
                                        <span class="ff-badge ff-badge-success"><?php echo count($cashRows); ?></span>
                                    </div>
                                    <div class="ff-table-wrap">
                                        <table class="ff-table">
                                            <thead>
                                                <tr>
                                                    <th>Date</th>
                                                    <th>Customer</th>
                                                    <th class="text-end">Amount</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php if (empty($cashRows)): ?>
                                                    <tr><td colspan="3" class="text-center text-muted py-4">No Cash collections found.</td></tr>
                                                <?php else: ?>
                                                    <?php foreach ($cashRows as $r): ?>
                                                        <tr>
                                                            <td><?php echo htmlspecialchars((string)$r['loan_paid_date']); ?><div class="small text-muted"><?php echo htmlspecialchars((string)$r['loan_paid_time']); ?></div></td>
                                                            <td><?php echo htmlspecialchars((string)($r['customer_name'] ?? 'Customer')); ?></td>
                                                            <td class="text-end fw-semibold">₹<?php echo number_format((float)$r['total_amount'], 2); ?></td>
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
    </div>

    <?php include("footer.php"); ?>
</body>
</html>
