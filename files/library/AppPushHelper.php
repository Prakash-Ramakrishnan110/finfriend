<?php
require_once __DIR__ . '/databaseclass.php';
require_once __DIR__ . '/EmailService.php';

/**
 * In-App Notification, Email, and Firebase Cloud Messaging (FCM HTTP v1) Push helper.
 */
class AppPushHelper
{
    public static function ensureTables(DatabaseClass $db): void
    {
        $db->prepareAndExecute(
            "CREATE TABLE IF NOT EXISTS customer_notifications (
                notif_id BIGINT NOT NULL AUTO_INCREMENT,
                customer_id BIGINT NOT NULL,
                title VARCHAR(180) NOT NULL,
                body TEXT NOT NULL,
                category VARCHAR(40) NOT NULL DEFAULT 'general',
                is_read TINYINT(1) NOT NULL DEFAULT 0,
                created_at DATETIME NOT NULL,
                PRIMARY KEY (notif_id),
                KEY idx_cn_cust_read (customer_id, is_read, notif_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
        );
        $db->prepareAndExecute(
            "CREATE TABLE IF NOT EXISTS customer_devices (
                device_id BIGINT NOT NULL AUTO_INCREMENT,
                customer_id BIGINT NOT NULL,
                fcm_token VARCHAR(255) NOT NULL,
                platform VARCHAR(20) NOT NULL DEFAULT 'android',
                updated_at DATETIME NOT NULL,
                PRIMARY KEY (device_id),
                UNIQUE KEY uq_cd_token (fcm_token),
                KEY idx_cd_cust (customer_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
        );
    }

    public static function notifyCustomer(
        DatabaseClass $db,
        int $customerId,
        string $title,
        string $body,
        string $category = 'general',
        bool $sendEmail = true
    ): array {
        $result = ['email_ok' => false, 'email_error' => ''];
        if ($customerId <= 0) {
            return $result;
        }
        try {
            self::ensureTables($db);
            $now = (new DateTime('now', new DateTimeZone('Asia/Kolkata')))->format('Y-m-d H:i:s');
            $db->prepareAndExecute(
                "INSERT INTO customer_notifications (customer_id, title, body, category, is_read, created_at)
                 VALUES (?, ?, ?, ?, 0, ?)",
                [$customerId, $title, $body, $category, $now]
            );
        } catch (Throwable $e) {
            error_log('In-app notification insert failed: ' . $e->getMessage());
        }

        // Send FCM push if FCM_SERVICE_ACCOUNT_JSON is configured
        try {
            self::sendFcmToCustomer($db, $customerId, $title, $body, $category);
        } catch (Throwable $e) {
            error_log('FCM push failed: ' . $e->getMessage());
        }

        if ($sendEmail && EmailService::activeProvider() !== 'none') {
            try {
                $cust = $db->fetchOnePrepared("SELECT name, email_id FROM customer WHERE customer_id = ? LIMIT 1", [$customerId]);
                $email = trim((string)($cust['email_id'] ?? ''));
                if ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    $safeName = htmlspecialchars((string)($cust['name'] ?? 'Customer'), ENT_QUOTES, 'UTF-8');
                    $safeBody = nl2br(htmlspecialchars($body, ENT_QUOTES, 'UTF-8'));
                    $html = EmailService::buildBrandedHtml(
                        $title,
                        "<p>Hello <strong>{$safeName}</strong>,</p><p>{$safeBody}</p>"
                    );
                    $emRes = EmailService::send($email, (string)($cust['name'] ?? ''), "Devasena: {$title}", $html, $body);
                    $result['email_ok'] = !empty($emRes['ok']);
                    $result['email_error'] = (string)($emRes['error'] ?? '');
                    if (!$result['email_ok']) {
                        error_log('Customer email send failed: ' . $result['email_error']);
                    }
                } else {
                    $result['email_error'] = 'No valid email address on customer profile.';
                }
            } catch (Throwable $e) {
                $result['email_error'] = $e->getMessage();
                error_log('Customer email notify failed: ' . $e->getMessage());
            }
        } elseif ($sendEmail) {
            $result['email_error'] = 'Email provider not configured in Railway Variables.';
        }
        return $result;
    }

    private static function base64UrlEncode(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }

    private static function getFcmAccessToken(array $sa): ?string
    {
        $projectId = (string)($sa['project_id'] ?? '');
        $cacheFile = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'ff_fcm_tok_' . md5($projectId) . '.json';
        if (is_file($cacheFile)) {
            $cached = json_decode((string)@file_get_contents($cacheFile), true);
            if (is_array($cached) && !empty($cached['access_token']) && (int)($cached['exp'] ?? 0) > time() + 60) {
                return (string)$cached['access_token'];
            }
        }

        $clientEmail = (string)($sa['client_email'] ?? '');
        $privateKey = (string)($sa['private_key'] ?? '');
        if ($clientEmail === '' || $privateKey === '') {
            return null;
        }

        $now = time();
        $header = self::base64UrlEncode(json_encode(['alg' => 'RS256', 'typ' => 'JWT']));
        $claim = self::base64UrlEncode(json_encode([
            'iss' => $clientEmail,
            'scope' => 'https://www.googleapis.com/auth/firebase.messaging',
            'aud' => 'https://oauth2.googleapis.com/token',
            'iat' => $now,
            'exp' => $now + 3600,
        ]));
        $unsigned = $header . '.' . $claim;
        $sig = '';
        if (!@openssl_sign($unsigned, $sig, $privateKey, OPENSSL_ALGO_SHA256)) {
            return null;
        }
        $jwt = $unsigned . '.' . self::base64UrlEncode($sig);

        $ch = curl_init('https://oauth2.googleapis.com/token');
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POSTFIELDS => http_build_query([
                'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
                'assertion' => $jwt,
            ]),
            CURLOPT_TIMEOUT => 12,
        ]);
        $resp = curl_exec($ch);
        $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        if ($code < 200 || $code >= 300 || !is_string($resp)) {
            return null;
        }
        $tokData = json_decode($resp, true);
        $accessToken = (string)($tokData['access_token'] ?? '');
        if ($accessToken === '') {
            return null;
        }
        @file_put_contents($cacheFile, json_encode(['access_token' => $accessToken, 'exp' => $now + 3000]), LOCK_EX);
        return $accessToken;
    }

    public static function sendFcmToCustomer(DatabaseClass $db, int $customerId, string $title, string $body, string $category = 'general'): array
    {
        $rawSa = trim(ff_env('FCM_SERVICE_ACCOUNT_JSON', ''));
        if ($rawSa === '') {
            return ['ok' => false, 'sent' => 0, 'error' => 'FCM_SERVICE_ACCOUNT_JSON is not set in Railway Variables.'];
        }
        $sa = json_decode($rawSa, true);
        if (!is_array($sa) || empty($sa['project_id'])) {
            return ['ok' => false, 'sent' => 0, 'error' => 'FCM_SERVICE_ACCOUNT_JSON is not valid JSON.'];
        }
        if (!empty($sa['private_key']) && is_string($sa['private_key'])) {
            $sa['private_key'] = str_replace('\n', "\n", $sa['private_key']);
        }

        $devices = $db->fetchAllPrepared("SELECT fcm_token FROM customer_devices WHERE customer_id = ?", [$customerId]);
        if (count($devices) === 0) {
            return ['ok' => false, 'sent' => 0, 'error' => 'No registered Android device token found for this customer yet.'];
        }

        $accessToken = self::getFcmAccessToken($sa);
        if ($accessToken === null) {
            return ['ok' => false, 'sent' => 0, 'error' => 'Could not obtain Google OAuth2 access token from service account JSON.'];
        }

        $url = 'https://fcm.googleapis.com/v1/projects/' . rawurlencode((string)$sa['project_id']) . '/messages:send';
        $sent = 0;
        $lastErr = '';
        foreach ($devices as $d) {
            $token = (string)$d['fcm_token'];
            if ($token === '') {
                continue;
            }
            $payload = [
                'message' => [
                    'token' => $token,
                    'notification' => [
                        'title' => $title,
                        'body' => $body,
                    ],
                    'data' => [
                        'category' => $category,
                    ],
                    'android' => [
                        'priority' => 'HIGH',
                        'notification' => [
                            'channel_id' => 'devasena_default_v2',
                            'default_sound' => true,
                            'default_vibrate_timings' => true,
                            'notification_priority' => 'PRIORITY_HIGH',
                            'visibility' => 'PUBLIC',
                            'click_action' => 'FLUTTER_NOTIFICATION_CLICK',
                        ],
                    ],
                ],
            ];

            $ch = curl_init($url);
            curl_setopt_array($ch, [
                CURLOPT_POST => true,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_HTTPHEADER => [
                    'Authorization: Bearer ' . $accessToken,
                    'Content-Type: application/json',
                ],
                CURLOPT_POSTFIELDS => json_encode($payload),
                CURLOPT_TIMEOUT => 10,
            ]);
            $resp = curl_exec($ch);
            $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $curlErr = curl_error($ch);
            curl_close($ch);

            if ($code >= 200 && $code < 300) {
                $sent++;
            } else {
                $lastErr = $curlErr !== '' ? $curlErr : "HTTP {$code}: " . (string)$resp;
                if ($code === 404 || (is_string($resp) && str_contains($resp, 'UNREGISTERED'))) {
                    $db->prepareAndExecute("DELETE FROM customer_devices WHERE fcm_token = ?", [$token]);
                }
            }
        }
        return ['ok' => $sent > 0, 'sent' => $sent, 'error' => $sent > 0 ? '' : $lastErr];
    }
}
