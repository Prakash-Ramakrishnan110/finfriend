<?php
require_once __DIR__ . '/_bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    ff_json_out(['ok' => false, 'error' => 'Method not allowed'], 405);
}

$cid = ff_require_customer_token($db_class);
$in = ff_json_input();
$version = trim((string)($in['terms_version'] ?? '1.0'));
$accepted = !empty($in['accepted']);

if (!$accepted) {
    ff_json_out(['ok' => false, 'error' => 'Please accept Terms & Conditions to continue'], 422);
}

$now = (new DateTime('now', new DateTimeZone('Asia/Kolkata')))->format('Y-m-d H:i:s');
$db_class->prepareAndExecute(
    "UPDATE customer SET terms_accepted_at = ?, terms_version = ? WHERE customer_id = ?",
    [$now, $version, $cid]
);

ff_json_out([
    'ok' => true,
    'terms_accepted' => true,
    'terms_accepted_at' => $now,
    'terms_version' => $version,
]);
