<?php
include("admin-session-header.php");
require_once("../library/audit_helper.php");

$msg = '';
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $tid = (int)($_POST['ticket_id'] ?? 0);
    $status = in_array((string)($_POST['status'] ?? ''), ['open', 'in_progress', 'resolved'], true) ? (string)$_POST['status'] : 'open';
    $reply = trim((string)($_POST['admin_reply'] ?? ''));

    if ($tid > 0) {
        $db_class->prepareAndExecute(
            "UPDATE support_tickets SET status = ?, admin_reply = ? WHERE ticket_id = ?",
            [$status, $reply, $tid]
        );
        ff_audit_log($db_class, $utype, (int)$uid, 'ticket_updated', 'support_ticket', $tid, ['status' => $status]);
        $msg = "Ticket #$tid updated.";
    }
}

$tickets = $db_class->fetchAllPrepared(
    "SELECT st.*, c.name AS customer_name, c.mobileno
     FROM support_tickets st
     LEFT JOIN customer c ON c.customer_id = st.customer_id
     ORDER BY st.ticket_id DESC LIMIT 100"
);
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

        <section class="ff-card" style="margin-bottom:16px;">
          <h2 style="margin:0 0 12px; font-size:16px; font-weight:700;">Customer Support Tickets (<?= count($tickets) ?>)</h2>
          <?php if (count($tickets) === 0): ?>
            <div class="ff-state ff-state-empty">No support tickets submitted yet.</div>
          <?php else: ?>
            <div class="ff-table-wrap">
              <table class="ff-table">
                <thead><tr><th>ID</th><th>Customer</th><th>Subject &amp; Message</th><th>Status</th><th>Reply &amp; Save</th></tr></thead>
                <tbody>
                  <?php foreach ($tickets as $t):
                      $badge = $t['status'] === 'resolved' ? 'ff-badge-success' : ($t['status'] === 'in_progress' ? 'ff-badge-warning' : 'ff-badge-danger');
                  ?>
                    <tr>
                      <td data-label="ID">#<?= (int)$t['ticket_id'] ?></td>
                      <td data-label="Customer">
                        <strong><?= htmlspecialchars((string)($t['customer_name'] ?? 'Customer')) ?></strong><br>
                        <small style="color:var(--ff-muted);"><?= htmlspecialchars((string)($t['mobileno'] ?? '-')) ?></small>
                      </td>
                      <td data-label="Subject">
                        <strong><?= htmlspecialchars((string)$t['subject']) ?></strong><br>
                        <small><?= htmlspecialchars((string)$t['message']) ?></small>
                      </td>
                      <td data-label="Status"><span class="ff-badge <?= $badge ?>"><?= htmlspecialchars((string)$t['status']) ?></span></td>
                      <td data-label="Reply">
                        <form method="post" action="" style="display:flex; gap:6px; flex-wrap:wrap;">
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
