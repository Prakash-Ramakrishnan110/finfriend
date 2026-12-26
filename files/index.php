<?php
session_start();
require_once __DIR__ . '/library/databaseclass.php';
require_once __DIR__ . '/library/security_helper.php';
require_once __DIR__ . '/library/audit_helper.php';
require_once __DIR__ . '/library/ui_components.php';

ff_send_no_cache_headers();

if (!empty($_SESSION['admin_session'])) {
    header('Location: admin_panel/userwelcome.php');
    exit();
}
if (!empty($_SESSION['partner_session'])) {
    header('Location: partner_panel/userwelcome.php');
    exit();
}
if (!empty($_SESSION['agent_session'])) {
    header('Location: agent_app/userwelcome.php');
    exit();
}

$db_class = new DatabaseClass();
$err = '';
$usernameVal = '';

if (!empty($_GET['timeout'])) {
    $err = 'Your session expired due to inactivity. Please sign in again.';
} elseif (!empty($_GET['logged_out'])) {
    $err = '';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $usernameVal = trim((string)($_POST['username'] ?? ''));
    $rawPw = (string)($_POST['password'] ?? '');
    $genericErr = 'Invalid username or password.';

    if (!ff_verify_csrf()) {
        $err = 'Invalid or expired form token. Please refresh and try again.';
    } elseif ($usernameVal === '' || $rawPw === '') {
        $err = $genericErr;
    } else {
        $limitErr = ff_check_login_rate_limit('staff_unified', $usernameVal);
        if ($limitErr !== null) {
            $err = $limitErr;
        } else {
            $adminHits = $db_class->fetchAllPrepared(
                "SELECT admin_id, users_contact_name, users_login_password, branch_id, district_id, users_type, users_active_sts, session_version
                 FROM admin WHERE users_login_username = ?",
                [$usernameVal]
            );
            $partnerHits = $db_class->fetchAllPrepared(
                "SELECT partner_id, contact_name, login_password, active_sts, session_version
                 FROM partner WHERE login_username = ? OR contact_mobileno = ?",
                [$usernameVal, $usernameVal]
            );
            $agentHits = $db_class->fetchAllPrepared(
                "SELECT agent_id, name, password, branch_id, active_sts, session_version
                 FROM agent WHERE username = ? OR mobileno = ?",
                [$usernameVal, $usernameVal]
            );

            $rolesMatched = (count($adminHits) > 0 ? 1 : 0) + (count($partnerHits) > 0 ? 1 : 0) + (count($agentHits) > 0 ? 1 : 0);

            if ($rolesMatched > 1) {
                ff_record_login_failure('staff_unified', $usernameVal);
                ff_audit_log($db_class, 'system', 0, 'ambiguous_staff_username', 'auth', null, ['identifier' => $usernameVal]);
                $err = $genericErr;
            } elseif (count($adminHits) === 1) {
                $row = $adminHits[0];
                if (($row['users_active_sts'] ?? '') === 'Y' && DatabaseClass::verifyPassword($rawPw, (string)$row['users_login_password'])) {
                    ff_clear_login_failures('staff_unified', $usernameVal);
                    session_regenerate_id(true);
                    $_SESSION = [
                        'admin_session' => (int)$row['admin_id'],
                        'admin_branch_id' => (int)$row['branch_id'],
                        'admin_district_id' => (int)($row['district_id'] ?? 0),
                        'admin_role' => (string)$row['users_type'],
                        'ff_session_version' => (int)($row['session_version'] ?? 1),
                        'ff_last_activity' => time(),
                    ];
                    if (DatabaseClass::needsPasswordRehash((string)$row['users_login_password'])) {
                        $db_class->prepareAndExecute("UPDATE admin SET users_login_password = ? WHERE admin_id = ?", [DatabaseClass::hashPassword($rawPw), (int)$row['admin_id']]);
                    }
                    $now = new DateTime('now', new DateTimeZone('Asia/Kolkata'));
                    $db_class->prepareAndExecute("UPDATE admin SET users_last_login_date = ?, users_last_login_time = ? WHERE admin_id = ?", [$now->format('Y/m/d'), $now->format('H:i:s'), (int)$row['admin_id']]);
                    header('Location: admin_panel/userwelcome.php');
                    exit();
                }
                ff_record_login_failure('staff_unified', $usernameVal);
                $err = $genericErr;
            } elseif (count($partnerHits) === 1) {
                $row = $partnerHits[0];
                if (($row['active_sts'] ?? '') === 'Y' && DatabaseClass::verifyPassword($rawPw, (string)$row['login_password'])) {
                    ff_clear_login_failures('staff_unified', $usernameVal);
                    session_regenerate_id(true);
                    $_SESSION = [
                        'partner_session' => (int)$row['partner_id'],
                        'ff_session_version' => (int)($row['session_version'] ?? 1),
                        'ff_last_activity' => time(),
                    ];
                    if (DatabaseClass::needsPasswordRehash((string)$row['login_password'])) {
                        $db_class->prepareAndExecute("UPDATE partner SET login_password = ? WHERE partner_id = ?", [DatabaseClass::hashPassword($rawPw), (int)$row['partner_id']]);
                    }
                    $now = new DateTime('now', new DateTimeZone('Asia/Kolkata'));
                    $db_class->prepareAndExecute("UPDATE partner SET last_login_date = ?, last_login_time = ? WHERE partner_id = ?", [$now->format('Y/m/d'), $now->format('H:i:s'), (int)$row['partner_id']]);
                    header('Location: partner_panel/userwelcome.php');
                    exit();
                }
                ff_record_login_failure('staff_unified', $usernameVal);
                $err = $genericErr;
            } elseif (count($agentHits) === 1) {
                $row = $agentHits[0];
                if (($row['active_sts'] ?? '') === 'Y' && DatabaseClass::verifyPassword($rawPw, (string)$row['password'])) {
                    ff_clear_login_failures('staff_unified', $usernameVal);
                    session_regenerate_id(true);
                    $_SESSION = [
                        'agent_session' => (int)$row['agent_id'],
                        'agent_branch_id' => (int)$row['branch_id'],
                        'ff_session_version' => (int)($row['session_version'] ?? 1),
                        'ff_last_activity' => time(),
                    ];
                    if (DatabaseClass::needsPasswordRehash((string)$row['password'])) {
                        $db_class->prepareAndExecute("UPDATE agent SET password = ? WHERE agent_id = ?", [DatabaseClass::hashPassword($rawPw), (int)$row['agent_id']]);
                    }
                    $now = new DateTime('now', new DateTimeZone('Asia/Kolkata'));
                    $db_class->prepareAndExecute("UPDATE agent SET last_login_date = ?, last_login_time = ? WHERE agent_id = ?", [$now->format('Y/m/d'), $now->format('H:i:s'), (int)$row['agent_id']]);
                    header('Location: agent_app/userwelcome.php');
                    exit();
                }
                ff_record_login_failure('staff_unified', $usernameVal);
                $err = $genericErr;
            } else {
                ff_record_login_failure('staff_unified', $usernameVal);
                $err = $genericErr;
            }
        }
    }
}

$apkAbs = __DIR__ . '/downloads/devasena-passbook.apk';
$apkExists = file_exists($apkAbs);
$apkSizeMb = $apkExists ? number_format(filesize($apkAbs) / (1024 * 1024), 1) . ' MB' : '';
?>
<!doctype html>
<html lang="en" dir="ltr">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Staff Sign In — Devasena</title>
  <link rel="icon" href="assets/images/brand/finfriend-icon.png">
  <link rel="manifest" href="/manifest.webmanifest">
  <meta name="theme-color" content="#FD1717">
  <link rel="stylesheet" href="assets/css/finfriend-ui.css">
  <style>
    .ff-landing-wrap {
      min-height: 100vh;
      display: flex;
      flex-direction: column;
      background:
        linear-gradient(135deg, rgba(17, 17, 17, 0.78), rgba(17, 17, 17, 0.58)),
        url('assets/images/brand/auth-bg.jpg') center/cover no-repeat fixed;
    }
    .ff-landing-main { flex: 1; display: flex; align-items: center; justify-content: center; padding: 28px 16px; }
    .ff-landing-card {
      width: 100%; max-width: 460px; background: var(--ff-white);
      border: 1px solid var(--ff-border); border-top: 4px solid var(--ff-brand);
      border-radius: 18px; padding: 28px; box-shadow: 0 24px 60px rgba(0, 0, 0, 0.30);
    }
  </style>
</head>
<body class="ff-landing-wrap">
  <main class="ff-landing-main">
    <div class="ff-landing-card">
      <div style="text-align:center; margin-bottom:20px;">
        <img src="assets/images/brand/finfriend-logo.png" alt="Devasena" style="height:64px; object-fit:contain;">
        <h1 style="margin:10px 0 4px; font-size:20px; font-weight:800; color:var(--ff-black);">Staff Portal Sign In</h1>
        <p style="margin:0; font-size:13px; color:var(--ff-muted);">Super Admin, Admin, Partner &amp; Agent Login</p>
      </div>

      <?php if ($err !== ''): ?>
        <div class="ff-state ff-state-danger" style="margin-bottom:14px;"><?= htmlspecialchars($err) ?></div>
      <?php endif; ?>

      <form method="post" action="index.php" autocomplete="off">
        <?= ff_csrf_field() ?>
        <div style="margin-bottom:12px;">
          <label style="display:block; font-size:13px; font-weight:600; margin-bottom:6px;">Username or Mobile Number</label>
          <input type="text" name="username" class="form-control" value="<?= htmlspecialchars($usernameVal) ?>" required autofocus placeholder="Enter username or mobile">
        </div>
        <div style="margin-bottom:16px;">
          <label style="display:block; font-size:13px; font-weight:600; margin-bottom:6px;">Password</label>
          <input type="password" name="password" class="form-control" required placeholder="Enter password">
        </div>
        <button type="submit" class="ff-btn ff-btn-brand ff-btn-block" style="min-height:44px; font-weight:700;">Sign In</button>
      </form>

      <div style="margin-top:18px; padding-top:14px; border-top:1px solid var(--ff-border); font-size:12px; color:var(--ff-muted); text-align:center;">
        Customers sign in only via the <strong>Devasena Android App</strong>.
        <div style="margin-top:10px; display:flex; gap:8px; justify-content:center; flex-wrap:wrap;">
          <?php if ($apkExists): ?>
            <a href="downloads/devasena-passbook.apk?v=1.0.4" download="devasena-passbook-v1.0.4.apk" class="ff-btn ff-btn-outline ff-btn-sm">
              Download Customer APK<?= $apkSizeMb !== '' ? ' (' . htmlspecialchars($apkSizeMb) . ')' : '' ?>
            </a>
          <?php endif; ?>
          <a href="privacy.html" class="ff-btn ff-btn-outline ff-btn-sm">Privacy Policy</a>
        </div>
      </div>
    </div>
  </main>
  <footer style="text-align:center; padding:14px; font-size:12px; color:#E5E7EB;">
    &copy; <?= date('Y') ?> devasena.fusionengine.in &middot; Fusion Engine Technology.
  </footer>
</body>
</html>
