<?php
require_once __DIR__ . '/library/ui_components.php';
$apkAbs = __DIR__ . '/downloads/finfriend-customer.apk';
$apkExists = file_exists($apkAbs);
$apkSizeMb = $apkExists ? number_format(filesize($apkAbs) / (1024 * 1024), 1) . ' MB' : '';
$dateStr = (new DateTime('now', new DateTimeZone('Asia/Kolkata')))->format('d M Y, h:i A');
?>
<!doctype html>
<html lang="en" dir="ltr">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>FinFriend — Smart Micro-Lending Platform</title>
  <link rel="icon" href="assets/images/brand/finfriend-icon.png">
  <link rel="stylesheet" href="assets/css/finfriend-ui.css">
  <style>
    .ff-landing-wrap {
      min-height: 100vh;
      display: flex;
      flex-direction: column;
      background:
        linear-gradient(135deg, rgba(17, 17, 17, 0.74), rgba(17, 17, 17, 0.56)),
        url('assets/images/brand/auth-bg.jpg') center/cover no-repeat fixed;
    }
    .ff-landing-main {
      flex: 1;
      display: flex;
      align-items: center;
      justify-content: center;
      padding: 28px 16px;
    }
    .ff-landing-card {
      width: 100%;
      max-width: 780px;
      background: var(--ff-white);
      border: 1px solid var(--ff-border);
      border-top: 4px solid var(--ff-brand);
      border-radius: 18px;
      padding: 30px;
      box-shadow: 0 24px 60px rgba(0, 0, 0, 0.30);
    }
    .ff-trust-row {
      display: flex;
      flex-wrap: wrap;
      gap: 8px;
      margin-top: 14px;
    }
    .ff-trust-pill {
      display: inline-flex;
      align-items: center;
      gap: 6px;
      padding: 5px 10px;
      border-radius: 999px;
      background: var(--ff-bg);
      border: 1px solid var(--ff-border);
      font-size: 12px;
      font-weight: 600;
      color: var(--ff-text);
    }
    .ff-trust-pill svg { color: var(--ff-success); width: 14px; height: 14px; }
    .ff-portal-grid {
      display: grid;
      grid-template-columns: repeat(3, minmax(0, 1fr));
      gap: 12px;
      margin-top: 20px;
    }
    .ff-portal-card {
      display: flex;
      flex-direction: column;
      justify-content: space-between;
      gap: 12px;
      padding: 16px;
      border-radius: 14px;
      border: 1px solid var(--ff-border);
      background: var(--ff-bg);
      text-decoration: none;
      color: var(--ff-black);
      transition: border-color 0.15s ease, transform 0.15s ease, background-color 0.15s ease, box-shadow 0.15s ease;
    }
    .ff-portal-card:hover {
      border-color: var(--ff-brand);
      background: var(--ff-white);
      transform: translateY(-2px);
      box-shadow: 0 8px 20px rgba(17, 17, 17, 0.08);
    }
    .ff-portal-icon {
      width: 40px;
      height: 40px;
      border-radius: 10px;
      background: var(--ff-white);
      border: 1px solid var(--ff-border);
      display: inline-flex;
      align-items: center;
      justify-content: center;
      color: var(--ff-brand);
    }
    .ff-portal-cta {
      font-size: 12px;
      font-weight: 700;
      color: var(--ff-brand);
      display: inline-flex;
      align-items: center;
      gap: 4px;
    }
    .ff-apk-banner {
      margin-top: 18px;
      padding: 18px;
      border-radius: 14px;
      border: 1px solid #FECACA;
      background: linear-gradient(135deg, #FFF5F5, #FFFFFF);
      display: flex;
      align-items: center;
      justify-content: space-between;
      flex-wrap: wrap;
      gap: 14px;
    }
    .ff-steps-strip {
      margin-top: 18px;
      padding-top: 16px;
      border-top: 1px solid var(--ff-border);
      display: grid;
      grid-template-columns: repeat(3, minmax(0, 1fr));
      gap: 12px;
    }
    .ff-step-item {
      display: flex;
      align-items: center;
      gap: 10px;
      font-size: 12px;
      color: var(--ff-muted);
    }
    .ff-step-num {
      width: 26px;
      height: 26px;
      border-radius: 999px;
      background: var(--ff-black);
      color: var(--ff-white);
      font-weight: 700;
      font-size: 12px;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      flex-shrink: 0;
    }
    @media (max-width: 680px) {
      .ff-portal-grid, .ff-steps-strip { grid-template-columns: 1fr; }
      .ff-landing-card { padding: 20px; }
    }
  </style>
</head>
<body class="ff-landing-wrap">
  <header style="background:var(--ff-white); border-bottom:1px solid var(--ff-border); padding:10px 20px; display:flex; align-items:center; justify-content:space-between;">
    <div style="display:flex; align-items:center; gap:10px;">
      <img src="assets/images/brand/finfriend-icon.png" alt="FinFriend" style="width:32px; height:32px; object-fit:contain;">
      <div>
        <div style="font-weight:800; font-size:17px; color:var(--ff-black); line-height:1.1;">FinFriend</div>
        <div style="font-size:10px; font-weight:700; color:var(--ff-muted); text-transform:uppercase; letter-spacing:0.08em;">Micro-Lending Platform</div>
      </div>
    </div>
    <span class="ff-header-clock">
      <?= ff_svg_icon('cal') ?>
      <span class="ff-clock-text"><?= htmlspecialchars($dateStr) ?></span>
    </span>
  </header>

  <main class="ff-landing-main">
    <div class="ff-landing-card">
      <div style="display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:12px;">
        <div style="display:flex; align-items:center; gap:14px;">
          <img src="assets/images/brand/finfriend-icon.png" alt="FinFriend" style="width:46px; height:46px; object-fit:contain;">
          <div>
            <h1 style="margin:0; font-size:23px; font-weight:800; color:var(--ff-black);">Welcome to FinFriend</h1>
            <p style="margin:3px 0 0; font-size:13px; color:var(--ff-muted);">Transparent micro-finance for branches, partners, field agents &amp; customers</p>
          </div>
        </div>
      </div>

      <div class="ff-trust-row">
        <span class="ff-trust-pill"><?= ff_svg_icon('kyc') ?> Digital KYC Verification</span>
        <span class="ff-trust-pill"><?= ff_svg_icon('collect') ?> Clear Repayment Schedule</span>
        <span class="ff-trust-pill"><?= ff_svg_icon('bell') ?> Instant Receipt Alerts</span>
      </div>

      <div class="ff-portal-grid">
        <a href="admin_panel/" class="ff-portal-card">
          <div>
            <span class="ff-portal-icon"><?= ff_svg_icon('dashboard') ?></span>
            <div style="font-weight:700; font-size:15px; margin-top:10px;">Admin Portal</div>
            <div style="font-size:12px; color:var(--ff-muted); margin-top:2px;">KYC approvals, loan disbursements &amp; reports</div>
          </div>
          <span class="ff-portal-cta">Sign In &rarr;</span>
        </a>

        <a href="partner_panel/" class="ff-portal-card">
          <div>
            <span class="ff-portal-icon"><?= ff_svg_icon('funds') ?></span>
            <div style="font-weight:700; font-size:15px; margin-top:10px;">Partner Portal</div>
            <div style="font-size:12px; color:var(--ff-muted); margin-top:2px;">Capital deposits, branches &amp; portfolio returns</div>
          </div>
          <span class="ff-portal-cta">Sign In &rarr;</span>
        </a>

        <a href="agent_app/" class="ff-portal-card">
          <div>
            <span class="ff-portal-icon"><?= ff_svg_icon('users') ?></span>
            <div style="font-weight:700; font-size:15px; margin-top:10px;">Agent App</div>
            <div style="font-size:12px; color:var(--ff-muted); margin-top:2px;">Customer onboarding &amp; daily field collections</div>
          </div>
          <span class="ff-portal-cta">Sign In &rarr;</span>
        </a>
      </div>

      <div class="ff-apk-banner">
        <div style="display:flex; align-items:center; gap:12px;">
          <span class="ff-portal-icon" style="color:var(--ff-brand); border-color:#FECACA;"><?= ff_svg_icon('download') ?></span>
          <div>
            <div style="font-weight:700; font-size:15px; color:var(--ff-black);">Customer Android App (APK)</div>
            <div style="font-size:12px; color:var(--ff-muted);">
              Sign up, complete KYC, view loan status &amp; receipts<?= $apkSizeMb !== '' ? ' &middot; ' . htmlspecialchars($apkSizeMb) : '' ?>
            </div>
          </div>
        </div>
        <div style="display:flex; gap:8px; flex-wrap:wrap;">
          <?php if ($apkExists): ?>
            <a href="downloads/finfriend-customer.apk" download class="ff-btn ff-btn-brand ff-btn-sm">
              <?= ff_svg_icon('download') ?> Download APK
            </a>
          <?php endif; ?>
          <a href="customer_app/" class="ff-btn ff-btn-outline ff-btn-sm">App Info</a>
          <a href="privacy.html" class="ff-btn ff-btn-outline ff-btn-sm">Privacy Policy</a>
        </div>
      </div>

      <div class="ff-steps-strip">
        <div class="ff-step-item">
          <span class="ff-step-num">1</span>
          <div><strong style="color:var(--ff-black);">Quick KYC</strong><br>4-step Aadhaar, PAN &amp; bank setup</div>
        </div>
        <div class="ff-step-item">
          <span class="ff-step-num">2</span>
          <div><strong style="color:var(--ff-black);">Fast Approval</strong><br>Transparent loan terms &amp; disbursement</div>
        </div>
        <div class="ff-step-item">
          <span class="ff-step-num">3</span>
          <div><strong style="color:var(--ff-black);">Easy Tracking</strong><br>Live balance, dues &amp; digital receipts</div>
        </div>
      </div>
    </div>
  </main>

  <footer style="text-align:center; padding:14px; font-size:12px; color:#E5E7EB;">
    &copy; <?= date('Y') ?> finfriend.fusionengine.in &middot; Fusion Engine Technology. All rights reserved.
  </footer>

  <script>
  (function(){
    function tick(){
      var el = document.querySelector('.ff-clock-text');
      if (el) {
        var d = new Date();
        el.textContent = d.toLocaleDateString('en-IN', { day:'2-digit', month:'short', year:'numeric' }) + ', ' + d.toLocaleTimeString('en-IN', { hour:'2-digit', minute:'2-digit' });
      }
    }
    tick();
    setInterval(tick, 30000);
  })();
  </script>
</body>
</html>
