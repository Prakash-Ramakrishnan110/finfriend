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
$branchName = '';
if ($ag !== null) {
    $customer = $db_class->fetchOnePrepared(
        "SELECT c.*, b.name AS branch_name FROM customer c LEFT JOIN branch b ON b.branch_id = c.branch_id WHERE c.customer_id = ? LIMIT 1",
        [(int)$ag['customer_id']]
    );
    if ($customer !== null && !ff_can_access_customer($db_class, $utype, $uid, $admin_branch_id, $isSuperAdmin, $customer)) {
        ff_deny_access($db_class, $utype, $uid, 'Signed agreement belongs to another branch.', 'loan_agreements', (int)$ag['agreement_id']);
    }
    $branchName = (string)($customer['branch_name'] ?? '');
}

$tpl = ff_get_bilingual_agreement();
$sigDataUri = '';
if ($ag !== null && $ag['signature_mode'] === 'draw') {
    if (!empty($ag['signature_data'])) {
        $sigDataUri = 'data:image/png;base64,' . $ag['signature_data'];
    } elseif (!empty($ag['signature_path'])) {
        $absSig = realpath(__DIR__ . '/../' . $ag['signature_path']);
        $uploadsRoot = realpath(__DIR__ . '/../uploads/signatures');
        if ($absSig !== false && $uploadsRoot !== false && str_starts_with($absSig, $uploadsRoot) && is_file($absSig)) {
            $sigDataUri = 'data:image/png;base64,' . base64_encode((string)file_get_contents($absSig));
        }
    }
}

$aadhaarDigits = $customer !== null ? preg_replace('/\D+/', '', (string)($customer['aadhar_card_no'] ?? '')) : '';
$maskedAadhaar = strlen($aadhaarDigits) >= 4 ? 'XXXX-XXXX-' . substr($aadhaarDigits, -4) : '-';
?>
<!doctype html>
<html lang="en" dir="ltr">
<?php include("header.php"); ?>
<style>
.ff-legal-doc {
  background: #ffffff;
  border: 2px solid #111827;
  outline: 1px solid #d1d5db;
  outline-offset: -8px;
  padding: 26px 28px;
  border-radius: 4px;
  color: #111827;
}
.ff-legal-head {
  display: flex;
  justify-content: space-between;
  align-items: center;
  flex-wrap: wrap;
  gap: 14px;
  border-bottom: 2px solid #dc2626;
  padding-bottom: 14px;
  margin-bottom: 16px;
}
.ff-legal-brand {
  display: flex;
  align-items: center;
  gap: 14px;
}
.ff-legal-brand img {
  height: 52px;
  width: auto;
  object-fit: contain;
}
.ff-legal-meta {
  text-align: right;
  font-size: 11.5px;
  line-height: 1.5;
  background: #f9fafb;
  border: 1px solid #e5e7eb;
  padding: 8px 12px;
  border-radius: 6px;
}
.ff-legal-grid {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 14px;
  background: #f9fafb;
  border: 1px solid #d1d5db;
  border-radius: 6px;
  padding: 12px 16px;
  margin-bottom: 16px;
  font-size: 12.5px;
  line-height: 1.55;
}
.ff-legal-sec-title {
  font-size: 13px;
  font-weight: 800;
  text-transform: uppercase;
  letter-spacing: 0.4px;
  color: #111827;
  border-left: 4px solid #dc2626;
  padding-left: 8px;
  margin: 14px 0 8px;
}
.ff-legal-clauses p {
  margin: 0 0 5px;
  font-size: 11.5px;
  line-height: 1.5;
}
.ff-legal-sig-row {
  margin-top: 18px;
  border-top: 2px solid #111827;
  padding-top: 14px;
  display: flex;
  justify-content: space-between;
  align-items: flex-end;
  flex-wrap: wrap;
  gap: 16px;
}
@media print {
  @page { size: A4; margin: 10mm; }
  * { -webkit-print-color-adjust: exact !important; print-color-adjust: exact !important; }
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
  .ff-legal-doc {
    padding: 20px 22px !important;
    box-shadow: none !important;
  }
}
</style>
<body class="app sidebar-mini ltr light-mode">
<div class="page">
  <div class="page-main">
    <?php include("topbar.php"); ?>
    <?php include("sidebar.php"); ?>

    <div class="main-content app-content">
      <div class="container-fluid" style="max-width:980px;">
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
          <div class="ff-legal-doc">
            <div class="ff-legal-head">
              <div class="ff-legal-brand">
                <img src="../assets/images/brand/finfriend-logo.png" alt="Devasena">
                <div>
                  <div style="font-size:11px; font-weight:700; letter-spacing:1.2px; color:#dc2626; text-transform:uppercase;">Devasena Finance</div>
                  <h2 style="margin:2px 0 0; font-size:17px; font-weight:800; color:#111827;"><?= htmlspecialchars($tpl['title_en']) ?></h2>
                  <div style="font-size:12.5px; color:#4b5563;"><?= htmlspecialchars($tpl['title_ta']) ?></div>
                </div>
              </div>
              <div class="ff-legal-meta">
                <div><strong>Document ID:</strong> #AG-<?= (int)$ag['agreement_id'] ?> (v<?= htmlspecialchars((string)$ag['agreement_version']) ?>)</div>
                <div><strong>Signed (IST):</strong> <?= htmlspecialchars((string)$ag['signed_at']) ?></div>
                <?php if ($branchName !== ''): ?>
                  <div><strong>Branch:</strong> <?= htmlspecialchars($branchName) ?></div>
                <?php endif; ?>
              </div>
            </div>

            <div class="ff-legal-grid">
              <div>
                <div style="font-size:11px; font-weight:700; color:#6b7280; text-transform:uppercase; margin-bottom:2px;">Borrower / Customer Details</div>
                <div><strong><?= htmlspecialchars((string)$customer['name']) ?></strong></div>
                <div>Mobile: <?= htmlspecialchars((string)$customer['mobileno']) ?> &middot; Aadhaar: <?= htmlspecialchars($maskedAadhaar) ?></div>
                <div>Address: <?= htmlspecialchars((string)$customer['address']) ?> (<?= htmlspecialchars((string)$customer['pincode']) ?>)</div>
              </div>
              <div>
                <div style="font-size:11px; font-weight:700; color:#6b7280; text-transform:uppercase; margin-bottom:2px;">Sanctioned Loan Terms</div>
                <div>Principal: <strong>₹4,500.00</strong> &middot; Total Payable: <strong>₹5,000.00</strong></div>
                <div>Schedule: <strong>2 × ₹2,500.00</strong> (+14 &amp; +29 days from disbursement)</div>
                <div>Overdue Late Fine: <strong>₹70.00 / day</strong> after due date</div>
              </div>
            </div>

            <div class="ff-legal-sec-title">English Terms &amp; Conditions</div>
            <div class="ff-legal-clauses">
              <?php foreach ($tpl['clauses_en'] as $line): ?>
                <p><?= htmlspecialchars($line) ?></p>
              <?php endforeach; ?>
            </div>

            <div class="ff-legal-sec-title">தமிழ் விதிமுறைகள் (Tamil Terms &amp; Conditions)</div>
            <div class="ff-legal-clauses">
              <?php foreach ($tpl['clauses_ta'] as $line): ?>
                <p><?= htmlspecialchars($line) ?></p>
              <?php endforeach; ?>
            </div>

            <div class="ff-legal-sig-row">
              <div>
                <div style="font-size:11.5px; font-weight:700; color:#374151; margin-bottom:6px;">
                  Borrower Digital Signature (<?= $ag['signature_mode'] === 'type' ? 'Typed E-Signature' : 'Hand-Drawn E-Signature' ?>)
                </div>
                <?php if ($ag['signature_mode'] === 'type'): ?>
                  <div style="padding:10px 22px; border:1px solid #9ca3af; border-radius:6px; background:#f9fafb; font-family:Georgia, serif; font-style:italic; font-size:22px; font-weight:700;">
                    <?= htmlspecialchars((string)$ag['typed_signature']) ?>
                  </div>
                <?php elseif ($sigDataUri !== ''): ?>
                  <div style="padding:6px 10px; border:1px solid #9ca3af; border-radius:6px; background:#ffffff; display:inline-block;">
                    <img src="<?= $sigDataUri ?>" alt="Customer Signature" style="max-height:74px; max-width:240px; display:block;">
                  </div>
                <?php else: ?>
                  <div style="padding:10px 14px; border:1px dashed #d1d5db; border-radius:6px; color:#6b7280; font-size:12px;">
                    Signature recorded before database storage upgrade (SHA-256 verified below).
                  </div>
                <?php endif; ?>
                <div style="font-size:11px; color:#4b5563; margin-top:4px;">Signed by: <strong><?= htmlspecialchars((string)$customer['name']) ?></strong></div>
              </div>

              <div style="font-size:10px; color:#4b5563; max-width:390px; background:#f9fafb; border:1px solid #e5e7eb; border-radius:6px; padding:8px 10px;">
                <div><strong>Verification Record (IT Act, 2000 Sec. 10A)</strong></div>
                <div><strong>IP:</strong> <?= htmlspecialchars((string)$ag['ip_address']) ?> &middot; <strong>Language:</strong> <?= htmlspecialchars((string)$ag['language']) ?></div>
                <div><strong>Signature SHA-256:</strong> <code style="word-break:break-all; font-size:9.5px;"><?= htmlspecialchars((string)$ag['signature_hash']) ?></code></div>
                <div><strong>Agreement SHA-256:</strong> <code style="word-break:break-all; font-size:9.5px;"><?= htmlspecialchars((string)$ag['agreement_text_hash']) ?></code></div>
              </div>
            </div>
          </div>
        <?php endif; ?>
      </div>
    </div>
  </div>
  <?php include("footer.php"); ?>
</div>
</body>
</html>
