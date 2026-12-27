<?php
include("admin-session-header.php");
require_once("../library/agreement_helper.php");
ff_ensure_loan_agreements_table($db_class);

$aid = (int)($_GET['aid'] ?? 0);
$cidParam = (int)($_GET['cid'] ?? 0);
$lrid = (int)($_GET['lrid'] ?? 0);

$ag = null;
if ($aid > 0) {
    $ag = $db_class->fetchOnePrepared("SELECT * FROM loan_agreements WHERE agreement_id = ? LIMIT 1", [$aid]);
} elseif ($lrid > 0) {
    $ag = $db_class->fetchOnePrepared("SELECT * FROM loan_agreements WHERE loan_request_id = ? ORDER BY agreement_id DESC LIMIT 1", [$lrid]);
} elseif ($cidParam > 0) {
    $ag = $db_class->fetchOnePrepared("SELECT * FROM loan_agreements WHERE customer_id = ? ORDER BY agreement_id DESC LIMIT 1", [$cidParam]);
}

$customer = null;
if ($ag !== null) {
    $customer = $db_class->fetchOnePrepared("SELECT * FROM customer WHERE customer_id = ? LIMIT 1", [(int)$ag['customer_id']]);
    if ($customer !== null && !ff_can_access_customer($db_class, $utype, $uid, $admin_branch_id, $isSuperAdmin, $customer)) {
        ff_deny_access($db_class, $utype, $uid, 'Signed agreement belongs to another branch.', 'loan_agreements', (int)$ag['agreement_id']);
    }
}

$tpl = ff_get_bilingual_agreement();
$sigDataUri = '';
if ($ag !== null && $ag['signature_mode'] === 'draw' && !empty($ag['signature_path'])) {
    $absSig = realpath(__DIR__ . '/../' . $ag['signature_path']);
    $uploadsRoot = realpath(__DIR__ . '/../uploads/signatures');
    if ($absSig !== false && $uploadsRoot !== false && str_starts_with($absSig, $uploadsRoot) && is_file($absSig)) {
        $sigDataUri = 'data:image/png;base64,' . base64_encode((string)file_get_contents($absSig));
    }
}
?>
<!doctype html>
<html lang="en" dir="ltr">
<?php include("header.php"); ?>
<style>
@media print {
  @page { size: A4; margin: 12mm; }
  body.app, html { background: #ffffff !important; }
  .ff-sidebar,
  .ff-topbar-fixed,
  .ff-bottom-nav,
  .ff-section-tabs-wrap,
  footer.footer,
  .d-print-none {
    display: none !important;
  }
  body.app .main-content.app-content {
    margin-left: 0 !important;
    padding: 0 !important;
  }
  body.app .main-content.app-content > .container-fluid {
    max-width: 100% !important;
    padding: 0 !important;
    margin: 0 !important;
  }
  .ff-card {
    border: none !important;
    box-shadow: none !important;
    padding: 0 !important;
  }
}
</style>
<body class="app sidebar-mini ltr light-mode">
<div class="page">
  <div class="page-main">
    <?php include("topbar.php"); ?>
    <?php include("sidebar.php"); ?>

    <div class="main-content app-content">
      <div class="container-fluid" style="max-width:960px;">
        <div class="d-print-none" style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px; margin-bottom:16px;">
          <h1 style="margin:0; font-size:20px; font-weight:700; color:var(--ff-black);">Signed Loan Agreement</h1>
          <div style="display:flex; gap:8px;">
            <?php if ($ag !== null): ?>
              <button type="button" onclick="window.print();" class="ff-btn ff-btn-brand">Print / Save PDF</button>
            <?php endif; ?>
            <a href="javascript:history.back();" class="ff-btn ff-btn-outline">Back</a>
          </div>
        </div>

        <?php if ($ag === null || $customer === null): ?>
          <section class="ff-card">
            <div class="ff-state ff-state-empty">No signed agreement found for this customer or loan request yet.</div>
          </section>
        <?php else: ?>
          <section class="ff-card" style="padding:28px;">
            <div style="display:flex; justify-content:space-between; align-items:flex-start; flex-wrap:wrap; gap:12px; border-bottom:2px solid var(--ff-black); padding-bottom:14px; margin-bottom:18px;">
              <div>
                <h2 style="margin:0; font-size:18px; font-weight:800;"><?= htmlspecialchars($tpl['title_en']) ?></h2>
                <div style="font-size:14px; color:var(--ff-muted); margin-top:2px;"><?= htmlspecialchars($tpl['title_ta']) ?></div>
              </div>
              <div style="text-align:right; font-size:12px;">
                <div><strong>Agreement #<?= (int)$ag['agreement_id'] ?></strong> (v<?= htmlspecialchars((string)$ag['agreement_version']) ?>)</div>
                <div>Signed: <?= htmlspecialchars((string)$ag['signed_at']) ?> IST</div>
              </div>
            </div>

            <div class="ff-grid-2" style="margin-bottom:18px; background:var(--ff-bg); padding:14px; border-radius:10px;">
              <div>
                <div style="font-size:12px; color:var(--ff-muted);">Borrower / Customer</div>
                <div style="font-weight:700;"><?= htmlspecialchars((string)$customer['name']) ?></div>
                <div style="font-size:13px;">Mobile: <?= htmlspecialchars((string)$customer['mobileno']) ?></div>
                <div style="font-size:13px;"><?= htmlspecialchars((string)$customer['address']) ?> (<?= htmlspecialchars((string)$customer['pincode']) ?>)</div>
              </div>
              <div>
                <div style="font-size:12px; color:var(--ff-muted);">Loan Terms</div>
                <div style="font-size:13px;">Principal: <strong>₹4,500.00</strong> | Total: <strong>₹5,000.00</strong></div>
                <div style="font-size:13px;">Installments: <strong>2 × ₹2,500.00</strong> (+14 &amp; +29 days)</div>
                <div style="font-size:13px;">Late Fine: <strong>₹70.00 / day</strong> after due date</div>
              </div>
            </div>

            <h3 style="font-size:14px; font-weight:700; margin:0 0 8px;">English Terms</h3>
            <div style="font-size:13px; line-height:1.65; margin-bottom:16px;">
              <?php foreach ($tpl['clauses_en'] as $line): ?>
                <p style="margin:0 0 6px;"><?= htmlspecialchars($line) ?></p>
              <?php endforeach; ?>
            </div>

            <h3 style="font-size:14px; font-weight:700; margin:0 0 8px;">தமிழ் விதிமுறைகள் (Tamil Terms)</h3>
            <div style="font-size:13px; line-height:1.75; margin-bottom:20px;">
              <?php foreach ($tpl['clauses_ta'] as $line): ?>
                <p style="margin:0 0 6px;"><?= htmlspecialchars($line) ?></p>
              <?php endforeach; ?>
            </div>

            <div style="border-top:1px solid var(--ff-border); padding-top:16px; display:flex; justify-content:space-between; align-items:flex-end; flex-wrap:wrap; gap:16px;">
              <div>
                <div style="font-size:12px; color:var(--ff-muted); margin-bottom:6px;">
                  Customer Digital Signature (<?= $ag['signature_mode'] === 'type' ? 'Typed' : 'Drawn' ?>)
                </div>
                <?php if ($ag['signature_mode'] === 'type'): ?>
                  <div style="padding:12px 20px; border:1px dashed var(--ff-border); border-radius:8px; font-family:Georgia, serif; font-style:italic; font-size:22px; font-weight:700;">
                    <?= htmlspecialchars((string)$ag['typed_signature']) ?>
                  </div>
                <?php elseif ($sigDataUri !== ''): ?>
                  <div style="padding:8px; border:1px solid var(--ff-border); border-radius:8px; background:#fff; display:inline-block;">
                    <img src="<?= $sigDataUri ?>" alt="Customer Signature" style="max-height:90px; max-width:260px; display:block;">
                  </div>
                <?php else: ?>
                  <div style="color:var(--ff-muted); font-size:13px;">Signature file unavailable.</div>
                <?php endif; ?>
              </div>
              <div style="font-size:11px; color:var(--ff-muted); max-width:360px;">
                <div><strong>IP:</strong> <?= htmlspecialchars((string)$ag['ip_address']) ?></div>
                <div><strong>Language:</strong> <?= htmlspecialchars((string)$ag['language']) ?></div>
                <div><strong>Signature SHA-256:</strong> <code style="word-break:break-all;"><?= htmlspecialchars((string)$ag['signature_hash']) ?></code></div>
                <div><strong>Agreement SHA-256:</strong> <code style="word-break:break-all;"><?= htmlspecialchars((string)$ag['agreement_text_hash']) ?></code></div>
              </div>
            </div>
          </section>
        <?php endif; ?>
      </div>
    </div>
  </div>
  <?php include("footer.php"); ?>
</div>
</body>
</html>
