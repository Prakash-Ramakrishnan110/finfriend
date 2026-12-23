<?php
require_once __DIR__ . '/_bootstrap.php';

$cid = ff_require_customer_token($db_class);

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $pref = $db_class->fetchOnePrepared(
        "SELECT language, non_essential_opt_out FROM notification_preferences WHERE customer_id = ? LIMIT 1",
        [$cid]
    );
    $logs = $db_class->fetchAllPrepared(
        "SELECT queue_id, channel, template_key, rendered_body, status, created_at
         FROM message_queue WHERE customer_id = ? ORDER BY queue_id DESC LIMIT 30",
        [$cid]
    );
    ff_json_out([
        'ok' => true,
        'language' => $pref['language'] ?? 'en',
        'non_essential_opt_out' => (int)($pref['non_essential_opt_out'] ?? 0) === 1,
        'items' => $logs,
    ]);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $in = ff_json_input();
    $lang = ($in['language'] ?? 'en') === 'ta' ? 'ta' : 'en';
    $optOut = !empty($in['non_essential_opt_out']) ? 1 : 0;

    $db_class->prepareAndExecute(
        "INSERT INTO notification_preferences (customer_id, language, non_essential_opt_out) VALUES (?, ?, ?)
         ON DUPLICATE KEY UPDATE language = VALUES(language), non_essential_opt_out = VALUES(non_essential_opt_out)",
        [$cid, $lang, $optOut]
    );
    ff_json_out(['ok' => true, 'language' => $lang, 'non_essential_opt_out' => $optOut === 1]);
}

ff_json_out(['ok' => false, 'error' => 'Method not allowed'], 405);
