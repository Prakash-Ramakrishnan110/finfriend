<?php
require_once __DIR__ . '/config.php';

function sendsms($smstext, $mn, $template_id)
{
    $apikey = ff_env('SMS_API_KEY', '');
    $sender_id = ff_env('SMS_SENDER_ID', 'SGNPTH');
    $username = ff_env('SMS_USERNAME', 'finfriend');

    if ($apikey === '' || str_starts_with($apikey, 'REPLACE_WITH_')) {
        error_log('sendsms skipped: SMS_API_KEY is not configured in .env');
        return false;
    }

    $sms_message = urlencode((string)$smstext);
    $mn = '91' . preg_replace('/\D+/', '', (string)$mn);

    $url = 'https://sms.bulksmsind.in/v2/sendSMS?username=' . urlencode($username)
        . '&message=' . $sms_message
        . '&sendername=' . urlencode($sender_id)
        . '&smstype=TRANS&numbers=' . urlencode($mn)
        . '&apikey=' . urlencode($apikey);

    $ch = curl_init();
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 15);
    curl_setopt($ch, CURLOPT_URL, $url);
    $result = curl_exec($ch);
    if (curl_errno($ch)) {
        error_log('sendsms curl error: ' . curl_error($ch));
        curl_close($ch);
        return false;
    }
    curl_close($ch);
    return $result;
}
