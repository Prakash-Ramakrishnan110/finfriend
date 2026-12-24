<?php
/**
 * Central environment configuration loader.
 * Reads key=value pairs from the project root .env file (outside the public web root).
 */

if (!defined('FINFRIEND_CONFIG_LOADED')) {
    define('FINFRIEND_CONFIG_LOADED', true);

    $envPath = dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . '.env';
    if (is_readable($envPath)) {
        $lines = file($envPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        if ($lines !== false) {
            foreach ($lines as $line) {
                $trimmed = trim($line);
                if ($trimmed === '' || $trimmed[0] === '#') {
                    continue;
                }
                $eqPos = strpos($trimmed, '=');
                if ($eqPos === false) {
                    continue;
                }
                $key = trim(substr($trimmed, 0, $eqPos));
                $val = trim(substr($trimmed, $eqPos + 1));
                if ($key !== '' && !array_key_exists($key, $_ENV)) {
                    $_ENV[$key] = $val;
                }
            }
        }
    }

    // Security headers & hardened session cookie defaults (web requests only)
    if (PHP_SAPI !== 'cli' && !headers_sent()) {
        $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
        @ini_set('session.cookie_httponly', '1');
        @ini_set('session.use_strict_mode', '1');
        @ini_set('session.cookie_samesite', 'Lax');
        if ($isHttps) {
            @ini_set('session.cookie_secure', '1');
        }
        header('X-Frame-Options: SAMEORIGIN');
        header('X-Content-Type-Options: nosniff');
        header('Referrer-Policy: strict-origin-when-cross-origin');
        header('Permissions-Policy: geolocation=(self), camera=(self), microphone=()');
    }
}

/**
 * Retrieve a configuration value from environment variables.
 */
function ff_env(string $key, string $default = ''): string
{
    if (isset($_ENV[$key])) {
        return (string)$_ENV[$key];
    }
    $val = getenv($key);
    return $val !== false ? (string)$val : $default;
}
