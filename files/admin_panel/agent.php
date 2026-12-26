<?php
include("admin-session-header.php");
require_once("../library/password_reset_helper.php");
require_once("../library/account_delete_helper.php");

[$agScopeSql, $agScopeParams] = ff_branch_scope_clause('branch_id', $isSuperAdmin, $admin_district_branch_ids);

$resetLink = '';
$resetAgentName = '';
$statusMsg = '';
$alertType = 'success';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_agent_id'])) {
    if (!ff_verify_csrf()) {
        $statusMsg = 'Invalid or expired form token. Please refresh and try again.';
        $alertType = 'danger';
    } else {
        $res = ff_delete_or_deactivate_account($db_class, 'agent', (int)$_POST['delete_agent_id'], (int)$uid, $isSuperAdmin);
        $statusMsg = $res['message'];
        $alertType = $res['ok'] ? 'success' : 'danger';
    }
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reset_agent_id'])) {
    $aid = (int)$_POST['reset_agent_id'];
    $agRow = $db_class->fetchOnePrepared("SELECT agent_id, name, branch_id FROM agent WHERE agent_id = ? LIMIT 1", [$aid]);
    if ($agRow !== null && ff_can_access_branch($db_class, $utype, (int)$uid, $admin_district_id, $isSuperAdmin, (int)$agRow['branch_id'])) {
        $tok = ff_create_password_reset_token($db_class, 'agent', (int)$agRow['agent_id'], $utype, (int)$uid);
        $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
        $host = (string)($_SERVER['HTTP_HOST'] ?? 'devasena.fusionengine.in');
        $resetLink = $scheme . '://' . $host . '/agent_app/reset-password.php?token=' . urlencode($tok);
        $resetAgentName = (string)$agRow['name'];
    }
}

$agents = $db_class->fetchAllPrepared(
    "SELECT agent_id, name, mobileno, email_id, username, active_sts
     FROM agent
     WHERE {$agScopeSql}
     ORDER BY agent_id DESC",
    $agScopeParams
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
          <h1 style="margin:0; font-size:20px; font-weight:700; color:var(--ff-black);">Field Agents</h1>
          <a href="add-agent.php" class="ff-btn ff-btn-brand">+ Add Agent</a>
        </div>

        <?php if ($statusMsg !== ''): ?>
          <div class="ff-state <?= $alertType === 'danger' ? 'ff-state-danger' : 'ff-state-success' ?>" style="margin-bottom:16px;">
            <?= htmlspecialchars($statusMsg) ?>
          </div>
        <?php endif; ?>

        <?php if ($resetLink !== ''): ?>
          <div class="ff-state ff-state-success" style="margin-bottom:16px;">
            <strong>15-Minute Reset Link for <?= htmlspecialchars($resetAgentName) ?>:</strong>
            <div style="margin-top:8px; display:flex; gap:8px; flex-wrap:wrap; align-items:center;">
              <input type="text" readonly value="<?= htmlspecialchars($resetLink) ?>" id="ffResetUrl" class="form-control" style="flex:1; min-width:220px;" onclick="this.select();">
              <button type="button" class="ff-btn ff-btn-primary ff-btn-sm" onclick="navigator.clipboard.writeText(document.getElementById('ffResetUrl').value); this.textContent='Copied!';">Copy Link</button>
            </div>
            <div style="font-size:12px; margin-top:6px;">Send this single-use link to the agent on WhatsApp. It expires in 15 minutes.</div>
          </div>
        <?php endif; ?>

        <section class="ff-card">
          <?php if (count($agents) === 0): ?>
            <div class="ff-state ff-state-empty">No agents found in this branch.</div>
          <?php else: ?>
            <div class="ff-table-wrap">
              <table class="ff-table">
                <thead>
                  <tr><th>ID</th><th>Name</th><th>Username</th><th>Mobile</th><th>Email</th><th>Status</th><th>Actions</th></tr>
                </thead>
                <tbody>
                  <?php foreach ($agents as $ag):
                      $isActive = ($ag['active_sts'] === 'Y');
                  ?>
                    <tr>
                      <td data-label="ID">#<?= (int)$ag['agent_id'] ?></td>
                      <td data-label="Name"><strong><?= htmlspecialchars((string)$ag['name']) ?></strong></td>
                      <td data-label="Username"><?= htmlspecialchars((string)$ag['username']) ?></td>
                      <td data-label="Mobile"><?= htmlspecialchars((string)$ag['mobileno']) ?></td>
                      <td data-label="Email"><?= htmlspecialchars((string)($ag['email_id'] ?: '-')) ?></td>
                      <td data-label="Status">
                        <span class="ff-badge <?= $isActive ? 'ff-badge-success' : 'ff-badge-danger' ?>">
                          <?= $isActive ? 'Active' : 'Inactive' ?>
                        </span>
                      </td>
                      <td data-label="Actions">
                        <form method="post" action="" style="display:inline;">
                          <input type="hidden" name="reset_agent_id" value="<?= (int)$ag['agent_id'] ?>">
                          <button type="submit" class="ff-btn ff-btn-outline ff-btn-sm">Reset Password</button>
                        </form>
                        <?php if ($isSuperAdmin): ?>
                          <form method="post" action="" style="display:inline; margin-left:6px;" onsubmit="return confirm('Delete this agent? If they have loan or collection history, they will be deactivated instead.');">
                            <?= ff_csrf_field() ?>
                            <input type="hidden" name="delete_agent_id" value="<?= (int)$ag['agent_id'] ?>">
                            <button type="submit" class="ff-btn ff-btn-outline ff-btn-sm" style="color:var(--ff-danger);">Delete</button>
                          </form>
                        <?php endif; ?>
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
