<?php
require_once __DIR__ . '/library/ui_components.php';
$apkAbs = __DIR__ . '/downloads/devasena-passbook.apk';
$apkExists = file_exists($apkAbs);
$apkSizeMb = $apkExists ? number_format(filesize($apkAbs) / (1024 * 1024), 1) . ' MB' : '';
$dateStr = (new DateTime('now', new DateTimeZone('Asia/Kolkata')))->format('d M Y, h:i A');
?>
<!doctype html>
<html lang="en" dir="ltr">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Devasena — Micro-Lending Platform</title>
  <link rel="icon" href="assets/images/brand/finfriend-icon.png">
  <link rel="manifest" href="/manifest.webmanifest">
  <meta name="theme-color" content="#FD1717">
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
      max-width: 720px;
      background: var(--ff-white);
      border: 1px solid var(--ff-border);
      border-top: 4px solid var(--ff-brand);
      border-radius: 18px;
      padding: 28px;
      box-shadow: 0 24px 60px rgba(0, 0, 0, 0.30);
    }
    .ff-portal-grid {
      display: grid;
      grid-template-columns: repeat(4, minmax(0, 1fr));
      gap: 12px;
      margin-top: 20px;
    }
    @media (max-width: 768px) {
      .ff-portal-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
      }
    }
    @media (max-width: 480px) {
      .ff-portal-grid {
        grid-template-columns: 1fr;
      }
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
    }
    .ff-apk-banner {
      margin-top: 16px;
      padding: 16px;
      border-radius: 14px;
      border: 1px solid #FECACA;
      background: linear-gradient(135deg, #FFF5F5, #FFFFFF);
      display: flex;
      align-items: center;
      justify-content: space-between;
      flex-wrap: wrap;
      gap: 12px;
    }
    @media (max-width: 680px) {
      .ff-portal-grid { grid-template-columns: 1fr; }
      .ff-landing-card { padding: 20px; }
    }
  </style>
</head>
<body class="ff-landing-wrap">
  <header style="background:var(--ff-white); border-bottom:1px solid var(--ff-border); padding:10px 20px; display:flex; align-items:center; justify-content:space-between;">
    <div style="display:flex; align-items:center; gap:10px;">
      <img src="assets/images/brand/finfriend-icon.png" alt="Devasena" style="width:32px; height:32px; object-fit:contain;">
      <div>
        <div style="font-weight:800; font-size:17px; color:var(--ff-black); line-height:1.1;">Devasena</div>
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
      <div style="display:flex; align-items:center; gap:12px;">
        <img src="assets/images/brand/finfriend-icon.png" alt="Devasena" style="width:44px; height:44px; object-fit:contain;">
        <div>
          <h1 style="margin:0; font-size:22px; font-weight:800; color:var(--ff-black);">Welcome to Devasena</h1>
          <p style="margin:2px 0 0; font-size:13px; color:var(--ff-muted);">Select your portal or download the Customer App</p>
        </div>
      </div>

      <div class="ff-portal-grid">
        <a href="admin_panel/?role=super_admin" class="ff-portal-card">
          <div>
            <span class="ff-portal-icon"><?= ff_svg_icon('settings') ?></span>
            <div style="font-weight:700; font-size:15px; margin-top:10px;">Super Admin</div>
          </div>
          <span class="ff-portal-cta">Sign In &rarr;</span>
        </a>

        <a href="admin_panel/" class="ff-portal-card">
          <div>
            <span class="ff-portal-icon"><?= ff_svg_icon('dashboard') ?></span>
            <div style="font-weight:700; font-size:15px; margin-top:10px;">District Admin</div>
          </div>
          <span class="ff-portal-cta">Sign In &rarr;</span>
        </a>

        <a href="partner_panel/" class="ff-portal-card">
          <div>
            <span class="ff-portal-icon"><?= ff_svg_icon('funds') ?></span>
            <div style="font-weight:700; font-size:15px; margin-top:10px;">Partner Portal</div>
          </div>
          <span class="ff-portal-cta">Sign In &rarr;</span>
        </a>

        <a href="agent_app/" class="ff-portal-card">
          <div>
            <span class="ff-portal-icon"><?= ff_svg_icon('users') ?></span>
            <div style="font-weight:700; font-size:15px; margin-top:10px;">Agent App</div>
          </div>
          <span class="ff-portal-cta">Sign In &rarr;</span>
        </a>
      </div>

      <div class="ff-apk-banner">
        <div style="display:flex; align-items:center; gap:12px;">
          <span class="ff-portal-icon" style="color:var(--ff-brand); border-color:#FECACA;"><?= ff_svg_icon('download') ?></span>
          <div>
            <div style="font-weight:700; font-size:15px; color:var(--ff-black);">Customer Android App</div>
            <div style="font-size:12px; color:var(--ff-muted);">
              APK<?= $apkSizeMb !== '' ? ' &middot; ' . htmlspecialchars($apkSizeMb) : '' ?>
            </div>
          </div>
        </div>
        <div style="display:flex; gap:8px; flex-wrap:wrap;">
          <button type="button" id="ffInstallBtn" style="display:none;" class="ff-btn ff-btn-primary ff-btn-sm">
            Install Desktop App
          </button>
          <?php if ($apkExists): ?>
            <a href="downloads/devasena-passbook.apk?v=1.0.4" download="devasena-passbook-v1.0.4.apk" class="ff-btn ff-btn-brand ff-btn-sm">
              <?= ff_svg_icon('download') ?> Download APK
            </a>
          <?php endif; ?>
          <a href="privacy.html" class="ff-btn ff-btn-outline ff-btn-sm">Privacy Policy</a>
        </div>
      </div>
    </div>
  </main>

  <footer style="text-align:center; padding:14px; font-size:12px; color:#E5E7EB;">
    &copy; <?= date('Y') ?> devasena.fusionengine.in &middot; Fusion Engine Technology. All rights reserved.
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
    if ('serviceWorker' in navigator) {
      navigator.serviceWorker.register('/sw.js').catch(function(){});
    }
    var deferredPrompt = null;
    var installBtn = document.getElementById('ffInstallBtn');
    window.addEventListener('beforeinstallprompt', function(e){
      e.preventDefault();
      deferredPrompt = e;
      if (installBtn) installBtn.style.display = 'inline-flex';
    });
    if (installBtn) {
      installBtn.addEventListener('click', function(){
        if (deferredPrompt) {
          deferredPrompt.prompt();
          deferredPrompt.userChoice.then(function(){ deferredPrompt = null; installBtn.style.display = 'none'; });
        }
      });
    }
  })();
  </script>
</body>
</html>
