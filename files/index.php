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
      width: 100%;
      min-height: 100vh;
      display: grid;
      grid-template-columns: 46% 54%;
      background: #F8FAFC;
    }

    .ff-brand-panel {
      position: relative;
      display: flex;
      flex-direction: column;
      justify-content: space-between;
      padding: 48px 44px;
      color: #FFFFFF;
      background:
        radial-gradient(circle at 18% 18%, rgba(253, 23, 23, 0.35), transparent 52%),
        radial-gradient(circle at 85% 80%, rgba(185, 28, 28, 0.25), transparent 50%),
        linear-gradient(155deg, #7F1D1D 0%, #2B0909 48%, #0B0F17 100%);
      overflow: hidden;
    }

    .ff-brand-panel::after {
      content: "";
      position: absolute;
      inset: 0;
      background-image: radial-gradient(rgba(255, 255, 255, 0.08) 1px, transparent 1px);
      background-size: 24px 24px;
      pointer-events: none;
    }

    .ff-brand-content {
      position: relative;
      z-index: 1;
      max-width: 440px;
      margin: auto 0;
    }

    .ff-brand-badge {
      display: inline-flex;
      align-items: center;
      gap: 12px;
      background: rgba(255, 255, 255, 0.96);
      padding: 10px 16px;
      border-radius: 14px;
      box-shadow: 0 10px 28px rgba(0, 0, 0, 0.25);
      margin-bottom: 28px;
    }

    .ff-trust-list {
      list-style: none;
      margin: 28px 0 0;
      padding: 0;
      display: flex;
      flex-direction: column;
      gap: 14px;
    }

    .ff-trust-list li {
      display: flex;
      align-items: flex-start;
      gap: 12px;
      font-size: 14px;
      line-height: 1.45;
      color: rgba(255, 255, 255, 0.92);
    }

    .ff-trust-icon {
      flex-shrink: 0;
      width: 22px;
      height: 22px;
      border-radius: 999px;
      background: rgba(253, 23, 23, 0.25);
      border: 1px solid rgba(255, 255, 255, 0.25);
      display: inline-flex;
      align-items: center;
      justify-content: center;
      margin-top: 1px;
    }

    .ff-auth-panel {
      display: flex;
      flex-direction: column;
      min-height: 100vh;
      background: #F8FAFC;
    }

    .ff-landing-main {
      flex: 1;
      width: 100%;
      display: flex;
      align-items: center;
      justify-content: center;
      padding: 32px 20px;
    }

    .ff-landing-card {
      width: 100%;
      max-width: 420px;
      background: var(--ff-white);
      border: 1px solid var(--ff-border);
      border-top: 4px solid var(--ff-brand);
      border-radius: 16px;
      padding: 30px 26px;
      box-shadow: 0 18px 45px rgba(15, 23, 42, 0.08);
    }

    @media (max-width: 899px) {
      .ff-landing-wrap {
        grid-template-columns: 1fr;
      }
      .ff-brand-panel {
        padding: 20px 18px;
      }
      .ff-brand-content {
        margin: 0;
        max-width: 100%;
      }
      .ff-brand-badge {
        margin-bottom: 10px;
        padding: 8px 12px;
      }
      .ff-brand-headline {
        font-size: 20px !important;
      }
      .ff-trust-list,
      .ff-brand-foot {
        display: none;
      }
      .ff-auth-panel {
        min-height: auto;
      }
      .ff-landing-main {
        padding: 20px 16px;
      }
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
  <aside class="ff-brand-panel">
    <div class="ff-brand-content">
      <div class="ff-brand-badge">
        <img src="assets/images/brand/finfriend-logo.png" alt="Devasena" style="height:40px; object-fit:contain;">
      </div>
      <h2 class="ff-brand-headline" style="margin:0 0 10px; font-size:28px; font-weight:800; line-height:1.2; color:#FFFFFF;">
        Simple, Transparent Micro-Lending &amp; Franchise Management
      </h2>
      <p style="margin:0; font-size:14px; line-height:1.6; color:rgba(255,255,255,0.78);">
        One secure portal for Head Office, District Admins, Partners, and Field Agents.
      </p>
      <ul class="ff-trust-list">
        <li>
          <span class="ff-trust-icon">
            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="#FFFFFF" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
          </span>
          <span><strong>District &amp; Branch Isolation</strong> — Every franchise sees only its own customers, loans, and funds.</span>
        </li>
        <li>
          <span class="ff-trust-icon">
            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="#FFFFFF" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
          </span>
          <span><strong>Real-Time Collections &amp; Handover</strong> — Track disbursements, daily dues, fines, and receipts live.</span>
        </li>
        <li>
          <span class="ff-trust-icon">
            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="#FFFFFF" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
          </span>
          <span><strong>Protected Staff Access</strong> — Role-based permissions, 2FA support, and full audit logging.</span>
        </li>
      </ul>
    </div>
    <div class="ff-brand-foot" style="position:relative; z-index:1; font-size:12px; color:rgba(255,255,255,0.6);">
      Devasena Staff &amp; Franchise Portal
    </div>
  </aside>

  <div class="ff-auth-panel">
  <main class="ff-landing-main">
    <div class="ff-landing-card">
      <div style="text-align:center; margin-bottom:20px;">
        <img src="assets/images/brand/finfriend-logo.png" alt="Devasena" style="height:56px; object-fit:contain;">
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
            <a href="downloads/devasena-passbook.apk?v=1.0.5" download="devasena-passbook-v1.0.5.apk"
              class="ff-btn ff-btn-outline ff-btn-sm">
              Download Customer APK<?= $apkSizeMb !== '' ? ' (' . htmlspecialchars($apkSizeMb) . ')' : '' ?>
            </a>
          <?php endif; ?>
          <a href="privacy.html" class="ff-btn ff-btn-outline ff-btn-sm">Privacy Policy</a>
        </div>
      </div>
    </div>
  </main>
  <footer style="text-align:center; padding:14px; font-size:12px; color:var(--ff-muted);">
    &copy; <?= date('Y') ?> devasena.fusionengine.in &middot; Fusion Engine Technology.
  </footer>
  </div>
</body>

</html>