<?php
include("admin-session-header.php");
ff_require_super_admin($isSuperAdmin, $db_class, $utype, $uid);
require_once("../library/security_helper.php");

$msg = '';
$err = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!ff_verify_csrf()) {
        $err = 'Invalid or expired form token. Please refresh and try again.';
    } else {
        $action = (string)($_POST['action'] ?? '');
        if ($action === 'create') {
            $name = trim((string)($_POST['name'] ?? ''));
            $code = strtoupper(trim((string)($_POST['code'] ?? '')));
            if ($name === '') {
                $err = 'District name is required.';
            } else {
                $dup = $db_class->fetchOnePrepared("SELECT district_id FROM districts WHERE name = ? LIMIT 1", [$name]);
                if ($dup) {
                    $err = 'A district with this name already exists.';
                } else {
                    $db_class->prepareAndExecute(
                        "INSERT INTO districts (name, code, active_sts, created_by, created_by_id) VALUES (?, ?, 'Y', ?, ?)",
                        [$name, $code, $utype, (int)$uid]
                    );
                    $newId = (int)$db_class->lastInsertId();
                    ff_audit_log($db_class, $utype, (int)$uid, 'district_created', 'district', $newId, ['name' => $name, 'code' => $code]);
                    $msg = "District '$name' created.";
                }
            }
        } elseif ($action === 'update') {
            $did = (int)($_POST['district_id'] ?? 0);
            $name = trim((string)($_POST['name'] ?? ''));
            $code = strtoupper(trim((string)($_POST['code'] ?? '')));
            $sts = ($_POST['active_sts'] ?? 'Y') === 'N' ? 'N' : 'Y';
            if ($did <= 0 || $name === '') {
                $err = 'Valid district and name are required.';
            } else {
                $dup = $db_class->fetchOnePrepared("SELECT district_id FROM districts WHERE name = ? AND district_id <> ? LIMIT 1", [$name, $did]);
                if ($dup) {
                    $err = 'Another district already uses that name.';
                } else {
                    $db_class->prepareAndExecute(
                        "UPDATE districts SET name = ?, code = ?, active_sts = ? WHERE district_id = ?",
                        [$name, $code, $sts, $did]
                    );
                    ff_audit_log($db_class, $utype, (int)$uid, 'district_updated', 'district', $did, ['name' => $name, 'active_sts' => $sts]);
                    $msg = "District #$did updated.";
                }
            }
        }
    }
}

$districts = $db_class->fetchAllPrepared(
    "SELECT d.*,
            (SELECT COUNT(*) FROM branch b WHERE b.district_id = d.district_id) AS branch_count,
            (SELECT COUNT(*) FROM admin a WHERE a.district_id = d.district_id AND a.users_type <> 'Super Admin') AS admin_count
     FROM districts d
     ORDER BY d.district_id ASC"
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
        <h1 style="margin:0 0 16px; font-size:20px; font-weight:700; color:var(--ff-black);">Districts (Editable Territory List)</h1>

        <?php if ($msg !== ''): ?>
          <div class="ff-state ff-state-success" style="margin-bottom:14px;"><?= htmlspecialchars($msg) ?></div>
        <?php endif; ?>
        <?php if ($err !== ''): ?>
          <div class="ff-state ff-state-danger" style="margin-bottom:14px;"><?= htmlspecialchars($err) ?></div>
        <?php endif; ?>

        <section class="ff-card" style="margin-bottom:16px;">
          <h2 style="margin:0 0 12px; font-size:16px; font-weight:700;">Add New District</h2>
          <form method="post" action="" class="row g-3">
            <?= ff_csrf_field() ?>
            <input type="hidden" name="action" value="create">
            <div class="col-md-5">
              <label class="form-label">District Name</label>
              <input type="text" name="name" class="form-control" maxlength="150" required placeholder="e.g. Chennai">
            </div>
            <div class="col-md-3">
              <label class="form-label">District Code</label>
              <input type="text" name="code" class="form-control" maxlength="30" placeholder="e.g. CHN">
            </div>
            <div class="col-md-4 d-flex align-items-end">
              <button type="submit" class="ff-btn ff-btn-brand">+ Create District</button>
            </div>
          </form>
        </section>

        <section class="ff-card">
          <h2 style="margin:0 0 12px; font-size:16px; font-weight:700;">All Districts (<?= count($districts) ?>)</h2>
          <div class="ff-table-wrap">
            <table class="ff-table">
              <thead><tr><th>ID</th><th>Name &amp; Code</th><th>Branches</th><th>District Admins</th><th>Status</th><th>Edit &amp; Save</th></tr></thead>
              <tbody>
                <?php foreach ($districts as $d): ?>
                  <tr>
                    <td data-label="ID">#<?= (int)$d['district_id'] ?></td>
                    <td data-label="Name"><strong><?= htmlspecialchars((string)$d['name']) ?></strong> <small style="color:var(--ff-muted);"><?= htmlspecialchars((string)$d['code']) ?></small></td>
                    <td data-label="Branches"><?= (int)$d['branch_count'] ?></td>
                    <td data-label="Admins"><?= (int)$d['admin_count'] ?></td>
                    <td data-label="Status">
                      <span class="ff-badge <?= $d['active_sts'] === 'Y' ? 'ff-badge-success' : 'ff-badge-danger' ?>">
                        <?= $d['active_sts'] === 'Y' ? 'Active' : 'Disabled' ?>
                      </span>
                    </td>
                    <td data-label="Edit">
                      <form method="post" action="" style="display:flex; gap:6px; flex-wrap:wrap; align-items:center;">
                        <?= ff_csrf_field() ?>
                        <input type="hidden" name="action" value="update">
                        <input type="hidden" name="district_id" value="<?= (int)$d['district_id'] ?>">
                        <input type="text" name="name" value="<?= htmlspecialchars((string)$d['name']) ?>" class="form-control" style="min-width:140px; flex:1;" required>
                        <input type="text" name="code" value="<?= htmlspecialchars((string)$d['code']) ?>" class="form-control" style="width:90px;">
                        <select name="active_sts" class="form-select" style="width:auto;">
                          <option value="Y" <?= $d['active_sts'] === 'Y' ? 'selected' : '' ?>>Active</option>
                          <option value="N" <?= $d['active_sts'] === 'N' ? 'selected' : '' ?>>Disabled</option>
                        </select>
                        <button type="submit" class="ff-btn ff-btn-primary" style="min-height:34px;">Save</button>
                      </form>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        </section>
      </div>
    </div>
  </div>
  <?php include("footer.php"); ?>
</div>
</body>
</html>
