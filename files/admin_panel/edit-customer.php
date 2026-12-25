<?php
include("admin-session-header.php");

$cidParam = (string)($_REQUEST['cid'] ?? $_REQUEST['customer_id'] ?? '');
$customer = null;
if ($cidParam !== '') {
    if (ctype_digit($cidParam)) {
        $customer = $db_class->fetchOnePrepared("SELECT * FROM customer WHERE customer_id = ? LIMIT 1", [(int)$cidParam]);
    } else {
        $customer = $db_class->fetchOnePrepared("SELECT * FROM customer WHERE md5(customer_id) = ? LIMIT 1", [$cidParam]);
    }
}

$err = '';
$success = '';

if ($customer !== null && !ff_can_access_customer($db_class, $utype, $uid, $admin_branch_id, $isSuperAdmin, $customer)) {
    ff_deny_access($db_class, $utype, $uid, 'Customer belongs to another branch.', 'customer', (int)$customer['customer_id']);
}

if ($_SERVER["REQUEST_METHOD"] === "POST" && $customer !== null) {
    $name = trim((string)($_POST['clientname'] ?? ''));
    $mobile = trim((string)($_POST['mobileno'] ?? ''));
    $wano = trim((string)($_POST['wano'] ?? ''));
    $email = trim((string)($_POST['email'] ?? ''));
    $address = trim((string)($_POST['address'] ?? ''));
    $pincode = trim((string)($_POST['pincode'] ?? ''));
    $work = trim((string)($_POST['work'] ?? ''));
    $nominee = trim((string)($_POST['nominee'] ?? ''));

    if ($name === '' || !preg_match('/^\d{10}$/', $mobile)) {
        $err = "Please enter a valid customer name and 10-digit mobile number.";
    } else {
        $timezone = new DateTimeZone("Asia/Kolkata");
        $now = new DateTime('now', $timezone);
        $db_class->prepareAndExecute(
            "UPDATE customer SET name = ?, mobileno = ?, whatsapp_no = ?, email_id = ?, address = ?, pincode = ?, work = ?, nominee = ?, edited_date = ?, edited_time = ?, edited_by = ?, edited_by_id = ? WHERE customer_id = ?",
            [$name, $mobile, $wano, $email, $address, $pincode, $work, $nominee, $now->format('Y/m/d'), $now->format('H:i:s'), $utype, $uid, $customer['customer_id']]
        );
        ff_audit_log($db_class, $utype, $uid, 'customer_edited', 'customer', (int)$customer['customer_id'], ['name' => $name]);
        header("Location: view-customer.php?cid=" . md5((string)$customer['customer_id']) . "&r=1");
        exit();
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
      <div class="container-fluid" style="max-width:900px;">
        <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px; margin-bottom:16px;">
          <h1 style="margin:0; font-size:20px; font-weight:700; color:var(--ff-black);">Edit Customer</h1>
          <a href="customer.php" class="ff-btn ff-btn-outline">Back to Customers</a>
        </div>

        <?php if ($customer === null): ?>
          <div class="ff-card">
            <div class="ff-state ff-state-empty">Customer not found. Please select a customer from the Customers list.</div>
          </div>
        <?php else: ?>
          <section class="ff-card">
            <?php if ($err !== ''): ?>
              <div class="ff-state ff-state-error" style="margin-bottom:14px;"><?= htmlspecialchars($err) ?></div>
            <?php endif; ?>

            <form method="post" action="" onsubmit="var b=this.querySelector('button[type=submit]');b.disabled=true;b.textContent='Saving...';">
              <input type="hidden" name="customer_id" value="<?= (int)$customer['customer_id'] ?>">
              <div class="ff-grid-2">
                <div>
                  <label style="display:block; font-size:13px; font-weight:600; margin-bottom:6px;">Customer Name</label>
                  <input type="text" name="clientname" class="form-control" value="<?= htmlspecialchars((string)($_POST['clientname'] ?? $customer['name'])) ?>" required>
                </div>
                <div>
                  <label style="display:block; font-size:13px; font-weight:600; margin-bottom:6px;">Mobile Number</label>
                  <input type="tel" name="mobileno" maxlength="10" class="form-control" value="<?= htmlspecialchars((string)($_POST['mobileno'] ?? $customer['mobileno'])) ?>" required>
                </div>
                <div>
                  <label style="display:block; font-size:13px; font-weight:600; margin-bottom:6px;">WhatsApp Number</label>
                  <input type="tel" name="wano" maxlength="10" class="form-control" value="<?= htmlspecialchars((string)($_POST['wano'] ?? $customer['whatsapp_no'])) ?>">
                </div>
                <div>
                  <label style="display:block; font-size:13px; font-weight:600; margin-bottom:6px;">Email ID</label>
                  <input type="email" name="email" class="form-control" value="<?= htmlspecialchars((string)($_POST['email'] ?? $customer['email_id'])) ?>">
                </div>
                <div>
                  <label style="display:block; font-size:13px; font-weight:600; margin-bottom:6px;">Address</label>
                  <input type="text" name="address" class="form-control" value="<?= htmlspecialchars((string)($_POST['address'] ?? $customer['address'])) ?>">
                </div>
                <div>
                  <label style="display:block; font-size:13px; font-weight:600; margin-bottom:6px;">PIN Code</label>
                  <input type="text" name="pincode" maxlength="6" class="form-control" value="<?= htmlspecialchars((string)($_POST['pincode'] ?? $customer['pincode'])) ?>">
                </div>
                <div>
                  <label style="display:block; font-size:13px; font-weight:600; margin-bottom:6px;">Work / Occupation</label>
                  <input type="text" name="work" class="form-control" value="<?= htmlspecialchars((string)($_POST['work'] ?? $customer['work'])) ?>">
                </div>
                <div>
                  <label style="display:block; font-size:13px; font-weight:600; margin-bottom:6px;">Nominee Name</label>
                  <input type="text" name="nominee" class="form-control" value="<?= htmlspecialchars((string)($_POST['nominee'] ?? $customer['nominee'])) ?>">
                </div>
              </div>
              <div style="margin-top:18px; display:flex; gap:10px; flex-wrap:wrap;">
                <button type="submit" class="ff-btn ff-btn-brand">Save Changes</button>
                <a href="view-customer.php?cid=<?= md5((string)$customer['customer_id']) ?>" class="ff-btn ff-btn-outline">Cancel</a>
              </div>
            </form>
          </section>
        <?php endif; ?>
      </div>
    </div>
  </div>
  <?php include("footer.php"); ?>
</div>
</body>
</html>
