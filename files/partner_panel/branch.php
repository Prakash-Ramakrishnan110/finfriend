<?php
include("admin-session-header.php");

$branches = $db_class->fetchAllPrepared(
    "SELECT b.branch_id, b.name, b.outlet_code, b.mobileno, b.address, b.active_sts, d.name AS district_name
     FROM branch b
     LEFT JOIN districts d ON d.district_id = b.district_id
     WHERE b.partner_id = ? OR (b.created_by = 'partner' AND b.created_by_id = ?)
     ORDER BY d.name ASC, b.branch_id DESC",
    [(int)$uid, (int)$uid]
);
?>
<!doctype html>
<html lang="en" dir="ltr">
<?php include("header.php"); ?>
<body class="app sidebar-mini ltr light-mode">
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
                                    <h1>My Districts (View Only)</h1>
                                    <p>Districts assigned to your Partner account (managed by Super Admin)</p>
                                </div>
                            </div>

                            <div class="ff-card">
                                <div class="ff-card-header">
                                    <h3 class="ff-card-title">Assigned Districts (<?php echo count($branches); ?>)</h3>
                                </div>
                                <div class="ff-table-wrap">
                                    <table class="ff-table">
                                        <thead>
                                            <tr>
                                                <th>District</th>
                                                <th>Code</th>
                                                <th>Phone</th>
                                                <th>Address</th>
                                                <th>Status</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php if (empty($branches)): ?>
                                                <tr><td colspan="5" class="text-center text-muted py-4">No districts assigned yet.</td></tr>
                                            <?php else: ?>
                                                <?php foreach ($branches as $b):
                                                    $isActive = ($b['active_sts'] ?? '') === 'Y';
                                                ?>
                                                    <tr>
                                                        <td data-label="District" class="fw-semibold"><?php echo htmlspecialchars((string)($b['district_name'] ?: $b['name'])); ?></td>
                                                        <td data-label="Code"><?php echo htmlspecialchars((string)($b['outlet_code'] ?: '-')); ?></td>
                                                        <td data-label="Phone"><?php echo htmlspecialchars((string)$b['mobileno']); ?></td>
                                                        <td data-label="Address"><?php echo htmlspecialchars((string)$b['address']); ?></td>
                                                        <td data-label="Status">
                                                            <span class="ff-badge <?php echo $isActive ? 'ff-badge-success' : 'ff-badge-danger'; ?>">
                                                                <?php echo $isActive ? 'Active' : 'Disabled'; ?>
                                                            </span>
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
