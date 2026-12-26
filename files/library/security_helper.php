<?php
/**
 * FinFriend Security Helper: Login rate limiting & client IP detection.
 */

function ff_client_ip(): string
{
    $fwd = (string)($_SERVER['HTTP_X_FORWARDED_FOR'] ?? '');
    if ($fwd !== '') {
        $parts = explode(',', $fwd);
        $ip = trim($parts[0]);
        if (filter_var($ip, FILTER_VALIDATE_IP)) {
            return $ip;
        }
    }
    $remote = (string)($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0');
    return filter_var($remote, FILTER_VALIDATE_IP) ? $remote : '0.0.0.0';
}

function ff_rate_limit_file(string $scope, string $identifier): string
{
    $dir = rtrim(sys_get_temp_dir(), DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . 'ff_rate_limits';
    if (!is_dir($dir)) {
        @mkdir($dir, 0700, true);
    }
    $key = hash('sha256', $scope . '|' . ff_client_ip() . '|' . strtolower(trim($identifier)));
    return $dir . DIRECTORY_SEPARATOR . $key . '.json';
}

function ff_check_login_rate_limit(string $scope, string $identifier, int $maxAttempts = 5, int $windowSeconds = 900): ?string
{
    $file = ff_rate_limit_file($scope, $identifier);
    if (!is_readable($file)) {
        return null;
    }
    $raw = @file_get_contents($file);
    $data = $raw ? json_decode($raw, true) : null;
    if (!is_array($data)) {
        return null;
    }
    $now = time();
    $attempts = array_values(array_filter($data['attempts'] ?? [], static fn($ts) => is_int($ts) && ($now - $ts) < $windowSeconds));
    if (count($attempts) >= $maxAttempts) {
        $waitMin = (int)ceil(($windowSeconds - ($now - min($attempts))) / 60);
        return "Too many failed login attempts. Please try again in {$waitMin} minute(s).";
    }
    return null;
}

function ff_record_login_failure(string $scope, string $identifier, int $windowSeconds = 900): void
{
    $file = ff_rate_limit_file($scope, $identifier);
    $now = time();
    $attempts = [];
    if (is_readable($file)) {
        $raw = @file_get_contents($file);
        $data = $raw ? json_decode($raw, true) : null;
        if (is_array($data)) {
            $attempts = array_values(array_filter($data['attempts'] ?? [], static fn($ts) => is_int($ts) && ($now - $ts) < $windowSeconds));
        }
    }
    $attempts[] = $now;
    @file_put_contents($file, json_encode(['attempts' => $attempts]), LOCK_EX);
}

function ff_clear_login_failures(string $scope, string $identifier): void
{
    $file = ff_rate_limit_file($scope, $identifier);
    if (is_file($file)) {
        @unlink($file);
    }
}

function ff_csrf_token(): string
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        @session_start();
    }
    if (empty($_SESSION['ff_csrf_token']) || !is_string($_SESSION['ff_csrf_token'])) {
        $_SESSION['ff_csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['ff_csrf_token'];
}

function ff_csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars(ff_csrf_token(), ENT_QUOTES, 'UTF-8') . '">';
}

function ff_verify_csrf(): bool
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        @session_start();
    }
    $sent = (string)($_POST['csrf_token'] ?? '');
    $expected = (string)($_SESSION['ff_csrf_token'] ?? '');
    return $sent !== '' && $expected !== '' && hash_equals($expected, $sent);
}

function ff_send_no_cache_headers(): void
{
    if (!headers_sent()) {
        header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
        header('Pragma: no-cache');
        header('Expires: Thu, 01 Jan 1970 00:00:00 GMT');
    }
}

function ff_destroy_web_session(): void
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        @session_start();
    }
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params['path'] ?: '/',
            $params['domain'] ?: '',
            (bool)$params['secure'],
            (bool)$params['httponly']
        );
    }
    @session_destroy();
}

function ff_enforce_staff_idle_timeout(int $timeoutSeconds = 1800): bool
{
    $now = time();
    if (isset($_SESSION['ff_last_activity']) && ($now - (int)$_SESSION['ff_last_activity']) > $timeoutSeconds) {
        ff_destroy_web_session();
        return false;
    }
    $_SESSION['ff_last_activity'] = $now;
    return true;
}
