<?php
/**
 * Single-use, 15-minute Password Reset Link Helper for Agents & Partners.
 */

require_once __DIR__ . '/audit_helper.php';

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

    if ($targetType === 'agent') {
        $db->prepareAndExecute(
            "UPDATE agent SET password = ?, original_password = '' WHERE agent_id = ?",
            [$hash, $userId]
        );
    } elseif ($targetType === 'partner') {
        $db->prepareAndExecute(
            "UPDATE partner SET login_password = ?, original_password = '' WHERE partner_id = ?",
            [$hash, $userId]
        );
    } else {
        return ['ok' => false, 'error' => 'Unsupported user type.'];
    }

    $db->prepareAndExecute("UPDATE password_resets SET used_at = ? WHERE id = ?", [$now, (int)$row['id']]);
    ff_audit_log($db, $targetType, $userId, 'password_reset_completed', $targetType, $userId, []);

    return ['ok' => true];
}

function ff_render_reset_password_page(string $role, DatabaseClass $db): void
{
    $token = trim((string)($_REQUEST['token'] ?? ''));
    $err = '';
    $done = false;
    $label = ($role === 'partner') ? 'Partner Portal' : 'Agent App';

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
    </head>
    <body style="min-height:100vh; display:flex; align-items:center; justify-content:center; padding:24px 16px; background:url('../assets/images/brand/auth-bg.jpg') center/cover no-repeat fixed #111111;">
      <div style="width:100%; max-width:420px; background:#fff; border-radius:16px; border-top:4px solid var(--ff-brand); padding:28px 24px; box-shadow:0 16px 40px rgba(0,0,0,0.28);">
        <div style="display:flex; align-items:center; gap:10px; margin-bottom:16px;">
          <img src="../assets/images/brand/finfriend-icon.png" alt="Devasena" style="width:36px; height:36px; object-fit:contain;">
          <div>
            <div style="font-weight:800; font-size:18px; color:var(--ff-black);">Set New Password</div>
            <div style="font-size:12px; color:var(--ff-muted);">Devasena <?= htmlspecialchars($label) ?></div>
          </div>
        </div>

        <?php if ($done): ?>
          <div class="ff-state ff-state-success" style="margin-bottom:16px;">
            Your password has been updated. You can now sign in with your new password.
          </div>
          <a href="index.php" class="ff-btn ff-btn-brand ff-btn-block">Go to Sign In</a>
        <?php elseif ($token === ''): ?>
          <div class="ff-state ff-state-danger" style="margin-bottom:16px;">
            Invalid or missing reset link. Please ask your Admin for a new reset link.
          </div>
          <a href="index.php" class="ff-btn ff-btn-outline ff-btn-block">Back to Sign In</a>
        <?php else: ?>
          <?php if ($err !== ''): ?>
            <div class="ff-state ff-state-danger" style="margin-bottom:14px;"><?= htmlspecialchars($err) ?></div>
          <?php endif; ?>
          <form method="post" action="">
            <input type="hidden" name="token" value="<?= htmlspecialchars($token) ?>">
            <div style="margin-bottom:14px;">
              <label style="display:block; font-size:13px; font-weight:600; margin-bottom:6px;">New Password (min 8 chars)</label>
              <input type="password" name="password" required minlength="8" class="form-control" placeholder="Enter new password">
            </div>
            <div style="margin-bottom:18px;">
              <label style="display:block; font-size:13px; font-weight:600; margin-bottom:6px;">Confirm Password</label>
              <input type="password" name="confirm_password" required minlength="8" class="form-control" placeholder="Re-enter new password">
            </div>
            <button type="submit" class="ff-btn ff-btn-brand ff-btn-block">Save New Password</button>
          </form>
        <?php endif; ?>
      </div>
    </body>
    </html>
    <?php
}
