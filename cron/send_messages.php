<?php
/**
 * CLI Cron Worker for FinFriend Messaging Queue & Reminders (Phase 4).
 * Run every 5 minutes via crontab or Windows Task Scheduler.
 */

if (php_sapi_name() !== 'cli') {
    http_response_code(403);
    exit('CLI access only.');
}

require_once __DIR__ . '/../files/library/NotificationService.php';

$db = new DatabaseClass();
$notifier = new NotificationService($db);

$queued = $notifier->queueDueReminders();
$stats = $notifier->processQueue(50);

echo sprintf(
    "[%s] Reminders queued: %d | Sent: %d | Failed: %d | Skipped (quiet hours): %d\n",
    date('Y-m-d H:i:s'),
    $queued,
    $stats['sent'],
    $stats['failed'],
    $stats['skipped']
);
