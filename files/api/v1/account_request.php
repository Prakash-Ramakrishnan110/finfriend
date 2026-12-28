<?php
require_once __DIR__ . '/_bootstrap.php';
require_once __DIR__ . '/../../library/field_visit_helper.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    ff_json_out(['ok' => false, 'error' => 'Method not allowed'], 405);
}

$db_class->prepareAndExecute(
    "CREATE TABLE IF NOT EXISTS account_requests (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(150) NOT NULL,
        mobileno VARCHAR(20) NOT NULL,
        whatsapp_no VARCHAR(20) NOT NULL DEFAULT '',
        email_id VARCHAR(150) NOT NULL DEFAULT '',
        aadhar_no VARCHAR(20) NOT NULL DEFAULT '',
        pan_no VARCHAR(20) NOT NULL DEFAULT '',
        address TEXT NOT NULL,
        pincode VARCHAR(10) NOT NULL,
        work VARCHAR(120) NOT NULL DEFAULT '',
        district_id INT NOT NULL DEFAULT 0,
        branch_id INT NOT NULL DEFAULT 0,
        status VARCHAR(20) NOT NULL DEFAULT 'pending',
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
    )"
);

try {
    $db_class->prepareAndExecute("ALTER TABLE account_requests ADD COLUMN aadhar_no VARCHAR(20) NOT NULL DEFAULT '' AFTER email_id");
} catch (Throwable $e) {
}
try {
    $db_class->prepareAndExecute("ALTER TABLE account_requests ADD COLUMN pan_no VARCHAR(20) NOT NULL DEFAULT '' AFTER aadhar_no");
} catch (Throwable $e) {
}
try {
    $db_class->prepareAndExecute("ALTER TABLE account_requests ADD COLUMN district_id INT NOT NULL DEFAULT 0 AFTER work");
} catch (Throwable $e) {
}
try {
    $db_class->prepareAndExecute("ALTER TABLE account_requests ADD COLUMN branch_id INT NOT NULL DEFAULT 0 AFTER district_id");
} catch (Throwable $e) {
}
ff_ensure_field_visits_schema($db_class);

$in = ff_json_input();
$name = trim((string)($in['name'] ?? ''));
$mobile = preg_replace('/\D+/', '', (string)($in['mobileno'] ?? ''));
$whatsapp = preg_replace('/\D+/', '', (string)($in['whatsapp_no'] ?? ''));
$email = trim((string)($in['email_id'] ?? ''));
$aadhar = preg_replace('/\D+/', '', (string)($in['aadhar_no'] ?? ''));
$pan = strtoupper(trim((string)($in['pan_no'] ?? '')));
$address = trim((string)($in['address'] ?? ''));
$pincode = preg_replace('/\D+/', '', (string)($in['pincode'] ?? ''));
$work = trim((string)($in['work'] ?? ''));
$districtId = (int)($in['district_id'] ?? 0);
$branchId = (int)($in['branch_id'] ?? 0);
$signupLat = (isset($in['signup_lat']) && is_numeric($in['signup_lat'])) ? trim((string)$in['signup_lat']) : '';
$signupLng = (isset($in['signup_lng']) && is_numeric($in['signup_lng'])) ? trim((string)$in['signup_lng']) : '';

if ($branchId > 0 && $districtId <= 0) {
    $bRow = $db_class->fetchOnePrepared("SELECT district_id FROM branch WHERE branch_id = ? LIMIT 1", [$branchId]);
    if ($bRow) {
        $districtId = (int)$bRow['district_id'];
    }
} elseif ($districtId > 0 && $branchId <= 0) {
    $bRow = $db_class->fetchOnePrepared("SELECT branch_id FROM branch WHERE district_id = ? AND active_sts = 'Y' ORDER BY branch_id ASC LIMIT 1", [$districtId]);
    if ($bRow) {
        $branchId = (int)$bRow['branch_id'];
    }
}

if ($name === '' || strlen($mobile) !== 10 || strlen($aadhar) !== 12 || $address === '' || strlen($pincode) !== 6) {
    ff_json_out(['ok' => false, 'error' => 'Please enter Full Name, 10-digit Mobile, 12-digit Aadhaar Number, Address, and 6-digit PIN Code.'], 422);
}

$dupCust = $db_class->fetchOnePrepared(
    "SELECT customer_id FROM customer WHERE mobileno = ? AND deleted_at IS NULL LIMIT 1",
    [$mobile]
);
if ($dupCust !== null) {
    ff_json_out(['ok' => false, 'error' => "Mobile {$mobile} is already registered. Please sign in on the app or contact your branch office."], 409);
}

$dupReq = $db_class->fetchOnePrepared(
    "SELECT id FROM account_requests WHERE mobileno = ? AND status = 'pending' LIMIT 1",
    [$mobile]
);
if ($dupReq !== null) {
    ff_json_out(['ok' => false, 'error' => "An account request for mobile {$mobile} is already pending approval. Our branch team will contact you shortly."], 409);
}

$db_class->prepareAndExecute(
    "INSERT INTO account_requests (name, mobileno, whatsapp_no, email_id, aadhar_no, pan_no, address, pincode, work, district_id, branch_id, signup_lat, signup_lng, status)
     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending')",
    [$name, $mobile, $whatsapp !== '' ? $whatsapp : $mobile, $email, $aadhar, $pan, $address, $pincode, $work, $districtId, $branchId, $signupLat, $signupLng]
);

$reqId = (int)$db_class->getPdo()->lastInsertId();

ff_json_out([
    'ok' => true,
    'request_id' => $reqId,
    'message' => 'Your request has been submitted. Our branch team will call you shortly to complete your KYC and activate your account.',
]);
