<?php
require_once __DIR__ . '/library/config.php';
session_start();
require_once __DIR__ . '/library/databaseclass.php';
require_once __DIR__ . '/library/auth_scope.php';

$db = new DatabaseClass();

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
    die('Unauthorized. Please log in to view receipts.');
}

$cidHash = trim((string)($_GET['id'] ?? ''));
$rawId = (int)($_GET['collection_id'] ?? 0);

$row = null;
if ($rawId <= 0 && $cidHash !== '') {
    $rawId = $db->resolveHashedId('loan_collection', 'loan_collection_id', $cidHash);
}
if ($rawId > 0) {
    $row = $db->fetchOnePrepared(
        "SELECT lc.*, c.name AS customer_name, c.mobileno AS customer_mobile, c.address AS customer_address, c.agent_id AS customer_agent_id, b.name AS branch_name
         FROM loan_collection lc
         LEFT JOIN customer c ON c.customer_id = lc.customer_id
         LEFT JOIN branch b ON b.branch_id = lc.branch_id
         WHERE lc.loan_collection_id = ? LIMIT 1",
        [$rawId]
    );
} elseif ($cidHash !== '') {
    $resolvedCid = $db->resolveHashedId('loan_collection', 'loan_collection_id', $cidHash);
    $row = $resolvedCid > 0 ? $db->fetchOnePrepared(
        "SELECT lc.*, c.name AS customer_name, c.mobileno AS customer_mobile, c.address AS customer_address, c.agent_id AS customer_agent_id, b.name AS branch_name
         FROM loan_collection lc
         LEFT JOIN customer c ON c.customer_id = lc.customer_id
         LEFT JOIN branch b ON b.branch_id = lc.branch_id
         WHERE lc.loan_collection_id = ? LIMIT 1",
        [$resolvedCid]
    ) : null;
}

if ($row !== null) {
    if ($customerTokenId > 0 && !$isStaff) {
        if ((int)$row['customer_id'] !== $customerTokenId) {
            ff_deny_access($db, 'customer', $customerTokenId, 'You can only view your own receipts.', 'loan_collection', (int)$row['loan_collection_id']);
        }
    } elseif ($isAdmin) {
        $isSuper = strcasecmp((string)($_SESSION['admin_role'] ?? ''), 'Super Admin') === 0;
        if (!ff_can_access_branch($db, 'admin', (int)$_SESSION['admin_session'], (int)($_SESSION['admin_district_id'] ?? 0), $isSuper, (int)$row['branch_id'])) {
            ff_deny_access($db, 'admin', (int)$_SESSION['admin_session'], 'Receipt belongs to another district.', 'loan_collection', (int)$row['loan_collection_id']);
        }
    } elseif ($isPartner) {
        $pBranches = ff_partner_branch_ids($db, (int)$_SESSION['partner_session']);
        if (!in_array((int)$row['branch_id'], $pBranches, true)) {
            ff_deny_access($db, 'partner', (int)$_SESSION['partner_session'], 'Receipt belongs to another branch.', 'loan_collection', (int)$row['loan_collection_id']);
        }
    } elseif ($isAgent) {
        if ((int)$row['customer_agent_id'] !== (int)$_SESSION['agent_session'] && (int)$row['loan_paid_by_id'] !== (int)$_SESSION['agent_session']) {
            ff_deny_access($db, 'agent', (int)$_SESSION['agent_session'], 'Receipt belongs to another agent customer.', 'loan_collection', (int)$row['loan_collection_id']);
        }
    }
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Payment Receipt — Devasena</title>
  <link rel="icon" href="assets/images/brand/finfriend-icon.png">
  <link rel="stylesheet" href="assets/css/finfriend-ui.css">
  <style>
    body { background: #F5F6F8; padding: 24px 16px; }
    .ff-doc-card {
      max-width: 680px;
      margin: 0 auto;
      background: #FFFFFF;
      border: 1px solid #E5E7EB;
      border-top: 4px solid #FD1717;
      border-radius: 14px;
      padding: 28px;
    }
    .ff-doc-row {
      display: flex;
      justify-content: space-between;
      padding: 10px 0;
      border-bottom: 1px solid #F3F4F6;
      font-size: 14px;
    }
    @media print {
      body { background: #FFFFFF; padding: 0; }
      .no-print { display: none !important; }
      .ff-doc-card { border: none; box-shadow: none; padding: 0; }
    }
  </style>
</head>
<body>
  <div class="ff-doc-card">
    <div class="no-print" style="display:flex; justify-content:space-between; align-items:center; margin-bottom:18px;">
      <button type="button" onclick="window.history.back()" class="ff-btn ff-btn-outline ff-btn-sm">Back</button>
      <button type="button" onclick="window.print()" class="ff-btn ff-btn-brand ff-btn-sm">Print / Save PDF</button>
    </div>

    <?php if (!$row): ?>
      <div class="ff-state ff-state-empty">Receipt record not found.</div>
    <?php else:
        $base = (float)$row['total_amount'] - (float)$row['fine_amount'];
    ?>
      <div style="display:flex; justify-content:space-between; align-items:center; border-bottom:2px solid #111111; padding-bottom:14px; margin-bottom:18px;">
        <div style="display:flex; align-items:center; gap:10px;">
          <img src="assets/images/brand/finfriend-logo.png" alt="Devasena" style="width:52px; height:52px; object-fit:contain;">
          <div>
            <div style="font-size:20px; font-weight:800; color:#111111;">Devasena</div>
            <div style="font-size:12px; color:#6B7280;">devasena.fusionengine.in &middot; Official Payment Receipt</div>
          </div>
        </div>
        <div style="text-align:right;">
          <div style="font-size:12px; color:#6B7280;">Receipt No</div>
          <div style="font-size:16px; font-weight:800; color:#111111;">#REC-<?= str_pad((string)$row['loan_collection_id'], 6, '0', STR_PAD_LEFT) ?></div>
        </div>
      </div>

      <div class="ff-doc-row"><span><strong>Customer Name</strong></span><span><?= htmlspecialchars((string)($row['customer_name'] ?? 'Customer')) ?></span></div>
      <div class="ff-doc-row"><span><strong>Mobile Number</strong></span><span><?= htmlspecialchars((string)($row['customer_mobile'] ?? '-')) ?></span></div>
      <div class="ff-doc-row"><span><strong>Branch</strong></span><span><?= htmlspecialchars((string)($row['branch_name'] ?? 'Main Branch')) ?></span></div>
      <div class="ff-doc-row"><span><strong>Loan ID</strong></span><span>#<?= (int)$row['loan_id'] ?></span></div>
      <div class="ff-doc-row"><span><strong>Payment Date &amp; Time</strong></span><span><?= htmlspecialchars((string)$row['loan_paid_date']) ?> <?= htmlspecialchars((string)$row['loan_paid_time']) ?></span></div>
      <div class="ff-doc-row"><span><strong>Payment Method</strong></span><span><?= htmlspecialchars(strtoupper((string)$row['loan_payment_type'])) ?><?= !empty($row['transaction_id']) ? ' (' . htmlspecialchars((string)$row['transaction_id']) . ')' : '' ?></span></div>
      <div class="ff-doc-row"><span><strong>Installment Amount</strong></span><span>&#8377;<?= number_format($base, 2) ?></span></div>
      <div class="ff-doc-row"><span><strong>Late Fine (<?= (int)$row['fine_days'] ?> days)</strong></span><span>&#8377;<?= number_format((float)$row['fine_amount'], 2) ?></span></div>
      <div class="ff-doc-row" style="border-bottom:2px solid #111111; font-size:16px; font-weight:800;">
        <span>Total Paid</span>
        <span style="color:#16A34A;">&#8377;<?= number_format((float)$row['total_amount'], 2) ?></span>
      </div>

      <div style="margin-top:20px; font-size:12px; color:#6B7280; text-align:center;">
        This is a computer-generated receipt issued by Devasena (Fusion Engine Technology). No physical signature is required.
      </div>
    <?php endif; ?>
  </div>
</body>
</html>
