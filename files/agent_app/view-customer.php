<?php
include("admin-session-header.php");

$cid = trim((string)($_REQUEST['cid'] ?? ''));
$cidInt = $db_class->resolveHashedId('customer', 'customer_id', $cid);
$cust = $cidInt > 0 ? $db_class->fetchOnePrepared(
    "SELECT c.*, b.name AS branch_name FROM customer c LEFT JOIN branch b ON b.branch_id = c.branch_id WHERE c.customer_id = ? LIMIT 1",
    [$cidInt]
) : null;

if ($cust !== null && (int)$cust['agent_id'] !== (int)$uid) {
    ff_deny_access($db_class, $utype, (int)$uid, 'Customer is not assigned to you.', 'customer', (int)$cust['customer_id']);
}

$loans = $cust ? $db_class->fetchAllPrepared(
    "SELECT lr.loan_request_id, lr.loan_id, lr.requested_date, lr.request_status, l.amount, l.loan_status
     FROM loan_request lr
     LEFT JOIN loan l ON l.loan_id = lr.loan_id
     WHERE lr.customer_id = ?
     ORDER BY lr.loan_request_id DESC",
    [(int)$cust['customer_id']]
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
                                    <h1>Customer Profile</h1>
                                    <p>KYC status, contact details, and loan history</p>
                                </div>
                                <div class="d-flex gap-2">
                                    <?php if ($cust): ?>
                                        <a href="request-loan.php?customer_id=<?php echo (int)$cust['customer_id']; ?>" class="ff-btn ff-btn-brand ff-btn-sm">Request Loan</a>
                                    <?php endif; ?>
                                    <a href="customer.php" class="ff-btn ff-btn-outline ff-btn-sm"><i class="fe fe-arrow-left"></i> Back</a>
                                </div>
                            </div>

                            <?php if (!$cust): ?>
                                <div class="ff-card"><div class="ff-state-empty">Customer record not found.</div></div>
                            <?php else:
                                $aadhaar = preg_replace('/\s+/', '', (string)($cust['aadhar_card_no'] ?? ''));
                                $maskedAadhaar = strlen($aadhaar) >= 4 ? 'XXXX-XXXX-' . substr($aadhaar, -4) : '-';
                            ?>
                                <div class="ff-grid-2 mb-4">
                                    <div class="ff-card">
                                        <div class="ff-card-header">
                                            <h3 class="ff-card-title">Personal Info</h3>
                                            <span class="ff-badge <?php echo ($cust['active_sts'] === 'Y') ? 'ff-badge-success' : 'ff-badge-danger'; ?>">
                                                <?php echo ($cust['active_sts'] === 'Y') ? 'Active' : 'Inactive'; ?>
                                            </span>
                                        </div>
                                        <div class="ff-grid-2 small">
                                            <div><strong>Name:</strong> <?php echo htmlspecialchars((string)$cust['name']); ?></div>
                                            <div><strong>Mobile:</strong> <?php echo htmlspecialchars((string)$cust['mobileno']); ?></div>
                                            <div><strong>Branch:</strong> <?php echo htmlspecialchars((string)($cust['branch_name'] ?? 'Main')); ?></div>
                                            <div><strong>DOB:</strong> <?php echo htmlspecialchars((string)$cust['dob']); ?></div>
                                            <div><strong>Work:</strong> <?php echo htmlspecialchars((string)($cust['work'] ?: '-')); ?></div>
                                            <div><strong>Nominee:</strong> <?php echo htmlspecialchars((string)($cust['nominee'] ?: '-')); ?></div>
                                            <div style="grid-column: 1 / -1;"><strong>Address:</strong> <?php echo htmlspecialchars((string)$cust['address']); ?></div>
                                        </div>
                                    </div>

                                    <div class="ff-card">
                                        <div class="ff-card-header">
                                            <h3 class="ff-card-title">KYC &amp; Bank Details</h3>
                                        </div>
                                        <div class="ff-grid-2 small">
                                            <div><strong>Aadhaar:</strong> <?php echo htmlspecialchars($maskedAadhaar); ?></div>
                                            <div><strong>PAN:</strong> <?php echo htmlspecialchars((string)($cust['pan_card_no'] ?: '-')); ?></div>
                                            <div><strong>Bank:</strong> <?php echo htmlspecialchars((string)($cust['bank_name'] ?: '-')); ?></div>
                                            <div><strong>IFSC:</strong> <?php echo htmlspecialchars((string)($cust['bank_ifsc_code'] ?: '-')); ?></div>
                                            <div><strong>Account No:</strong> <?php echo htmlspecialchars((string)($cust['bank_ac_no'] ?: '-')); ?></div>
                                            <div><strong>UPI:</strong> <?php echo htmlspecialchars((string)($cust['upi_id'] ?: '-')); ?></div>
                                        </div>
                                    </div>
                                </div>

                                <div class="ff-card">
                                    <div class="ff-card-header"><h3 class="ff-card-title">Loan History (<?php echo count($loans); ?>)</h3></div>
                                    <div class="ff-table-wrap">
                                        <table class="ff-table">
                                            <thead>
                                                <tr>
                                                    <th>Loan #</th>
                                                    <th>Requested Date</th>
                                                    <th class="text-end">Amount</th>
                                                    <th>Status</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php if (empty($loans)): ?>
                                                    <tr><td colspan="4" class="text-center text-muted py-4">No loans recorded.</td></tr>
                                                <?php else: ?>
                                                    <?php foreach ($loans as $l): ?>
                                                        <tr>
                                                            <td class="fw-semibold">#<?php echo (int)$l['loan_id']; ?></td>
                                                            <td><?php echo htmlspecialchars((string)$l['requested_date']); ?></td>
                                                            <td class="text-end fw-semibold">₹<?php echo number_format((float)($l['amount'] ?? 4500), 2); ?></td>
                                                            <td><span class="ff-badge ff-badge-info"><?php echo htmlspecialchars((string)($l['loan_status'] ?: $l['request_status'])); ?></span></td>
                                                        </tr>
                                                    <?php endforeach; ?>
                                                <?php endif; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <?php include("footer.php"); ?>
</body>
</html>
