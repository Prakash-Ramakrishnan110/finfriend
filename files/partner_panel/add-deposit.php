<?php
include("admin-session-header.php");
require_once(__DIR__ . "/../library/LoanCalculator.php");

$dep_date = date('Y-m-d');
$dep_amount = '';
$no_loan = '';
$dep_method = 'Cash';
$branch_id = '';

$dep_dateErr = '';
$dep_amountErr = '';
$no_loanErr = '';
$dep_methodErr = '';
$branch_idErr = '';
$formErr = '';

$unitAmount = (int)LoanCalculator::DEFAULT_UNIT_AMOUNT;

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    if (empty($_POST["dep_date"])) {
        $dep_dateErr = "Choose deposit date";
    } else {
        $dep_date = $validation_class->test_input(trim($_POST["dep_date"]));
    }

    if (empty($_POST["dep_amount"])) {
        $dep_amountErr = "Enter the deposit amount";
    } else {
        $dep_amount = $validation_class->test_input(trim($_POST["dep_amount"]));
        if (!preg_match("/^[0-9]+$/", $dep_amount)) {
            $dep_amountErr = "Only digits allowed";
        } elseif (((int)$dep_amount) < $unitAmount || (((int)$dep_amount) % $unitAmount) !== 0) {
            $dep_amountErr = "Deposit amount must be a multiple of Rs. " . number_format($unitAmount);
        } else {
            $no_loan = (string)LoanCalculator::calculateLoanPoolCount((float)$dep_amount);
        }
    }

    if (empty($_POST["dep_method"])) {
        $dep_methodErr = "Choose deposit method";
    } else {
        $dep_method = $validation_class->test_input(trim($_POST["dep_method"]));
    }

    if (empty($_POST["branch_id"])) {
        $branch_idErr = "Choose a branch";
    } else {
        $branch_id = $validation_class->test_input(trim($_POST["branch_id"]));
    }

    if ($dep_dateErr === '' && $dep_amountErr === '' && $no_loanErr === '' && $dep_methodErr === '' && $branch_idErr === '') {
        $timezone = new DateTimeZone("Asia/Kolkata");
        $date = new DateTime("now", $timezone);
        $t = $date->format('H:i:s A');
        $d = $date->format("Y/m/d");
        $loanCount = (int)$no_loan;

        try {
            $db_class->beginTransaction();

            $db_class->prepareAndExecute(
                "INSERT INTO partner_investment (partner_id, batch_id, amount, no_loans, deposit_method, status, created_date, created_time, created_by, created_by_id, branch_id)
                 VALUES (?, '', ?, ?, ?, 'Y', ?, ?, ?, ?, ?)",
                [$uid, $dep_amount, $loanCount, $dep_method, $d, $t, $utype, $uid, $branch_id]
            );
            $lid = $db_class->lastInsertId();

            $db_class->prepareAndExecute(
                "UPDATE partner_investment SET batch_id = ? WHERE partner_investment_id = ?",
                [$lid, $lid]
            );

            for ($i = 0; $i < $loanCount; $i++) {
                $db_class->prepareAndExecute(
                    "INSERT INTO loan (partner_id, batch_id, amount, loan_status, active_status, created_date, created_time, created_by, created_by_id, branch_id)
                     VALUES (?, ?, ?, 'Sales', 'Y', ?, ?, ?, ?, ?)",
                    [$uid, $lid, (string)$unitAmount, $d, $t, $utype, $uid, $branch_id]
                );
            }

            $db_class->commit();
            header("Location: deposit.php?status=" . urlencode("Deposit Created - Rs. " . number_format((float)$dep_amount)));
            exit();
        } catch (Throwable $e) {
            $db_class->rollBack();
            $formErr = "Could not create deposit. Please try again.";
        }
    }
}

$branches = $db_class->fetchAllPrepared("SELECT branch_id, name FROM branch WHERE active_sts = 'Y' ORDER BY branch_id DESC");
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
                                    <h1>Create Deposit</h1>
                                    <p>Fund a branch loan pool (1 loan unit = Rs. <?php echo number_format($unitAmount); ?>)</p>
                                </div>
                                <a href="deposit.php" class="ff-btn ff-btn-outline ff-btn-sm">
                                    <i class="fe fe-arrow-left"></i> Back to Deposits
                                </a>
                            </div>

                            <?php if ($formErr !== ''): ?>
                                <div class="ff-state-error mb-3">
                                    <i class="fe fe-alert-circle"></i> <?php echo htmlspecialchars($formErr); ?>
                                </div>
                            <?php endif; ?>

                            <div class="ff-card">
                                <div class="ff-card-header">
                                    <h3 class="ff-card-title">Deposit Details</h3>
                                </div>
                                <form method="post" action="add-deposit.php">
                                    <div class="ff-grid-2">
                                        <div class="form-group mb-3">
                                            <label class="form-label fw-semibold">Deposit Date <span class="text-danger">*</span></label>
                                            <input type="date" class="form-control" name="dep_date" value="<?php echo htmlspecialchars($dep_date); ?>" required>
                                            <?php if ($dep_dateErr !== ''): ?><span class="text-danger small"><?php echo htmlspecialchars($dep_dateErr); ?></span><?php endif; ?>
                                        </div>

                                        <div class="form-group mb-3">
                                            <label class="form-label fw-semibold">Deposit Method <span class="text-danger">*</span></label>
                                            <select class="form-control form-select" name="dep_method" required>
                                                <option value="Cash" <?php echo $dep_method === 'Cash' ? 'selected' : ''; ?>>Cash</option>
                                                <option value="Online" <?php echo $dep_method === 'Online' ? 'selected' : ''; ?>>Online / Bank Transfer</option>
                                            </select>
                                            <?php if ($dep_methodErr !== ''): ?><span class="text-danger small"><?php echo htmlspecialchars($dep_methodErr); ?></span><?php endif; ?>
                                        </div>
                                    </div>

                                    <div class="ff-grid-2">
                                        <div class="form-group mb-3">
                                            <label class="form-label fw-semibold">Deposit Amount (Rs.) <span class="text-danger">*</span></label>
                                            <input type="number" step="<?php echo $unitAmount; ?>" min="<?php echo $unitAmount; ?>" class="form-control" name="dep_amount" id="dep_amount" value="<?php echo htmlspecialchars($dep_amount); ?>" placeholder="Multiples of <?php echo $unitAmount; ?>" oninput="loan_amount_val(this.value)" required>
                                            <div class="form-text">Must be a multiple of Rs. <?php echo number_format($unitAmount); ?></div>
                                            <?php if ($dep_amountErr !== ''): ?><span class="text-danger small d-block"><?php echo htmlspecialchars($dep_amountErr); ?></span><?php endif; ?>
                                        </div>

                                        <div class="form-group mb-3">
                                            <label class="form-label fw-semibold">No. of Loans</label>
                                            <input type="text" class="form-control bg-light" name="no_loan" id="no_loan" value="<?php echo htmlspecialchars($no_loan); ?>" placeholder="Auto-calculated" readonly>
                                            <?php if ($no_loanErr !== ''): ?><span class="text-danger small"><?php echo htmlspecialchars($no_loanErr); ?></span><?php endif; ?>
                                        </div>
                                    </div>

                                    <div class="form-group mb-3">
                                        <label class="form-label fw-semibold">Target Branch <span class="text-danger">*</span></label>
                                        <select class="form-control form-select" name="branch_id" required>
                                            <option value="">Choose Branch</option>
                                            <?php foreach ($branches as $b): ?>
                                                <option value="<?php echo (int)$b['branch_id']; ?>" <?php echo ((string)$b['branch_id'] === (string)$branch_id) ? 'selected' : ''; ?>>
                                                    <?php echo htmlspecialchars($b['name']); ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                        <?php if ($branch_idErr !== ''): ?><span class="text-danger small"><?php echo htmlspecialchars($branch_idErr); ?></span><?php endif; ?>
                                    </div>

                                    <div class="d-flex justify-content-end gap-2 mt-4">
                                        <a href="deposit.php" class="ff-btn ff-btn-outline">Cancel</a>
                                        <button type="submit" class="ff-btn ff-btn-brand">
                                            <i class="fe fe-plus-circle"></i> Create Deposit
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

    <script>
    function loan_amount_val(amount) {
        var unit = <?php echo $unitAmount; ?>;
        var num = parseInt(amount, 10);
        var amountEl = document.getElementById("dep_amount");
        var loansEl = document.getElementById("no_loan");
        if (!num || num < unit || (num % unit) !== 0) {
            amountEl.style.color = "#FD1717";
            loansEl.value = "0";
        } else {
            amountEl.style.color = "#111111";
            loansEl.value = String(num / unit);
        }
    }
    </script>

    <?php include("footer.php"); ?>
</body>
</html>
