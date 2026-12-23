<?php
require_once __DIR__ . '/_bootstrap.php';
require_once __DIR__ . '/../../library/kyc_draft_helper.php';

$cid = ff_require_customer_token($db_class);

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $draft = ff_load_kyc_draft($db_class, 'customer', $cid);
    ff_json_out(['ok' => true, 'step' => $draft['step'], 'data' => $draft['data']]);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $in = ff_json_input();
    $step = max(1, min(4, (int)($in['step'] ?? 1)));
    $data = is_array($in['data'] ?? null) ? $in['data'] : [];
    $submit = !empty($in['submit']);

    $existing = ff_load_kyc_draft($db_class, 'customer', $cid);
    $merged = array_merge($existing['data'], $data);
    ff_save_kyc_draft($db_class, 'customer', $cid, $step, $merged);

    if ($submit) {
        $aadhaar = preg_replace('/\D+/', '', (string)($merged['aadhar'] ?? ''));
        $pan = strtoupper(trim((string)($merged['pan'] ?? '')));
        $bankName = trim((string)($merged['bank_name'] ?? ''));
        $bankAc = trim((string)($merged['bank_acno'] ?? ''));
        $ifsc = strtoupper(trim((string)($merged['bank_ifsc'] ?? '')));
        $address = trim((string)($merged['address'] ?? ''));
        $pincode = preg_replace('/\D+/', '', (string)($merged['pincode'] ?? ''));

        if (strlen($aadhaar) !== 12 || !preg_match('/^[A-Z]{5}[0-9]{4}[A-Z]$/', $pan) || $bankName === '' || $bankAc === '') {
            ff_json_out(['ok' => false, 'error' => 'Complete Aadhaar, Bank, and PAN details before submitting.'], 422);
        }

        $db_class->prepareAndExecute(
            "UPDATE customer SET aadhar_card_no = ?, pan_card_no = ?, bank_name = ?, bank_ac_no = ?, bank_ifsc_code = ?, address = ?, pincode = ?,
                    aadhar_card_verification_status = 'N', bank_verification_status = 'N', pan_verification_status = 'N'
             WHERE customer_id = ?",
            [$aadhaar, $pan, $bankName, $bankAc, $ifsc, $address, $pincode, $cid]
        );
        ff_clear_kyc_draft($db_class, 'customer', $cid);
        ff_json_out(['ok' => true, 'submitted' => true]);
    }

    ff_json_out(['ok' => true, 'submitted' => false, 'step' => $step]);
}

ff_json_out(['ok' => false, 'error' => 'Method not allowed'], 405);
