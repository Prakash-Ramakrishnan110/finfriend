<?php
/**
 * Authenticated KYC / Profile File Server (Phase 1).
 * Prevents direct unauthenticated access to uploaded customer/agent documents.
 */
session_start();
require_once __DIR__ . '/library/databaseclass.php';
require_once __DIR__ . '/library/auth_scope.php';

$db = new DatabaseClass();
$type = (string)($_GET['type'] ?? 'uploads');
$file = basename((string)($_GET['file'] ?? ''));

if (!in_array($type, ['uploads', 'profile'], true) || $file === '') {
    http_response_code(400);
    die('Invalid file request.');
}

$isAdmin = !empty($_SESSION['admin_session']);
$isPartner = !empty($_SESSION['partner_session']);
$isAgent = !empty($_SESSION['agent_session']);
$isStaff = $isAdmin || $isPartner || $isAgent;

$customerTokenId = 0;
$bearer = trim((string)($_GET['token'] ?? ''));
if ($bearer === '' && !empty($_SERVER['HTTP_AUTHORIZATION']) && preg_match('/Bearer\s+(\S+)/i', $_SERVER['HTTP_AUTHORIZATION'], $m)) {
    $bearer = $m[1];
}
if ($bearer !== '') {
    $tokRow = $db->fetchOnePrepared(
        "SELECT user_id FROM api_tokens WHERE user_type = 'customer' AND token_hash = ? AND expires_at > NOW() LIMIT 1",
        [hash('sha256', $bearer)]
    );
    if ($tokRow !== null) {
        $customerTokenId = (int)$tokRow['user_id'];
    }
}

if (!$isStaff && $customerTokenId <= 0) {
    http_response_code(403);
    die('Unauthorized.');
}

$cust = $db->fetchOnePrepared(
    "SELECT customer_id, branch_id, agent_id FROM customer
     WHERE aadhar_card_proof = ? OR pan_proof = ? OR bank_proof = ? OR profile_photo = ? OR nominee_aadhar_image = ? LIMIT 1",
    [$file, $file, $file, $file, $file]
);

if ($cust !== null) {
    if ($customerTokenId > 0 && !$isStaff) {
        if ((int)$cust['customer_id'] !== $customerTokenId) {
            ff_deny_access($db, 'customer', $customerTokenId, 'Cannot access another customer file.', 'file', (int)$cust['customer_id']);
        }
    } elseif ($isAdmin) {
        $isSuper = strcasecmp((string)($_SESSION['admin_role'] ?? ''), 'Super Admin') === 0;
        if (!ff_can_access_branch($db, 'admin', (int)$_SESSION['admin_session'], (int)($_SESSION['admin_district_id'] ?? 0), $isSuper, (int)$cust['branch_id'])) {
            ff_deny_access($db, 'admin', (int)$_SESSION['admin_session'], 'File belongs to another district.', 'file', (int)$cust['customer_id']);
        }
    } elseif ($isPartner) {
        $pBranches = ff_partner_branch_ids($db, (int)$_SESSION['partner_session']);
        if (!in_array((int)$cust['branch_id'], $pBranches, true)) {
            ff_deny_access($db, 'partner', (int)$_SESSION['partner_session'], 'File belongs to another branch.', 'file', (int)$cust['customer_id']);
        }
    } elseif ($isAgent) {
        if ((int)$cust['agent_id'] !== (int)$_SESSION['agent_session']) {
            ff_deny_access($db, 'agent', (int)$_SESSION['agent_session'], 'File belongs to another agent customer.', 'file', (int)$cust['customer_id']);
        }
    }
} elseif ($customerTokenId > 0 && !$isStaff) {
    ff_deny_access($db, 'customer', $customerTokenId, 'File access denied.', 'file', null);
}

$fullPath = __DIR__ . '/' . $type . '/' . $file;
if (!is_file($fullPath)) {
    http_response_code(404);
    die('File not found.');
}

$mime = mime_content_type($fullPath) ?: 'application/octet-stream';
header('Content-Type: ' . $mime);
header('X-Content-Type-Options: nosniff');
readfile($fullPath);
exit();
