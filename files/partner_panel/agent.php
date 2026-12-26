<?php
include("admin-session-header.php");
ff_deny_access($db_class, $utype, (int)$uid, 'This page is not available for Partner accounts.');

$statusMsg = '';
$alertType = 'success';

if (isset($_GET['delete']) && $_GET['delete'] !== '') {
    $agInt = $db_class->resolveHashedId('agent', 'agent_id', (string)$_GET['delete']);
    if ($agInt > 0) $db_class->prepareAndExecute("UPDATE agent SET active_sts = 'N' WHERE agent_id = ?", [$agInt]);
    $statusMsg = "Agent deactivated.";
    $alertType = 'error';
} elseif (isset($_GET['act']) && $_GET['act'] !== '') {
    $agInt = $db_class->resolveHashedId('agent', 'agent_id', (string)$_GET['act']);
    if ($agInt > 0) $db_class->prepareAndExecute("UPDATE agent SET active_sts = 'Y' WHERE agent_id = ?", [$agInt]);
    $statusMsg = "Agent activated.";
} elseif (isset($_GET['status']) && $_GET['status'] !== '') {
    $statusMsg = (string)$_GET['status'];
}

$agents = $db_class->fetchAllPrepared(
    "SELECT a.agent_id, a.name, a.mobileno, a.email_id, a.address, a.username, a.active_sts, b.name AS branch_name
     FROM agent a
     LEFT JOIN branch b ON b.branch_id = a.branch_id
     ORDER BY a.agent_id DESC"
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
                                    <h1>Field Agents</h1>
                                    <p>View and manage branch field agents</p>
                                </div>
                                <a href="add-agent.php" class="ff-btn ff-btn-brand ff-btn-sm">
                                    <i class="fe fe-plus"></i> Add Agent
                                </a>
                            </div>

                            <?php if ($statusMsg !== ''): ?>
                                <div class="<?php echo $alertType === 'error' ? 'ff-state-error' : 'ff-state-success'; ?> mb-3">
                                    <i class="fe <?php echo $alertType === 'error' ? 'fe-alert-circle' : 'fe-check-circle'; ?>"></i>
                                    <?php echo htmlspecialchars($statusMsg); ?>
                                </div>
                            <?php endif; ?>

                            <div class="ff-card">
                                <div class="ff-card-header">
                                    <h3 class="ff-card-title">All Agents (<?php echo count($agents); ?>)</h3>
                                </div>
                                <div class="ff-table-wrap">
                                    <table class="ff-table">
                                        <thead>
                                            <tr>
                                                <th>Branch</th>
                                                <th>Name</th>
                                                <th>Mobile</th>
                                                <th>Email</th>
                                                <th>Username</th>
                                                <th>Status</th>
                                                <th class="text-end">Action</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php if (empty($agents)): ?>
                                                <tr><td colspan="7" class="text-center text-muted py-4">No agents found.</td></tr>
                                            <?php else: ?>
                                                <?php foreach ($agents as $ag):
                                                    $agHash = md5((string)$ag['agent_id']);
                                                    $isActive = ($ag['active_sts'] ?? '') === 'Y';
                                                ?>
                                                    <tr>
                                                        <td><?php echo htmlspecialchars((string)($ag['branch_name'] ?? '-')); ?></td>
                                                        <td class="fw-semibold"><?php echo htmlspecialchars((string)$ag['name']); ?></td>
                                                        <td><?php echo htmlspecialchars((string)$ag['mobileno']); ?></td>
                                                        <td><?php echo htmlspecialchars((string)$ag['email_id']); ?></td>
                                                        <td><?php echo htmlspecialchars((string)$ag['username']); ?></td>
                                                        <td>
                                                            <span class="ff-badge <?php echo $isActive ? 'ff-badge-success' : 'ff-badge-danger'; ?>">
                                                                <?php echo $isActive ? 'Active' : 'Inactive'; ?>
                                                            </span>
                                                        </td>
                                                        <td class="text-end">
                                                            <?php if ($isActive): ?>
                                                                <a href="agent.php?delete=<?php echo $agHash; ?>" class="ff-btn ff-btn-outline ff-btn-sm" onclick="return confirm('Deactivate this agent?');">Deactivate</a>
                                                            <?php else: ?>
                                                                <a href="agent.php?act=<?php echo $agHash; ?>" class="ff-btn ff-btn-success ff-btn-sm" onclick="return confirm('Activate this agent?');">Activate</a>
                                                            <?php endif; ?>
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
