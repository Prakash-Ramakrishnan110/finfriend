<?php
require_once __DIR__ . '/_bootstrap.php';
require_once __DIR__ . '/../../library/AppPushHelper.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    ff_json_out(['ok' => false, 'error' => 'Method not allowed'], 405);
}

$cid = ff_require_customer_token($db_class);
$in = ff_json_input();
$fcmToken = trim((string)($in['fcm_token'] ?? ''));
$platform = in_array((string)($in['platform'] ?? 'android'), ['android', 'ios', 'web'], true) ? (string)$in['platform'] : 'android';

if (strlen($fcmToken) < 10) {
    ff_json_out(['ok' => false, 'error' => 'Invalid device token.'], 422);
}

AppPushHelper::ensureTables($db_class);
$now = (new DateTime('now', new DateTimeZone('Asia/Kolkata')))->format('Y-m-d H:i:s');

$db_class->prepareAndExecute(
    "INSERT INTO customer_devices (customer_id, fcm_token, platform, updated_at)
     VALUES (?, ?, ?, ?)
     ON DUPLICATE KEY UPDATE customer_id = VALUES(customer_id), platform = VALUES(platform), updated_at = VALUES(updated_at)",
    [$cid, $fcmToken, $platform, $now]
);

ff_json_out(['ok' => true]);
