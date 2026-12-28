<?php
include("admin-session-header.php");
require_once("../library/NotificationService.php");
require_once("../library/EmailService.php");
require_once("../library/AppPushHelper.php");

$notifier = new NotificationService($db_class);
AppPushHelper::ensureTables($db_class);
$msg = '';
$err = '';

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $action = (string)($_POST['action'] ?? '');

    if ($action === 'save_settings') {
        $enabled = isset($_POST['reminders_enabled']) ? '1' : '0';
        $start = trim((string)($_POST['quiet_hours_start'] ?? '09:00'));
        $end = trim((string)($_POST['quiet_hours_end'] ?? '20:00'));

        foreach (['reminders_enabled' => $enabled, 'quiet_hours_start' => $start, 'quiet_hours_end' => $end] as $k => $v) {
            $db_class->prepareAndExecute(
                "INSERT INTO app_settings (setting_key, setting_val) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_val = VALUES(setting_val)",
                [$k, $v]
            );
        }
        $msg = 'Reminder settings saved.';
    } elseif ($action === 'update_template') {
        $tid = (int)($_POST['template_id'] ?? 0);
        $channel = in_array((string)($_POST['channel'] ?? ''), ['sms', 'whatsapp', 'both'], true) ? (string)$_POST['channel'] : 'both';
        $dltId = trim((string)($_POST['dlt_template_id'] ?? ''));
        $waName = trim((string)($_POST['wa_template_name'] ?? ''));
        $body = trim((string)($_POST['body_template'] ?? ''));
        $active = isset($_POST['is_active']) ? 1 : 0;

        $db_class->prepareAndExecute(
            "UPDATE message_templates SET channel = ?, dlt_template_id = ?, wa_template_name = ?, body_template = ?, is_active = ? WHERE template_id = ?",
            [$channel, $dltId, $waName, $body, $active, $tid]
        );
        $msg = 'Template updated.';
    } elseif ($action === 'queue_reminders') {
        $cnt = $notifier->queueDueReminders();
        $msg = "Queued $cnt reminder(s) for eligible pending schedules.";
    } elseif ($action === 'test_email' && $isSuperAdmin) {
        $testTo = trim((string)($_POST['test_email_to'] ?? ''));
        $html = EmailService::buildBrandedHtml(
            'Devasena Email Integration Test',
            '<p>Hello,</p><p>Your <strong>Devasena</strong> branded email integration is working cleanly! Customers will receive loan approvals, payment updates, and support replies with this header.</p>'
        );
        $res = EmailService::send($testTo, 'Devasena Test', 'Devasena Email Test', $html, 'Your Devasena email integration is working!');
        if ($res['ok']) {
            $msg = 'Test email sent successfully to ' . $testTo . ' via ' . strtoupper((string)($res['provider'] ?? 'email')) . '.';
        } else {
            $err = (string)($res['error'] ?? 'Failed to send test email.');
        }
    } elseif ($action === 'test_push' && $isSuperAdmin) {
        $testCid = (int)($_POST['test_push_cid'] ?? 0);
        if ($testCid <= 0) {
            $err = 'Select a customer with a registered device.';
        } else {
            AppPushHelper::ensureTables($db_class);
            $now = (new DateTime('now', new DateTimeZone('Asia/Kolkata')))->format('Y-m-d H:i:s');
            $db_class->prepareAndExecute(
                "INSERT INTO customer_notifications (customer_id, title, body, category, is_read, created_at)
                 VALUES (?, ?, ?, 'general', 0, ?)",
                [$testCid, 'Devasena Test Push', 'Your Firebase Push Notification is working!', $now]
            );
            $fcmRes = AppPushHelper::sendFcmToCustomer($db_class, $testCid, 'Devasena Test Push', 'Your Firebase Push Notification is working!', 'general');
            if ($fcmRes['ok']) {
                $msg = 'Push notification sent to ' . (int)$fcmRes['sent'] . ' device(s) for Customer #' . $testCid . '.';
            } else {
                $err = 'Bell alert saved, but Firebase Push failed: ' . (string)$fcmRes['error'];
            }
        }
    }
}
$emailProvider = EmailService::activeProvider();
$fcmRaw = trim(ff_env('FCM_SERVICE_ACCOUNT_JSON', ''));
$fcmJson = $fcmRaw !== '' ? json_decode($fcmRaw, true) : null;
$fcmConfigured = is_array($fcmJson) && !empty($fcmJson['project_id']);
$pushDevices = $isSuperAdmin ? $db_class->fetchAllPrepared(
    "SELECT cd.customer_id, c.name, c.mobileno, COUNT(*) AS dev_cnt, MAX(cd.updated_at) AS last_seen
     FROM customer_devices cd
     LEFT JOIN customer c ON c.customer_id = cd.customer_id
     GROUP BY cd.customer_id, c.name, c.mobileno
     ORDER BY last_seen DESC
     LIMIT 50"
) : [];

$remindersEnabled = $notifier->getSetting('reminders_enabled', '1') === '1';
$qStart = $notifier->getSetting('quiet_hours_start', '09:00');
$qEnd = $notifier->getSetting('quiet_hours_end', '20:00');

$langFilter = (string)($_GET['lang'] ?? 'all');
if ($langFilter === 'en' || $langFilter === 'ta') {
    $templates = $db_class->fetchAllPrepared("SELECT * FROM message_templates WHERE language = ? ORDER BY template_id ASC", [$langFilter]);
} else {
    $templates = $db_class->fetchAllPrepared("SELECT * FROM message_templates ORDER BY template_key ASC, language ASC");
}
$logs = $db_class->fetchAllPrepared(
    "SELECT queue_id, channel, phone, template_key, status, attempts, scheduled_for, last_error, sent_at
     FROM message_queue
     ORDER BY queue_id DESC
     LIMIT 50"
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
            <h1 style="margin:0; font-size:20px; font-weight:700; color:var(--ff-black);">WhatsApp &amp; SMS Messaging</h1>
            <div style="font-size:13px; color:var(--ff-muted);">Official WhatsApp Cloud API &amp; DLT HTTPS SMS templates, reminders, and delivery logs</div>
          </div>
          <form method="post" action="" style="margin:0;">
            <input type="hidden" name="action" value="queue_reminders">
            <button type="submit" class="ff-btn ff-btn-brand">Scan &amp; Queue Due Reminders</button>
          </form>
        </div>

        <?php if ($msg !== ''): ?>
          <div class="ff-state ff-state-success" style="margin-bottom:14px;"><?= htmlspecialchars($msg) ?></div>
        <?php endif; ?>
        <?php if ($err !== ''): ?>
          <div class="ff-state ff-state-danger" style="margin-bottom:14px;"><?= htmlspecialchars($err) ?></div>
        <?php endif; ?>

        <?php if ($isSuperAdmin): ?>
          <section class="ff-card" style="margin-bottom:16px;">
            <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:8px; margin-bottom:10px;">
              <h2 style="margin:0; font-size:16px; font-weight:700;">Email Integration (Gmail / Brevo Free)</h2>
              <span class="ff-badge <?= $emailProvider !== 'none' ? 'ff-badge-success' : 'ff-badge-warning' ?>">
                <?= $emailProvider === 'brevo' ? 'Active: Brevo Free API' : ($emailProvider === 'smtp' ? 'Active: Gmail / SMTP' : 'Not Configured') ?>
              </span>
            </div>
            <p style="margin:0 0 12px; font-size:13px; color:var(--ff-muted);">
              To enable free emails, add either <code>BREVO_API_KEY</code> + <code>MAIL_FROM_EMAIL</code> (300/day free, recommended on Railway) or <code>SMTP_USER</code> + <code>SMTP_PASS</code> (your Gmail + 16-digit App Password) in <strong>Railway &rarr; Variables</strong>.
            </p>
            <form method="post" action="" style="display:flex; gap:10px; flex-wrap:wrap; align-items:center;">
              <input type="hidden" name="action" value="test_email">
              <input type="email" name="test_email_to" class="form-control" style="flex:1; min-width:220px;" placeholder="Enter email to send test message..." required>
              <button type="submit" class="ff-btn ff-btn-primary">Send Test Email</button>
            </form>
          </section>

          <section class="ff-card" style="margin-bottom:16px;">
            <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:8px; margin-bottom:10px;">
              <h2 style="margin:0; font-size:16px; font-weight:700;">App Push Notifications (Firebase FCM)</h2>
              <span class="ff-badge <?= $fcmConfigured ? 'ff-badge-success' : 'ff-badge-warning' ?>">
                <?= $fcmConfigured ? 'Configured: ' . htmlspecialchars((string)$fcmJson['project_id']) : 'FCM_SERVICE_ACCOUNT_JSON Missing' ?>
              </span>
            </div>
            <p style="margin:0 0 12px; font-size:13px; color:var(--ff-muted);">
              Registered customer devices: <strong><?= count($pushDevices) ?></strong>. (A device registers automatically when a customer opens APK v1.0.9+ and taps <strong>Allow</strong>.)
            </p>
            <?php if (count($pushDevices) > 0): ?>
              <form method="post" action="" style="display:flex; gap:10px; flex-wrap:wrap; align-items:center;">
                <input type="hidden" name="action" value="test_push">
                <select name="test_push_cid" class="form-select" style="flex:1; min-width:220px;" required>
                  <?php foreach ($pushDevices as $pd): ?>
                    <option value="<?= (int)$pd['customer_id'] ?>">
                      <?= htmlspecialchars((string)($pd['name'] ?: ('Customer #' . $pd['customer_id']))) ?> (<?= htmlspecialchars((string)$pd['mobileno']) ?>) &mdash; <?= (int)$pd['dev_cnt'] ?> device(s)
                    </option>
                  <?php endforeach; ?>
                </select>
                <button type="submit" class="ff-btn ff-btn-primary">Send Test Push</button>
              </form>
            <?php else: ?>
              <div class="ff-state ff-state-warning">No customer devices registered yet. Open APK v1.0.15 on your phone, log in as a customer, and tap Allow for notifications.</div>
            <?php endif; ?>
          </section>
        <?php endif; ?>

        <section class="ff-card" style="margin-bottom:16px;">
          <h2 style="margin:0 0 12px; font-size:16px; font-weight:700;">Reminder Controls &amp; Reasonable Hours (IST)</h2>
          <form method="post" action="" style="display:flex; gap:14px; flex-wrap:wrap; align-items:end;">
            <input type="hidden" name="action" value="save_settings">
            <label style="display:inline-flex; align-items:center; gap:8px; min-height:42px; font-weight:600; font-size:14px;">
              <input type="checkbox" name="reminders_enabled" <?= $remindersEnabled ? 'checked' : '' ?>>
              Enable Automated Payment Reminders
            </label>
            <div>
              <label style="display:block; font-size:12px; font-weight:600; color:var(--ff-muted); margin-bottom:4px;">Allowed Start (IST)</label>
              <input type="time" name="quiet_hours_start" value="<?= htmlspecialchars($qStart) ?>" class="form-control">
            </div>
            <div>
              <label style="display:block; font-size:12px; font-weight:600; color:var(--ff-muted); margin-bottom:4px;">Allowed End (IST)</label>
              <input type="time" name="quiet_hours_end" value="<?= htmlspecialchars($qEnd) ?>" class="form-control">
            </div>
            <button type="submit" class="ff-btn ff-btn-primary">Save Settings</button>
          </form>
        </section>

        <section class="ff-card" style="margin-bottom:16px;">
          <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px; margin-bottom:12px;">
            <h2 style="margin:0; font-size:16px; font-weight:700;">Message Templates (<?= count($templates) ?>)</h2>
            <div style="display:flex; gap:8px;">
              <a href="messages.php" class="ff-btn <?= $langFilter === 'all' ? 'ff-btn-brand' : 'ff-btn-outline' ?>" style="min-height:34px; font-size:13px;">All</a>
              <a href="messages.php?lang=en" class="ff-btn <?= $langFilter === 'en' ? 'ff-btn-brand' : 'ff-btn-outline' ?>" style="min-height:34px; font-size:13px;">English</a>
              <a href="messages.php?lang=ta" class="ff-btn <?= $langFilter === 'ta' ? 'ff-btn-brand' : 'ff-btn-outline' ?>" style="min-height:34px; font-size:13px;">Tamil</a>
            </div>
          </div>
          <div class="ff-table-wrap">
            <table class="ff-table">
              <thead>
                <tr><th>Event</th><th>Language</th><th>Channel</th><th>DLT ID / WA Name</th><th>Body</th><th>Active</th><th>Save</th></tr>
              </thead>
              <tbody>
                <?php foreach ($templates as $t): ?>
                  <tr>
                    <form method="post" action="">
                      <input type="hidden" name="action" value="update_template">
                      <input type="hidden" name="template_id" value="<?= (int)$t['template_id'] ?>">
                      <td data-label="Event">
                        <strong><?= htmlspecialchars((string)$t['template_key']) ?></strong><br>
                        <span class="ff-badge <?= (int)$t['is_essential'] === 1 ? 'ff-badge-neutral' : 'ff-badge-warning' ?>"><?= (int)$t['is_essential'] === 1 ? 'Essential' : 'Reminder' ?></span>
                      </td>
                      <td data-label="Language">
                        <span class="ff-badge ff-badge-neutral"><?= $t['language'] === 'ta' ? 'Tamil' : 'English' ?></span>
                      </td>
                      <td data-label="Channel">
                        <select name="channel" class="form-select" style="min-width:140px;">
                          <option value="both" <?= $t['channel'] === 'both' ? 'selected' : '' ?>>Both (SMS + WA)</option>
                          <option value="sms" <?= $t['channel'] === 'sms' ? 'selected' : '' ?>>SMS Only</option>
                          <option value="whatsapp" <?= $t['channel'] === 'whatsapp' ? 'selected' : '' ?>>WhatsApp Only</option>
                        </select>
                      </td>
                      <td data-label="DLT / WA">
                        <input type="text" name="dlt_template_id" value="<?= htmlspecialchars((string)$t['dlt_template_id']) ?>" placeholder="DLT Template ID" class="form-control" style="margin-bottom:6px; min-width:150px;">
                        <input type="text" name="wa_template_name" value="<?= htmlspecialchars((string)$t['wa_template_name']) ?>" placeholder="WA Template Name" class="form-control" style="min-width:150px;">
                      </td>
                      <td data-label="Body">
                        <textarea name="body_template" rows="2" class="form-control" style="min-width:240px;"><?= htmlspecialchars((string)$t['body_template']) ?></textarea>
                      </td>
                      <td data-label="Active">
                        <input type="checkbox" name="is_active" <?= (int)$t['is_active'] === 1 ? 'checked' : '' ?>>
                      </td>
                      <td data-label="Save">
                        <button type="submit" class="ff-btn ff-btn-primary" style="min-height:36px;">Save</button>
                      </td>
                    </form>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        </section>

        <section class="ff-card">
          <h2 style="margin:0 0 12px; font-size:16px; font-weight:700;">Delivery Queue &amp; Logs (Latest 50)</h2>
          <?php if (count($logs) === 0): ?>
            <div class="ff-state ff-state-empty">No queued or sent messages yet.</div>
          <?php else: ?>
            <div class="ff-table-wrap">
              <table class="ff-table">
                <thead>
                  <tr><th>ID</th><th>Channel</th><th>Phone</th><th>Template</th><th>Status</th><th>Attempts</th><th>Scheduled</th><th>Error</th></tr>
                </thead>
                <tbody>
                  <?php foreach ($logs as $l):
                      $badge = $l['status'] === 'sent' ? 'ff-badge-success' : ($l['status'] === 'failed' ? 'ff-badge-danger' : 'ff-badge-warning');
                  ?>
                    <tr>
                      <td data-label="ID">#<?= (int)$l['queue_id'] ?></td>
                      <td data-label="Channel"><?= htmlspecialchars(strtoupper((string)$l['channel'])) ?></td>
                      <td data-label="Phone"><?= htmlspecialchars((string)$l['phone']) ?></td>
                      <td data-label="Template"><?= htmlspecialchars((string)$l['template_key']) ?></td>
                      <td data-label="Status"><span class="ff-badge <?= $badge ?>"><?= htmlspecialchars((string)$l['status']) ?></span></td>
                      <td data-label="Attempts"><?= (int)$l['attempts'] ?></td>
                      <td data-label="Scheduled"><?= htmlspecialchars((string)$l['scheduled_for']) ?></td>
                      <td data-label="Error"><?= htmlspecialchars((string)($l['last_error'] ?: '-')) ?></td>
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
