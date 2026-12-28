<?php
include("admin-session-header.php");
require_once("../library/field_visit_helper.php");
ff_ensure_field_visits_schema($db_class);

$msg = '';
$err = '';

$bInfo = $db_class->fetchOnePrepared("SELECT district_id FROM branch WHERE branch_id = ? LIMIT 1", [$agent_branch_id]);
$agentDistrictId = (int)($bInfo['district_id'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'log_visit') {
    if (!ff_verify_csrf()) {
        $err = 'Invalid or expired form token. Please refresh and try again.';
    } else {
        $leadName = trim((string)($_POST['lead_name'] ?? ''));
        $leadMobile = preg_replace('/\D+/', '', (string)($_POST['lead_mobile'] ?? ''));
        $addressNote = trim((string)($_POST['address_note'] ?? ''));
        $visitType = in_array((string)($_POST['visit_type'] ?? ''), ['new_approach', 'follow_up', 'kyc_visit', 'collection'], true)
            ? (string)$_POST['visit_type'] : 'new_approach';
        $outcome = in_array((string)($_POST['outcome'] ?? ''), ['interested', 'follow_up', 'converted', 'not_interested'], true)
            ? (string)$_POST['outcome'] : 'interested';
        $followupDate = trim((string)($_POST['next_followup_date'] ?? ''));
        if ($followupDate !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $followupDate)) {
            $followupDate = '';
        }
        $notes = trim((string)($_POST['notes'] ?? ''));
        $lat = (isset($_POST['latitude']) && is_numeric($_POST['latitude'])) ? trim((string)$_POST['latitude']) : '';
        $lng = (isset($_POST['longitude']) && is_numeric($_POST['longitude'])) ? trim((string)$_POST['longitude']) : '';
        $mapLink = ff_google_maps_url($lat, $lng);

        if ($leadName === '' || strlen($leadMobile) !== 10) {
            $err = 'Please enter Lead/Customer Name and a valid 10-digit Mobile number.';
        } else {
            $photoPath = '';
            if (!empty($_FILES['photo']['name']) && ($_FILES['photo']['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK) {
                $allowed = ['jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp'];
                $ext = strtolower(pathinfo((string)$_FILES['photo']['name'], PATHINFO_EXTENSION));
                $size = (int)($_FILES['photo']['size'] ?? 0);
                if (isset($allowed[$ext]) && $size > 0 && $size <= 5 * 1024 * 1024) {
                    $uploadDir = __DIR__ . '/../uploads/visits/';
                    if (!is_dir($uploadDir)) {
                        @mkdir($uploadDir, 0755, true);
                    }
                    $fileName = 'visit_' . $uid . '_' . time() . '_' . bin2hex(random_bytes(3)) . '.' . $ext;
                    if (@move_uploaded_file((string)$_FILES['photo']['tmp_name'], $uploadDir . $fileName)) {
                        $photoPath = 'visits/' . $fileName;
                    }
                } else {
                    $err = 'Photo must be a JPG, PNG, or WebP image under 5 MB.';
                }
            }

            if ($err === '') {
                $custRow = $db_class->fetchOnePrepared(
                    "SELECT customer_id FROM customer WHERE mobileno = ? AND deleted_at IS NULL LIMIT 1",
                    [$leadMobile]
                );
                $linkedCid = $custRow ? (int)$custRow['customer_id'] : null;
                $nowIst = (new DateTime('now', new DateTimeZone('Asia/Kolkata')))->format('Y-m-d H:i:s');

                $db_class->prepareAndExecute(
                    "INSERT INTO field_visits (agent_id, branch_id, district_id, customer_id, lead_name, lead_mobile, address_note, visit_type, outcome, next_followup_date, notes, photo_path, latitude, longitude, google_map_link, created_at)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)",
                    [
                        $uid,
                        $agent_branch_id,
                        $agentDistrictId,
                        $linkedCid,
                        $leadName,
                        $leadMobile,
                        $addressNote,
                        $visitType,
                        $outcome,
                        $followupDate !== '' ? $followupDate : null,
                        $notes,
                        $photoPath,
                        $lat,
                        $lng,
                        $mapLink,
                        $nowIst,
                    ]
                );
                $msg = 'Field visit saved successfully!' . ($mapLink !== '' ? ' GPS pin attached.' : '');
            }
        }
    }
}

$todayIst = (new DateTime('now', new DateTimeZone('Asia/Kolkata')))->format('Y-m-d');
$myVisits = $db_class->fetchAllPrepared(
    "SELECT * FROM field_visits WHERE agent_id = ? ORDER BY visit_id DESC LIMIT 50",
    [$uid]
);
$todayCount = 0;
$followupDue = 0;
foreach ($myVisits as $v) {
    if (str_starts_with((string)$v['created_at'], $todayIst)) {
        $todayCount++;
    }
    if (!empty($v['next_followup_date']) && $v['next_followup_date'] <= $todayIst && $v['outcome'] === 'follow_up') {
        $followupDue++;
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
        <div class="side-app">
          <div class="main-container container-fluid">
            <div class="ff-center-wrap">
              <div class="ff-page-head">
                <div>
                  <h1>Field Visits &amp; Leads</h1>
                  <p>Log direct customer approaches with 1-tap GPS pin</p>
                </div>
                <div style="display:flex; gap:8px; flex-wrap:wrap;">
                  <span class="ff-badge ff-badge-success">Today: <?= $todayCount ?></span>
                  <?php if ($followupDue > 0): ?>
                    <span class="ff-badge ff-badge-warning">Follow-ups Due: <?= $followupDue ?></span>
                  <?php endif; ?>
                </div>
              </div>

              <?php if ($msg !== ''): ?>
                <div class="ff-state ff-state-success mb-3"><?= htmlspecialchars($msg) ?></div>
              <?php endif; ?>
              <?php if ($err !== ''): ?>
                <div class="ff-state ff-state-danger mb-3"><?= htmlspecialchars($err) ?></div>
              <?php endif; ?>

              <div class="ff-card mb-4">
                <div class="ff-card-header">
                  <h3 class="ff-card-title">Log New Visit</h3>
                </div>
                <form method="post" action="" enctype="multipart/form-data" id="visitForm">
                  <?= ff_csrf_field() ?>
                  <input type="hidden" name="action" value="log_visit">
                  <input type="hidden" name="latitude" id="visitLat" value="">
                  <input type="hidden" name="longitude" id="visitLng" value="">

                  <div class="ff-grid-2 mb-3">
                    <div>
                      <label class="form-label fw-semibold">Lead / Customer Name *</label>
                      <input type="text" name="lead_name" class="form-control" placeholder="e.g. Ravi Kumar" required>
                    </div>
                    <div>
                      <label class="form-label fw-semibold">Mobile Number *</label>
                      <input type="tel" name="lead_mobile" class="form-control" placeholder="10-digit mobile" maxlength="10" required>
                    </div>
                    <div>
                      <label class="form-label fw-semibold">Visit Type</label>
                      <select name="visit_type" class="form-select">
                        <option value="new_approach">New Approach</option>
                        <option value="follow_up">Follow-up</option>
                        <option value="kyc_visit">KYC Visit</option>
                        <option value="collection">Collection</option>
                      </select>
                    </div>
                    <div>
                      <label class="form-label fw-semibold">Result / Outcome</label>
                      <select name="outcome" class="form-select">
                        <option value="interested">Interested</option>
                        <option value="follow_up">Need Follow-up</option>
                        <option value="converted">Converted to Customer</option>
                        <option value="not_interested">Not Interested</option>
                      </select>
                    </div>
                    <div>
                      <label class="form-label fw-semibold">Area / Shop / House Note</label>
                      <input type="text" name="address_note" class="form-control" placeholder="e.g. Near Bus Stand, tea stall">
                    </div>
                    <div>
                      <label class="form-label fw-semibold">Next Follow-up Date (optional)</label>
                      <input type="date" name="next_followup_date" class="form-control">
                    </div>
                    <div>
                      <label class="form-label fw-semibold">House / Shop Photo (optional)</label>
                      <input type="file" name="photo" accept="image/*" capture="environment" class="form-control">
                    </div>
                    <div>
                      <label class="form-label fw-semibold">Short Note</label>
                      <input type="text" name="notes" class="form-control" placeholder="e.g. Asked for 1 unit loan">
                    </div>
                  </div>

                  <div style="display:flex; gap:10px; flex-wrap:wrap; align-items:center;">
                    <button type="button" id="captureGpsBtn" class="ff-btn ff-btn-outline">
                      Capture GPS Location
                    </button>
                    <span id="gpsStatus" style="font-size:12px; color:var(--ff-muted);">No GPS captured yet</span>
                    <button type="submit" class="ff-btn ff-btn-brand ms-auto">Save Visit</button>
                  </div>
                </form>
              </div>

              <div class="ff-card">
                <div class="ff-card-header">
                  <h3 class="ff-card-title">My Recent Visits (<?= count($myVisits) ?>)</h3>
                </div>
                <?php if (empty($myVisits)): ?>
                  <div class="ff-state-empty">No visits logged yet.</div>
                <?php else: ?>
                  <div class="ff-table-wrap">
                    <table class="ff-table">
                      <thead>
                        <tr>
                          <th>Date</th>
                          <th>Lead / Customer</th>
                          <th>Type</th>
                          <th>Outcome</th>
                          <th>Location</th>
                        </tr>
                      </thead>
                      <tbody>
                        <?php foreach ($myVisits as $v): ?>
                          <tr>
                            <td data-label="Date" style="font-size:12px; white-space:nowrap;">
                              <?= htmlspecialchars(date('d M, h:i A', strtotime((string)$v['created_at']))) ?>
                            </td>
                            <td data-label="Lead / Customer">
                              <strong><?= htmlspecialchars((string)$v['lead_name']) ?></strong>
                              <div style="font-size:12px; color:var(--ff-muted);">
                                <?= htmlspecialchars((string)$v['lead_mobile']) ?>
                                <?php if (!empty($v['address_note'])): ?> &middot; <?= htmlspecialchars((string)$v['address_note']) ?><?php endif; ?>
                              </div>
                              <?php if (!empty($v['notes'])): ?>
                                <div style="font-size:11px; color:var(--ff-muted); margin-top:2px;"><?= htmlspecialchars((string)$v['notes']) ?></div>
                              <?php endif; ?>
                            </td>
                            <td data-label="Type" style="font-size:12px;"><?= htmlspecialchars(ff_visit_type_label((string)$v['visit_type'])) ?></td>
                            <td data-label="Outcome">
                              <?= ff_visit_outcome_badge((string)$v['outcome']) ?>
                              <?php if (!empty($v['next_followup_date'])): ?>
                                <div style="font-size:11px; color:var(--ff-muted); margin-top:2px;">Next: <?= htmlspecialchars((string)$v['next_followup_date']) ?></div>
                              <?php endif; ?>
                            </td>
                            <td data-label="Location">
                              <div style="display:flex; gap:6px; flex-wrap:wrap;">
                                <?php if (!empty($v['google_map_link'])): ?>
                                  <a href="<?= htmlspecialchars((string)$v['google_map_link']) ?>" target="_blank" rel="noopener" class="ff-btn ff-btn-outline ff-btn-sm">Map &nearr;</a>
                                <?php else: ?>
                                  <span style="font-size:12px; color:var(--ff-muted);">No GPS</span>
                                <?php endif; ?>
                                <?php if (!empty($v['photo_path'])): ?>
                                  <a href="../uploads/<?= htmlspecialchars((string)$v['photo_path']) ?>" target="_blank" rel="noopener" class="ff-btn ff-btn-outline ff-btn-sm">Photo</a>
                                <?php endif; ?>
                              </div>
                            </td>
                          </tr>
                        <?php endforeach; ?>
                      </tbody>
                    </table>
                  </div>
                <?php endif; ?>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
  <?php include("footer.php"); ?>
  <script>
    (function () {
      var btn = document.getElementById('captureGpsBtn');
      var status = document.getElementById('gpsStatus');
      var latIn = document.getElementById('visitLat');
      var lngIn = document.getElementById('visitLng');
      if (!btn) return;
      btn.addEventListener('click', function () {
        if (!navigator.geolocation) {
          status.textContent = 'GPS not supported on this browser.';
          return;
        }
        status.textContent = 'Getting location...';
        navigator.geolocation.getCurrentPosition(function (pos) {
          var lat = pos.coords.latitude.toFixed(6);
          var lng = pos.coords.longitude.toFixed(6);
          latIn.value = lat;
          lngIn.value = lng;
          status.innerHTML = 'Pinned: <a href="https://maps.google.com/?q=' + lat + ',' + lng + '" target="_blank" rel="noopener">View Map &nearr;</a> (' + lat + ', ' + lng + ')';
        }, function (err) {
          status.textContent = 'Location error: ' + err.message;
        }, { enableHighAccuracy: true, timeout: 12000 });
      });
    })();
  </script>
</body>
</html>
