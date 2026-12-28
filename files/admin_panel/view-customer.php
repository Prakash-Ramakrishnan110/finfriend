<?php
include("admin-session-header.php");

$cidParam = (string)($_REQUEST['cid'] ?? $_REQUEST['customer_id'] ?? '');
$cidInt = $db_class->resolveHashedId('customer', 'customer_id', $cidParam);
$customer = $cidInt > 0 ? $db_class->fetchOnePrepared("SELECT * FROM customer WHERE customer_id = ? LIMIT 1", [$cidInt]) : null;

$loans = [];
if ($customer !== null) {
    if (!ff_can_access_customer($db_class, $utype, $uid, $admin_branch_id, $isSuperAdmin, $customer)) {
        ff_deny_access($db_class, $utype, $uid, 'Customer belongs to another branch.', 'customer', (int)$customer['customer_id']);
    }
    $loans = $db_class->fetchAllPrepared(
        "SELECT ld.loan_disbursed_id, ld.loan_id, ld.disbursed_date, ld.disbursed_amount, ld.status
         FROM loan_disbursed ld
         WHERE ld.customer_id = ?
         ORDER BY ld.loan_disbursed_id DESC",
        [$customer['customer_id']]
    );
}

function ff_view_mask_aadhaar(string $val): string
{
    $d = preg_replace('/\D+/', '', $val);
    return strlen($d) >= 4 ? 'XXXX-XXXX-' . substr($d, -4) : ($d !== '' ? $d : '-');
}
?>
<!doctype html>
<html lang="en" dir="ltr">
<?php include("header.php"); ?>
<body class="app sidebar-mini ltr light-mode">
<div class="page">
  <div class="page-main">
    <?php include("topbar.php"); ?>
    <?php include("sidebar.php"); ?>

    <div class="main-content app-content">
      <div class="container-fluid" style="max-width:1200px;">
        <?php if (($_GET['r'] ?? '') == 1): ?>
          <div class="ff-state ff-state-success" style="margin-bottom:14px;">Customer updated successfully.</div>
        <?php endif; ?>

        <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px; margin-bottom:16px;">
          <h1 style="margin:0; font-size:20px; font-weight:700; color:var(--ff-black);">Customer Profile</h1>
          <div style="display:flex; gap:8px;">
            <a href="customer.php" class="ff-btn ff-btn-outline">Back to Customers</a>
            <?php if ($customer !== null): ?>
              <a href="edit-customer.php?cid=<?= md5((string)$customer['customer_id']) ?>" class="ff-btn ff-btn-primary">Edit Customer</a>
            <?php endif; ?>
          </div>
        </div>

        <?php if ($customer === null): ?>
          <div class="ff-card">
            <div class="ff-state ff-state-empty">Customer not found. Please select a customer from the Customers list.</div>
          </div>
        <?php else: ?>
          <div class="ff-grid-2" style="margin-bottom:16px;">
            <section class="ff-card">
              <h2 style="margin:0 0 12px; font-size:16px; font-weight:700;">Personal Details</h2>
              <div class="ff-table-wrap">
                <table class="ff-table">
                  <tbody>
                    <tr><td data-label="Field"><strong>Name</strong></td><td data-label="Value"><?= htmlspecialchars((string)$customer['name']) ?></td></tr>
                    <tr><td data-label="Field"><strong>Mobile</strong></td><td data-label="Value"><?= htmlspecialchars((string)$customer['mobileno']) ?></td></tr>
                    <tr><td data-label="Field"><strong>WhatsApp</strong></td><td data-label="Value"><?= htmlspecialchars((string)($customer['whatsapp_no'] ?: '-')) ?></td></tr>
                    <tr><td data-label="Field"><strong>Email</strong></td><td data-label="Value"><?= htmlspecialchars((string)($customer['email_id'] ?: '-')) ?></td></tr>
                    <tr><td data-label="Field"><strong>Address</strong></td><td data-label="Value"><?= htmlspecialchars((string)($customer['address'] ?: '-')) ?> <?= htmlspecialchars((string)($customer['pincode'] ?: '')) ?></td></tr>
                    <tr><td data-label="Field"><strong>Work / Nominee</strong></td><td data-label="Value"><?= htmlspecialchars((string)($customer['work'] ?: '-')) ?> / <?= htmlspecialchars((string)($customer['nominee'] ?: '-')) ?></td></tr>
                  </tbody>
                </table>
              </div>
            </section>

            <section class="ff-card">
              <h2 style="margin:0 0 12px; font-size:16px; font-weight:700;">KYC &amp; Bank Details</h2>
              <div class="ff-table-wrap">
                <table class="ff-table">
                  <tbody>
                    <tr>
                      <td data-label="Document"><strong>Aadhaar</strong></td>
                      <td data-label="Details"><?= htmlspecialchars(ff_view_mask_aadhaar((string)$customer['aadhar_card_no'])) ?><?php if (!empty($customer['aadhar_card_proof'])): ?> &middot; <a href="../view-file.php?type=uploads&amp;file=<?= urlencode((string)$customer['aadhar_card_proof']) ?>" target="_blank" rel="noopener">View File</a><?php endif; ?></td>
                      <td data-label="Status"><span class="ff-badge <?= $customer['aadhar_card_verification_status'] === 'Y' ? 'ff-badge-success' : ($customer['aadhar_card_verification_status'] === 'R' ? 'ff-badge-danger' : 'ff-badge-warning') ?>"><?= htmlspecialchars((string)($customer['aadhar_card_verification_status'] ?: 'N')) ?></span></td>
                    </tr>
                    <tr>
                      <td data-label="Document"><strong>PAN Card</strong></td>
                      <td data-label="Details"><?= htmlspecialchars((string)($customer['pan_card_no'] ?: '-')) ?><?php if (!empty($customer['pan_proof'])): ?> &middot; <a href="../view-file.php?type=uploads&amp;file=<?= urlencode((string)$customer['pan_proof']) ?>" target="_blank" rel="noopener">View File</a><?php endif; ?></td>
                      <td data-label="Status"><span class="ff-badge <?= $customer['pan_verification_status'] === 'Y' ? 'ff-badge-success' : ($customer['pan_verification_status'] === 'R' ? 'ff-badge-danger' : 'ff-badge-warning') ?>"><?= htmlspecialchars((string)($customer['pan_verification_status'] ?: 'N')) ?></span></td>
                    </tr>
                    <tr>
                      <td data-label="Document"><strong>Bank Account</strong></td>
                      <td data-label="Details"><?= htmlspecialchars((string)($customer['bank_name'] ?: '-')) ?> (<?= htmlspecialchars((string)($customer['bank_ac_no'] ?: '-')) ?> / <?= htmlspecialchars((string)($customer['bank_ifsc_code'] ?: '-')) ?>)<?php if (!empty($customer['bank_proof'])): ?> &middot; <a href="../view-file.php?type=uploads&amp;file=<?= urlencode((string)$customer['bank_proof']) ?>" target="_blank" rel="noopener">View File</a><?php endif; ?></td>
                      <td data-label="Status"><span class="ff-badge <?= $customer['bank_verification_status'] === 'Y' ? 'ff-badge-success' : ($customer['bank_verification_status'] === 'R' ? 'ff-badge-danger' : 'ff-badge-warning') ?>"><?= htmlspecialchars((string)($customer['bank_verification_status'] ?: 'N')) ?></span></td>
                    </tr>
                  </tbody>
                </table>
              </div>
              <div style="margin-top:12px; display:flex; gap:8px; flex-wrap:wrap; align-items:center;">
                <?php if (!empty($customer['latitude']) && !empty($customer['longitude'])): ?>
                  <a target="_blank" rel="noopener" href="https://maps.google.com/?q=<?= urlencode((string)$customer['latitude'] . ',' . (string)$customer['longitude']) ?>" class="ff-btn ff-btn-outline" style="min-height:36px;">
                    <?= !empty($customer['location_verified_at']) ? 'Verified Home Pin &nearr;' : 'Open GPS Location &nearr;' ?>
                  </a>
                <?php else: ?>
                  <span class="ff-badge ff-badge-warning">Home GPS: Not pinned yet</span>
                <?php endif; ?>
                <?php if (!empty($customer['signup_lat']) && !empty($customer['signup_lng'])): ?>
                  <a target="_blank" rel="noopener" href="https://maps.google.com/?q=<?= urlencode((string)$customer['signup_lat'] . ',' . (string)$customer['signup_lng']) ?>" class="ff-btn ff-btn-outline" style="min-height:36px; border-color:#F59E0B; color:#B45309;">
                    Signup GPS (Unverified) &nearr;
                  </a>
                <?php else: ?>
                  <span class="ff-badge" style="background:#F3F4F6; color:#6B7280;">Signup GPS: No GPS</span>
                <?php endif; ?>
                <a href="view-agreement.php?cid=<?= (int)$customer['customer_id'] ?>" class="ff-btn ff-btn-outline" style="min-height:36px;">View Signed Agreement</a>
              </div>
            </section>
          </div>

          <section class="ff-card">
            <h2 style="margin:0 0 12px; font-size:16px; font-weight:700;">Loan History</h2>
            <?php if (count($loans) === 0): ?>
              <div class="ff-state ff-state-empty">No disbursed loans for this customer yet.</div>
            <?php else: ?>
              <div class="ff-table-wrap">
                <table class="ff-table">
                  <thead><tr><th>Disbursed ID</th><th>Loan ID</th><th>Date</th><th>Amount</th><th>Status</th></tr></thead>
                  <tbody>
                    <?php foreach ($loans as $l): ?>
                      <tr>
                        <td data-label="Disbursed ID">#<?= (int)$l['loan_disbursed_id'] ?></td>
                        <td data-label="Loan ID">#<?= (int)$l['loan_id'] ?></td>
                        <td data-label="Date"><?= htmlspecialchars((string)$l['disbursed_date']) ?></td>
                        <td data-label="Amount">₹<?= number_format((float)$l['disbursed_amount'], 2) ?></td>
                        <td data-label="Status"><span class="ff-badge <?= $l['status'] === 'Paid' ? 'ff-badge-success' : 'ff-badge-warning' ?>"><?= htmlspecialchars((string)$l['status']) ?></span></td>
                      </tr>
                    <?php endforeach; ?>
                  </tbody>
                </table>
              </div>
            <?php endif; ?>
          </section>
        <?php endif; ?>
      </div>
    </div>
  </div>
  <?php include("footer.php"); ?>
</div>
</body>
</html>
