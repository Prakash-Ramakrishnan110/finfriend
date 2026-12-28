<?php
require_once __DIR__ . '/config.php';

/**
 * Branded Email Service for Devasena.
 * Supports:
 *  1) Brevo Free HTTPS API (BREVO_API_KEY) — 300 free emails/day, never blocked by cloud firewalls
 *  2) Gmail / SMTP over STARTTLS or SSL (SMTP_USER + SMTP_PASS) — 100% free with Gmail App Password
 */
class EmailService
{
    public static function activeProvider(): string
    {
        if (trim(ff_env('BREVO_API_KEY', '')) !== '') {
            return 'brevo';
        }
        if (trim(ff_env('SMTP_USER', '')) !== '' && trim(ff_env('SMTP_PASS', '')) !== '') {
            return 'smtp';
        }
        return 'none';
    }

    public static function buildBrandedHtml(string $title, string $bodyHtml, string $ctaLabel = '', string $ctaUrl = ''): string
    {
        $headerImg = rtrim(ff_env('APP_BASE_URL', 'https://devasena.fusionengine.in'), '/') . '/assets/images/brand/email-header.png';
        $safeTitle = htmlspecialchars($title, ENT_QUOTES, 'UTF-8');
        $ctaHtml = '';
        if ($ctaLabel !== '' && $ctaUrl !== '') {
            $safeLabel = htmlspecialchars($ctaLabel, ENT_QUOTES, 'UTF-8');
            $safeUrl = htmlspecialchars($ctaUrl, ENT_QUOTES, 'UTF-8');
            $ctaHtml = "<div style=\"margin-top:22px;\"><a href=\"{$safeUrl}\" style=\"display:inline-block;background:#FD1717;color:#FFFFFF;text-decoration:none;font-weight:700;font-size:14px;padding:12px 22px;border-radius:8px;\">{$safeLabel}</a></div>";
        }

        return <<<HTML
<!doctype html>
<html>
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1.0"></head>
<body style="margin:0;padding:0;background:#F3F4F6;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Arial,sans-serif;color:#111827;">
  <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background:#F3F4F6;padding:24px 12px;">
    <tr>
      <td align="center">
        <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width:600px;background:#FFFFFF;border-radius:14px;overflow:hidden;border:1px solid #E5E7EB;">
          <tr>
            <td style="padding:0;background:#0E1117;">
              <img src="{$headerImg}" alt="Devasena" style="display:block;width:100%;max-width:600px;height:auto;border:0;">
            </td>
          </tr>
          <tr>
            <td style="padding:26px 24px;">
              <h2 style="margin:0 0 12px;font-size:20px;font-weight:800;color:#111827;">{$safeTitle}</h2>
              <div style="font-size:14px;line-height:1.65;color:#374151;">{$bodyHtml}</div>
              {$ctaHtml}
            </td>
          </tr>
          <tr>
            <td style="padding:14px 24px;background:#F9FAFB;border-top:1px solid #E5E7EB;font-size:12px;color:#6B7280;text-align:center;">
              Devasena Finance &middot; Need help? Call 7418132954
            </td>
          </tr>
        </table>
      </td>
    </tr>
  </table>
</body>
</html>
HTML;
    }

    public static function send(string $toEmail, string $toName, string $subject, string $htmlBody, string $textBody = ''): array
    {
        $toEmail = trim($toEmail);
        if (!filter_var($toEmail, FILTER_VALIDATE_EMAIL)) {
            return ['ok' => false, 'error' => 'Invalid recipient email address.'];
        }

        $provider = self::activeProvider();
        if ($provider === 'brevo') {
            return self::sendViaBrevo($toEmail, $toName, $subject, $htmlBody, $textBody);
        }
        if ($provider === 'smtp') {
            return self::sendViaSmtp($toEmail, $toName, $subject, $htmlBody);
        }
        return ['ok' => false, 'error' => 'Email not configured yet. Add BREVO_API_KEY or SMTP_USER + SMTP_PASS in Railway Variables.'];
    }

    private static function sendViaBrevo(string $toEmail, string $toName, string $subject, string $htmlBody, string $textBody): array
    {
        $apiKey = trim(ff_env('BREVO_API_KEY', ''));
        $fromEmail = trim(ff_env('MAIL_FROM_EMAIL', ff_env('SMTP_USER', 'no-reply@devasena.fusionengine.in')));
        $fromName = trim(ff_env('MAIL_FROM_NAME', 'Devasena'));

        $payload = [
            'sender' => ['name' => $fromName, 'email' => $fromEmail],
            'to' => [['email' => $toEmail, 'name' => $toName !== '' ? $toName : $toEmail]],
            'subject' => $subject,
            'htmlContent' => $htmlBody,
        ];
        if ($textBody !== '') {
            $payload['textContent'] = $textBody;
        }

        $ch = curl_init('https://api.brevo.com/v3/smtp/email');
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER => [
                'accept: application/json',
                'content-type: application/json',
                'api-key: ' . $apiKey,
            ],
            CURLOPT_POSTFIELDS => json_encode($payload),
            CURLOPT_TIMEOUT => 15,
        ]);
        $resp = curl_exec($ch);
        $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlErr = curl_error($ch);
        curl_close($ch);

        if ($curlErr !== '') {
            return ['ok' => false, 'error' => 'Brevo connection error: ' . $curlErr];
        }
        if ($httpCode >= 200 && $httpCode < 300) {
            return ['ok' => true, 'provider' => 'brevo'];
        }
        return ['ok' => false, 'error' => "Brevo HTTP {$httpCode}: " . (string)$resp];
    }

    private static function sendViaSmtp(string $toEmail, string $toName, string $subject, string $htmlBody): array
    {
        $host = trim(ff_env('SMTP_HOST', 'smtp.gmail.com'));
        $port = (int)ff_env('SMTP_PORT', '587');
        $user = trim(ff_env('SMTP_USER', ''));
        $pass = (string)ff_env('SMTP_PASS', '');
        $fromEmail = trim(ff_env('MAIL_FROM_EMAIL', $user));
        $fromName = trim(ff_env('MAIL_FROM_NAME', 'Devasena'));

        $remote = ($port === 465 ? 'ssl://' : 'tcp://') . $host . ':' . $port;
        $fp = @stream_socket_client($remote, $errno, $errstr, 15);
        if (!$fp) {
            return ['ok' => false, 'error' => "SMTP connect failed ({$errno}): {$errstr}"];
        }
        stream_set_timeout($fp, 15);

        $read = static function () use ($fp): string {
            $out = '';
            while (($line = fgets($fp, 515)) !== false) {
                $out .= $line;
                if (isset($line[3]) && $line[3] === ' ') {
                    break;
                }
            }
            return $out;
        };
        $cmd = static function (string $c, string $expect) use ($fp, $read): ?string {
            fwrite($fp, $c . "\r\n");
            $r = $read();
            if (!str_starts_with($r, $expect)) {
                return $r;
            }
            return null;
        };

        $greet = $read();
        if (!str_starts_with($greet, '220')) {
            fclose($fp);
            return ['ok' => false, 'error' => 'SMTP greeting failed: ' . trim($greet)];
        }
        if ($e = $cmd('EHLO devasena.local', '250')) { fclose($fp); return ['ok' => false, 'error' => $e]; }

        if ($port === 587) {
            if ($e = $cmd('STARTTLS', '220')) { fclose($fp); return ['ok' => false, 'error' => $e]; }
            if (!@stream_socket_enable_crypto($fp, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
                fclose($fp);
                return ['ok' => false, 'error' => 'STARTTLS negotiation failed.'];
            }
            if ($e = $cmd('EHLO devasena.local', '250')) { fclose($fp); return ['ok' => false, 'error' => $e]; }
        }

        if ($e = $cmd('AUTH LOGIN', '334')) { fclose($fp); return ['ok' => false, 'error' => $e]; }
        if ($e = $cmd(base64_encode($user), '334')) { fclose($fp); return ['ok' => false, 'error' => $e]; }
        if ($e = $cmd(base64_encode($pass), '235')) { fclose($fp); return ['ok' => false, 'error' => 'SMTP auth failed: ' . $e]; }
        if ($e = $cmd("MAIL FROM:<{$fromEmail}>", '250')) { fclose($fp); return ['ok' => false, 'error' => $e]; }
        if ($e = $cmd("RCPT TO:<{$toEmail}>", '250')) { fclose($fp); return ['ok' => false, 'error' => $e]; }
        if ($e = $cmd('DATA', '354')) { fclose($fp); return ['ok' => false, 'error' => $e]; }

        $encSubject = '=?UTF-8?B?' . base64_encode($subject) . '?=';
        $encFrom = '=?UTF-8?B?' . base64_encode($fromName) . '?=';
        $headers = [
            "From: {$encFrom} <{$fromEmail}>",
            "To: " . ($toName !== '' ? "{$toName} <{$toEmail}>" : $toEmail),
            "Subject: {$encSubject}",
            "MIME-Version: 1.0",
            "Content-Type: text/html; charset=UTF-8",
            "Content-Transfer-Encoding: base64",
        ];
        $msg = implode("\r\n", $headers) . "\r\n\r\n" . chunk_split(base64_encode($htmlBody)) . "\r\n.";
        fwrite($fp, $msg . "\r\n");
        $dataRes = $read();
        fwrite($fp, "QUIT\r\n");
        fclose($fp);

        if (!str_starts_with($dataRes, '250')) {
            return ['ok' => false, 'error' => 'SMTP send failed: ' . trim($dataRes)];
        }
        return ['ok' => true, 'provider' => 'smtp'];
    }
}
