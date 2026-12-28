<?php
$apkRel = "../downloads/devasena-passbook.apk?v=1.0.13";
$apkAbs = __DIR__ . "/../downloads/devasena-passbook.apk";
$apkExists = file_exists($apkAbs);
$apkSizeMb = $apkExists ? number_format(filesize($apkAbs) / (1024 * 1024), 1) . " MB" : "Available";
?>
<!doctype html>
<html lang="en" dir="ltr">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Devasena Customer App — Download APK</title>
  <link rel="icon" href="../assets/images/brand/finfriend-icon.png">
  <link rel="stylesheet" href="../assets/css/finfriend-ui.css">
  <style>
    .ff-apk-bg {
      min-height: 100vh;
      display: flex;
      align-items: center;
      justify-content: center;
      padding: 24px 16px;
      background: linear-gradient(135deg, rgba(17,17,17,0.72), rgba(17,17,17,0.52)), url('../assets/images/brand/auth-bg.jpg') center/cover no-repeat;
    }
    .ff-apk-card {
      width: 100%;
      max-width: 460px;
      background: #FFFFFF;
      border-radius: 18px;
      padding: 28px 24px;
      box-shadow: 0 20px 50px rgba(0, 0, 0, 0.22);
      text-align: center;
    }
  </style>
</head>
<body>
  <div class="ff-apk-bg">
    <div class="ff-apk-card">
      <img src="../assets/images/brand/finfriend-icon.png" alt="Devasena" style="width:56px; height:56px; object-fit:contain; margin:0 auto 10px; display:block;">
      <h1 style="margin:0; font-size:24px; font-weight:800; color:#111111;">Devasena Customer App</h1>
      <p style="margin:6px 0 18px; font-size:14px; color:#6B7280;">
        Track your KYC status, loan offers, daily installments, and receipts directly on your Android phone.
      </p>

      <div style="background:#F5F6F8; border:1px solid #E5E7EB; border-radius:12px; padding:14px; margin-bottom:18px; text-align:left; font-size:13px; color:#374151;">
        <div style="display:flex; justify-content:space-between; margin-bottom:6px;">
          <span><strong>Platform</strong></span><span>Android (APK)</span>
        </div>
        <div style="display:flex; justify-content:space-between; margin-bottom:6px;">
          <span><strong>File Size</strong></span><span><?php echo htmlspecialchars($apkSizeMb); ?></span>
        </div>
        <div style="display:flex; justify-content:space-between;">
          <span><strong>Features</strong></span><span>KYC, Loan Status, Repayments</span>
        </div>
      </div>

      <?php if ($apkExists): ?>
        <a href="<?php echo htmlspecialchars($apkRel); ?>" download="devasena-passbook-v1.0.13.apk" class="ff-btn ff-btn-brand ff-btn-block" style="margin-bottom:12px;">
          Download Customer APK
        </a>
      <?php else: ?>
        <div class="ff-state ff-state-warning" style="margin-bottom:12px;">APK build not found on server.</div>
      <?php endif; ?>

      <div style="display:flex; justify-content:center; gap:14px; flex-wrap:wrap; font-size:13px; margin-top:12px;">
        <a href="../privacy.html" style="color:#6B7280; text-decoration:none;">Privacy Policy</a>
      </div>

      <div style="margin-top:18px; padding-top:14px; border-top:1px solid #E5E7EB; font-size:12px; color:#9CA3AF;">
        Copyright © <?php echo date('Y'); ?> <a href="https://devasena.fusionengine.in" style="color:#6B7280;">devasena.fusionengine.in</a> · <a href="https://www.fusionengine.in" style="color:#6B7280;">Fusion Engine Technology</a>
      </div>
    </div>
  </div>
</body>
</html>
