<?php
require_once __DIR__ . '/_bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    ff_json_out(['ok' => false, 'error' => 'Method not allowed'], 405);
}

$in = ff_json_input();
$name = trim((string)($in['name'] ?? ''));
$mobile = preg_replace('/\D+/', '', (string)($in['mobile'] ?? ''));
$whatsapp = preg_replace('/\D+/', '', (string)($in['whatsapp_no'] ?? $mobile));
$password = (string)($in['password'] ?? '');

if ($name === '' || strlen($mobile) !== 10 || strlen($password) < 6) {
    ff_json_out(['ok' => false, 'error' => 'Enter full name, 10-digit mobile, and password (min 6 chars)'], 422);
}

$dup = $db_class->fetchOnePrepared(
    "SELECT customer_id FROM customer WHERE mobileno = ? AND deleted_at IS NULL LIMIT 1",
    [$mobile]
);
if ($dup !== null) {
    ff_json_out(['ok' => false, 'error' => 'An account with this mobile number already exists'], 409);
}

$timezone = new DateTimeZone('Asia/Kolkata');
$now = new DateTime('now', $timezone);
$d = $now->format('Y-m-d');
$t = $now->format('H:i:s');
$hash = DatabaseClass::hashPassword($password);

$db_class->prepareAndExecute(
    "INSERT INTO customer (
        company_id, company_name, name, mobileno, whatsapp_no, email_id, address, pincode, dob,
        password, profile_photo, bank_name, bank_ac_no, bank_ifsc_code, upi_id, bank_proof,
        bank_verification_status, pan_card_no, pan_proof, pan_verification_status,
        aadhar_card_no, aadhar_card_proof, aadhar_card_verification_status,
        latitude, longitude, active_sts, performance_color,
        created_date, created_time, created_by, created_by_id,
        edited_date, edited_time, edited_by, edited_by_id,
        original_password, last_login_date, last_login_time,
        agent_id, otp, work, nominee, cibil_score, alternative_mn,
        nominee_aadhar_image, current_address, current_pincode, prime, branch_id, google_map_link
    ) VALUES (
        1, 'FinFriend', ?, ?, ?, '', '', '', '',
        ?, '', '', '', '', '', '',
        'Pending', '', '', 'Pending',
        '', '', 'Pending',
        '', '', 'N', 'Green',
        ?, ?, 'customer_app', 0,
        ?, ?, 'customer_app', 0,
        '', ?, ?,
        0, '', '', '', 0, '',
        '', '', '', 'N', 1, ''
    )",
    [$name, $mobile, $whatsapp !== '' ? $whatsapp : $mobile, $hash, $d, $t, $d, $t, $d, $t]
);

$custId = (int)$db_class->lastInsertId();
$plainToken = bin2hex(random_bytes(32));
$tokenHash = hash('sha256', $plainToken);
$exp = (new DateTimeImmutable('+30 days'))->format('Y-m-d H:i:s');

$db_class->prepareAndExecute(
    "INSERT INTO api_tokens (user_type, user_id, token_hash, expires_at) VALUES ('customer', ?, ?, ?)",
    [$custId, $tokenHash, $exp]
);

ff_json_out([
    'ok' => true,
    'token' => $plainToken,
    'terms_accepted' => false,
    'customer' => [
        'customer_id' => $custId,
        'name' => $name,
        'mobileno' => $mobile,
    ],
], 201);
