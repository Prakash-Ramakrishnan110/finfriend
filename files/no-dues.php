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
    die('Unauthorized. Please log in to view No-Dues Certificates.');
}

$loanId = (int)($_GET['loan_id'] ?? 0);
$loanHash = trim((string)($_GET['lid'] ?? ''));

$loan = null;
if ($loanId <= 0 && $loanHash !== '') {
    $loanId = $db->resolveHashedId('loan_disbursed', 'loan_id', $loanHash);
}
if ($loanId > 0) {
    $loan = $db->fetchOnePrepared(
        "SELECT ld.*, c.name AS customer_name, c.mobileno AS customer_mobile, c.address AS customer_address, c.agent_id AS customer_agent_id, b.name AS branch_name
         FROM loan_disbursed ld
         LEFT JOIN customer c ON c.customer_id = ld.customer_id
         LEFT JOIN branch b ON b.branch_id = ld.branch_id
         WHERE ld.loan_id = ? LIMIT 1",
        [$loanId]
    );
} elseif ($loanHash !== '') {
    $resolvedLoanId = $db->resolveHashedId('loan_disbursed', 'loan_id', $loanHash);
    $loan = $resolvedLoanId > 0 ? $db->fetchOnePrepared(
        "SELECT ld.*, c.name AS customer_name, c.mobileno AS customer_mobile, c.address AS customer_address, c.agent_id AS customer_agent_id, b.name AS branch_name
         FROM loan_disbursed ld
         LEFT JOIN customer c ON c.customer_id = ld.customer_id
         LEFT JOIN branch b ON b.branch_id = ld.branch_id
         WHERE ld.loan_id = ? LIMIT 1",
        [$resolvedLoanId]
    ) : null;
}

if ($loan !== null) {
    if ($customerTokenId > 0 && !$isStaff) {
        if ((int)$loan['customer_id'] !== $customerTokenId) {
            ff_deny_access($db, 'customer', $customerTokenId, 'You can only view your own certificates.', 'loan_disbursed', (int)$loan['loan_id']);
        }
    } elseif ($isAdmin) {
        $isSuper = strcasecmp((string)($_SESSION['admin_role'] ?? ''), 'Super Admin') === 0;
        if (!ff_can_access_branch($db, 'admin', (int)$_SESSION['admin_session'], (int)($_SESSION['admin_district_id'] ?? 0), $isSuper, (int)$loan['branch_id'])) {
            ff_deny_access($db, 'admin', (int)$_SESSION['admin_session'], 'Certificate belongs to another district.', 'loan_disbursed', (int)$loan['loan_id']);
        }
    } elseif ($isPartner) {
        $pBranches = ff_partner_branch_ids($db, (int)$_SESSION['partner_session']);
        if (!in_array((int)$loan['branch_id'], $pBranches, true)) {
            ff_deny_access($db, 'partner', (int)$_SESSION['partner_session'], 'Certificate belongs to another branch.', 'loan_disbursed', (int)$loan['loan_id']);
        }
    } elseif ($isAgent) {
        if ((int)$loan['customer_agent_id'] !== (int)$_SESSION['agent_session']) {
            ff_deny_access($db, 'agent', (int)$_SESSION['agent_session'], 'Certificate belongs to another agent customer.', 'loan_disbursed', (int)$loan['loan_id']);
        }
    }
}

$pendingCount = 0;
$totalPaid = 0.0;
if ($loan) {
    $chk = $db->fetchOnePrepared(
        "SELECT COUNT(*) AS cnt FROM loan_schedule WHERE loan_id = ? AND LOWER(loan_payment_status) <> 'paid'",
        [(int)$loan['loan_id']]
    );
    $pendingCount = (int)($chk['cnt'] ?? 0);
    $sum = $db->fetchOnePrepared(
        "SELECT COALESCE(SUM(total_amount), 0) AS paid_sum FROM loan_collection WHERE loan_id = ? AND collection_status = 'paid'",
        [(int)$loan['loan_id']]
    );
    $totalPaid = (float)($sum['paid_sum'] ?? 0);
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>No-Dues Certificate — Devasena</title>
  <link rel="icon" href="assets/images/brand/finfriend-icon.png">
  <link rel="stylesheet" href="assets/css/finfriend-ui.css">
  <style>
    body { background: #F5F6F8; padding: 24px 16px; }
    .ff-cert-card {
      max-width: 720px;
      margin: 0 auto;
      background: #FFFFFF;
      border: 2px solid #111111;
      border-top: 6px solid #FD1717;
      border-radius: 14px;
      padding: 32px;
    }
    @media print {
      body { background: #FFFFFF; padding: 0; }
      .no-print { display: none !important; }
      .ff-cert-card { box-shadow: none; }
    }
  </style>
</head>
<body>
  <div class="ff-cert-card">
    <div class="no-print" style="display:flex; justify-content:space-between; align-items:center; margin-bottom:18px;">
      <button type="button" onclick="window.history.back()" class="ff-btn ff-btn-outline ff-btn-sm">Back</button>
      <?php if ($loan && $pendingCount === 0): ?>
        <button type="button" onclick="window.print()" class="ff-btn ff-btn-brand ff-btn-sm">Print / Save PDF</button>
      <?php endif; ?>
    </div>

    <?php if (!$loan): ?>
      <div class="ff-state ff-state-empty">Loan record not found.</div>
    <?php elseif ($pendingCount > 0): ?>
      <div class="ff-state ff-state-warning">
        No-Dues Certificate cannot be issued yet: Loan #<?= (int)$loan['loan_id'] ?> still has <strong><?= $pendingCount ?></strong> pending installment(s).
      </div>
    <?php else: ?>
      <div style="text-align:center; border-bottom:2px solid #E5E7EB; padding-bottom:18px; margin-bottom:20px;">
        <img src="assets/images/brand/finfriend-logo.png" alt="Devasena" style="width:68px; height:68px; object-fit:contain; margin-bottom:8px;">
        <h1 style="margin:0; font-size:24px; font-weight:800; color:#111111;">NO DUES CERTIFICATE</h1>
        <div style="font-size:13px; color:#6B7280; margin-top:4px;">Devasena Micro-Lending Platform &middot; devasena.fusionengine.in</div>
      </div>

      <p style="font-size:15px; line-height:1.7; color:#111111;">
        This is to certify that <strong><?= htmlspecialchars((string)$loan['customer_name']) ?></strong>
        (Mobile: <strong><?= htmlspecialchars((string)$loan['customer_mobile']) ?></strong>),
        under Branch <strong><?= htmlspecialchars((string)($loan['branch_name'] ?? 'Main Branch')) ?></strong>,
        has repaid in full all principal, interest, and applicable charges for Loan <strong>#<?= (int)$loan['loan_id'] ?></strong>
        (Disbursed Amount: <strong>&#8377;<?= number_format((float)$loan['disbursed_amount'], 2) ?></strong>,
        Disbursed Date: <strong><?= htmlspecialchars((string)$loan['disbursed_date']) ?></strong>).
      </p>

      <div style="background:#F5F6F8; border:1px solid #E5E7EB; border-radius:10px; padding:14px 18px; margin:18px 0; font-size:14px;">
        <div><strong>Total Amount Settled:</strong> &#8377;<?= number_format($totalPaid, 2) ?></div>
        <div style="margin-top:4px;"><strong>Loan Status:</strong> <span style="color:#16A34A; font-weight:700;">CLOSED &mdash; ZERO OUTSTANDING DUES</span></div>
        <div style="margin-top:4px;"><strong>Certificate Date:</strong> <?= date('d M Y') ?></div>
      </div>

      <p style="font-size:13px; color:#6B7280; margin-top:20px;">
        As of the date above, Devasena holds no further claim against this loan account. This is a system-generated certificate.
      </p>
    <?php endif; ?>
  </div>
</body>
</html>
