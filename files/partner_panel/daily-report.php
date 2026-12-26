<?php
include("admin-session-header.php");

$agent = trim((string)($_REQUEST["agent"] ?? ''));
$fd = trim((string)($_REQUEST["fd"] ?? date('Y-m-d')));
$td = trim((string)($_REQUEST["td"] ?? date('Y-m-d')));

$agentErr = '';
$fdErr = '';
$tdErr = '';

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $agent = trim((string)($_POST["agent"] ?? ''));

    if (empty($_POST["fd"])) {
        $fdErr = "Choose From Date";
    } else {
        $fd = $validation_class->test_input(trim($_POST["fd"]));
    }

    if (empty($_POST["td"])) {
        $tdErr = "Choose To Date";
    } else {
        $td = $validation_class->test_input(trim($_POST["td"]));
    }

    if ($fd !== '' && $td !== '' && $td < $fd) {
        $fdErr = "From Date cannot be after To Date";
        $tdErr = "To Date must be on or after From Date";
    }

    if ($agentErr === '' && $fdErr === '' && $tdErr === '') {
        header("Location: daily-report2.php?agent=" . urlencode($agent) . "&fd=" . urlencode($fd) . "&td=" . urlencode($td));
        exit();
    }
}

$partnerBranches = ff_partner_branch_ids($db_class, (int)$uid);
[$bScopeSql, $bScopeParams] = ff_branch_scope_clause('branch_id', false, $partnerBranches);
$agents = $db_class->fetchAllPrepared("SELECT agent_id, name FROM agent WHERE active_sts = 'Y' AND {$bScopeSql} ORDER BY agent_id DESC", $bScopeParams);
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
                        <div class="ff-center-wrap" style="max-width: 820px; margin: 0 auto;">
                            <div class="ff-page-head">
                                <div>
                                    <h1>Daily Collection Report</h1>
                                    <p>Filter collections by date range and optional field agent</p>
                                </div>
                                <a href="userwelcome.php" class="ff-btn ff-btn-outline ff-btn-sm">
                                    <i class="fe fe-arrow-left"></i> Dashboard
                                </a>
                            </div>

                            <?php if (isset($_GET['status']) && $_GET['status'] !== ''): ?>
                                <div class="ff-state-success mb-3">
                                    <i class="fe fe-check-circle"></i> <?php echo htmlspecialchars($_GET['status']); ?>
                                </div>
                            <?php endif; ?>

                            <div class="ff-card">
                                <div class="ff-card-header">
                                    <h3 class="ff-card-title">Report Filters</h3>
                                </div>
                                <form method="post" action="daily-report.php">
                                    <div class="ff-grid-3">
                                        <div class="form-group mb-3">
                                            <label class="form-label fw-semibold">From Date <span class="text-danger">*</span></label>
                                            <input type="date" class="form-control" name="fd" value="<?php echo htmlspecialchars($fd); ?>" required>
                                            <?php if ($fdErr !== ''): ?><span class="text-danger small"><?php echo htmlspecialchars($fdErr); ?></span><?php endif; ?>
                                        </div>

                                        <div class="form-group mb-3">
                                            <label class="form-label fw-semibold">To Date <span class="text-danger">*</span></label>
                                            <input type="date" class="form-control" name="td" value="<?php echo htmlspecialchars($td); ?>" required>
                                            <?php if ($tdErr !== ''): ?><span class="text-danger small"><?php echo htmlspecialchars($tdErr); ?></span><?php endif; ?>
                                        </div>

                                        <div class="form-group mb-3">
                                            <label class="form-label fw-semibold">Agent (Optional)</label>
                                            <select class="form-control form-select" name="agent">
                                                <option value="">All Agents</option>
                                                <?php foreach ($agents as $ag): ?>
                                                    <option value="<?php echo (int)$ag['agent_id']; ?>" <?php echo ((string)$ag['agent_id'] === (string)$agent) ? 'selected' : ''; ?>>
                                                        <?php echo htmlspecialchars($ag['name']); ?>
                                                    </option>
                                                <?php endforeach; ?>
                                            </select>
                                            <?php if ($agentErr !== ''): ?><span class="text-danger small"><?php echo htmlspecialchars($agentErr); ?></span><?php endif; ?>
                                        </div>
                                    </div>

                                    <div class="d-flex justify-content-end gap-2 mt-4">
                                        <a href="userwelcome.php" class="ff-btn ff-btn-outline">Cancel</a>
                                        <button type="submit" class="ff-btn ff-btn-primary">
                                            <i class="fe fe-search"></i> Search Report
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
