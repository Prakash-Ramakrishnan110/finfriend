<?php
require_once __DIR__ . '/_bootstrap.php';
require_once __DIR__ . '/../../library/agreement_helper.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    ff_json_out(['ok' => false, 'error' => 'Method not allowed'], 405);
}

$cid = ff_require_customer_token($db_class);
ff_ensure_loan_agreements_table($db_class);

$latest = $db_class->fetchOnePrepared(
    "SELECT agreement_id, agreement_version, language, signature_mode, signed_at
     FROM loan_agreements
     WHERE customer_id = ?
     ORDER BY agreement_id DESC
     LIMIT 1",
    [$cid]
);

ff_json_out([
    'ok' => true,
    'agreement' => ff_get_bilingual_agreement(),
    'latest_signed' => $latest,
]);
