<?php
include("admin-session-header.php");

$requestType = (string)($_REQUEST['request_type'] ?? 'Allocated');
$allowedTypes = ['Allocated', 'Available', 'Inprocess / Request', 'Completed'];
if (!in_array($requestType, $allowedTypes, true)) {
    $requestType = 'Allocated';
}

$sql = "SELECT l.loan_id, l.batch_id, l.amount, l.loan_status, p.contact_name AS partner_name
        FROM loan l
        LEFT JOIN partner p ON p.partner_id = l.partner_id
        WHERE l.branch_id = ?";
if ($requestType === 'Available') {
    $sql .= " AND l.loan_status IN ('Sales', 'Re-Sales')";
} elseif ($requestType === 'Inprocess / Request') {
    $sql .= " AND (l.loan_status IN ('Requested', 'Sold') AND l.loan_id NOT IN (SELECT loan_id FROM loan_disbursed WHERE status = 'Paid'))";
} elseif ($requestType === 'Completed') {
    $sql .= " AND l.loan_status = 'Sold' AND l.loan_id IN (SELECT loan_id FROM loan_disbursed WHERE status = 'Paid')";
}
$sql .= " ORDER BY l.loan_id DESC LIMIT 150";

$loans = $db_class->fetchAllPrepared($sql, [$admin_branch_id]);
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
          <h1 style="margin:0; font-size:20px; font-weight:700; color:var(--ff-black);">Loan Pool — <?= htmlspecialchars($requestType) ?></h1>
          <div style="display:flex; gap:8px; flex-wrap:wrap;">
            <?php foreach ($allowedTypes as $tab): ?>
              <a href="loan-details.php?request_type=<?= urlencode($tab) ?>" class="ff-btn <?= $requestType === $tab ? 'ff-btn-brand' : 'ff-btn-outline' ?>" style="min-height:38px;"><?= htmlspecialchars($tab) ?></a>
            <?php endforeach; ?>
          </div>
        </div>

        <section class="ff-card">
          <?php if (count($loans) === 0): ?>
            <div class="ff-state ff-state-empty">No loans found for <?= htmlspecialchars($requestType) ?>.</div>
          <?php else: ?>
            <div class="ff-table-wrap">
              <table class="ff-table">
                <thead>
                  <tr><th>Loan ID</th><th>Batch ID</th><th>Partner</th><th>Unit Amount</th><th>Status</th></tr>
                </thead>
                <tbody>
                  <?php foreach ($loans as $l):
                      $sts = (string)$l['loan_status'];
                      $badge = in_array($sts, ['Sales', 'Re-Sales'], true) ? 'ff-badge-success' : ($sts === 'Requested' ? 'ff-badge-warning' : 'ff-badge-neutral');
                  ?>
                    <tr>
                      <td data-label="Loan ID">#<?= (int)$l['loan_id'] ?></td>
                      <td data-label="Batch ID">#<?= htmlspecialchars((string)$l['batch_id']) ?></td>
                      <td data-label="Partner"><?= htmlspecialchars((string)($l['partner_name'] ?? '-')) ?></td>
                      <td data-label="Unit Amount">₹<?= number_format((float)$l['amount'], 2) ?></td>
                      <td data-label="Status"><span class="ff-badge <?= $badge ?>"><?= htmlspecialchars($sts) ?></span></td>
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
