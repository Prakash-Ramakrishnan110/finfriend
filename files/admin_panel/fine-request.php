<?php
include("admin-session-header.php");

$requestType = (string)($_REQUEST['request_type'] ?? 'Requested');
$allowedTypes = ['Requested', 'Approved', 'Rejected'];
if (!in_array($requestType, $allowedTypes, true)) {
    $requestType = 'Requested';
}

[$frScopeSql, $frScopeParams] = ff_branch_scope_clause('ls.branch_id', $isSuperAdmin, $admin_district_branch_ids);
$fines = $db_class->fetchAllPrepared(
    "SELECT ls.loan_schedule_id, ls.loan_due_date, ls.loan_due_amount, ls.fine_request_date, ls.fine_request_amount,
            ls.fine_approved_amount, ls.fine_request_status, c.name AS customer_name, c.mobileno, a.name AS agent_name
     FROM loan_schedule ls
     LEFT JOIN customer c ON c.customer_id = ls.customer_id
     LEFT JOIN agent a ON a.agent_id = ls.fine__request_by_id AND ls.fine_request_by = 'agent'
     WHERE {$frScopeSql} AND ls.fine_request_status = ?
     ORDER BY ls.loan_schedule_id DESC
     LIMIT 100",
    array_merge($frScopeParams, [$requestType])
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
      <div class="container-fluid" style="max-width:1360px;">
        <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px; margin-bottom:16px;">
          <h1 style="margin:0; font-size:20px; font-weight:700; color:var(--ff-black);">Fine Reduction Requests — <?= htmlspecialchars($requestType) ?></h1>
          <div style="display:flex; gap:8px; flex-wrap:wrap;">
            <?php foreach ($allowedTypes as $tab): ?>
              <a href="fine-request.php?request_type=<?= urlencode($tab) ?>" class="ff-btn <?= $requestType === $tab ? 'ff-btn-brand' : 'ff-btn-outline' ?>" style="min-height:38px;"><?= htmlspecialchars($tab) ?></a>
            <?php endforeach; ?>
          </div>
        </div>

        <section class="ff-card">
          <?php if (count($fines) === 0): ?>
            <div class="ff-state ff-state-empty">No <?= htmlspecialchars(strtolower($requestType)) ?> fine reduction requests.</div>
          <?php else: ?>
            <div class="ff-table-wrap">
              <table class="ff-table">
                <thead>
                  <tr><th>Req Date</th><th>Customer</th><th>Mobile</th><th>Agent</th><th>Due Date</th><th>Requested Amt</th><th>Status</th><th>Action</th></tr>
                </thead>
                <tbody>
                  <?php foreach ($fines as $f):
                      $badge = $requestType === 'Approved' ? 'ff-badge-success' : ($requestType === 'Rejected' ? 'ff-badge-danger' : 'ff-badge-warning');
                  ?>
                    <tr>
                      <td data-label="Req Date"><?= htmlspecialchars((string)($f['fine_request_date'] ?? '-')) ?></td>
                      <td data-label="Customer"><strong><?= htmlspecialchars((string)($f['customer_name'] ?? '-')) ?></strong></td>
                      <td data-label="Mobile"><?= htmlspecialchars((string)($f['mobileno'] ?? '-')) ?></td>
                      <td data-label="Agent"><?= htmlspecialchars((string)($f['agent_name'] ?? '-')) ?></td>
                      <td data-label="Due Date"><?= htmlspecialchars((string)$f['loan_due_date']) ?></td>
                      <td data-label="Requested Amt"><strong>₹<?= number_format((float)$f['fine_request_amount'], 2) ?></strong></td>
                      <td data-label="Status"><span class="ff-badge <?= $badge ?>"><?= htmlspecialchars($requestType) ?></span></td>
                      <td data-label="Action">
                        <a href="fine-request2.php?lrid=<?= md5((string)$f['loan_schedule_id']) ?>" class="ff-btn ff-btn-primary" style="min-height:34px; padding:4px 12px; font-size:13px;">Review</a>
                      </td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          <?php endif; ?>
        </section>
      </div>
    </div>
  </div>
  <?php include("footer.php"); ?>
</div>
</body>
</html>
