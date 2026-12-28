<?php
include("admin-session-header.php");
require_once("../library/support_helper.php");
require_once("../library/AppPushHelper.php");
ff_ensure_support_ticket_columns($db_class);

$msg = '';
$err = '';
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    if (!ff_verify_csrf()) {
        $err = 'Invalid or expired form token. Please refresh and try again.';
    } else {
        $tid = (int)($_POST['ticket_id'] ?? 0);
        $status = in_array((string)($_POST['status'] ?? ''), ['open', 'in_progress', 'resolved'], true) ? (string)$_POST['status'] : 'open';
        $reply = trim((string)($_POST['admin_reply'] ?? ''));

        if ($tid > 0) {
            if ($isSuperAdmin) {
                $allowed = $db_class->fetchOnePrepared("SELECT ticket_id FROM support_tickets WHERE ticket_id = ?", [$tid]);
            } else {
                [$stB1, $stP1] = ff_branch_scope_clause('st.branch_id', false, $admin_district_branch_ids);
                [$cB1, $cP1] = ff_branch_scope_clause('c.branch_id', false, $admin_district_branch_ids);
                [$agB1, $agP1] = ff_branch_scope_clause('ag.branch_id', false, $admin_district_branch_ids);
                [$ptB1, $ptP1] = ff_branch_scope_clause('b.branch_id', false, $admin_district_branch_ids);
                $allowed = $db_class->fetchOnePrepared(
                    "SELECT st.ticket_id
                     FROM support_tickets st
                     LEFT JOIN customer c ON st.sender_type = 'customer' AND c.customer_id = st.customer_id
                     LEFT JOIN agent ag ON st.sender_type = 'agent' AND ag.agent_id = st.sender_id
                     WHERE st.ticket_id = ?
                       AND (
                         {$stB1}
                         OR {$cB1}
                         OR {$agB1}
                         OR (st.sender_type = 'partner' AND EXISTS (SELECT 1 FROM branch b WHERE (b.partner_id = st.sender_id OR (b.created_by = 'partner' AND b.created_by_id = st.sender_id)) AND {$ptB1}))
                       )",
                    array_merge([$tid], $stP1, $cP1, $agP1, $ptP1)
                );
            }
            if ($allowed) {
                $db_class->prepareAndExecute(
                    "UPDATE support_tickets SET status = ?, admin_reply = ? WHERE ticket_id = ?",
                    [$status, $reply, $tid]
                );
                ff_audit_log($db_class, $utype, (int)$uid, 'ticket_updated', 'support_ticket', $tid, ['status' => $status]);
                $tInfo = $db_class->fetchOnePrepared("SELECT sender_type, customer_id, subject FROM support_tickets WHERE ticket_id = ? LIMIT 1", [$tid]);
                if ($tInfo && $tInfo['sender_type'] === 'customer' && (int)$tInfo['customer_id'] > 0) {
                    $msgBody = $reply !== '' ? "Reply on '{$tInfo['subject']}': {$reply}" : "Your support ticket #{$tid} status is now: {$status}.";
                    AppPushHelper::notifyCustomer($db_class, (int)$tInfo['customer_id'], "Support Update (#{$tid})", $msgBody, 'support');
                }
                $msg = "Ticket #$tid updated.";
            } else {
                ff_deny_access($db_class, $utype, (int)$uid, 'Cannot update a support ticket outside your branch.', 'support_ticket', $tid);
            }
        }
    }
}

$ticketSql = "SELECT st.*,
                     c.name AS customer_name, c.mobileno AS customer_mobile,
                     ag.name AS agent_name, ag.mobileno AS agent_mobile,
                     pt.contact_name AS partner_name, pt.contact_mobileno AS partner_mobile
              FROM support_tickets st
              LEFT JOIN customer c ON st.sender_type = 'customer' AND c.customer_id = st.customer_id
              LEFT JOIN agent ag ON st.sender_type = 'agent' AND ag.agent_id = st.sender_id
              LEFT JOIN partner pt ON st.sender_type = 'partner' AND pt.partner_id = st.sender_id";
$ticketParams = [];
if (!$isSuperAdmin) {
    [$stB2, $stP2] = ff_branch_scope_clause('st.branch_id', false, $admin_district_branch_ids);
    [$cB2, $cP2] = ff_branch_scope_clause('c.branch_id', false, $admin_district_branch_ids);
    [$agB2, $agP2] = ff_branch_scope_clause('ag.branch_id', false, $admin_district_branch_ids);
    [$ptB2, $ptP2] = ff_branch_scope_clause('b.branch_id', false, $admin_district_branch_ids);
    $ticketSql .= " WHERE (
        {$stB2}
        OR {$cB2}
        OR {$agB2}
        OR (st.sender_type = 'partner' AND EXISTS (SELECT 1 FROM branch b WHERE (b.partner_id = st.sender_id OR (b.created_by = 'partner' AND b.created_by_id = st.sender_id)) AND {$ptB2}))
    )";
    $ticketParams = array_merge($stP2, $cP2, $agP2, $ptP2);
}
$ticketSql .= " ORDER BY st.ticket_id DESC LIMIT 100";
$tickets = $db_class->fetchAllPrepared($ticketSql, $ticketParams);
$deletions = $db_class->fetchAllPrepared(
    "SELECT adr.*, c.name AS customer_name, c.mobileno
     FROM account_deletion_requests adr
     LEFT JOIN customer c ON c.customer_id = adr.customer_id
     ORDER BY adr.request_id DESC LIMIT 50"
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
        <h1 style="margin:0 0 16px; font-size:20px; font-weight:700; color:var(--ff-black);">Support Tickets &amp; Account Requests</h1>

        <?php if ($msg !== ''): ?>
          <div class="ff-state ff-state-success" style="margin-bottom:14px;"><?= htmlspecialchars($msg) ?></div>
        <?php endif; ?>
        <?php if ($err !== ''): ?>
          <div class="ff-state ff-state-danger" style="margin-bottom:14px;"><?= htmlspecialchars($err) ?></div>
        <?php endif; ?>

        <section class="ff-card" style="margin-bottom:16px;">
          <h2 style="margin:0 0 12px; font-size:16px; font-weight:700;">Support Tickets (Customer, Partner &amp; Agent — <?= count($tickets) ?>)</h2>
          <?php if (count($tickets) === 0): ?>
            <div class="ff-state ff-state-empty">No support tickets submitted yet.</div>
          <?php else: ?>
            <div class="ff-table-wrap">
              <table class="ff-table">
                <thead><tr><th>ID</th><th>Sender</th><th>Subject &amp; Message</th><th>Status</th><th>Reply &amp; Save</th></tr></thead>
                <tbody>
                  <?php foreach ($tickets as $t):
                      $badge = $t['status'] === 'resolved' ? 'ff-badge-success' : ($t['status'] === 'in_progress' ? 'ff-badge-warning' : 'ff-badge-danger');
                      $senderType = (string)($t['sender_type'] ?? 'customer');
                      $senderLabel = ucfirst($senderType);
                      if ($senderType === 'agent') {
                          $senderName = (string)($t['agent_name'] ?? 'Agent #' . (int)($t['sender_id'] ?? 0));
                          $senderMobile = (string)($t['agent_mobile'] ?? '-');
                      } elseif ($senderType === 'partner') {
                          $senderName = (string)($t['partner_name'] ?? 'Partner #' . (int)($t['sender_id'] ?? 0));
                          $senderMobile = (string)($t['partner_mobile'] ?? '-');
                      } else {
                          $senderName = (string)($t['customer_name'] ?? 'Customer');
                          $senderMobile = (string)($t['customer_mobile'] ?? '-');
                      }
                  ?>
                    <tr>
                      <td data-label="ID">#<?= (int)$t['ticket_id'] ?></td>
                      <td data-label="Sender">
                        <span class="ff-badge ff-badge-info" style="margin-bottom:4px; display:inline-block;"><?= htmlspecialchars($senderLabel) ?></span><br>
                        <strong><?= htmlspecialchars($senderName) ?></strong><br>
                        <small style="color:var(--ff-muted);"><?= htmlspecialchars($senderMobile) ?></small>
                      </td>
                      <td data-label="Subject">
                        <strong><?= htmlspecialchars((string)$t['subject']) ?></strong><br>
                        <small><?= htmlspecialchars((string)$t['message']) ?></small>
                      </td>
                      <td data-label="Status"><span class="ff-badge <?= $badge ?>"><?= htmlspecialchars((string)$t['status']) ?></span></td>
                      <td data-label="Reply">
                        <form method="post" action="" style="display:flex; gap:6px; flex-wrap:wrap;">
                          <?= ff_csrf_field() ?>
                          <input type="hidden" name="ticket_id" value="<?= (int)$t['ticket_id'] ?>">
                          <select name="status" class="form-select" style="width:auto; min-width:120px;">
                            <option value="open" <?= $t['status'] === 'open' ? 'selected' : '' ?>>Open</option>
                            <option value="in_progress" <?= $t['status'] === 'in_progress' ? 'selected' : '' ?>>In Progress</option>
                            <option value="resolved" <?= $t['status'] === 'resolved' ? 'selected' : '' ?>>Resolved</option>
                          </select>
                          <input type="text" name="admin_reply" value="<?= htmlspecialchars((string)($t['admin_reply'] ?? '')) ?>" placeholder="Reply..." class="form-control" style="min-width:160px; flex:1;">
                          <button type="submit" class="ff-btn ff-btn-primary" style="min-height:36px;">Save</button>
                        </form>
                      </td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          <?php endif; ?>
        </section>

        <section class="ff-card">
          <h2 style="margin:0 0 12px; font-size:16px; font-weight:700;">Account Deletion Requests (<?= count($deletions) ?>)</h2>
          <?php if (count($deletions) === 0): ?>
            <div class="ff-state ff-state-empty">No account deletion requests.</div>
          <?php else: ?>
            <div class="ff-table-wrap">
              <table class="ff-table">
                <thead><tr><th>ID</th><th>Customer</th><th>Mobile</th><th>Reason</th><th>Status</th><th>Requested At</th></tr></thead>
                <tbody>
                  <?php foreach ($deletions as $d): ?>
                    <tr>
                      <td data-label="ID">#<?= (int)$d['request_id'] ?></td>
                      <td data-label="Customer"><strong><?= htmlspecialchars((string)($d['customer_name'] ?? '-')) ?></strong></td>
                      <td data-label="Mobile"><?= htmlspecialchars((string)($d['mobileno'] ?? '-')) ?></td>
                      <td data-label="Reason"><?= htmlspecialchars((string)($d['reason'] ?? '-')) ?></td>
                      <td data-label="Status"><span class="ff-badge ff-badge-warning"><?= htmlspecialchars((string)$d['status']) ?></span></td>
                      <td data-label="Requested At"><?= htmlspecialchars((string)$d['created_at']) ?></td>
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
