<?php
include("admin-session-header.php");

$customer_id = trim((string)($_REQUEST["customer_id"] ?? ''));
$customer_idErr = '';
$formErr = '';

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    if (empty($_POST["customer_id"])) {
        $customer_idErr = "Choose a customer";
    } else {
        $customer_id = $validation_class->test_input(trim($_POST["customer_id"]));
    }

    if ($customer_idErr === '') {
        $timezone = new DateTimeZone("Asia/Kolkata");
        $now = new DateTime("now", $timezone);
        $t = $now->format('H:i:s');
        $d = $now->format('Y-m-d');
        $lat = trim((string)($_COOKIE["lat"] ?? ''));
        $long = trim((string)($_COOKIE["long"] ?? ''));

        try {
            $custCheck = $db_class->fetchOnePrepared(
                "SELECT customer_id FROM customer WHERE customer_id = ? AND branch_id = ? AND active_sts = 'Y' AND deleted_at IS NULL LIMIT 1",
                [(int)$customer_id, $agent_branch_id]
            );
            if ($custCheck === null) {
                $formErr = "Selected customer is not active in your branch.";
            } else {
                $db_class->beginTransaction();

                $loanRow = $db_class->fetchOnePrepared(
                    "SELECT loan_id FROM loan WHERE branch_id = ? AND (loan_status = 'Sales' OR loan_status = 'Re-Sales') ORDER BY loan_id ASC LIMIT 1 FOR UPDATE",
                    [$agent_branch_id]
                );

                if (!$loanRow) {
                    $db_class->rollBack();
                    $formErr = "No available loan slots in your branch right now. Please ask a Partner or Admin to add a deposit.";
                } else {
                    $loan_id = (int)$loanRow['loan_id'];

                    $db_class->prepareAndExecute(
                        "INSERT INTO loan_request (loan_id, customer_id, requested_by, requested_by_id, requested_date, requested_time, request_status, status_by, status_by_id, status_date, status_time, reason, latitude, longitude, branch_id)
                         VALUES (?, ?, ?, ?, ?, ?, 'Requested', '', 0, ?, ?, '', ?, ?, ?)",
                        [$loan_id, (int)$customer_id, $utype, $uid, $d, $t, $d, $t, $lat, $long, $agent_branch_id]
                    );

                    $db_class->prepareAndExecute(
                        "UPDATE loan SET loan_status = 'Requested' WHERE loan_id = ?",
                        [$loan_id]
                    );

                    $db_class->commit();
                    header("Location: loan.php?r=1&status=" . urlencode("Loan request submitted (Slot #" . $loan_id . ")"));
                    exit();
                }
            }
        } catch (Throwable $e) {
            if ($db_class->getPdo()->inTransaction()) {
                $db_class->rollBack();
            }
            error_log("Agent request-loan failed: " . $e->getMessage());
            $formErr = "Could not submit loan request. Please try again.";
        }
    }
}

$customers = $db_class->fetchAllPrepared(
    "SELECT customer_id, name, mobileno FROM customer WHERE branch_id = ? AND active_sts = 'Y' AND deleted_at IS NULL ORDER BY customer_id DESC",
    [$agent_branch_id]
);

$slotCounts = $db_class->fetchOnePrepared(
    "SELECT
        SUM(CASE WHEN loan_status IN ('Sales', 'Re-Sales') THEN 1 ELSE 0 END) AS available_slots,
        SUM(CASE WHEN loan_status = 'Requested' THEN 1 ELSE 0 END) AS requested_slots
     FROM loan WHERE branch_id = ?",
    [$agent_branch_id]
);
$availableSlots = (int)($slotCounts['available_slots'] ?? 0);
$requestedSlots = (int)($slotCounts['requested_slots'] ?? 0);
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
                        <div class="ff-center-wrap" style="max-width: 760px; margin: 0 auto;">
                            <div class="ff-page-head">
                                <div>
                                    <h1>Request Loan</h1>
                                    <p>Submit a new loan request from your branch loan pool</p>
                                </div>
                                <a href="loan.php" class="ff-btn ff-btn-outline ff-btn-sm">
                                    <i class="fe fe-arrow-left"></i> My Loans
                                </a>
                            </div>

                            <?php if ($formErr !== ''): ?>
                                <div class="ff-state-error mb-3">
                                    <i class="fe fe-alert-circle"></i> <?php echo htmlspecialchars($formErr); ?>
                                </div>
                            <?php endif; ?>

                            <div class="ff-grid-2 mb-3">
                                <div class="ff-card" style="padding: 18px 20px;">
                                    <div class="text-muted small fw-semibold">Available Branch Loan Slots</div>
                                    <div class="fs-2 fw-bold text-success mt-1"><?php echo $availableSlots; ?></div>
                                </div>
                                <div class="ff-card" style="padding: 18px 20px;">
                                    <div class="text-muted small fw-semibold">Pending Requested Slots</div>
                                    <div class="fs-2 fw-bold text-warning mt-1"><?php echo $requestedSlots; ?></div>
                                </div>
                            </div>

                            <div class="ff-card">
                                <div class="ff-card-header">
                                    <h3 class="ff-card-title">New Loan Request</h3>
                                </div>
                                <form method="post" action="request-loan.php">
                                    <div class="form-group mb-3">
                                        <label class="form-label fw-semibold">Select Customer <span class="text-danger">*</span></label>
                                        <select class="form-control form-select" name="customer_id" required>
                                            <option value="">Choose Customer</option>
                                            <?php foreach ($customers as $c): ?>
                                                <option value="<?php echo (int)$c['customer_id']; ?>" <?php echo ((string)$c['customer_id'] === (string)$customer_id) ? 'selected' : ''; ?>>
                                                    <?php echo htmlspecialchars($c['name'] . ' — ' . $c['mobileno']); ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                        <?php if ($customer_idErr !== ''): ?><span class="text-danger small"><?php echo htmlspecialchars($customer_idErr); ?></span><?php endif; ?>
                                    </div>

                                    <div class="alert alert-light border small text-muted mb-3">
                                        <i class="fe fe-info me-1"></i> Standard loan amount is <strong>Rs. 4,500</strong> per slot. The next available slot in your branch will be assigned automatically on submission.
                                    </div>

                                    <div class="d-flex justify-content-end gap-2 mt-4">
                                        <a href="loan.php" class="ff-btn ff-btn-outline">Cancel</a>
                                        <button type="submit" class="ff-btn ff-btn-brand" <?php echo $availableSlots <= 0 ? 'disabled' : ''; ?>>
                                            <i class="fe fe-send"></i> Submit Loan Request
                                        </button>
                                    </div>
                                </form>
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
