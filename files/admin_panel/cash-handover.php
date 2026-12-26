<?php
include("admin-session-header.php");
require_once("../library/audit_helper.php");

$msg = '';
$alertType = 'success';
$now = (new DateTime('now', new DateTimeZone('Asia/Kolkata')))->format('Y-m-d H:i:s');

if (isset($_GET['approve']) && (int)$_GET['approve'] > 0) {
    $hid = (int)$_GET['approve'];
    $hRow = $db_class->fetchOnePrepared("SELECT handover_id, branch_id FROM cash_handovers WHERE handover_id = ? LIMIT 1", [$hid]);
    if ($hRow === null || !ff_can_access_branch($db_class, $utype, (int)$uid, $admin_district_id, $isSuperAdmin, (int)$hRow['branch_id'])) {
        ff_deny_access($db_class, $utype, $uid, 'Cash handover belongs to another district.', 'cash_handovers', $hid);
    }
    $db_class->prepareAndExecute(
        "UPDATE cash_handovers SET status = 'Approved', approved_by_id = ?, approved_at = ? WHERE handover_id = ? AND status = 'Pending'",
        [$uid, $now, $hid]
    );
    ff_audit_log($db_class, $utype, (int)$uid, 'cash_handover_approved', 'cash_handovers', $hid, []);
    $msg = "Cash handover #{$hid} approved.";
} elseif (isset($_GET['reject']) && (int)$_GET['reject'] > 0) {
    $hid = (int)$_GET['reject'];
    $hRow = $db_class->fetchOnePrepared("SELECT handover_id, branch_id FROM cash_handovers WHERE handover_id = ? LIMIT 1", [$hid]);
    if ($hRow === null || !ff_can_access_branch($db_class, $utype, (int)$uid, $admin_district_id, $isSuperAdmin, (int)$hRow['branch_id'])) {
        ff_deny_access($db_class, $utype, $uid, 'Cash handover belongs to another district.', 'cash_handovers', $hid);
    }
    $db_class->prepareAndExecute(
        "UPDATE cash_handovers SET status = 'Rejected', approved_by_id = ?, approved_at = ? WHERE handover_id = ? AND status = 'Pending'",
        [$uid, $now, $hid]
    );
    ff_audit_log($db_class, $utype, (int)$uid, 'cash_handover_rejected', 'cash_handovers', $hid, []);
    $msg = "Cash handover #{$hid} rejected.";
    $alertType = 'error';
}

$filter = trim((string)($_GET['status_filter'] ?? 'All'));
[$where, $params] = ff_branch_scope_clause('ch.branch_id', $isSuperAdmin, $admin_district_branch_ids);
if (in_array($filter, ['Pending', 'Approved', 'Rejected'], true)) {
    $where .= " AND ch.status = ?";
    $params[] = $filter;
}

$rows = $db_class->fetchAllPrepared(
    "SELECT ch.*, a.name AS agent_name, a.mobileno AS agent_mobile, b.name AS branch_name
     FROM cash_handovers ch
     LEFT JOIN agent a ON a.agent_id = ch.agent_id
     LEFT JOIN branch b ON b.branch_id = ch.branch_id
     WHERE $where
     ORDER BY ch.handover_id DESC LIMIT 200",
    $params
);

[$statsWhere, $statsParams] = ff_branch_scope_clause('branch_id', $isSuperAdmin, $admin_district_branch_ids);
$statsSql = "SELECT
        COALESCE(SUM(CASE WHEN status = 'Pending' THEN amount ELSE 0 END), 0) AS pending_amt,
        COALESCE(SUM(CASE WHEN status = 'Approved' THEN amount ELSE 0 END), 0) AS approved_amt,
        SUM(CASE WHEN status = 'Pending' THEN 1 ELSE 0 END) AS pending_cnt
     FROM cash_handovers WHERE {$statsWhere}";
$stats = $db_class->fetchOnePrepared($statsSql, $statsParams);
?>
<!doctype html>
<html lang="en" dir="ltr">
<?php include("header.php"); ?>
<body class="app sidebar-mini ltr light-mode">
<div id="global-loader"><img src="../assets/images/loader.svg" class="loader-img" alt="Loader"></div>
<div class="page">
  <div class="page-main">
    <?php include("topbar.php"); ?>
    <?php include("sidebar.php"); ?>
    <div class="main-content app-content">
      <div class="container-fluid ff-center-wrap">
        <div class="ff-page-head">
          <div>
            <h1>Cash Handover &amp; Settlement</h1>
            <p>Approve or reject agent cash settlements against daily collections</p>
          </div>
          <div class="d-flex gap-2 flex-wrap">
            <?php foreach (['All', 'Pending', 'Approved', 'Rejected'] as $st): ?>
              <a href="cash-handover.php?status_filter=<?= urlencode($st) ?>" class="ff-btn ff-btn-sm <?= $filter === $st ? 'ff-btn-primary' : 'ff-btn-outline' ?>"><?= htmlspecialchars($st) ?></a>
            <?php endforeach; ?>
          </div>
        </div>

        <?php if ($msg !== ''): ?>
          <div class="<?= $alertType === 'error' ? 'ff-state-error' : 'ff-state-success' ?> mb-3"><?= htmlspecialchars($msg) ?></div>
        <?php endif; ?>

        <div class="ff-grid-3 mb-4">
          <div class="ff-card"><div class="ff-kpi-label">Pending Requests</div><div class="ff-kpi-value text-warning"><?= (int)($stats['pending_cnt'] ?? 0) ?></div></div>
          <div class="ff-card"><div class="ff-kpi-label">Pending Amount</div><div class="ff-kpi-value text-danger">&#8377;<?= number_format((float)($stats['pending_amt'] ?? 0), 2) ?></div></div>
          <div class="ff-card"><div class="ff-kpi-label">Total Approved Settled</div><div class="ff-kpi-value text-success">&#8377;<?= number_format((float)($stats['approved_amt'] ?? 0), 2) ?></div></div>
        </div>

        <div class="ff-card">
          <div class="ff-card-header"><h3 class="ff-card-title">Agent Handovers (<?= count($rows) ?>)</h3></div>
          <div class="ff-table-wrap">
            <table class="ff-table">
              <thead>
                <tr>
                  <th>Date</th>
                  <th>Agent</th>
                  <th>Branch</th>
                  <th class="text-end">Amount</th>
                  <th>Notes</th>
                  <th>Status</th>
                  <th class="text-end">Action</th>
                </tr>
              </thead>
              <tbody>
                <?php if (empty($rows)): ?>
                  <tr><td colspan="7" class="text-center text-muted py-4">No cash handovers found.</td></tr>
                <?php else: ?>
                  <?php foreach ($rows as $r):
                      $st = (string)$r['status'];
                      $badge = $st === 'Approved' ? 'ff-badge-success' : ($st === 'Rejected' ? 'ff-badge-danger' : 'ff-badge-warning');
                  ?>
                    <tr>
                      <td><?= htmlspecialchars((string)$r['handover_date']) ?></td>
                      <td>
                        <div class="fw-semibold"><?= htmlspecialchars((string)($r['agent_name'] ?? 'Agent')) ?></div>
                        <div class="small text-muted"><?= htmlspecialchars((string)($r['agent_mobile'] ?? '')) ?></div>
                      </td>
                      <td><?= htmlspecialchars((string)($r['branch_name'] ?? 'Main Branch')) ?></td>
                      <td class="text-end fw-bold">&#8377;<?= number_format((float)$r['amount'], 2) ?></td>
                      <td class="small text-muted"><?= htmlspecialchars((string)($r['notes'] ?: '-')) ?></td>
                      <td><span class="ff-badge <?= $badge ?>"><?= htmlspecialchars($st) ?></span></td>
                      <td class="text-end">
                        <?php if ($st === 'Pending'): ?>
                          <div class="d-inline-flex gap-2">
                            <a href="cash-handover.php?approve=<?= (int)$r['handover_id'] ?>" class="ff-btn ff-btn-success ff-btn-sm" onclick="return confirm('Approve this cash handover?');">Approve</a>
                            <a href="cash-handover.php?reject=<?= (int)$r['handover_id'] ?>" class="ff-btn ff-btn-outline ff-btn-sm" onclick="return confirm('Reject this cash handover?');">Reject</a>
                          </div>
                        <?php else: ?>
                          <span class="small text-muted"><?= htmlspecialchars((string)($r['approved_at'] ?? '')) ?></span>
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
  <?php include("footer.php"); ?>
</div>
</body>
</html>
