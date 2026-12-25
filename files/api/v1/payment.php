<?php
require_once __DIR__ . '/_bootstrap.php';

$cid = ff_require_customer_token($db_class);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    ff_json_out(['ok' => false, 'error' => 'Method not allowed'], 405);
}

$db_class->prepareAndExecute(
    "CREATE TABLE IF NOT EXISTS payment_proofs (
        id INT AUTO_INCREMENT PRIMARY KEY,
        customer_id BIGINT NOT NULL,
        loan_disbursed_id INT NOT NULL DEFAULT 0,
        schedule_id INT NOT NULL DEFAULT 0,
        method VARCHAR(30) NOT NULL,
        amount DECIMAL(12,2) NOT NULL,
        utr_or_ref VARCHAR(120) NOT NULL,
        razorpay_order_id VARCHAR(120) NOT NULL DEFAULT '',
        status VARCHAR(20) NOT NULL DEFAULT 'pending',
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
    )"
);

$in = ff_json_input();
$action = trim((string)($in['action'] ?? ''));
$amount = (float)($in['amount'] ?? 0);
$loanId = (int)($in['loan_disbursed_id'] ?? 0);
$scheduleId = (int)($in['schedule_id'] ?? 0);

if ($amount <= 0) {
    ff_json_out(['ok' => false, 'error' => 'Valid payment amount is required.'], 422);
}

if ($action === 'submit_utr') {
    $utr = strtoupper(preg_replace('/\s+/', '', (string)($in['utr'] ?? '')));
    if (strlen($utr) < 8) {
        ff_json_out(['ok' => false, 'error' => 'Enter a valid 12-digit UTR / Reference number.'], 422);
    }
    $db_class->prepareAndExecute(
        "INSERT INTO payment_proofs (customer_id, loan_disbursed_id, schedule_id, method, amount, utr_or_ref, status)
         VALUES (?, ?, ?, 'upi', ?, ?, 'pending')",
        [$cid, $loanId, $scheduleId, $amount, $utr]
    );
    ff_json_out([
        'ok' => true,
        'message' => 'UPI payment proof submitted. Waiting for office confirmation.',
        'proof_id' => (int)$db_class->getPdo()->lastInsertId(),
    ]);
}

if ($action === 'create_razorpay_link') {
    $keyId = ff_env('RAZORPAY_KEY_ID', '');
    $keySecret = ff_env('RAZORPAY_KEY_SECRET', '');

    if ($keyId === '' || $keySecret === '') {
        if (strtolower(ff_env('APP_ENV', 'production')) !== 'staging') {
            ff_json_out(['ok' => false, 'error' => 'Online payment gateway is not configured on this server.'], 503);
        }
        $ref = 'TEST_RZP_' . strtoupper(bin2hex(random_bytes(4)));
        ff_json_out([
            'ok' => true,
            'test_mode' => true,
            'reference_id' => $ref,
            'amount' => $amount,
            'message' => 'Razorpay is in Staging Test Mode.',
        ]);
    }

    $cust = $db_class->fetchOnePrepared("SELECT name, mobileno, email_id FROM customer WHERE customer_id = ? LIMIT 1", [$cid]);
    $payload = json_encode([
        'amount' => (int)round($amount * 100),
        'currency' => 'INR',
        'description' => 'Devasena Account Payment',
        'customer' => [
            'name' => (string)($cust['name'] ?? 'Customer'),
            'contact' => '+91' . (string)($cust['mobileno'] ?? ''),
            'email' => (string)($cust['email_id'] ?: 'support@fusionengine.in'),
        ],
        'notify' => ['sms' => false, 'email' => false],
    ]);

    $ch = curl_init('https://api.razorpay.com/v1/payment_links');
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_USERPWD => $keyId . ':' . $keySecret,
        CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
        CURLOPT_POSTFIELDS => $payload,
        CURLOPT_TIMEOUT => 15,
    ]);
    $resp = curl_exec($ch);
    $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    $decoded = is_string($resp) ? json_decode($resp, true) : null;
    if ($httpCode < 200 || $httpCode >= 300 || !is_array($decoded) || empty($decoded['short_url'])) {
        ff_json_out(['ok' => false, 'error' => 'Could not initialize Razorpay checkout.'], 502);
    }

    $db_class->prepareAndExecute(
        "INSERT INTO payment_proofs (customer_id, loan_disbursed_id, schedule_id, method, amount, utr_or_ref, razorpay_order_id, status)
         VALUES (?, ?, ?, 'razorpay', ?, ?, ?, 'pending')",
        [$cid, $loanId, $scheduleId, $amount, (string)$decoded['id'], (string)$decoded['id']]
    );

    ff_json_out([
        'ok' => true,
        'test_mode' => false,
        'payment_url' => (string)$decoded['short_url'],
        'payment_link_id' => (string)$decoded['id'],
    ]);
}

if ($action === 'confirm_razorpay_test') {
    if (strtolower(ff_env('APP_ENV', 'production')) !== 'staging') {
        ff_json_out(['ok' => false, 'error' => 'Test payment confirmation is disabled outside staging.'], 403);
    }
    $ref = trim((string)($in['reference_id'] ?? 'TEST_RZP'));
    $db_class->prepareAndExecute(
        "INSERT INTO payment_proofs (customer_id, loan_disbursed_id, schedule_id, method, amount, utr_or_ref, razorpay_order_id, status)
         VALUES (?, ?, ?, 'razorpay_test', ?, ?, ?, 'verified')",
        [$cid, $loanId, $scheduleId, $amount, $ref, $ref]
    );
    ff_json_out(['ok' => true, 'message' => 'Test Razorpay payment recorded.']);
}

ff_json_out(['ok' => false, 'error' => 'Unsupported action'], 422);
