<?php
include("admin-session-header.php");

$mn = '';
$aadhar = '';
$err = '';

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $mn = trim((string)($_POST["mn"] ?? ''));
    $aadhar = trim((string)($_POST["aadhar"] ?? ''));

    if ($mn === '' && $aadhar === '') {
        $err = "Enter a 10-digit Mobile Number or 12-digit Aadhaar Number.";
    } elseif ($mn !== '' && !preg_match('/^\d{10}$/', $mn)) {
        $err = "Mobile number must be 10 digits.";
    } elseif ($aadhar !== '' && !preg_match('/^\d{12}$/', $aadhar)) {
        $err = "Aadhaar number must be 12 digits.";
    } else {
        $row = null;
        if ($mn !== '') {
            $row = $db_class->fetchOnePrepared("SELECT customer_id FROM customer WHERE mobileno = ? AND branch_id = ? LIMIT 1", [$mn, $admin_branch_id]);
        } else {
            $row = $db_class->fetchOnePrepared("SELECT customer_id FROM customer WHERE aadhar_card_no = ? AND branch_id = ? LIMIT 1", [$aadhar, $admin_branch_id]);
        }

        if ($row !== null) {
            $_SESSION["customer_id"] = $row['customer_id'];
            header("Location: search-customer2.php?customer_id=" . (int)$row['customer_id']);
            exit();
        }
        $err = "No customer found in this branch with the provided details.";
    }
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
      <div class="container-fluid" style="max-width:720px;">
        <h1 style="margin:0 0 16px; font-size:20px; font-weight:700; color:var(--ff-black);">Search Customer</h1>

        <section class="ff-card">
          <?php if ($err !== ''): ?>
            <div class="ff-state ff-state-error" style="margin-bottom:14px;"><?= htmlspecialchars($err) ?></div>
          <?php endif; ?>

          <form method="post" action="" onsubmit="var b=this.querySelector('button[type=submit]');b.disabled=true;b.textContent='Searching...';">
            <div style="margin-bottom:14px;">
              <label for="ffMn" style="display:block; font-size:13px; font-weight:600; margin-bottom:6px;">Mobile Number (10 digits)</label>
              <input id="ffMn" type="tel" name="mn" maxlength="10" class="form-control" value="<?= htmlspecialchars($mn) ?>" placeholder="Enter 10-digit mobile number">
            </div>

            <div style="text-align:center; font-size:12px; font-weight:700; color:var(--ff-muted); margin:10px 0;">OR</div>

            <div style="margin-bottom:18px;">
              <label for="ffAadhaar" style="display:block; font-size:13px; font-weight:600; margin-bottom:6px;">Aadhaar Number (12 digits)</label>
              <input id="ffAadhaar" type="text" name="aadhar" maxlength="12" class="form-control" value="<?= htmlspecialchars($aadhar) ?>" placeholder="Enter 12-digit Aadhaar number">
            </div>

            <button type="submit" class="ff-btn ff-btn-brand ff-btn-block">Search Customer</button>
          </form>
        </section>
      </div>
    </div>
  </div>
  <?php include("footer.php"); ?>
</div>
</body>
</html>
