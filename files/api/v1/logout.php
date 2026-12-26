<?php
require_once __DIR__ . '/_bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    ff_json_out(['ok' => false, 'error' => 'Method not allowed'], 405);
}

$rawToken = ff_extract_bearer_token();
if ($rawToken !== '') {
    $db_class->prepareAndExecute(
        "DELETE FROM api_tokens WHERE user_type = 'customer' AND token_hash = ?",
        [hash('sha256', $rawToken)]
    );
}

ff_json_out(['ok' => true, 'message' => 'Logged out']);
