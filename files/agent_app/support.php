<?php
include("admin-session-header.php");
require_once("../library/support_helper.php");

[$tickets, $msg, $err] = ff_handle_role_support_tickets($db_class, 'agent', (int)$uid, (int)$agent_branch_id);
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
        <h1 style="margin:0 0 16px; font-size:20px; font-weight:700; color:var(--ff-black);">Support</h1>

        <?php if ($msg !== ''): ?>
          <div class="ff-state ff-state-success" style="margin-bottom:14px;"><?= htmlspecialchars($msg) ?></div>
        <?php endif; ?>
        <?php if ($err !== ''): ?>
          <div class="ff-state ff-state-danger" style="margin-bottom:14px;"><?= htmlspecialchars($err) ?></div>
        <?php endif; ?>

        <section class="ff-card" style="margin-bottom:16px;">
          <h2 style="margin:0 0 12px; font-size:16px; font-weight:700;">Raise Support Ticket to Admin</h2>
          <form method="post" action="" class="row g-3">
            <?= ff_csrf_field() ?>
            <div class="col-md-5">
              <label class="form-label">Subject</label>
              <input type="text" name="subject" class="form-control" maxlength="200" required placeholder="Brief summary of issue">
            </div>
            <div class="col-md-7">
              <label class="form-label">Message</label>
              <input type="text" name="message" class="form-control" required placeholder="Describe your issue for branch Admin">
            </div>
            <div class="col-12">
              <button type="submit" class="ff-btn ff-btn-brand">Submit Ticket</button>
            </div>
          </form>
        </section>

        <section class="ff-card">
          <h2 style="margin:0 0 12px; font-size:16px; font-weight:700;">My Support Tickets (<?= count($tickets) ?>)</h2>
          <?php if (count($tickets) === 0): ?>
            <div class="ff-state ff-state-empty">You have not submitted any support tickets yet.</div>
          <?php else: ?>
            <div class="ff-table-wrap">
              <table class="ff-table">
                <thead><tr><th>ID</th><th>Subject &amp; Message</th><th>Status</th><th>Admin Reply</th><th>Updated</th></tr></thead>
                <tbody>
                  <?php foreach ($tickets as $t):
                      $badge = $t['status'] === 'resolved' ? 'ff-badge-success' : ($t['status'] === 'in_progress' ? 'ff-badge-warning' : 'ff-badge-danger');
                  ?>
                    <tr>
                      <td data-label="ID">#<?= (int)$t['ticket_id'] ?></td>
                      <td data-label="Subject">
                        <strong><?= htmlspecialchars((string)$t['subject']) ?></strong><br>
                        <small><?= htmlspecialchars((string)$t['message']) ?></small>
                      </td>
                      <td data-label="Status"><span class="ff-badge <?= $badge ?>"><?= htmlspecialchars((string)$t['status']) ?></span></td>
                      <td data-label="Admin Reply"><?= htmlspecialchars((string)($t['admin_reply'] ?: 'Pending reply')) ?></td>
                      <td data-label="Updated"><?= htmlspecialchars((string)$t['updated_at']) ?></td>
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
