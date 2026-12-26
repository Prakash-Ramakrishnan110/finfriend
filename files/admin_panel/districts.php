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
        $code = strtoupper(trim((string)($_POST['code'] ?? '')));
        $partnerId = (int)($_POST['partner_id'] ?? 0);
        $mobileno = preg_replace('/\D+/', '', (string)($_POST['mobileno'] ?? ''));
        $address = trim((string)($_POST['address'] ?? ''));

        if ($action === 'create') {
            if ($name === '') {
                $err = 'District name is required.';
            } else {
                $dup = $db_class->fetchOnePrepared("SELECT district_id FROM districts WHERE name = ? LIMIT 1", [$name]);
                if ($dup) {
                    $err = 'A district with this name already exists.';
                } else {
                    $tz = new DateTimeZone('Asia/Kolkata');
                    $now = new DateTime('now', $tz);
                    $db_class->prepareAndExecute(
                        "INSERT INTO districts (name, code, active_sts, created_by, created_by_id) VALUES (?, ?, 'Y', ?, ?)",
                        [$name, $code, $utype, (int)$uid]
                    );
                    $newDid = (int)$db_class->lastInsertId();
                    $db_class->prepareAndExecute(
                        "INSERT INTO branch (district_id, partner_id, outlet_code, name, mobileno, address, lat, log, photo, active_sts, created_date, created_time, created_by, created_by_id, edited_date, edited_time, edited_by, edited_by_id)
                         VALUES (?, ?, ?, ?, ?, ?, '', '', '', 'Y', ?, ?, ?, ?, ?, ?, ?, ?)",
                        [
                            $newDid, $partnerId, $code, $name, $mobileno !== '' ? $mobileno : '0', $address,
                            $now->format('Y-m-d'), $now->format('H:i:s'), $utype, (int)$uid,
                            $now->format('Y-m-d'), $now->format('H:i:s'), $utype, (int)$uid
                        ]
                    );
                    ff_audit_log($db_class, $utype, (int)$uid, 'district_created', 'district', $newDid, ['name' => $name, 'code' => $code, 'partner_id' => $partnerId]);
                    $msg = "District '$name' created.";
                }
            }
        } elseif ($action === 'update') {
            $did = (int)($_POST['district_id'] ?? 0);
            $sts = ($_POST['active_sts'] ?? 'Y') === 'N' ? 'N' : 'Y';
            if ($did <= 0 || $name === '') {
                $err = 'Valid district and name are required.';
            } else {
                $dup = $db_class->fetchOnePrepared("SELECT district_id FROM districts WHERE name = ? AND district_id <> ? LIMIT 1", [$name, $did]);
                if ($dup) {
                    $err = 'Another district already uses that name.';
                } else {
                    $tz = new DateTimeZone('Asia/Kolkata');
                    $now = new DateTime('now', $tz);
                    $db_class->prepareAndExecute(
                        "UPDATE districts SET name = ?, code = ?, active_sts = ? WHERE district_id = ?",
                        [$name, $code, $sts, $did]
                    );
                    $hasBr = $db_class->fetchOnePrepared("SELECT branch_id FROM branch WHERE district_id = ? LIMIT 1", [$did]);
                    if ($hasBr) {
                        $db_class->prepareAndExecute(
                            "UPDATE branch SET partner_id = ?, outlet_code = ?, name = ?, active_sts = ?, edited_date = ?, edited_time = ?, edited_by = ?, edited_by_id = ? WHERE district_id = ?",
                            [$partnerId, $code, $name, $sts, $now->format('Y-m-d'), $now->format('H:i:s'), $utype, (int)$uid, $did]
                        );
                    } else {
                        $db_class->prepareAndExecute(
                            "INSERT INTO branch (district_id, partner_id, outlet_code, name, mobileno, address, lat, log, photo, active_sts, created_date, created_time, created_by, created_by_id, edited_date, edited_time, edited_by, edited_by_id)
                             VALUES (?, ?, ?, ?, '0', '', '', '', '', ?, ?, ?, ?, ?, ?, ?, ?, ?)",
                            [
                                $did, $partnerId, $code, $name, $sts,
                                $now->format('Y-m-d'), $now->format('H:i:s'), $utype, (int)$uid,
                                $now->format('Y-m-d'), $now->format('H:i:s'), $utype, (int)$uid
                            ]
                        );
                    }
                    ff_audit_log($db_class, $utype, (int)$uid, 'district_updated', 'district', $did, ['name' => $name, 'partner_id' => $partnerId, 'active_sts' => $sts]);
                    $msg = "District #$did updated.";
                }
            }
        } elseif ($action === 'delete') {
            $did = (int)($_POST['district_id'] ?? 0);
            if ($did <= 0) {
                $err = 'Invalid district ID.';
            } else {
                $brIds = $db_class->fetchAllPrepared("SELECT branch_id FROM branch WHERE district_id = ?", [$did]);
                $hasLinks = false;
                $admCnt = $db_class->fetchOnePrepared("SELECT COUNT(*) AS cnt FROM admin WHERE district_id = ? AND users_type <> 'Super Admin'", [$did]);
                if ((int)($admCnt['cnt'] ?? 0) > 0) {
                    $hasLinks = true;
                }
                if (!$hasLinks && count($brIds) > 0) {
                    foreach ($brIds as $brRow) {
                        $bCheckId = (int)$brRow['branch_id'];
                        $c1 = $db_class->fetchOnePrepared("SELECT COUNT(*) AS cnt FROM agent WHERE branch_id = ?", [$bCheckId]);
                        $c2 = $db_class->fetchOnePrepared("SELECT COUNT(*) AS cnt FROM customer WHERE branch_id = ?", [$bCheckId]);
                        $c3 = $db_class->fetchOnePrepared("SELECT COUNT(*) AS cnt FROM loan_disbursed WHERE branch_id = ?", [$bCheckId]);
                        $c4 = $db_class->fetchOnePrepared("SELECT COUNT(*) AS cnt FROM partner_investment WHERE branch_id = ?", [$bCheckId]);
                        if (((int)($c1['cnt'] ?? 0) + (int)($c2['cnt'] ?? 0) + (int)($c3['cnt'] ?? 0) + (int)($c4['cnt'] ?? 0)) > 0) {
                            $hasLinks = true;
                            break;
                        }
                    }
                }
                if ($hasLinks) {
                    $db_class->prepareAndExecute("UPDATE districts SET active_sts = 'N' WHERE district_id = ?", [$did]);
                    $db_class->prepareAndExecute("UPDATE branch SET active_sts = 'N' WHERE district_id = ?", [$did]);
                    ff_audit_log($db_class, $utype, (int)$uid, 'district_disabled_has_links', 'district', $did, []);
                    $msg = "District #$did has linked admins, agents, customers, loans, or deposits, so it was disabled instead of permanently deleted.";
                } else {
                    foreach ($brIds as $brRow) {
                        $db_class->prepareAndExecute("DELETE FROM admin_branches WHERE branch_id = ?", [(int)$brRow['branch_id']]);
                    }
                    $db_class->prepareAndExecute("DELETE FROM branch WHERE district_id = ?", [$did]);
                    $db_class->prepareAndExecute("DELETE FROM districts WHERE district_id = ?", [$did]);
                    ff_audit_log($db_class, $utype, (int)$uid, 'district_deleted', 'district', $did, []);
                    $msg = "District #$did permanently deleted.";
                }
            }
        }
    }
}

$partners = $db_class->fetchAllPrepared("SELECT partner_id, contact_name FROM partner WHERE active_sts = 'Y' ORDER BY contact_name ASC");
$districts = $db_class->fetchAllPrepared(
    "SELECT d.*,
            COALESCE(MAX(b.partner_id), 0) AS partner_id,
            MAX(p.contact_name) AS partner_name,
            (SELECT COUNT(*) FROM admin a WHERE a.district_id = d.district_id AND a.users_type <> 'Super Admin') AS admin_count
     FROM districts d
     LEFT JOIN branch b ON b.district_id = d.district_id
     LEFT JOIN partner p ON p.partner_id = b.partner_id
     GROUP BY d.district_id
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
        <h1 style="margin:0 0 16px; font-size:20px; font-weight:700; color:var(--ff-black);">Districts &amp; Franchise Outlets</h1>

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
            <div class="col-md-3">
              <label class="form-label">District Name</label>
              <input type="text" name="name" class="form-control" maxlength="150" required placeholder="e.g. Dharmapuri">
            </div>
            <div class="col-md-2">
              <label class="form-label">Code</label>
              <input type="text" name="code" class="form-control" maxlength="30" placeholder="e.g. DPI">
            </div>
            <div class="col-md-3">
              <label class="form-label">Partner (Optional)</label>
              <select name="partner_id" class="form-select">
                <option value="0">-- Head Office / None --</option>
                <?php foreach ($partners as $p): ?>
                  <option value="<?= (int)$p['partner_id'] ?>"><?= htmlspecialchars((string)$p['contact_name']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-md-2">
              <label class="form-label">Office Phone</label>
              <input type="tel" name="mobileno" class="form-control" maxlength="10" placeholder="10-digit">
            </div>
            <div class="col-md-2 d-flex align-items-end">
              <button type="submit" class="ff-btn ff-btn-brand w-100">+ Create District</button>
            </div>
          </form>
        </section>

        <section class="ff-card">
          <h2 style="margin:0 0 12px; font-size:16px; font-weight:700;">All Districts (<?= count($districts) ?>)</h2>
          <div class="ff-table-wrap">
            <table class="ff-table">
              <thead><tr><th>ID</th><th>District</th><th>Partner</th><th>Admins</th><th>Status</th><th>Edit &amp; Save</th></tr></thead>
              <tbody>
                <?php foreach ($districts as $d): ?>
                  <tr>
                    <td data-label="ID">#<?= (int)$d['district_id'] ?></td>
                    <td data-label="District"><strong><?= htmlspecialchars((string)$d['name']) ?></strong> <small style="color:var(--ff-muted);"><?= htmlspecialchars((string)$d['code']) ?></small></td>
                    <td data-label="Partner"><?= htmlspecialchars((string)($d['partner_name'] ?: 'Head Office')) ?></td>
                    <td data-label="Admins"><?= (int)$d['admin_count'] ?></td>
                    <td data-label="Status">
                      <span class="ff-badge <?= $d['active_sts'] === 'Y' ? 'ff-badge-success' : 'ff-badge-danger' ?>">
                        <?= $d['active_sts'] === 'Y' ? 'Active' : 'Disabled' ?>
                      </span>
                    </td>
                    <td data-label="Edit">
                      <div style="display:flex; gap:6px; flex-wrap:wrap; align-items:center;">
                        <form method="post" action="" style="display:flex; gap:6px; flex-wrap:wrap; align-items:center;">
                          <?= ff_csrf_field() ?>
                          <input type="hidden" name="action" value="update">
                          <input type="hidden" name="district_id" value="<?= (int)$d['district_id'] ?>">
                          <input type="text" name="name" value="<?= htmlspecialchars((string)$d['name']) ?>" class="form-control" style="min-width:130px; flex:1;" required>
                          <input type="text" name="code" value="<?= htmlspecialchars((string)$d['code']) ?>" class="form-control" style="width:80px;">
                          <select name="partner_id" class="form-select" style="width:auto;">
                            <option value="0">Head Office</option>
                            <?php foreach ($partners as $p): ?>
                              <option value="<?= (int)$p['partner_id'] ?>" <?= (int)$d['partner_id'] === (int)$p['partner_id'] ? 'selected' : '' ?>><?= htmlspecialchars((string)$p['contact_name']) ?></option>
                            <?php endforeach; ?>
                          </select>
                          <select name="active_sts" class="form-select" style="width:auto;">
                            <option value="Y" <?= $d['active_sts'] === 'Y' ? 'selected' : '' ?>>Active</option>
                            <option value="N" <?= $d['active_sts'] === 'N' ? 'selected' : '' ?>>Disabled</option>
                          </select>
                          <button type="submit" class="ff-btn ff-btn-primary" style="min-height:34px;">Save</button>
                        </form>
                        <form method="post" action="" style="display:inline;" onsubmit="return confirm('Delete this district and its empty outlets? If it has linked records, it will be disabled instead.');">
                          <?= ff_csrf_field() ?>
                          <input type="hidden" name="action" value="delete">
                          <input type="hidden" name="district_id" value="<?= (int)$d['district_id'] ?>">
                          <button type="submit" class="ff-btn ff-btn-outline ff-btn-sm" style="color:var(--ff-danger); min-height:34px;">Delete</button>
                        </form>
                      </div>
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
