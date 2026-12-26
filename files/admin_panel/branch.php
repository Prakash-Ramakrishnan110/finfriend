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
        $name = trim((string)($_POST['name'] ?? ''));
        $mobileno = preg_replace('/\D+/', '', (string)($_POST['mobileno'] ?? ''));
        $address = trim((string)($_POST['address'] ?? ''));
        $districtId = (int)($_POST['district_id'] ?? 0);
        $partnerId = (int)($_POST['partner_id'] ?? 0);
        $outletCode = strtoupper(trim((string)($_POST['outlet_code'] ?? '')));

        if ($action === 'create') {
            if ($name === '' || strlen($mobileno) < 10 || $districtId <= 0) {
                $err = 'Branch name, 10-digit mobile, and District are required.';
            } else {
                $tz = new DateTimeZone('Asia/Kolkata');
                $now = new DateTime('now', $tz);
                $db_class->prepareAndExecute(
                    "INSERT INTO branch (district_id, partner_id, outlet_code, name, mobileno, address, lat, log, photo, active_sts, created_date, created_time, created_by, created_by_id, edited_date, edited_time, edited_by, edited_by_id)
                     VALUES (?, ?, ?, ?, ?, ?, '', '', '', 'Y', ?, ?, ?, ?, ?, ?, ?, ?)",
                    [
                        $districtId, $partnerId, $outletCode, $name, $mobileno, $address,
                        $now->format('Y-m-d'), $now->format('H:i:s'), $utype, (int)$uid,
                        $now->format('Y-m-d'), $now->format('H:i:s'), $utype, (int)$uid
                    ]
                );
                $newBid = (int)$db_class->lastInsertId();
                ff_audit_log($db_class, $utype, (int)$uid, 'branch_created', 'branch', $newBid, [
                    'district_id' => $districtId, 'partner_id' => $partnerId, 'outlet_code' => $outletCode,
                ]);
                $msg = "Branch '$name' created.";
            }
        } elseif ($action === 'update') {
            $bid = (int)($_POST['branch_id'] ?? 0);
            $sts = ($_POST['active_sts'] ?? 'Y') === 'N' ? 'N' : 'Y';
            if ($bid <= 0 || $name === '' || $districtId <= 0) {
                $err = 'Valid branch, name, and district are required.';
            } else {
                $tz = new DateTimeZone('Asia/Kolkata');
                $now = new DateTime('now', $tz);
                $db_class->prepareAndExecute(
                    "UPDATE branch SET district_id = ?, partner_id = ?, outlet_code = ?, name = ?, active_sts = ?, edited_date = ?, edited_time = ?, edited_by = ?, edited_by_id = ? WHERE branch_id = ?",
                    [$districtId, $partnerId, $outletCode, $name, $sts, $now->format('Y-m-d'), $now->format('H:i:s'), $utype, (int)$uid, $bid]
                );
                ff_audit_log($db_class, $utype, (int)$uid, 'branch_updated', 'branch', $bid, [
                    'district_id' => $districtId, 'partner_id' => $partnerId, 'active_sts' => $sts,
                ]);
                $msg = "Branch #$bid updated.";
            }
        }
    }
}

$districts = $db_class->fetchAllPrepared("SELECT district_id, name, code FROM districts ORDER BY name ASC");
$partners = $db_class->fetchAllPrepared("SELECT partner_id, contact_name, contact_mobileno FROM partner WHERE active_sts = 'Y' ORDER BY contact_name ASC");
$branches = $db_class->fetchAllPrepared(
    "SELECT b.*, d.name AS district_name, p.contact_name AS partner_name
     FROM branch b
     LEFT JOIN districts d ON d.district_id = b.district_id
     LEFT JOIN partner p ON p.partner_id = b.partner_id
     ORDER BY b.branch_id DESC"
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
        <h1 style="margin:0 0 16px; font-size:20px; font-weight:700; color:var(--ff-black);">Branches &amp; Franchise Outlets</h1>

        <?php if ($msg !== ''): ?>
          <div class="ff-state ff-state-success" style="margin-bottom:14px;"><?= htmlspecialchars($msg) ?></div>
        <?php endif; ?>
        <?php if ($err !== ''): ?>
          <div class="ff-state ff-state-danger" style="margin-bottom:14px;"><?= htmlspecialchars($err) ?></div>
        <?php endif; ?>

        <section class="ff-card" style="margin-bottom:16px;">
          <h2 style="margin:0 0 12px; font-size:16px; font-weight:700;">Create Branch / Outlet</h2>
          <form method="post" action="" class="row g-3">
            <?= ff_csrf_field() ?>
            <input type="hidden" name="action" value="create">
            <div class="col-md-3">
              <label class="form-label">District</label>
              <select name="district_id" class="form-select" required>
                <option value="">-- Select District --</option>
                <?php foreach ($districts as $d): ?>
                  <option value="<?= (int)$d['district_id'] ?>"><?= htmlspecialchars((string)$d['name']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-md-3">
              <label class="form-label">Partner (Franchise Owner)</label>
              <select name="partner_id" class="form-select">
                <option value="0">-- Head Office / None --</option>
                <?php foreach ($partners as $p): ?>
                  <option value="<?= (int)$p['partner_id'] ?>"><?= htmlspecialchars((string)$p['contact_name']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-md-3">
              <label class="form-label">Branch / Outlet Name</label>
              <input type="text" name="name" class="form-control" required placeholder="e.g. Anna Nagar Outlet">
            </div>
            <div class="col-md-3">
              <label class="form-label">Outlet Code</label>
              <input type="text" name="outlet_code" class="form-control" maxlength="30" placeholder="e.g. CHN-01">
            </div>
            <div class="col-md-3">
              <label class="form-label">Mobile</label>
              <input type="tel" name="mobileno" class="form-control" maxlength="10" required placeholder="10-digit mobile">
            </div>
            <div class="col-md-6">
              <label class="form-label">Address</label>
              <input type="text" name="address" class="form-control" placeholder="Branch address">
            </div>
            <div class="col-md-3 d-flex align-items-end">
              <button type="submit" class="ff-btn ff-btn-brand">+ Create Branch</button>
            </div>
          </form>
        </section>

        <section class="ff-card">
          <h2 style="margin:0 0 12px; font-size:16px; font-weight:700;">All Branches (<?= count($branches) ?>)</h2>
          <div class="ff-table-wrap">
            <table class="ff-table">
              <thead><tr><th>ID</th><th>Outlet</th><th>District</th><th>Partner</th><th>Status</th><th>Reassign &amp; Save</th></tr></thead>
              <tbody>
                <?php foreach ($branches as $b): ?>
                  <tr>
                    <td data-label="ID">#<?= (int)$b['branch_id'] ?></td>
                    <td data-label="Outlet"><strong><?= htmlspecialchars((string)$b['name']) ?></strong><br><small style="color:var(--ff-muted);"><?= htmlspecialchars((string)($b['outlet_code'] ?: '-')) ?></small></td>
                    <td data-label="District"><?= htmlspecialchars((string)($b['district_name'] ?? 'Unassigned')) ?></td>
                    <td data-label="Partner"><?= htmlspecialchars((string)($b['partner_name'] ?? 'Head Office')) ?></td>
                    <td data-label="Status">
                      <span class="ff-badge <?= $b['active_sts'] === 'Y' ? 'ff-badge-success' : 'ff-badge-danger' ?>">
                        <?= $b['active_sts'] === 'Y' ? 'Active' : 'Disabled' ?>
                      </span>
                    </td>
                    <td data-label="Save">
                      <form method="post" action="" style="display:flex; gap:6px; flex-wrap:wrap; align-items:center;">
                        <?= ff_csrf_field() ?>
                        <input type="hidden" name="action" value="update">
                        <input type="hidden" name="branch_id" value="<?= (int)$b['branch_id'] ?>">
                        <input type="text" name="name" value="<?= htmlspecialchars((string)$b['name']) ?>" class="form-control" style="min-width:120px; flex:1;" required>
                        <input type="text" name="outlet_code" value="<?= htmlspecialchars((string)($b['outlet_code'] ?? '')) ?>" class="form-control" style="width:85px;" placeholder="Code">
                        <select name="district_id" class="form-select" style="width:auto;">
                          <?php foreach ($districts as $d): ?>
                            <option value="<?= (int)$d['district_id'] ?>" <?= (int)$b['district_id'] === (int)$d['district_id'] ? 'selected' : '' ?>><?= htmlspecialchars((string)$d['name']) ?></option>
                          <?php endforeach; ?>
                        </select>
                        <select name="partner_id" class="form-select" style="width:auto;">
                          <option value="0">Head Office</option>
                          <?php foreach ($partners as $p): ?>
                            <option value="<?= (int)$p['partner_id'] ?>" <?= (int)$b['partner_id'] === (int)$p['partner_id'] ? 'selected' : '' ?>><?= htmlspecialchars((string)$p['contact_name']) ?></option>
                          <?php endforeach; ?>
                        </select>
                        <select name="active_sts" class="form-select" style="width:auto;">
                          <option value="Y" <?= $b['active_sts'] === 'Y' ? 'selected' : '' ?>>Active</option>
                          <option value="N" <?= $b['active_sts'] === 'N' ? 'selected' : '' ?>>Disabled</option>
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
