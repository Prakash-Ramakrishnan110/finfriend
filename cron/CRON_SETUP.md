# Cron Setup for FinFriend WhatsApp & DLT SMS Worker

## 1. Environment Variables (`.env` in project root)
Set these before enabling the cron job:
- `SMS_API_KEY`, `SMS_USERNAME`, `SMS_SENDER_ID`, `SMS_PEID` (DLT-registered SMS over HTTPS)
- `WA_PHONE_NUMBER_ID`, `WA_ACCESS_TOKEN` (Official WhatsApp Business Cloud API)

## 2. Linux / Hostinger Crontab (Every 5 Minutes)
```cron
*/5 * * * * /usr/bin/php /path/to/finfriend/cron/send_messages.php >> /path/to/finfriend/backups/cron_messages.log 2>&1
```

## 3. Windows Task Scheduler (Local / Windows Server)
- **Program:** `C:\xampp\php\php.exe`
- **Arguments:** `"d:\Downloads\finfriend files\cron\send_messages.php"`
- **Schedule:** Repeat every `5 minutes` indefinitely.
