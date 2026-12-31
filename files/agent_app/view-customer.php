<?php
include("admin-session-header.php");
require_once("../library/field_visit_helper.php");
ff_ensure_field_visits_schema($db_class);

$locMsg = '';
$locErr = '';

$cid = trim((string)($_REQUEST['cid'] ?? ''));
$cidInt = $db_class->resolveHashedId('customer', 'customer_id', $cid);
$cust = $cidInt > 0 ? $db_class->fetchOnePrepared(
    "SELECT c.*, b.name AS branch_name FROM customer c LEFT JOIN branch b ON b.branch_id = c.branch_id WHERE c.customer_id = ? LIMIT 1",
    [$cidInt]
) : null;

if ($cust !== null && (int)$cust['agent_id'] !== (int)$uid) {
    ff_deny_access($db_class, $utype, (int)$uid, 'Customer is not assigned to you.', 'customer', (int)$cust['customer_id']);
}

if ($cust !== null && $_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'pin_home_location') {
    if (!ff_verify_csrf()) {
        $locErr = 'Invalid or expired form token. Please refresh.';
    } else {
        $lat = (isset($_POST['latitude']) && is_numeric($_POST['latitude'])) ? trim((string)$_POST['latitude']) : '';
        $lng = (isset($_POST['longitude']) && is_numeric($_POST['longitude'])) ? trim((string)$_POST['longitude']) : '';
        $mapLink = ff_google_maps_url($lat, $lng);
        if ($mapLink === '') {
            $locErr = 'Please tap Capture Location first before saving.';
        } else {
            $nowIst = (new DateTime('now', new DateTimeZone('Asia/Kolkata')))->format('Y-m-d H:i:s');
            $db_class->prepareAndExecute(
                "UPDATE customer SET latitude = ?, longitude = ?, google_map_link = ?, location_verified_at = ? WHERE customer_id = ?",
                [$lat, $lng, $mapLink, $nowIst, (int)$cust['customer_id']]
            );
            $cust['latitude'] = $lat;
            $cust['longitude'] = $lng;
            $cust['google_map_link'] = $mapLink;
            $cust['location_verified_at'] = $nowIst;
            $locMsg = 'Verified home/shop GPS pin saved!';
        }
    }
}

$loans = $cust ? $db_class->fetchAllPrepared(
    "SELECT lr.loan_request_id, lr.loan_id, lr.requested_date, lr.request_status, l.amount, l.loan_status
     FROM loan_request lr
     LEFT JOIN loan l ON l.loan_id = lr.loan_id
     WHERE lr.customer_id = ?
     ORDER BY lr.loan_request_id DESC",
    [(int)$cust['customer_id']]
) : [];
?>
<!doctype html>
<html lang="en" dir="ltr">
<?php include("header.php"); ?>
<body class="app sidebar-mini ltr light-mode">

    <div id="global-loader">
        <img src="../assets/images/loader.svg" class="loader-img" alt="Loader">
    </div>

    <div class="page">
        <div class="page-main">
            <?php include("topbar.php"); ?>
            <?php include("sidebar.php"); ?>

            <div class="main-content app-content">
                <div class="side-app">
                    <div class="main-container container-fluid">
                        <div class="ff-center-wrap">
                            <div class="ff-page-head">
                                <div>
                                    <h1>Customer Profile</h1>
                                    <p>KYC status, contact details, and loan history</p>
                                </div>
                                <div class="d-flex gap-2 flex-wrap">
                                    <?php if ($cust):
                                        $hasActiveDisb = false;
                                        foreach ($loans as $ln) {
                                            if (strtolower((string)($ln['loan_status'] ?? '')) === 'sold' || strtolower((string)($ln['request_status'] ?? '')) === 'approved') {
                                                $chkDisb = $db_class->fetchOnePrepared("SELECT loan_disbursed_id FROM loan_disbursed WHERE customer_id = ? AND status = 'disbursed' AND deleted_at IS NULL LIMIT 1", [(int)$cust['customer_id']]);
                                                $hasActiveDisb = ($chkDisb !== null);
                                                break;
                                            }
                                        }
                                        $chkPend = $db_class->fetchOnePrepared("SELECT loan_request_id FROM loan_request WHERE customer_id = ? AND request_status = 'Requested' LIMIT 1", [(int)$cust['customer_id']]);
                                    ?>
                                        <?php if ($hasActiveDisb && $chkPend === null): ?>
                                            <form method="post" action="reloan.php" style="display:inline;" onsubmit="return confirm('Trigger Re-loan (₹500) for this customer?');">
                                                <?php echo ff_csrf_field(); ?>
                                                <input type="hidden" name="customer_id" value="<?php echo (int)$cust['customer_id']; ?>">
                                                <button type="submit" class="ff-btn ff-btn-brand ff-btn-sm">Re-loan (₹500)</button>
                                            </form>
                                        <?php else: ?>
                                            <a href="request-loan.php?customer_id=<?php echo (int)$cust['customer_id']; ?>" class="ff-btn ff-btn-brand ff-btn-sm">Request Loan</a>
                                        <?php endif; ?>
                                    <?php endif; ?>
                                    <a href="customer.php" class="ff-btn ff-btn-outline ff-btn-sm"><i class="fe fe-arrow-left"></i> Back</a>
                                </div>
                            </div>

                            <?php if (!$cust): ?>
                                <div class="ff-card"><div class="ff-state-empty">Customer record not found.</div></div>
                            <?php else:
                                $aadhaar = preg_replace('/\s+/', '', (string)($cust['aadhar_card_no'] ?? ''));
                                $maskedAadhaar = strlen($aadhaar) >= 4 ? 'XXXX-XXXX-' . substr($aadhaar, -4) : '-';
                            ?>
                                <div class="ff-grid-2 mb-4">
                                    <div class="ff-card">
                                        <div class="ff-card-header">
                                            <h3 class="ff-card-title">Personal Info</h3>
                                            <span class="ff-badge <?php echo ($cust['active_sts'] === 'Y') ? 'ff-badge-success' : 'ff-badge-danger'; ?>">
                                                <?php echo ($cust['active_sts'] === 'Y') ? 'Active' : 'Inactive'; ?>
                                            </span>
                                        </div>
                                        <div class="ff-grid-2 small">
                                            <div><strong>Name:</strong> <?php echo htmlspecialchars((string)$cust['name']); ?></div>
                                            <div><strong>Mobile:</strong> <?php echo htmlspecialchars((string)$cust['mobileno']); ?></div>
                                            <div><strong>Branch:</strong> <?php echo htmlspecialchars((string)($cust['branch_name'] ?? 'Main')); ?></div>
                                            <div><strong>DOB:</strong> <?php echo htmlspecialchars((string)$cust['dob']); ?></div>
                                            <div><strong>Work:</strong> <?php echo htmlspecialchars((string)($cust['work'] ?: '-')); ?></div>
                                            <div><strong>Nominee:</strong> <?php echo htmlspecialchars((string)($cust['nominee'] ?: '-')); ?></div>
                                            <div style="grid-column: 1 / -1;"><strong>Address:</strong> <?php echo htmlspecialchars((string)$cust['address']); ?></div>
                                        </div>
                                    </div>

                                    <div class="ff-card">
                                        <div class="ff-card-header">
                                            <h3 class="ff-card-title">KYC &amp; Bank Details</h3>
                                        </div>
                                        <div class="ff-grid-2 small">
                                            <div><strong>Aadhaar:</strong> <?php echo htmlspecialchars($maskedAadhaar); ?></div>
                                            <div><strong>PAN:</strong> <?php echo htmlspecialchars((string)($cust['pan_card_no'] ?: '-')); ?></div>
                                            <div><strong>Bank:</strong> <?php echo htmlspecialchars((string)($cust['bank_name'] ?: '-')); ?></div>
                                            <div><strong>IFSC:</strong> <?php echo htmlspecialchars((string)($cust['bank_ifsc_code'] ?: '-')); ?></div>
                                            <div><strong>Account No:</strong> <?php echo htmlspecialchars((string)($cust['bank_ac_no'] ?: '-')); ?></div>
                                            <div><strong>UPI:</strong> <?php echo htmlspecialchars((string)($cust['upi_id'] ?: '-')); ?></div>
                                        </div>
                                    </div>
                                </div>

                                <div class="ff-card mb-4">
                                    <div class="ff-card-header">
                                        <h3 class="ff-card-title">Verified Home / Shop Location</h3>
                                        <?php if (!empty($cust['location_verified_at'])): ?>
                                            <span class="ff-badge ff-badge-success">Verified <?php echo htmlspecialchars(date('d M Y', strtotime((string)$cust['location_verified_at']))); ?></span>
                                        <?php else: ?>
                                            <span class="ff-badge ff-badge-warning">Not Verified</span>
                                        <?php endif; ?>
                                    </div>
                                    <?php if ($locMsg !== ''): ?><div class="ff-state ff-state-success mb-2"><?php echo htmlspecialchars($locMsg); ?></div><?php endif; ?>
                                    <?php if ($locErr !== ''): ?><div class="ff-state ff-state-danger mb-2"><?php echo htmlspecialchars($locErr); ?></div><?php endif; ?>
                                    <div style="display:flex; gap:10px; flex-wrap:wrap; align-items:center;">
                                        <?php if (!empty($cust['latitude']) && !empty($cust['longitude'])): ?>
                                            <a href="https://maps.google.com/?q=<?php echo urlencode((string)$cust['latitude'] . ',' . (string)$cust['longitude']); ?>" target="_blank" rel="noopener" class="ff-btn ff-btn-outline ff-btn-sm">Open Saved Pin &nearr;</a>
                                        <?php endif; ?>
                                        <form method="post" action="" style="display:flex; gap:8px; flex-wrap:wrap; align-items:center;" id="pinHomeForm">
                                            <?php echo ff_csrf_field(); ?>
                                            <input type="hidden" name="action" value="pin_home_location">
                                            <input type="hidden" name="latitude" id="homeLat" value="">
                                            <input type="hidden" name="longitude" id="homeLng" value="">
                                            <button type="button" id="pinHomeBtn" class="ff-btn ff-btn-outline ff-btn-sm">Capture Location</button>
                                            <button type="submit" id="saveHomeBtn" class="ff-btn ff-btn-brand ff-btn-sm" disabled>Save Verified Pin</button>
                                            <span id="homeGpsStatus" style="font-size:12px; color:var(--ff-muted);"></span>
                                        </form>
                                    </div>
                                    <script>
                                      (function () {
                                        var b = document.getElementById('pinHomeBtn');
                                        var s = document.getElementById('saveHomeBtn');
                                        var st = document.getElementById('homeGpsStatus');
                                        if (!b) return;
                                        b.addEventListener('click', function () {
                                          if (!navigator.geolocation) { st.textContent = 'GPS not supported.'; return; }
                                          st.textContent = 'Getting GPS...';
                                          navigator.geolocation.getCurrentPosition(function (pos) {
                                            var lat = pos.coords.latitude.toFixed(6);
                                            var lng = pos.coords.longitude.toFixed(6);
                                            document.getElementById('homeLat').value = lat;
                                            document.getElementById('homeLng').value = lng;
                                            st.textContent = 'Ready: ' + lat + ', ' + lng;
                                            s.disabled = false;
                                          }, function (err) {
                                            st.textContent = 'Error: ' + err.message;
                                          }, { enableHighAccuracy: true, timeout: 12000 });
                                        });
                                      })();
                                    </script>
                                </div>

                                <div class="ff-card">
                                    <div class="ff-card-header"><h3 class="ff-card-title">Loan History (<?php echo count($loans); ?>)</h3></div>
                                    <div class="ff-table-wrap">
                                        <table class="ff-table">
                                            <thead>
                                                <tr>
                                                    <th>Loan #</th>
                                                    <th>Requested Date</th>
                                                    <th class="text-end">Amount</th>
                                                    <th>Status</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php if (empty($loans)): ?>
                                                    <tr><td colspan="4" class="text-center text-muted py-4">No loans recorded.</td></tr>
                                                <?php else: ?>
                                                    <?php foreach ($loans as $l): ?>
                                                        <tr>
                                                            <td data-label="Loan #" class="fw-semibold">#<?php echo (int)$l['loan_id']; ?></td>
                                                            <td data-label="Date"><?php echo htmlspecialchars((string)$l['requested_date']); ?></td>
                                                            <td data-label="Amount" class="text-end fw-semibold">₹<?php echo number_format((float)($l['amount'] ?? 4500), 2); ?></td>
                                                            <td data-label="Status"><span class="ff-badge ff-badge-info"><?php echo htmlspecialchars((string)($l['loan_status'] ?: $l['request_status'])); ?></span></td>
                                                        </tr>
                                                    <?php endforeach; ?>
                                                <?php endif; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <?php include("footer.php"); ?>
</body>
</html>
