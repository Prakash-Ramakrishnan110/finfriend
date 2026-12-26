<?php
require_once __DIR__ . '/_bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    ff_json_out(['ok' => false, 'error' => 'Method not allowed'], 405);
}

$cid = ff_require_customer_token($db_class, true);
$in = ff_json_input();
$newPwd = (string)($in['new_password'] ?? '');
$confirmPwd = (string)($in['confirm_password'] ?? '');

if (strlen($newPwd) < 8) {
    ff_json_out(['ok' => false, 'error' => 'New password must be at least 8 characters.'], 422);
}
if ($confirmPwd !== '' && $newPwd !== $confirmPwd) {
    ff_json_out(['ok' => false, 'error' => 'Passwords do not match.'], 422);
}

$hash = DatabaseClass::hashPassword($newPwd);
$db_class->prepareAndExecute(
    "UPDATE customer SET password = ?, original_password = '', must_change_password = 0, session_version = session_version + 1 WHERE customer_id = ?",
    [$hash, $cid]
);

// Revoke all previous tokens for this customer and issue a fresh token
$db_class->prepareAndExecute("DELETE FROM api_tokens WHERE user_type = 'customer' AND user_id = ?", [$cid]);
$newToken = bin2hex(random_bytes(32));
$expires = (new DateTimeImmutable('+30 days'))->format('Y-m-d H:i:s');
$db_class->prepareAndExecute(
    "INSERT INTO api_tokens (user_type, user_id, token_hash, expires_at) VALUES ('customer', ?, ?, ?)",
    [$cid, hash('sha256', $newToken), $expires]
);

ff_json_out([
    'ok' => true,
    'token' => $newToken,
    'expires_at' => $expires,
    'message' => 'Password updated successfully.',
]);
