<?php
require_once __DIR__ . '/_bootstrap.php';
require_once __DIR__ . '/../../library/security_helper.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    ff_json_out(['ok' => false, 'error' => 'Method not allowed'], 405);
}

$in = ff_json_input();
$mobile = preg_replace('/\D+/', '', (string)($in['mobile'] ?? $in['username'] ?? ''));
$password = (string)($in['password'] ?? '');

if (strlen($mobile) !== 10 || $password === '') {
    ff_json_out(['ok' => false, 'error' => 'Enter 10-digit mobile number and password'], 422);
}

$limitErr = ff_check_login_rate_limit('customer_api', $mobile);
if ($limitErr !== null) {
    ff_json_out(['ok' => false, 'error' => $limitErr], 429);
}

$cust = $db_class->fetchOnePrepared(
    "SELECT customer_id, name, mobileno, password, active_sts, must_change_password, terms_accepted_at FROM customer WHERE mobileno = ? AND deleted_at IS NULL LIMIT 1",
    [$mobile]
);
if ($cust === null || ($cust['active_sts'] ?? '') !== 'Y' || !DatabaseClass::verifyPassword($password, (string)$cust['password'])) {
    ff_record_login_failure('customer_api', $mobile);
    ff_json_out(['ok' => false, 'error' => 'Invalid mobile number or password'], 401);
}
ff_clear_login_failures('customer_api', $mobile);

if (DatabaseClass::needsPasswordRehash((string)$cust['password'])) {
    $db_class->prepareAndExecute("UPDATE customer SET password = ? WHERE customer_id = ?", [DatabaseClass::hashPassword($password), $cust['customer_id']]);
}

$plainToken = bin2hex(random_bytes(32));
$hash = hash('sha256', $plainToken);
$exp = (new DateTimeImmutable('+30 days'))->format('Y-m-d H:i:s');

$db_class->prepareAndExecute(
    "INSERT INTO api_tokens (user_type, user_id, token_hash, expires_at) VALUES ('customer', ?, ?, ?)",
    [(int)$cust['customer_id'], $hash, $exp]
);

ff_json_out([
    'ok' => true,
    'token' => $plainToken,
    'must_change_password' => (int)($cust['must_change_password'] ?? 0) === 1,
    'terms_accepted' => !empty($cust['terms_accepted_at']),
    'customer' => [
        'customer_id' => (int)$cust['customer_id'],
        'name' => (string)$cust['name'],
        'mobileno' => (string)$cust['mobileno'],
    ],
]);
