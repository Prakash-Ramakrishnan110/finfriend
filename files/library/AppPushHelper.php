<?php
require_once __DIR__ . '/databaseclass.php';
require_once __DIR__ . '/EmailService.php';

/**
 * In-App Notification, Email, and optional Firebase FCM Push helper.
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
    ): void {
        if ($customerId <= 0) {
            return;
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
                    EmailService::send($email, (string)($cust['name'] ?? ''), "Devasena: {$title}", $html, $body);
                }
            } catch (Throwable $e) {
                error_log('Customer email notify failed: ' . $e->getMessage());
            }
        }
    }
}
