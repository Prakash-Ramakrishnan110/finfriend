<?php
require_once __DIR__ . '/_bootstrap.php';
require_once __DIR__ . '/../../library/AppPushHelper.php';

$cid = ff_require_customer_token($db_class);
AppPushHelper::ensureTables($db_class);

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $pref = $db_class->fetchOnePrepared(
        "SELECT language, non_essential_opt_out FROM notification_preferences WHERE customer_id = ? LIMIT 1",
        [$cid]
    );

    $inApp = $db_class->fetchAllPrepared(
        "SELECT notif_id AS id, title, body, category, is_read, created_at
         FROM customer_notifications
         WHERE customer_id = ?
         ORDER BY notif_id DESC
         LIMIT 40",
        [$cid]
    );

    $unreadRow = $db_class->fetchOnePrepared(
        "SELECT COUNT(*) AS cnt FROM customer_notifications WHERE customer_id = ? AND is_read = 0",
        [$cid]
    );
    $unreadCount = (int)($unreadRow['cnt'] ?? 0);

    $items = [];
    foreach ($inApp as $n) {
        $items[] = [
            'id' => (int)$n['id'],
            'title' => (string)$n['title'],
            'body' => (string)$n['body'],
            'category' => (string)$n['category'],
            'is_read' => (int)$n['is_read'] === 1,
            'created_at' => (string)$n['created_at'],
        ];
    }

    $logs = $db_class->fetchAllPrepared(
        "SELECT queue_id, template_key, rendered_body, created_at
         FROM message_queue WHERE customer_id = ? ORDER BY queue_id DESC LIMIT 20",
        [$cid]
    );
    foreach ($logs as $l) {
        $items[] = [
            'id' => 0,
            'title' => ucwords(str_replace('_', ' ', (string)$l['template_key'])),
            'body' => (string)$l['rendered_body'],
            'category' => 'reminder',
            'is_read' => true,
            'created_at' => (string)$l['created_at'],
        ];
    }

    usort($items, static fn(array $a, array $b): int => strcmp($b['created_at'], $a['created_at']));
    $items = array_slice($items, 0, 40);

    ff_json_out([
        'ok' => true,
        'language' => $pref['language'] ?? 'en',
        'non_essential_opt_out' => (int)($pref['non_essential_opt_out'] ?? 0) === 1,
        'unread_count' => $unreadCount,
        'items' => $items,
    ]);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $in = ff_json_input();
    if (($in['action'] ?? '') === 'mark_read') {
        $db_class->prepareAndExecute("UPDATE customer_notifications SET is_read = 1 WHERE customer_id = ? AND is_read = 0", [$cid]);
        ff_json_out(['ok' => true, 'unread_count' => 0]);
    }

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
