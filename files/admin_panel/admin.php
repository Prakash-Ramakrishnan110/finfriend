<?php
include("admin-session-header.php");
ff_require_super_admin($isSuperAdmin, $db_class, $utype, $uid);

$admins = $db_class->fetchAllPrepared(
    "SELECT admin_id, users_contact_name, users_login_username, users_contact_mobileno, users_email_id, users_type, users_active_sts
     FROM admin
     ORDER BY admin_id DESC"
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
          <h1 style="margin:0; font-size:20px; font-weight:700; color:var(--ff-black);">Admin Users</h1>
          <a href="add-admin.php" class="ff-btn ff-btn-brand">+ Add Admin</a>
        </div>

        <section class="ff-card">
          <?php if (count($admins) === 0): ?>
            <div class="ff-state ff-state-empty">No admin users found.</div>
          <?php else: ?>
            <div class="ff-table-wrap">
              <table class="ff-table">
                <thead>
                  <tr><th>ID</th><th>Name</th><th>Username</th><th>Mobile</th><th>Role</th><th>Status</th></tr>
                </thead>
                <tbody>
                  <?php foreach ($admins as $ad):
                      $isActive = ($ad['users_active_sts'] === 'Y');
                  ?>
                    <tr>
                      <td data-label="ID">#<?= (int)$ad['admin_id'] ?></td>
                      <td data-label="Name"><strong><?= htmlspecialchars((string)$ad['users_contact_name']) ?></strong></td>
                      <td data-label="Username"><?= htmlspecialchars((string)$ad['users_login_username']) ?></td>
                      <td data-label="Mobile"><?= htmlspecialchars((string)$ad['users_contact_mobileno']) ?></td>
                      <td data-label="Role"><?= htmlspecialchars((string)$ad['users_type']) ?></td>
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
