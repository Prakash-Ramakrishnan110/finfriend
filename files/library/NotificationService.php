<?php
require_once __DIR__ . '/databaseclass.php';
require_once __DIR__ . '/AppPushHelper.php';

/**
 * Official WhatsApp Business Platform & DLT HTTPS SMS Notification Service (Phase 4).
 * Handles consent, opt-out, reasonable hours (09:00-20:00 IST), queueing, retries, and deduplication.
 */
class NotificationService
{
    private DatabaseClass $db;

    public function __construct(DatabaseClass $db)
    {
        $this->db = $db;
    }

    public function getSetting(string $key, string $default = ''): string
    {
        $row = $this->db->fetchOnePrepared("SELECT setting_val FROM app_settings WHERE setting_key = ? LIMIT 1", [$key]);
        return $row !== null ? (string)$row['setting_val'] : $default;
    }

    public function isWithinReasonableHours(?DateTimeImmutable $now = null): bool
    {
        $tz = new DateTimeZone('Asia/Kolkata');
        $dt = $now ? $now->setTimezone($tz) : new DateTimeImmutable('now', $tz);
        $currentHm = $dt->format('H:i');
        $start = $this->getSetting('quiet_hours_start', '09:00');
        $end = $this->getSetting('quiet_hours_end', '20:00');
        return $currentHm >= $start && $currentHm <= $end;
    }

    public static function renderTemplate(string $body, array $vars): string
    {
        foreach ($vars as $k => $v) {
            $body = str_replace('{{' . $k . '}}', (string)$v, $body);
        }
        return $body;
    }

    public function canSendToCustomer(int $customerId, string $channel, bool $isEssential): bool
    {
        if ($customerId <= 0) {
            return true;
        }
        $pref = $this->db->fetchOnePrepared(
            "SELECT sms_opt_in, whatsapp_opt_in, non_essential_opt_out FROM notification_preferences WHERE customer_id = ? LIMIT 1",
            [$customerId]
        );
        if ($pref === null) {
            return true;
        }
        if (!$isEssential && (int)$pref['non_essential_opt_out'] === 1) {
            return false;
        }
        if ($channel === 'sms' && (int)$pref['sms_opt_in'] === 0 && !$isEssential) {
            return false;
        }
        if ($channel === 'whatsapp' && (int)$pref['whatsapp_opt_in'] === 0 && !$isEssential) {
            return false;
        }
        return true;
    }

    /**
     * Enqueue a notification with deduplication, consent check, and reasonable-hours scheduling.
     */
    public function queueNotification(
        ?int $customerId,
        string $phone,
        string $templateKey,
        array $vars,
        string $dedupeKey
    ): bool {
        $cleanPhone = preg_replace('/\D+/', '', $phone);
        if (strlen($cleanPhone) < 10) {
            return false;
        }

        $lang = 'en';
        if ($customerId !== null && $customerId > 0) {
            $pref = $this->db->fetchOnePrepared("SELECT language FROM notification_preferences WHERE customer_id = ? LIMIT 1", [$customerId]);
            if ($pref !== null && $pref['language'] === 'ta') {
                $lang = 'ta';
            }
        }

        $tpl = $this->db->fetchOnePrepared(
            "SELECT channel, body_template, is_essential, is_active FROM message_templates WHERE template_key = ? AND language = ? LIMIT 1",
            [$templateKey, $lang]
        );
        if ($tpl === null && $lang !== 'en') {
            $tpl = $this->db->fetchOnePrepared(
                "SELECT channel, body_template, is_essential, is_active FROM message_templates WHERE template_key = ? AND language = 'en' LIMIT 1",
                [$templateKey]
            );
        }
        if ($tpl === null || (int)$tpl['is_active'] !== 1) {
            return false;
        }

        $isEssential = ((int)$tpl['is_essential'] === 1);
        $configuredChannel = (string)$tpl['channel'];
        $channels = $configuredChannel === 'both' ? ['whatsapp', 'sms'] : [$configuredChannel];

        if (!$isEssential && $this->getSetting('reminders_enabled', '1') !== '1') {
            return false;
        }

        $rendered = self::renderTemplate((string)$tpl['body_template'], $vars);
        $tz = new DateTimeZone('Asia/Kolkata');
        $now = new DateTimeImmutable('now', $tz);
        $scheduled = $now->format('Y-m-d H:i:s');

        if (!$isEssential && !$this->isWithinReasonableHours($now)) {
            $startHm = $this->getSetting('quiet_hours_start', '09:00');
            $next = $now->format('H:i') > $startHm ? $now->modify('+1 day') : $now;
            $scheduled = $next->format('Y-m-d') . ' ' . $startHm . ':00';
        }

        $queuedAny = false;
        foreach ($channels as $ch) {
            if ($customerId !== null && !$this->canSendToCustomer($customerId, $ch, $isEssential)) {
                continue;
            }
            $chDedupe = $configuredChannel === 'both' ? ($dedupeKey . ':' . $ch) : $dedupeKey;
            $existing = $this->db->fetchOnePrepared("SELECT queue_id FROM message_queue WHERE dedupe_key = ? LIMIT 1", [$chDedupe]);
            if ($existing !== null) {
                continue;
            }
            $this->db->prepareAndExecute(
                "INSERT INTO message_queue (customer_id, channel, phone, template_key, payload_json, rendered_body, dedupe_key, status, scheduled_for)
                 VALUES (?, ?, ?, ?, ?, ?, ?, 'pending', ?)",
                [$customerId, $ch, $cleanPhone, $templateKey, json_encode($vars, JSON_UNESCAPED_UNICODE), $rendered, $chDedupe, $scheduled]
            );
            $queuedAny = true;
        }
        return $queuedAny;
    }

    /**
     * Scan pending loan schedules and queue 3-day, 1-day, due-today, and overdue reminders.
     */
    public function queueDueReminders(): int
    {
        if ($this->getSetting('reminders_enabled', '1') !== '1') {
            return 0;
        }

        $tz = new DateTimeZone('Asia/Kolkata');
        $today = new DateTimeImmutable('now', $tz);
        $todaySlash = $today->format('Y/m/d');
        $in1Day = $today->modify('+1 day')->format('Y/m/d');
        $in3Days = $today->modify('+3 days')->format('Y/m/d');

        $rows = $this->db->fetchAllPrepared(
            "SELECT ls.loan_schedule_id, ls.loan_due_date, ls.loan_due_amount, c.customer_id, c.name, c.mobileno
             FROM loan_schedule ls
             INNER JOIN customer c ON c.customer_id = ls.customer_id
             WHERE ls.loan_payment_status = 'pending' AND c.deleted_at IS NULL"
        );

        $queued = 0;
        foreach ($rows as $r) {
            $due = (string)$r['loan_due_date'];
            $schedId = (int)$r['loan_schedule_id'];
            $custId = (int)$r['customer_id'];
            $phone = (string)$r['mobileno'];
            $vars = [
                'name' => (string)$r['name'],
                'amount' => number_format((float)$r['loan_due_amount'], 2, '.', ''),
                'due_date' => $due,
            ];

            $tplKey = null;
            if ($due === $in3Days) {
                $tplKey = 'reminder_3_days';
            } elseif ($due === $in1Day) {
                $tplKey = 'reminder_1_day';
            } elseif ($due === $todaySlash) {
                $tplKey = 'reminder_due_today';
            } elseif ($due < $todaySlash) {
                $tplKey = 'overdue_notice';
                $dueDt = new DateTimeImmutable(str_replace('/', '-', $due), $tz);
                $vars['days'] = (string)$dueDt->diff($today)->format('%a');
            }

            if ($tplKey !== null) {
                $dedupeKey = $tplKey . ':' . $schedId . ':' . $today->format('Y-m-d');
                if ($this->queueNotification($custId, $phone, $tplKey, $vars, $dedupeKey)) {
                    $pushTitle = $tplKey === 'overdue_notice' ? 'Overdue Payment Reminder' : 'Upcoming Installment Reminder';
                    $pushBody = $tplKey === 'overdue_notice'
                        ? ('Your installment of ₹' . $vars['amount'] . ' (Due: ' . $due . ') is overdue by ' . ($vars['days'] ?? '1') . ' day(s). Pay now to avoid ₹70/day extra fine.')
                        : ('Reminder: Installment of ₹' . $vars['amount'] . ' is due on ' . $due . '.');
                    AppPushHelper::notifyCustomer($this->db, $custId, $pushTitle, $pushBody, 'payment', false);
                    $queued++;
                }
            }
        }
        return $queued;
    }

    /**
     * Process due items in message_queue with retry handling (max 3 attempts).
     *
     * @return array{sent: int, failed: int, skipped: int}
     */
    public function processQueue(int $limit = 50): array
    {
        $tz = new DateTimeZone('Asia/Kolkata');
        $now = new DateTimeImmutable('now', $tz);
        $nowStr = $now->format('Y-m-d H:i:s');

        $items = $this->db->fetchAllPrepared(
            "SELECT q.*, t.dlt_template_id, t.wa_template_name, t.is_essential
             FROM message_queue q
             LEFT JOIN message_templates t ON t.template_key = q.template_key AND t.channel = q.channel
             WHERE q.status = 'pending' AND q.scheduled_for <= ? AND q.attempts < q.max_attempts
             ORDER BY q.queue_id ASC
             LIMIT " . max(1, (int)$limit),
            [$nowStr]
        );

        $stats = ['sent' => 0, 'failed' => 0, 'skipped' => 0];

        foreach ($items as $item) {
            $qid = (int)$item['queue_id'];
            $isEssential = ((int)($item['is_essential'] ?? 0) === 1);

            if (!$isEssential && !$this->isWithinReasonableHours($now)) {
                $stats['skipped']++;
                continue;
            }

            $res = $item['channel'] === 'whatsapp'
                ? $this->sendWhatsApp((string)$item['phone'], (string)($item['wa_template_name'] ?? ''), (string)$item['rendered_body'])
                : $this->sendDltSms((string)$item['phone'], (string)$item['rendered_body'], (string)($item['dlt_template_id'] ?? ''));

            $attempts = (int)$item['attempts'] + 1;
            $maxAttempts = (int)$item['max_attempts'];

            if ($res['ok']) {
                $this->db->prepareAndExecute(
                    "UPDATE message_queue SET status = 'sent', attempts = ?, sent_at = ?, last_error = NULL WHERE queue_id = ?",
                    [$attempts, $nowStr, $qid]
                );
                $stats['sent']++;
            } else {
                $newStatus = $attempts >= $maxAttempts ? 'failed' : 'pending';
                $this->db->prepareAndExecute(
                    "UPDATE message_queue SET status = ?, attempts = ?, last_error = ? WHERE queue_id = ?",
                    [$newStatus, $attempts, $res['error'], $qid]
                );
                $stats['failed']++;
            }

            $this->db->prepareAndExecute(
                "INSERT INTO message_logs (queue_id, customer_id, channel, phone, template_key, provider_msg_id, status, response_json)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?)",
                [
                    $qid,
                    $item['customer_id'],
                    $item['channel'],
                    $item['phone'],
                    $item['template_key'],
                    $res['provider_id'],
                    $res['ok'] ? 'sent' : 'failed',
                    $res['raw'],
                ]
            );
        }

        return $stats;
    }

    private function sendDltSms(string $phone, string $message, string $dltTemplateId): array
    {
        $apikey = ff_env('SMS_API_KEY', '');
        $username = ff_env('SMS_USERNAME', 'finfriend');
        $sender = ff_env('SMS_SENDER_ID', 'SGNPTH');
        $peid = ff_env('SMS_PEID', '');

        if ($apikey === '' || str_starts_with($apikey, 'REPLACE_WITH_')) {
            return ['ok' => false, 'provider_id' => null, 'error' => 'SMS_API_KEY not configured in .env', 'raw' => '{}'];
        }

        $mn = strlen($phone) === 10 ? '91' . $phone : $phone;
        $url = 'https://sms.bulksmsind.in/v2/sendSMS?username=' . urlencode($username)
            . '&message=' . urlencode($message)
            . '&sendername=' . urlencode($sender)
            . '&smstype=TRANS&numbers=' . urlencode($mn)
            . '&apikey=' . urlencode($apikey)
            . ($peid !== '' ? '&peid=' . urlencode($peid) : '')
            . ($dltTemplateId !== '' ? '&templateid=' . urlencode($dltTemplateId) : '');

        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 15);
        $raw = curl_exec($ch);
        $err = curl_error($ch);
        $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($raw === false || $code >= 400) {
            return ['ok' => false, 'provider_id' => null, 'error' => $err ?: "HTTP $code", 'raw' => (string)$raw];
        }
        return ['ok' => true, 'provider_id' => null, 'error' => '', 'raw' => (string)$raw];
    }

    private function sendWhatsApp(string $phone, string $templateName, string $fallbackBody): array
    {
        $phoneId = ff_env('WA_PHONE_NUMBER_ID', '');
        $token = ff_env('WA_ACCESS_TOKEN', '');
        if ($phoneId === '' || $token === '' || str_starts_with($token, 'your_')) {
            return ['ok' => false, 'provider_id' => null, 'error' => 'WhatsApp Cloud API credentials not configured in .env', 'raw' => '{}'];
        }

        $to = strlen($phone) === 10 ? '91' . $phone : $phone;
        $url = "https://graph.facebook.com/v19.0/" . urlencode($phoneId) . "/messages";
        $payload = [
            'messaging_product' => 'whatsapp',
            'to' => $to,
            'type' => 'template',
            'template' => [
                'name' => $templateName !== '' ? $templateName : 'finfriend_notice',
                'language' => ['code' => 'en'],
            ],
        ];

        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 15);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Authorization: Bearer ' . $token,
            'Content-Type: application/json',
        ]);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
        $raw = curl_exec($ch);
        $err = curl_error($ch);
        $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($raw === false || $code >= 400) {
            return ['ok' => false, 'provider_id' => null, 'error' => $err ?: "HTTP $code", 'raw' => (string)$raw];
        }
        $decoded = json_decode((string)$raw, true);
        $msgId = $decoded['messages'][0]['id'] ?? null;
        return ['ok' => true, 'provider_id' => $msgId, 'error' => '', 'raw' => (string)$raw];
    }
}
