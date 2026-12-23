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

function ff_require_customer_token(DatabaseClass $db): int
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
        ff_json_out(['ok' => false, 'error' => 'Unauthorized'], 401);
    }
    $hash = hash('sha256', $m[1]);
    $row = $db->fetchOnePrepared(
        "SELECT user_id FROM api_tokens WHERE user_type = 'customer' AND token_hash = ? AND expires_at > NOW() LIMIT 1",
        [$hash]
    );
    if ($row === null) {
        ff_json_out(['ok' => false, 'error' => 'Invalid or expired token'], 401);
    }
    return (int)$row['user_id'];
}
