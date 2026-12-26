<?php
/**
 * Single-use, 15-minute Password Reset Link Helper for Agents & Partners.
 */

require_once __DIR__ . '/audit_helper.php';
require_once __DIR__ . '/ui_components.php';

function ff_ensure_password_resets_table(DatabaseClass $db): void
{
    static $done = false;
    if ($done) {
        return;
    }
    $done = true;
    $db->prepareAndExecute(
        "CREATE TABLE IF NOT EXISTS password_resets (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_type VARCHAR(20) NOT NULL,
            user_id INT NOT NULL,
            token_hash CHAR(64) NOT NULL,
            expires_at DATETIME NOT NULL,
            used_at DATETIME NULL DEFAULT NULL,
            created_by_type VARCHAR(20) NOT NULL DEFAULT '',
            created_by_id INT NOT NULL DEFAULT 0,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY uniq_reset_token (token_hash)
        )"
    );
}

function ff_create_password_reset_token(
    DatabaseClass $db,
    string $targetType,
    int $targetId,
    string $actorType,
    int $actorId
): string {
    ff_ensure_password_resets_table($db);
    $plainToken = bin2hex(random_bytes(24));
    $tokenHash = hash('sha256', $plainToken);
    $exp = (new DateTimeImmutable('+15 minutes', new DateTimeZone('Asia/Kolkata')))->format('Y-m-d H:i:s');

    $db->prepareAndExecute(
        "INSERT INTO password_resets (user_type, user_id, token_hash, expires_at, created_by_type, created_by_id)
         VALUES (?, ?, ?, ?, ?, ?)",
        [$targetType, $targetId, $tokenHash, $exp, $actorType, $actorId]
    );
    ff_audit_log($db, $actorType, $actorId, 'password_reset_link_created', $targetType, $targetId, ['expires_at' => $exp]);

    return $plainToken;
}

function ff_consume_password_reset(
    DatabaseClass $db,
    string $targetType,
    string $plainToken,
    string $newPassword
): array {
    ff_ensure_password_resets_table($db);
    if (strlen($newPassword) < 8) {
        return ['ok' => false, 'error' => 'Password must be at least 8 characters long.'];
    }
    $tokenHash = hash('sha256', trim($plainToken));
    $now = (new DateTimeImmutable('now', new DateTimeZone('Asia/Kolkata')))->format('Y-m-d H:i:s');

    $row = $db->fetchOnePrepared(
        "SELECT id, user_id, expires_at, used_at FROM password_resets WHERE user_type = ? AND token_hash = ? LIMIT 1",
        [$targetType, $tokenHash]
    );
    if ($row === null || !empty($row['used_at']) || (string)$row['expires_at'] <= $now) {
        return ['ok' => false, 'error' => 'This reset link is invalid or has expired. Please ask Admin for a new link.'];
    }

    $userId = (int)$row['user_id'];
    $hash = DatabaseClass::hashPassword($newPassword);
    $username = '';

    if ($targetType === 'agent') {
        $uRow = $db->fetchOnePrepared("SELECT username FROM agent WHERE agent_id = ? LIMIT 1", [$userId]);
        $username = (string)($uRow['username'] ?? '');
        $db->prepareAndExecute(
            "UPDATE agent SET password = ?, original_password = '', must_change_password = 0, session_version = session_version + 1 WHERE agent_id = ?",
            [$hash, $userId]
        );
    } elseif ($targetType === 'partner') {
        $uRow = $db->fetchOnePrepared("SELECT login_username FROM partner WHERE partner_id = ? LIMIT 1", [$userId]);
        $username = (string)($uRow['login_username'] ?? '');
        $db->prepareAndExecute(
            "UPDATE partner SET login_password = ?, original_password = '', must_change_password = 0, session_version = session_version + 1 WHERE partner_id = ?",
            [$hash, $userId]
        );
    } else {
        return ['ok' => false, 'error' => 'Unsupported user type.'];
    }

    $db->prepareAndExecute("UPDATE password_resets SET used_at = ? WHERE id = ?", [$now, (int)$row['id']]);
    ff_audit_log($db, $targetType, $userId, 'password_reset_completed', $targetType, $userId, []);

    return ['ok' => true, 'username' => $username];
}

function ff_render_reset_password_page(string $role, DatabaseClass $db): void
{
    $token = trim((string)($_REQUEST['token'] ?? ''));
    $err = '';
    $done = false;
    $doneUsername = '';
    $label = ($role === 'partner') ? 'Partner Portal' : 'Agent App';
    $dateStr = date('d M Y, h:i A');

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $pwd = (string)($_POST['password'] ?? '');
        $confirm = (string)($_POST['confirm_password'] ?? '');
        if ($token === '') {
            $err = 'Missing reset token.';
        } elseif ($pwd !== $confirm) {
            $err = 'Passwords do not match.';
        } else {
            $res = ff_consume_password_reset($db, $role, $token, $pwd);
            if ($res['ok']) {
                $done = true;
                $doneUsername = (string)($res['username'] ?? '');
            } else {
                $err = (string)$res['error'];
            }
        }
    }
    ?>
    <!doctype html>
    <html lang="en">
    <head>
      <meta charset="utf-8">
      <meta name="viewport" content="width=device-width, initial-scale=1">
      <title>Reset Password — Devasena <?= htmlspecialchars($label) ?></title>
      <link rel="shortcut icon" type="image/x-icon" href="../assets/images/brand/finfriend-icon.png">
      <link rel="stylesheet" href="../assets/css/finfriend-ui.css">
      <style>
        .ff-auth-page { min-height: 100vh; display: flex; flex-direction: column; background: url('../assets/images/brand/auth-bg.jpg') center/cover no-repeat fixed #111111; }
        .ff-auth-top { background: var(--ff-white); border-bottom: 1px solid var(--ff-border); padding: 12px 20px; display: flex; align-items: center; justify-content: space-between; gap: 12px; flex-wrap: wrap; }
        .ff-auth-wrap { flex: 1; display: flex; align-items: center; justify-content: center; padding: 24px 16px; }
        .ff-auth-card { width: 100%; max-width: 420px; background: var(--ff-white); border: 1px solid var(--ff-border); border-top: 4px solid var(--ff-brand); border-radius: 16px; padding: 28px 24px; box-shadow: 0 10px 30px rgba(17,17,17,0.06); }
        .ff-field { margin-bottom: 16px; }
        .ff-field label { display: block; font-size: 13px; font-weight: 600; color: var(--ff-black); margin-bottom: 6px; }
        .ff-input-wrap { position: relative; display: flex; align-items: center; }
        .ff-input { width: 100%; min-height: 44px; padding: 10px 40px 10px 38px; border: 1px solid var(--ff-border); border-radius: 10px; font-size: 15px; background: var(--ff-white); color: var(--ff-black); }
        .ff-input:focus { outline: none; border-color: var(--ff-black); }
        .ff-eye-btn { position: absolute; right: 8px; background: transparent; border: 0; color: var(--ff-muted); cursor: pointer; padding: 6px; display: inline-flex; align-items: center; }
      </style>
    </head>
    <body class="ff-auth-page">
      <header class="ff-auth-top">
        <div style="display:flex; align-items:center; gap:10px;">
          <img src="../assets/images/brand/finfriend-icon.png" alt="Devasena" style="width:32px; height:32px; object-fit:contain;">
          <div>
            <div class="ff-brand-wordmark" style="font-size:18px;">Devasena</div>
            <div class="ff-brand-sub">Micro-Lending Platform</div>
          </div>
        </div>
        <span class="ff-header-clock ff-hide-mobile"><?= ff_svg_icon('cal') ?> <span class="ff-clock-text"><?= htmlspecialchars($dateStr) ?></span></span>
      </header>

      <main class="ff-auth-wrap">
        <div class="ff-auth-card">
          <div style="display:flex; align-items:center; gap:12px; margin-bottom:20px;">
            <img src="../assets/images/brand/finfriend-icon.png" alt="Devasena" style="width:40px; height:40px; object-fit:contain;">
            <div>
              <h1 style="margin:0; font-size:20px; font-weight:800; color:var(--ff-black);">Set New Password</h1>
              <div style="font-size:13px; color:var(--ff-muted);">Devasena <?= htmlspecialchars($label) ?></div>
            </div>
          </div>

          <?php if ($done): ?>
            <div class="ff-state ff-state-success" style="margin-bottom:16px;">
              Password updated!<?php if ($doneUsername !== ''): ?> Sign in with username <strong><?= htmlspecialchars($doneUsername) ?></strong> or your mobile number.<?php endif; ?>
            </div>
            <a href="index.php" class="ff-btn ff-btn-brand ff-btn-block">Go to Sign In</a>
          <?php elseif ($token === ''): ?>
            <div class="ff-state ff-state-error" style="margin-bottom:16px;">
              Invalid or missing reset link. Please ask your Admin for a new reset link.
            </div>
            <a href="index.php" class="ff-btn ff-btn-outline ff-btn-block">Back to Sign In</a>
          <?php else: ?>
            <?php if ($err !== ''): ?>
              <div class="ff-state ff-state-error" style="margin-bottom:16px;"><?= htmlspecialchars($err) ?></div>
            <?php endif; ?>
            <form method="post" action="">
              <input type="hidden" name="token" value="<?= htmlspecialchars($token) ?>">
              <div class="ff-field">
                <label for="ffNewPwd">New Password (min 8 chars)</label>
                <div class="ff-input-wrap">
                  <span style="position:absolute; left:12px; color:var(--ff-muted); display:inline-flex; pointer-events:none;"><?= ff_svg_icon('lock') ?></span>
                  <input id="ffNewPwd" name="password" type="password" class="ff-input" minlength="8" placeholder="Enter new password" required>
                  <button type="button" class="ff-eye-btn" aria-label="Show or hide password" onclick="var p=document.getElementById('ffNewPwd');p.type=p.type==='password'?'text':'password';">
                    <?= ff_svg_icon('eye') ?>
                  </button>
                </div>
              </div>
              <div class="ff-field">
                <label for="ffConfirmPwd">Confirm Password</label>
                <div class="ff-input-wrap">
                  <span style="position:absolute; left:12px; color:var(--ff-muted); display:inline-flex; pointer-events:none;"><?= ff_svg_icon('lock') ?></span>
                  <input id="ffConfirmPwd" name="confirm_password" type="password" class="ff-input" minlength="8" placeholder="Re-enter new password" required>
                  <button type="button" class="ff-eye-btn" aria-label="Show or hide password" onclick="var p=document.getElementById('ffConfirmPwd');p.type=p.type==='password'?'text':'password';">
                    <?= ff_svg_icon('eye') ?>
                  </button>
                </div>
              </div>
              <button type="submit" class="ff-btn ff-btn-brand ff-btn-block">Save New Password</button>
            </form>
          <?php endif; ?>
        </div>
      </main>

      <footer style="text-align:center; padding:14px; font-size:12px; color:var(--ff-muted);">
        &copy; <?= date('Y') ?> devasena.fusionengine.in &middot; Fusion Engine Technology. All rights reserved.
      </footer>
    </body>
    </html>
    <?php
}
