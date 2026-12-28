<?php
session_start();
require_once __DIR__ . '/library/databaseclass.php';
require_once __DIR__ . '/library/auth_scope.php';
require_once __DIR__ . '/library/security_helper.php';
require_once __DIR__ . '/library/audit_helper.php';
require_once __DIR__ . '/library/totp_helper.php';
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
ff_ensure_must_change_password_columns($db_class);
$err = '';
$usernameVal = '';
$need2fa = !empty($_SESSION['ff_pending_2fa_admin_id']) && !empty($_SESSION['ff_pending_2fa_exp']) && time() <= (int)$_SESSION['ff_pending_2fa_exp'];

if (!empty($_GET['timeout'])) {
  $err = 'Your session expired due to inactivity. Please sign in again.';
} elseif (!empty($_GET['logged_out'])) {
  $err = '';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['totp_step'])) {
  if (!ff_verify_csrf()) {
    $err = 'Invalid or expired form token. Please refresh and try again.';
  } elseif (!$need2fa) {
    unset($_SESSION['ff_pending_2fa_admin_id'], $_SESSION['ff_pending_2fa_exp']);
    $need2fa = false;
    $err = '2FA session expired. Please sign in again.';
  } else {
    $pAdminId = (int)$_SESSION['ff_pending_2fa_admin_id'];
    $code = (string)($_POST['totp_code'] ?? '');
    $row = $db_class->fetchOnePrepared(
      "SELECT admin_id, branch_id, district_id, users_type, users_active_sts, session_version, totp_secret, totp_enabled FROM admin WHERE admin_id = ? AND users_active_sts = 'Y' LIMIT 1",
      [$pAdminId]
    );
    if ($row && (int)($row['totp_enabled'] ?? 0) === 1 && ff_totp_verify_code((string)($row['totp_secret'] ?? ''), $code)) {
      session_regenerate_id(true);
      $_SESSION = [
        'admin_session' => (int)$row['admin_id'],
        'admin_branch_id' => (int)$row['branch_id'],
        'admin_district_id' => (int)($row['district_id'] ?? 0),
        'admin_role' => (string)$row['users_type'],
        'ff_session_version' => (int)($row['session_version'] ?? 1),
        'ff_last_activity' => time(),
      ];
      $now = new DateTime('now', new DateTimeZone('Asia/Kolkata'));
      $db_class->prepareAndExecute("UPDATE admin SET users_last_login_date = ?, users_last_login_time = ? WHERE admin_id = ?", [$now->format('Y/m/d'), $now->format('H:i:s'), (int)$row['admin_id']]);
      header('Location: admin_panel/userwelcome.php');
      exit();
    }
    $err = 'Invalid 6-digit Authenticator code.';
  }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !isset($_POST['totp_step'])) {
  $usernameVal = trim((string) ($_POST['username'] ?? ''));
  $rawPw = (string) ($_POST['password'] ?? '');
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
        "SELECT admin_id, users_contact_name, users_login_password, branch_id, district_id, users_type, users_active_sts, session_version, totp_enabled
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
        if (($row['users_active_sts'] ?? '') === 'Y' && DatabaseClass::verifyPassword($rawPw, (string) $row['users_login_password'])) {
          ff_clear_login_failures('staff_unified', $usernameVal);
          if (DatabaseClass::needsPasswordRehash((string) $row['users_login_password'])) {
            $db_class->prepareAndExecute("UPDATE admin SET users_login_password = ? WHERE admin_id = ?", [DatabaseClass::hashPassword($rawPw), (int) $row['admin_id']]);
          }
          if (strcasecmp((string)$row['users_type'], 'Super Admin') === 0 && (int)($row['totp_enabled'] ?? 0) === 1) {
            session_regenerate_id(true);
            $_SESSION['ff_pending_2fa_admin_id'] = (int)$row['admin_id'];
            $_SESSION['ff_pending_2fa_exp'] = time() + 300;
            $need2fa = true;
          } else {
            session_regenerate_id(true);
            $_SESSION = [
              'admin_session' => (int) $row['admin_id'],
              'admin_branch_id' => (int) $row['branch_id'],
              'admin_district_id' => (int) ($row['district_id'] ?? 0),
              'admin_role' => (string) $row['users_type'],
              'ff_session_version' => (int) ($row['session_version'] ?? 1),
              'ff_last_activity' => time(),
            ];
            $now = new DateTime('now', new DateTimeZone('Asia/Kolkata'));
            $db_class->prepareAndExecute("UPDATE admin SET users_last_login_date = ?, users_last_login_time = ? WHERE admin_id = ?", [$now->format('Y/m/d'), $now->format('H:i:s'), (int) $row['admin_id']]);
            header('Location: admin_panel/userwelcome.php');
            exit();
          }
        }
        if (!$need2fa) {
          ff_record_login_failure('staff_unified', $usernameVal);
          $err = $genericErr;
        }
      } elseif (count($partnerHits) === 1) {
        $row = $partnerHits[0];
        if (($row['active_sts'] ?? '') === 'Y' && DatabaseClass::verifyPassword($rawPw, (string) $row['login_password'])) {
          ff_clear_login_failures('staff_unified', $usernameVal);
          session_regenerate_id(true);
          $_SESSION = [
            'partner_session' => (int) $row['partner_id'],
            'ff_session_version' => (int) ($row['session_version'] ?? 1),
            'ff_last_activity' => time(),
          ];
          if (DatabaseClass::needsPasswordRehash((string) $row['login_password'])) {
            $db_class->prepareAndExecute("UPDATE partner SET login_password = ? WHERE partner_id = ?", [DatabaseClass::hashPassword($rawPw), (int) $row['partner_id']]);
          }
          $now = new DateTime('now', new DateTimeZone('Asia/Kolkata'));
          $db_class->prepareAndExecute("UPDATE partner SET last_login_date = ?, last_login_time = ? WHERE partner_id = ?", [$now->format('Y/m/d'), $now->format('H:i:s'), (int) $row['partner_id']]);
          header('Location: partner_panel/userwelcome.php');
          exit();
        }
        ff_record_login_failure('staff_unified', $usernameVal);
        $err = $genericErr;
      } elseif (count($agentHits) === 1) {
        $row = $agentHits[0];
        if (($row['active_sts'] ?? '') === 'Y' && DatabaseClass::verifyPassword($rawPw, (string) $row['password'])) {
          ff_clear_login_failures('staff_unified', $usernameVal);
          session_regenerate_id(true);
          $_SESSION = [
            'agent_session' => (int) $row['agent_id'],
            'agent_branch_id' => (int) $row['branch_id'],
            'ff_session_version' => (int) ($row['session_version'] ?? 1),
            'ff_last_activity' => time(),
          ];
          if (DatabaseClass::needsPasswordRehash((string) $row['password'])) {
            $db_class->prepareAndExecute("UPDATE agent SET password = ? WHERE agent_id = ?", [DatabaseClass::hashPassword($rawPw), (int) $row['agent_id']]);
          }
          $now = new DateTime('now', new DateTimeZone('Asia/Kolkata'));
          $db_class->prepareAndExecute("UPDATE agent SET last_login_date = ?, last_login_time = ? WHERE agent_id = ?", [$now->format('Y/m/d'), $now->format('H:i:s'), (int) $row['agent_id']]);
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
    *,
    *::before,
    *::after {
      box-sizing: border-box;
    }

    html,
    body {
      width: 100%;
      margin: 0;
      padding: 0;
      overflow-x: hidden;
    }

    .ff-landing-wrap {
      position: relative;
      width: 100%;
      min-height: 100vh;
      display: flex;
      flex-direction: column;
      background: #0B0F17;
      overflow-x: hidden;
    }

    .ff-bg-stage {
      position: fixed;
      inset: 0;
      z-index: 0;
      overflow: hidden;
      pointer-events: none;
    }

    .ff-bg-photo {
      position: absolute;
      inset: -4%;
      background:
        linear-gradient(135deg, rgba(11, 15, 23, 0.42), rgba(11, 15, 23, 0.34)),
        url('assets/images/brand/auth-bg.jpg?v=2') center/cover no-repeat #0B0F17;
      animation: ffBgDrift 22s ease-in-out infinite alternate;
      will-change: transform;
    }

    .ff-bg-orb {
      position: absolute;
      border-radius: 999px;
      filter: blur(70px);
      opacity: 0.36;
      will-change: transform, opacity;
    }

    .ff-bg-orb-1 {
      width: 360px;
      height: 360px;
      top: -80px;
      left: -60px;
      background: radial-gradient(circle, rgba(253, 23, 23, 0.75), transparent 70%);
      animation: ffOrbFloat1 14s ease-in-out infinite alternate;
    }

    .ff-bg-orb-2 {
      width: 420px;
      height: 420px;
      bottom: -110px;
      right: -80px;
      background: radial-gradient(circle, rgba(220, 38, 38, 0.65), transparent 70%);
      animation: ffOrbFloat2 18s ease-in-out infinite alternate;
    }

    .ff-bg-sweep {
      position: absolute;
      inset: 0;
      background: linear-gradient(115deg, transparent 35%, rgba(253, 23, 23, 0.10) 50%, transparent 65%);
      transform: translateX(-100%);
      animation: ffLightSweep 11s ease-in-out infinite;
    }

    @keyframes ffBgDrift {
      0% { transform: scale(1) translate3d(0, 0, 0); }
      100% { transform: scale(1.06) translate3d(-1.5%, -1%, 0); }
    }

    @keyframes ffOrbFloat1 {
      0% { transform: translate3d(0, 0, 0) scale(1); opacity: 0.30; }
      100% { transform: translate3d(90px, 60px, 0) scale(1.18); opacity: 0.45; }
    }

    @keyframes ffOrbFloat2 {
      0% { transform: translate3d(0, 0, 0) scale(1); opacity: 0.28; }
      100% { transform: translate3d(-90px, -60px, 0) scale(1.15); opacity: 0.42; }
    }

    @keyframes ffLightSweep {
      0%, 25% { transform: translateX(-100%); }
      75%, 100% { transform: translateX(100%); }
    }

    @keyframes ffCardEnter {
      from { opacity: 0; transform: translateY(14px); }
      to { opacity: 1; transform: translateY(0); }
    }

    @media (prefers-reduced-motion: reduce) {
      .ff-bg-photo, .ff-bg-orb, .ff-bg-sweep, .ff-landing-card {
        animation: none !important;
      }
    }

    .ff-landing-main {
      position: relative;
      z-index: 1;
      flex: 1;
      width: 100%;
      display: flex;
      align-items: center;
      justify-content: center;
      padding: 28px 16px;
    }

    .ff-landing-card {
      width: 100%;
      max-width: 420px;
      background: var(--ff-white);
      border: 1px solid rgba(255, 255, 255, 0.14);
      border-top: 4px solid var(--ff-brand);
      border-radius: 16px;
      padding: 28px 24px;
      box-shadow: 0 24px 60px rgba(0, 0, 0, 0.55);
      animation: ffCardEnter 0.45s ease-out both;
    }

    .ff-field {
      margin-bottom: 16px;
    }

    .ff-field label {
      display: block;
      font-size: 13px;
      font-weight: 600;
      color: var(--ff-black);
      margin-bottom: 6px;
    }

    .ff-input-wrap {
      position: relative;
      display: flex;
      align-items: center;
    }

    .ff-input {
      width: 100%;
      min-height: 44px;
      padding: 10px 40px 10px 12px;
      border: 1px solid var(--ff-border);
      border-radius: 10px;
      font-size: 15px;
      background: var(--ff-white);
      color: var(--ff-black);
      transition: border-color 0.15s ease, box-shadow 0.15s ease;
    }

    .ff-input:focus {
      outline: none;
      border-color: var(--ff-black);
      box-shadow: 0 0 0 3px rgba(17, 17, 17, 0.08);
    }

    .ff-eye-btn {
      position: absolute;
      right: 8px;
      background: transparent;
      border: 0;
      color: var(--ff-muted);
      cursor: pointer;
      padding: 6px;
      display: inline-flex;
      align-items: center;
    }
  </style>
</head>

<body class="ff-landing-wrap">
  <div class="ff-bg-stage" aria-hidden="true">
    <div class="ff-bg-photo"></div>
    <div class="ff-bg-orb ff-bg-orb-1"></div>
    <div class="ff-bg-orb ff-bg-orb-2"></div>
    <div class="ff-bg-sweep"></div>
  </div>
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

      <?php if ($need2fa): ?>
      <form method="post" action="index.php" autocomplete="off">
        <?= ff_csrf_field() ?>
        <input type="hidden" name="totp_step" value="1">
        <div class="ff-field">
          <label for="ffTotpCode">6-Digit Authenticator Code (2FA)</label>
          <input id="ffTotpCode" type="text" name="totp_code" maxlength="6" class="ff-input" style="padding-right:12px; text-align:center; letter-spacing:4px; font-weight:700;" required autofocus placeholder="000000">
        </div>
        <button type="submit" class="ff-btn ff-btn-brand ff-btn-block"
          style="min-height:46px; font-weight:700; font-size:15px;">Verify &amp; Sign In</button>
      </form>
      <?php else: ?>
      <form method="post" action="index.php" autocomplete="off">
        <?= ff_csrf_field() ?>
        <div class="ff-field">
          <label for="ffStaffUser">Username or Mobile Number</label>
          <input id="ffStaffUser" type="text" name="username" class="ff-input" style="padding-right:12px;"
            value="<?= htmlspecialchars($usernameVal) ?>" required autofocus placeholder="Enter username or mobile">
        </div>
        <div class="ff-field">
          <label for="ffStaffPass">Password</label>
          <div class="ff-input-wrap">
            <input id="ffStaffPass" type="password" name="password" class="ff-input" required
              placeholder="Enter password">
            <button type="button" class="ff-eye-btn" aria-label="Show password"
              onclick="var i=document.getElementById('ffStaffPass'); i.type = i.type === 'password' ? 'text' : 'password';">
              <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                stroke-linecap="round" stroke-linejoin="round">
                <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z" />
                <circle cx="12" cy="12" r="3" />
              </svg>
            </button>
          </div>
        </div>
        <button type="submit" class="ff-btn ff-btn-brand ff-btn-block"
          style="min-height:46px; font-weight:700; font-size:15px;">Sign In</button>
      </form>
      <?php endif; ?>

      <div
        style="margin-top:18px; padding-top:14px; border-top:1px solid var(--ff-border); font-size:12px; color:var(--ff-muted); text-align:center;">
        Customers sign in only via the <strong>Devasena Android App</strong>.
        <div style="margin-top:10px; display:flex; gap:8px; justify-content:center; flex-wrap:wrap;">
          <?php if ($apkExists): ?>
            <a href="downloads/devasena-passbook.apk?v=1.0.10" download="devasena-passbook-v1.0.10.apk"
              class="ff-btn ff-btn-outline ff-btn-sm">
              Download Customer APK<?= $apkSizeMb !== '' ? ' (' . htmlspecialchars($apkSizeMb) . ')' : '' ?>
            </a>
          <?php endif; ?>
          <a href="privacy.html" class="ff-btn ff-btn-outline ff-btn-sm">Privacy Policy</a>
        </div>
      </div>
    </div>
  </main>
  <footer style="position:relative; z-index:1; text-align:center; padding:14px; font-size:12px; color:#E5E7EB;">
    &copy; <?= date('Y') ?> devasena.fusionengine.in &middot; Fusion Engine Technology.
  </footer>
</body>

</html>