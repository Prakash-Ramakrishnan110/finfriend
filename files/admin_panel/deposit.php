<?php
include("admin-session-header.php");

$statusMsg = '';
$alertType = 'success';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$isSuperAdmin) {
        ff_deny_access($db_class, $utype, (int)$uid, 'Only Super Admin can delete deposits.', 'partner_investment', 0);
    }
    if (!ff_verify_csrf()) {
        $statusMsg = 'Invalid or expired form token. Please refresh and try again.';
        $alertType = 'danger';
    } elseif (isset($_POST['delete_deposit_id'])) {
        $depId = (int)$_POST['delete_deposit_id'];
        $depRow = $db_class->fetchOnePrepared(
            "SELECT partner_investment_id, partner_id, amount, batch_id FROM partner_investment WHERE partner_investment_id = ? LIMIT 1",
            [$depId]
        );
        if ($depRow === null) {
            $statusMsg = 'Deposit record not found.';
            $alertType = 'danger';
        } else {
            $db_class->prepareAndExecute("DELETE FROM partner_investment WHERE partner_investment_id = ?", [$depId]);
            ff_audit_log($db_class, $utype, (int)$uid, 'partner_deposit_deleted', 'partner_investment', $depId, [
                'partner_id' => (int)$depRow['partner_id'],
                'amount' => (string)$depRow['amount'],
                'batch_id' => (string)$depRow['batch_id'],
            ]);
            $statusMsg = 'Deposit #' . htmlspecialchars((string)$depRow['batch_id']) . ' deleted.';
        }
    } elseif (isset($_POST['clear_all_deposits'])) {
        $confirmText = trim((string)($_POST['confirm_text'] ?? ''));
        $password = (string)($_POST['super_admin_password'] ?? '');
        $actor = $db_class->fetchOnePrepared(
            "SELECT admin_id, users_login_password, users_type, users_active_sts FROM admin WHERE admin_id = ? LIMIT 1",
            [(int)$uid]
        );
        if ($confirmText !== 'DELETE ALL') {
            $statusMsg = 'Please type DELETE ALL exactly to confirm.';
            $alertType = 'danger';
        } elseif ($actor === null || strcasecmp((string)$actor['users_type'], 'Super Admin') !== 0 || $actor['users_active_sts'] !== 'Y' || $password === '' || !DatabaseClass::verifyPassword($password, (string)$actor['users_login_password'])) {
            $statusMsg = 'Incorrect Super Admin password.';
            $alertType = 'danger';
        } else {
            $db_class->prepareAndExecute("DELETE FROM partner_investment", []);
            ff_audit_log($db_class, $utype, (int)$uid, 'clear_all_partner_deposits', 'partner_investment', 0, []);
            $statusMsg = 'All partner deposits were deleted.';
        }
    }
}

[$depScopeSql, $depScopeParams] = ff_branch_scope_clause('pi.branch_id', $isSuperAdmin, $admin_district_branch_ids);
$deposits = $db_class->fetchAllPrepared(
    "SELECT pi.partner_investment_id, pi.batch_id, pi.amount, pi.no_loans, pi.deposit_method, pi.status,
            p.contact_name AS partner_name, b.name AS branch_name
     FROM partner_investment pi
     LEFT JOIN partner p ON p.partner_id = pi.partner_id
     LEFT JOIN branch b ON b.branch_id = pi.branch_id
     WHERE {$depScopeSql}
     ORDER BY pi.partner_investment_id DESC
     LIMIT 100",
    $depScopeParams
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

        <?php if ($statusMsg !== ''): ?>
          <div class="ff-state <?= $alertType === 'danger' ? 'ff-state-danger' : 'ff-state-success' ?>" style="margin-bottom:16px;">
            <?= htmlspecialchars($statusMsg) ?>
          </div>
        <?php endif; ?>

        <section class="ff-card">
          <?php if (count($deposits) === 0): ?>
            <div class="ff-state ff-state-empty">No partner deposits found.</div>
          <?php else: ?>
            <div class="ff-table-wrap">
              <table class="ff-table">
                <thead>
                  <tr><th>Batch ID</th><th>Partner</th><th>Branch</th><th>Method</th><th>Loan Slots</th><th>Amount</th><th>Status</th><?php if ($isSuperAdmin): ?><th>Actions</th><?php endif; ?></tr>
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
                      <?php if ($isSuperAdmin): ?>
                        <td data-label="Actions">
                          <form method="post" action="" style="display:inline;" onsubmit="return confirm('Delete this deposit permanently?');">
                            <?= ff_csrf_field() ?>
                            <input type="hidden" name="delete_deposit_id" value="<?= (int)$d['partner_investment_id'] ?>">
                            <button type="submit" class="ff-btn ff-btn-outline ff-btn-sm" style="color:var(--ff-danger);">Delete</button>
                          </form>
                        </td>
                      <?php endif; ?>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          <?php endif; ?>
        </section>

        <?php if ($isSuperAdmin && count($deposits) > 0): ?>
          <section class="ff-card" style="margin-top:20px; border-left:4px solid var(--ff-danger);">
            <h2 style="margin:0 0 6px 0; font-size:16px; font-weight:700; color:var(--ff-danger);">Danger Zone: Clear All Partner Deposits</h2>
            <p style="margin:0 0 14px 0; font-size:13px; color:var(--ff-muted);">
              Permanently deletes all partner deposit records.
            </p>
            <form method="post" action="" style="display:flex; gap:10px; flex-wrap:wrap; align-items:flex-end;" onsubmit="return confirm('Are you sure? This will permanently delete all partner deposits.');">
              <?= ff_csrf_field() ?>
              <input type="hidden" name="clear_all_deposits" value="1">
              <div style="flex:1; min-width:200px;">
                <label style="display:block; font-size:12px; font-weight:600; margin-bottom:4px;">Super Admin Password</label>
                <input type="password" name="super_admin_password" class="form-control" placeholder="Enter your password" required>
              </div>
              <div style="flex:1; min-width:180px;">
                <label style="display:block; font-size:12px; font-weight:600; margin-bottom:4px;">Type <code>DELETE ALL</code> to confirm</label>
                <input type="text" name="confirm_text" class="form-control" placeholder="DELETE ALL" required>
              </div>
              <button type="submit" class="ff-btn ff-btn-danger">Clear All Deposits</button>
            </form>
          </section>
        <?php endif; ?>
      </div>
    </div>
  </div>
  <?php include("footer.php"); ?>
</div>
</body>
</html>
