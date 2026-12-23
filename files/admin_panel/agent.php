<?php
include("admin-session-header.php");

$agents = $db_class->fetchAllPrepared(
    "SELECT agent_id, name, mobileno, email_id, username, active_sts
     FROM agent
     WHERE branch_id = ?
     ORDER BY agent_id DESC",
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
          <h1 style="margin:0; font-size:20px; font-weight:700; color:var(--ff-black);">Field Agents</h1>
          <a href="add-agent.php" class="ff-btn ff-btn-brand">+ Add Agent</a>
        </div>

        <section class="ff-card">
          <?php if (count($agents) === 0): ?>
            <div class="ff-state ff-state-empty">No agents found in this branch.</div>
          <?php else: ?>
            <div class="ff-table-wrap">
              <table class="ff-table">
                <thead>
                  <tr><th>ID</th><th>Name</th><th>Username</th><th>Mobile</th><th>Email</th><th>Status</th></tr>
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
