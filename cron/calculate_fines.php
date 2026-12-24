<?php
/**
 * Daily Overdue Fine & Notification Scheduler.
 * Run once every morning via cron (e.g. 08:00 IST):
 *   0 8 * * * php /var/www/html/cron/calculate_fines.php >> /var/log/finfriend_fines.log 2>&1
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("CLI only\n");
}

require_once __DIR__ . '/../files/library/databaseclass.php';
require_once __DIR__ . '/../files/library/LoanCalculator.php';
require_once __DIR__ . '/../files/library/NotificationService.php';

$db = new DatabaseClass();
$notifier = new NotificationService($db);
$today = (new DateTimeImmutable('now', new DateTimeZone('Asia/Kolkata')))->format('Y-m-d');

$overdueRows = $db->fetchAllPrepared(
    "SELECT ls.loan_schedule_id, ls.loan_id, ls.customer_id, ls.loan_due_date, ls.loan_due_amount,
            c.name AS customer_name, c.mobileno
     FROM loan_schedule ls
     LEFT JOIN customer c ON c.customer_id = ls.customer_id
     WHERE LOWER(ls.loan_payment_status) = 'pending' AND ls.loan_due_date < ?",
    [$today]
);

$updated = 0;
$queued = 0;

foreach ($overdueRows as $row) {
    $calc = LoanCalculator::calculateOverdueFine(
        (string)$row['loan_due_date'],
        $today,
        LoanCalculator::DEFAULT_FINE_PER_DAY,
        (float)$row['loan_due_amount']
    );

    $db->prepareAndExecute(
        "UPDATE loan_schedule SET fine_days = ?, loan_fine_amount = ?, total_amount = ? WHERE loan_schedule_id = ?",
        [$calc['fine_days'], $calc['fine_amount'], $calc['total_amount'], (int)$row['loan_schedule_id']]
    );
    $updated++;

    if (!empty($row['mobileno'])) {
        $notifier->queueNotification(
            (int)$row['customer_id'],
            (string)$row['mobileno'],
            'overdue_notice',
            [
                'name' => (string)($row['customer_name'] ?? 'Customer'),
                'amount' => number_format($calc['total_amount'], 2, '.', ''),
                'days' => (string)$calc['fine_days'],
            ],
            'overdue:' . (int)$row['loan_schedule_id'] . ':' . $today
        );
        $queued++;
    }
}

echo "[{$today}] Overdue schedules updated: {$updated}, notices queued: {$queued}\n";
