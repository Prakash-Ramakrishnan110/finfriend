<?php
include("admin-session-header.php");
ff_require_super_admin($isSuperAdmin, $db_class, $utype, $uid);
require_once("../library/account_delete_helper.php");

$statusMsg = '';
$alertType = 'success';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!ff_verify_csrf()) {
        $statusMsg = 'Invalid or expired form token. Please refresh and try again.';
        $alertType = 'danger';
    } elseif (isset($_POST['delete_admin_id'])) {
        $res = ff_delete_or_deactivate_account($db_class, 'admin', (int)$_POST['delete_admin_id'], (int)$uid, $isSuperAdmin);
        $statusMsg = $res['message'];
        $alertType = $res['ok'] ? 'success' : 'danger';
    }
}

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

        <?php if ($statusMsg !== ''): ?>
          <div class="ff-state <?= $alertType === 'danger' ? 'ff-state-danger' : 'ff-state-success' ?>" style="margin-bottom:16px;">
            <?= htmlspecialchars($statusMsg) ?>
          </div>
        <?php endif; ?>

        <section class="ff-card">
          <?php if (count($admins) === 0): ?>
            <div class="ff-state ff-state-empty">No admin users found.</div>
          <?php else: ?>
            <div class="ff-table-wrap">
              <table class="ff-table">
                <thead>
                  <tr><th>ID</th><th>Name</th><th>Username</th><th>Mobile</th><th>Role</th><th>Status</th><th>Actions</th></tr>
                </thead>
                <tbody>
                  <?php foreach ($admins as $ad):
                      $isActive = ($ad['users_active_sts'] === 'Y');
                      $isRowSuper = (strcasecmp((string)$ad['users_type'], 'Super Admin') === 0);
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
                      <td data-label="Actions">
                        <?php if ($isRowSuper || (int)$ad['admin_id'] === (int)$uid): ?>
                          <span class="ff-badge ff-badge-neutral">Protected</span>
                        <?php else: ?>
                          <form method="post" action="" style="display:inline;" onsubmit="return confirm('Delete this admin account? If they have financial records, it will be deactivated instead.');">
                            <?= ff_csrf_field() ?>
                            <input type="hidden" name="delete_admin_id" value="<?= (int)$ad['admin_id'] ?>">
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
