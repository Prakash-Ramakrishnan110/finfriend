<?php
require_once __DIR__ . '/_bootstrap.php';
require_once __DIR__ . '/../../library/agreement_helper.php';
require_once __DIR__ . '/../../library/audit_helper.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    ff_json_out(['ok' => false, 'error' => 'Method not allowed'], 405);
}

$cid = ff_require_customer_token($db_class);
ff_ensure_loan_agreements_table($db_class);

$in = ff_json_input();
$accepted = !empty($in['accepted']);
if (!$accepted) {
    ff_json_out(['ok' => false, 'error' => 'Please read and accept the Loan Agreement to continue.'], 422);
}

$lang = in_array((string)($in['language'] ?? 'en'), ['en', 'ta', 'en+ta'], true) ? (string)$in['language'] : 'en';
$mode = ((string)($in['signature_mode'] ?? 'draw') === 'type') ? 'type' : 'draw';
$typedSig = trim((string)($in['typed_signature'] ?? ''));
$sigB64 = trim((string)($in['signature_base64'] ?? ''));

$cust = $db_class->fetchOnePrepared("SELECT customer_id, branch_id FROM customer WHERE customer_id = ? LIMIT 1", [$cid]);
if ($cust === null) {
    ff_json_out(['ok' => false, 'error' => 'Customer not found.'], 404);
}

$relPath = '';
$sigHash = '';
$sigDataStore = '';

if ($mode === 'type') {
    if (mb_strlen($typedSig) < 2) {
        ff_json_out(['ok' => false, 'error' => 'Please type your full name as your signature.'], 422);
    }
    $sigHash = hash('sha256', 'type:' . $typedSig);
} else {
    if ($sigB64 === '') {
        ff_json_out(['ok' => false, 'error' => 'Please draw your signature before submitting.'], 422);
    }
    if (str_starts_with($sigB64, 'data:image/png;base64,')) {
        $sigB64 = substr($sigB64, strlen('data:image/png;base64,'));
    }
    $raw = base64_decode($sigB64, true);
    if ($raw === false || strlen($raw) < 100 || strlen($raw) > 512000) {
        ff_json_out(['ok' => false, 'error' => 'Invalid signature image. Please draw again.'], 422);
    }
    if (substr($raw, 0, 8) !== "\x89PNG\r\n\x1a\n") {
        ff_json_out(['ok' => false, 'error' => 'Signature must be a valid PNG image.'], 422);
    }

    $dir = __DIR__ . '/../../uploads/signatures';
    if (!is_dir($dir)) {
        mkdir($dir, 0755, true);
    }
    $fileName = 'sig_' . $cid . '_' . date('YmdHis') . '_' . bin2hex(random_bytes(4)) . '.png';
    $absPath = $dir . '/' . $fileName;
    if (file_put_contents($absPath, $raw) !== false) {
        $relPath = 'uploads/signatures/' . $fileName;
    }
    $sigDataStore = base64_encode($raw);
    $sigHash = hash('sha256', $raw);
}

$tpl = ff_get_bilingual_agreement();
$now = (new DateTime('now', new DateTimeZone('Asia/Kolkata')))->format('Y-m-d H:i:s');
$ip = (string)($_SERVER['REMOTE_ADDR'] ?? '');
$ua = substr((string)($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 250);

$db_class->prepareAndExecute(
    "INSERT INTO loan_agreements (
        customer_id, branch_id, agreement_version, language, signature_mode,
        typed_signature, signature_path, signature_data, signature_hash, agreement_text_hash,
        signed_at, ip_address, user_agent
     ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)",
    [
        $cid,
        (int)$cust['branch_id'],
        $tpl['version'],
        $lang,
        $mode,
        $typedSig,
        $relPath,
        $sigDataStore,
        $sigHash,
        $tpl['text_hash'],
        $now,
        $ip,
        $ua,
    ]
);
$agreementId = (int)$db_class->getPdo()->lastInsertId();

try {
    $db_class->prepareAndExecute(
        "UPDATE customer SET terms_accepted_at = ?, terms_version = ? WHERE customer_id = ?",
        [$now, $tpl['version'], $cid]
    );
} catch (Throwable $e) {
}

ff_audit_log($db_class, 'customer', $cid, 'loan_agreement_signed', 'loan_agreements', $agreementId, [
    'version' => $tpl['version'],
    'language' => $lang,
    'mode' => $mode,
]);

ff_json_out([
    'ok' => true,
    'agreement_id' => $agreementId,
    'signed_at' => $now,
    'version' => $tpl['version'],
]);
