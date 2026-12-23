<?php
require_once __DIR__ . '/../files/library/NotificationService.php';

$db = new DatabaseClass();
$notifier = new NotificationService($db);

$passed = 0;
$failed = 0;

function assertEq($expected, $actual, string $label): void
{
    global $passed, $failed;
    if ($expected === $actual) {
        $passed++;
    } else {
        $failed++;
        echo "FAIL [$label]: expected " . var_export($expected, true) . ", got " . var_export($actual, true) . PHP_EOL;
    }
}

// 1. Template rendering
$rendered = NotificationService::renderTemplate('Hi {{name}}, Rs.{{amount}} due on {{due_date}}.', [
    'name' => 'Dummy User',
    'amount' => '2500.00',
    'due_date' => '2026/12/26',
]);
assertEq('Hi Dummy User, Rs.2500.00 due on 2026/12/26.', $rendered, 'template render');

// 2. Reasonable hours check (09:00 - 20:00 IST)
$tz = new DateTimeZone('Asia/Kolkata');
assertEq(true, $notifier->isWithinReasonableHours(new DateTimeImmutable('2026-12-23 11:00:00', $tz)), '11:00 IST allowed');
assertEq(false, $notifier->isWithinReasonableHours(new DateTimeImmutable('2026-12-23 22:30:00', $tz)), '22:30 IST blocked');
assertEq(false, $notifier->isWithinReasonableHours(new DateTimeImmutable('2026-12-23 06:15:00', $tz)), '06:15 IST blocked');

// 3. Deduplication check using dummy phone & test dedupe key
$dedupe = 'test_unit_dedupe_' . time();
$first = $notifier->queueNotification(null, '9999999999', 'loan_approved', ['name' => 'Dummy', 'loan_id' => '1', 'amount' => '4500'], $dedupe);
$second = $notifier->queueNotification(null, '9999999999', 'loan_approved', ['name' => 'Dummy', 'loan_id' => '1', 'amount' => '4500'], $dedupe);
assertEq(true, $first, 'first queue inserts');
assertEq(false, $second, 'duplicate dedupe_key blocked');

// Clean up test row
$db->prepareAndExecute("DELETE FROM message_queue WHERE dedupe_key LIKE ?", [$dedupe . '%']);

// 4. Opt-out enforcement for non-essential reminders
$dummyCid = 99999999;
$db->prepareAndExecute(
    "INSERT INTO notification_preferences (customer_id, sms_opt_in, whatsapp_opt_in, non_essential_opt_out) VALUES (?, 1, 1, 1)
     ON DUPLICATE KEY UPDATE non_essential_opt_out = 1",
    [$dummyCid]
);
assertEq(false, $notifier->canSendToCustomer($dummyCid, 'whatsapp', false), 'opt-out blocks non-essential reminder');
assertEq(true, $notifier->canSendToCustomer($dummyCid, 'sms', true), 'essential OTP still allowed');
$db->prepareAndExecute("DELETE FROM notification_preferences WHERE customer_id = ?", [$dummyCid]);

// 5. Dual-channel ('both') queues both WhatsApp and SMS
$bothKey = 'test_both_' . time();
$bothOk = $notifier->queueNotification(null, '9999999999', 'payment_receipt', ['name' => 'Test', 'amount' => '2500.00', 'date' => '2026/12/23'], $bothKey);
$bothRows = $db->fetchAllPrepared("SELECT channel FROM message_queue WHERE dedupe_key LIKE ?", [$bothKey . ':%']);
assertEq(true, $bothOk, 'both channel queued');
assertEq(2, count($bothRows), 'both channel creates 2 queue rows (whatsapp + sms)');
$db->prepareAndExecute("DELETE FROM message_queue WHERE dedupe_key LIKE ?", [$bothKey . ':%']);

// 6. Tamil language selection
$taCid = 88888888;
$db->prepareAndExecute(
    "INSERT INTO notification_preferences (customer_id, language, sms_opt_in, whatsapp_opt_in, non_essential_opt_out) VALUES (?, 'ta', 1, 1, 0)
     ON DUPLICATE KEY UPDATE language = 'ta'",
    [$taCid]
);
$taKey = 'test_ta_' . time();
$notifier->queueNotification($taCid, '9999999999', 'kyc_approved', ['name' => 'Prakash'], $taKey);
$taRow = $db->fetchOnePrepared("SELECT rendered_body FROM message_queue WHERE dedupe_key = ? LIMIT 1", [$taKey . ':whatsapp']);
assertEq(true, $taRow !== null && str_contains((string)$taRow['rendered_body'], 'வணக்கம்'), 'tamil template selected');
$db->prepareAndExecute("DELETE FROM message_queue WHERE dedupe_key LIKE ?", [$taKey . ':%']);
$db->prepareAndExecute("DELETE FROM notification_preferences WHERE customer_id = ?", [$taCid]);

echo "NotificationService tests finished: $passed passed, $failed failed." . PHP_EOL;
exit($failed > 0 ? 1 : 0);
