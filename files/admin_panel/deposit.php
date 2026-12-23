<?php
include("admin-session-header.php");

$deposits = $db_class->fetchAllPrepared(
    "SELECT pi.partner_investment_id, pi.batch_id, pi.amount, pi.no_loans, pi.deposit_method, pi.status,
            p.contact_name AS partner_name, b.name AS branch_name
     FROM partner_investment pi
     LEFT JOIN partner p ON p.partner_id = pi.partner_id
     LEFT JOIN branch b ON b.branch_id = pi.branch_id
     WHERE pi.branch_id = ?
     ORDER BY pi.partner_investment_id DESC
     LIMIT 100",
    [$admin_branch_id]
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
          <h1 style="margin:0; font-size:20px; font-weight:700; color:var(--ff-black);">Funds &amp; Partner Deposits</h1>
          <a href="add-deposit.php" class="ff-btn ff-btn-brand">+ Add Deposit</a>
        </div>

        <section class="ff-card">
          <?php if (count($deposits) === 0): ?>
            <div class="ff-state ff-state-empty">No partner deposits found in this branch.</div>
          <?php else: ?>
            <div class="ff-table-wrap">
              <table class="ff-table">
                <thead>
                  <tr><th>Batch ID</th><th>Partner</th><th>Branch</th><th>Method</th><th>Loan Slots</th><th>Amount</th><th>Status</th></tr>
                </thead>
                <tbody>
                  <?php foreach ($deposits as $d): ?>
                    <tr>
                      <td data-label="Batch ID">#<?= htmlspecialchars((string)$d['batch_id']) ?></td>
                      <td data-label="Partner"><strong><?= htmlspecialchars((string)($d['partner_name'] ?? '-')) ?></strong></td>
                      <td data-label="Branch"><?= htmlspecialchars((string)($d['branch_name'] ?? '-')) ?></td>
                      <td data-label="Method"><?= htmlspecialchars((string)($d['deposit_method'] ?? '-')) ?></td>
                      <td data-label="Loan Slots"><?= (int)$d['no_loans'] ?></td>
                      <td data-label="Amount"><strong>₹<?= number_format((float)$d['amount'], 2) ?></strong></td>
                      <td data-label="Status"><span class="ff-badge ff-badge-success"><?= htmlspecialchars((string)($d['status'] ?: 'Active')) ?></span></td>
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
