<?php
include("admin-session-header.php");
require_once("../library/field_visit_helper.php");
ff_ensure_field_visits_schema($db_class);

$todayIst = (new DateTime('now', new DateTimeZone('Asia/Kolkata')))->format('Y-m-d');
$dateFrom = trim((string)($_GET['from'] ?? ''));
$dateTo = trim((string)($_GET['to'] ?? ''));
$agentFilter = (int)($_GET['agent_id'] ?? 0);
$outcomeFilter = trim((string)($_GET['outcome'] ?? ''));

[$scopeSql, $scopeParams] = ff_branch_scope_clause('fv.branch_id', $isSuperAdmin, $admin_district_branch_ids);
$where = [$scopeSql];
$params = $scopeParams;

if ($dateFrom !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateFrom)) {
    $where[] = 'DATE(fv.created_at) >= ?';
    $params[] = $dateFrom;
}
if ($dateTo !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateTo)) {
    $where[] = 'DATE(fv.created_at) <= ?';
    $params[] = $dateTo;
}
if ($agentFilter > 0) {
    $where[] = 'fv.agent_id = ?';
    $params[] = $agentFilter;
}
if (in_array($outcomeFilter, ['interested', 'follow_up', 'converted', 'not_interested'], true)) {
    $where[] = 'fv.outcome = ?';
    $params[] = $outcomeFilter;
}

$whereSql = implode(' AND ', $where);
$visits = $db_class->fetchAllPrepared(
    "SELECT fv.*, a.name AS agent_name, b.name AS branch_name
     FROM field_visits fv
     LEFT JOIN agent a ON a.agent_id = fv.agent_id
     LEFT JOIN branch b ON b.branch_id = fv.branch_id
     WHERE {$whereSql}
     ORDER BY fv.visit_id DESC
     LIMIT 200",
    $params
);

[$kpiScopeSql, $kpiScopeParams] = ff_branch_scope_clause('branch_id', $isSuperAdmin, $admin_district_branch_ids);
$kpiRow = $db_class->fetchOnePrepared(
    "SELECT
        SUM(CASE WHEN DATE(created_at) = ? THEN 1 ELSE 0 END) AS visits_today,
        SUM(CASE WHEN visit_type = 'new_approach' THEN 1 ELSE 0 END) AS total_approaches,
        SUM(CASE WHEN outcome = 'follow_up' AND next_followup_date <= ? THEN 1 ELSE 0 END) AS followups_due,
        SUM(CASE WHEN outcome = 'converted' THEN 1 ELSE 0 END) AS total_converted
     FROM field_visits
     WHERE {$kpiScopeSql}",
    array_merge([$todayIst, $todayIst], $kpiScopeParams)
);

[$agScopeSql, $agScopeParams] = ff_branch_scope_clause('branch_id', $isSuperAdmin, $admin_district_branch_ids);
$agents = $db_class->fetchAllPrepared(
    "SELECT agent_id, name FROM agent WHERE {$agScopeSql} ORDER BY name ASC",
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
          <div>
            <h1 style="margin:0; font-size:20px; font-weight:700; color:var(--ff-black);">Sales &amp; Field Visits</h1>
            <div style="font-size:13px; color:var(--ff-muted);">Track every agent approach, GPS pin, photo, and follow-up</div>
          </div>
        </div>

        <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(180px, 1fr)); gap:12px; margin-bottom:16px;">
          <div class="ff-card" style="padding:14px 16px;">
            <div style="font-size:12px; color:var(--ff-muted); font-weight:600;">Visits Today</div>
            <div style="font-size:24px; font-weight:800; color:var(--ff-black);"><?= (int)($kpiRow['visits_today'] ?? 0) ?></div>
          </div>
          <div class="ff-card" style="padding:14px 16px;">
            <div style="font-size:12px; color:var(--ff-muted); font-weight:600;">New Approaches</div>
            <div style="font-size:24px; font-weight:800; color:#1D4ED8;"><?= (int)($kpiRow['total_approaches'] ?? 0) ?></div>
          </div>
          <div class="ff-card" style="padding:14px 16px;">
            <div style="font-size:12px; color:var(--ff-muted); font-weight:600;">Follow-ups Due</div>
            <div style="font-size:24px; font-weight:800; color:#D97706;"><?= (int)($kpiRow['followups_due'] ?? 0) ?></div>
          </div>
          <div class="ff-card" style="padding:14px 16px;">
            <div style="font-size:12px; color:var(--ff-muted); font-weight:600;">Converted</div>
            <div style="font-size:24px; font-weight:800; color:#16A34A;"><?= (int)($kpiRow['total_converted'] ?? 0) ?></div>
          </div>
        </div>

        <section class="ff-card" style="margin-bottom:16px;">
          <form method="get" action="" style="display:flex; gap:10px; flex-wrap:wrap; align-items:end;">
            <div>
              <label style="display:block; font-size:12px; font-weight:600; color:var(--ff-muted); margin-bottom:4px;">From</label>
              <input type="date" name="from" value="<?= htmlspecialchars($dateFrom) ?>" class="form-control">
            </div>
            <div>
              <label style="display:block; font-size:12px; font-weight:600; color:var(--ff-muted); margin-bottom:4px;">To</label>
              <input type="date" name="to" value="<?= htmlspecialchars($dateTo) ?>" class="form-control">
            </div>
            <div>
              <label style="display:block; font-size:12px; font-weight:600; color:var(--ff-muted); margin-bottom:4px;">Agent</label>
              <select name="agent_id" class="form-select" style="min-width:160px;">
                <option value="0">All Agents</option>
                <?php foreach ($agents as $ag): ?>
                  <option value="<?= (int)$ag['agent_id'] ?>" <?= $agentFilter === (int)$ag['agent_id'] ? 'selected' : '' ?>><?= htmlspecialchars((string)$ag['name']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div>
              <label style="display:block; font-size:12px; font-weight:600; color:var(--ff-muted); margin-bottom:4px;">Outcome</label>
              <select name="outcome" class="form-select" style="min-width:150px;">
                <option value="">All Outcomes</option>
                <option value="interested" <?= $outcomeFilter === 'interested' ? 'selected' : '' ?>>Interested</option>
                <option value="follow_up" <?= $outcomeFilter === 'follow_up' ? 'selected' : '' ?>>Follow-up</option>
                <option value="converted" <?= $outcomeFilter === 'converted' ? 'selected' : '' ?>>Converted</option>
                <option value="not_interested" <?= $outcomeFilter === 'not_interested' ? 'selected' : '' ?>>Not Interested</option>
              </select>
            </div>
            <button type="submit" class="ff-btn ff-btn-primary">Filter</button>
            <a href="field-visits.php" class="ff-btn ff-btn-outline">Reset</a>
          </form>
        </section>

        <section class="ff-card">
          <?php if (count($visits) === 0): ?>
            <div class="ff-state ff-state-empty">No field visits recorded yet.</div>
          <?php else: ?>
            <div class="ff-table-wrap">
              <table class="ff-table">
                <thead>
                  <tr>
                    <th>Date</th>
                    <th>Agent</th>
                    <th>Lead / Customer</th>
                    <th>Type</th>
                    <th>Outcome</th>
                    <th>Location &amp; Proof</th>
                  </tr>
                </thead>
                <tbody>
                  <?php foreach ($visits as $v): ?>
                    <tr>
                      <td data-label="Date" style="font-size:12px; white-space:nowrap;">
                        <?= htmlspecialchars(date('d M Y', strtotime((string)$v['created_at']))) ?><br>
                        <span style="color:var(--ff-muted);"><?= htmlspecialchars(date('h:i A', strtotime((string)$v['created_at']))) ?></span>
                      </td>
                      <td data-label="Agent">
                        <strong><?= htmlspecialchars((string)($v['agent_name'] ?: ('Agent #' . $v['agent_id']))) ?></strong>
                        <div style="font-size:11px; color:var(--ff-muted);"><?= htmlspecialchars((string)($v['branch_name'] ?? '')) ?></div>
                      </td>
                      <td data-label="Lead / Customer">
                        <strong><?= htmlspecialchars((string)$v['lead_name']) ?></strong>
                        <div style="font-size:12px; color:var(--ff-muted);">
                          <?= htmlspecialchars((string)$v['lead_mobile']) ?>
                          <?php if (!empty($v['address_note'])): ?> &middot; <?= htmlspecialchars((string)$v['address_note']) ?><?php endif; ?>
                        </div>
                        <?php if (!empty($v['notes'])): ?>
                          <div style="font-size:11px; color:var(--ff-muted); margin-top:2px;"><?= htmlspecialchars((string)$v['notes']) ?></div>
                        <?php endif; ?>
                      </td>
                      <td data-label="Type" style="font-size:12px;"><?= htmlspecialchars(ff_visit_type_label((string)$v['visit_type'])) ?></td>
                      <td data-label="Outcome">
                        <?= ff_visit_outcome_badge((string)$v['outcome']) ?>
                        <?php if (!empty($v['next_followup_date'])): ?>
                          <div style="font-size:11px; color:var(--ff-muted); margin-top:2px;">Next: <?= htmlspecialchars((string)$v['next_followup_date']) ?></div>
                        <?php endif; ?>
                      </td>
                      <td data-label="Location & Proof">
                        <div style="display:flex; gap:6px; flex-wrap:wrap;">
                          <?php if (!empty($v['google_map_link'])): ?>
                            <a href="<?= htmlspecialchars((string)$v['google_map_link']) ?>" target="_blank" rel="noopener" class="ff-btn ff-btn-outline ff-btn-sm">Map &nearr;</a>
                          <?php else: ?>
                            <span style="font-size:12px; color:var(--ff-muted);">No GPS</span>
                          <?php endif; ?>
                          <?php if (!empty($v['photo_path'])): ?>
                            <a href="../uploads/<?= htmlspecialchars((string)$v['photo_path']) ?>" target="_blank" rel="noopener" class="ff-btn ff-btn-outline ff-btn-sm">Photo</a>
                          <?php endif; ?>
                        </div>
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
</div>
<?php include("footer.php"); ?>
</body>
</html>
