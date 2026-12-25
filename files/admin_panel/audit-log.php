<?php
include("admin-session-header.php");
ff_require_super_admin($isSuperAdmin, $db_class, $utype, $uid);

$logs = $db_class->fetchAllPrepared(
    "SELECT audit_id, actor_type, actor_id, action, entity_type, entity_id, details_json, ip_address, created_at
     FROM audit_logs
     ORDER BY audit_id DESC
     LIMIT 150"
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
          <h1 style="margin:0; font-size:20px; font-weight:700; color:var(--ff-black);">Audit Log &amp; Exports</h1>
          <div style="display:flex; gap:8px; flex-wrap:wrap;">
            <a href="export.php?type=customers" class="ff-btn ff-btn-outline" style="min-height:36px;">Export Customers CSV</a>
            <a href="export.php?type=outstanding" class="ff-btn ff-btn-outline" style="min-height:36px;">Export Outstanding CSV</a>
            <a href="export.php?type=collections" class="ff-btn ff-btn-outline" style="min-height:36px;">Export Collections CSV</a>
          </div>
        </div>

        <section class="ff-card">
          <?php if (count($logs) === 0): ?>
            <div class="ff-state ff-state-empty">No audit log entries recorded yet.</div>
          <?php else: ?>
            <div class="ff-table-wrap">
              <table class="ff-table">
                <thead><tr><th>ID</th><th>Actor</th><th>Action</th><th>Entity</th><th>Details</th><th>IP</th><th>Time</th></tr></thead>
                <tbody>
                  <?php foreach ($logs as $l): ?>
                    <tr>
                      <td data-label="ID">#<?= (int)$l['audit_id'] ?></td>
                      <td data-label="Actor"><?= htmlspecialchars((string)$l['actor_type']) ?> #<?= (int)$l['actor_id'] ?></td>
                      <td data-label="Action"><span class="ff-badge ff-badge-neutral"><?= htmlspecialchars((string)$l['action']) ?></span></td>
                      <td data-label="Entity"><?= htmlspecialchars((string)$l['entity_type']) ?> #<?= (int)$l['entity_id'] ?></td>
                      <td data-label="Details"><small><?= htmlspecialchars((string)($l['details_json'] ?? '-')) ?></small></td>
                      <td data-label="IP"><?= htmlspecialchars((string)($l['ip_address'] ?? '-')) ?></td>
                      <td data-label="Time"><?= htmlspecialchars((string)$l['created_at']) ?></td>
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
