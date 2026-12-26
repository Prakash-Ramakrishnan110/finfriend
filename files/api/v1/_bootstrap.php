<?php
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Headers: Content-Type, Authorization');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit();
}

require_once __DIR__ . '/../../library/databaseclass.php';
require_once __DIR__ . '/../../library/LoanCalculator.php';

$db_class = new DatabaseClass();

function ff_json_out(array $data, int $code = 200): void
{
    http_response_code($code);
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit();
}

function ff_json_input(): array
{
    $raw = file_get_contents('php://input');
    if ($raw === false || trim($raw) === '') {
        return $_POST;
    }
    $decoded = json_decode($raw, true);
    return is_array($decoded) ? $decoded : $_POST;
}

function ff_extract_bearer_token(): string
{
    $auth = $_SERVER['HTTP_AUTHORIZATION']
        ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION']
        ?? '';
    if ($auth === '' && function_exists('apache_request_headers')) {
        $hdrs = apache_request_headers();
        foreach ($hdrs as $k => $v) {
            if (strcasecmp((string)$k, 'Authorization') === 0) {
                $auth = (string)$v;
                break;
            }
        }
    }
    if (!preg_match('/Bearer\s+([a-f0-9]{64})/i', $auth, $m)) {
        return '';
    }
    return $m[1];
}

function ff_require_customer_token(DatabaseClass $db, bool $allowForcePwd = false): int
{
    $rawToken = ff_extract_bearer_token();
    if ($rawToken === '') {
        ff_json_out(['ok' => false, 'error' => 'Unauthorized'], 401);
    }
    $hash = hash('sha256', $rawToken);
    $row = $db->fetchOnePrepared(
        "SELECT t.user_id, c.active_sts, c.deleted_at, c.must_change_password
         FROM api_tokens t
         INNER JOIN customer c ON c.customer_id = t.user_id
         WHERE t.user_type = 'customer' AND t.token_hash = ? AND t.expires_at > NOW() LIMIT 1",
        [$hash]
    );
    if ($row === null || $row['deleted_at'] !== null || ($row['active_sts'] ?? '') !== 'Y') {
        ff_json_out(['ok' => false, 'error' => 'Invalid, expired, or inactive account token'], 401);
    }
    if (!$allowForcePwd && (int)($row['must_change_password'] ?? 0) === 1) {
        ff_json_out(['ok' => false, 'error' => 'Password change required before continuing.', 'must_change_password' => true], 403);
    }
    return (int)$row['user_id'];
}
