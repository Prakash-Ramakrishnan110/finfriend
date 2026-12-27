<?php
include("admin-session-header.php");
require_once("../library/agreement_helper.php");
ff_ensure_loan_agreements_table($db_class);
$agreementTpl = ff_get_bilingual_agreement();

$customer_id = trim((string)($_REQUEST["customer_id"] ?? ''));
$customer_idErr = '';
$formErr = '';

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    if (empty($_POST["customer_id"])) {
        $customer_idErr = "Choose a customer";
    } else {
        $customer_id = $validation_class->test_input(trim($_POST["customer_id"]));
    }

    $accepted = !empty($_POST['agree_terms']);
    $sigLang = in_array((string)($_POST['sig_lang'] ?? 'en'), ['en', 'ta'], true) ? (string)$_POST['sig_lang'] : 'en';
    $sigMode = ((string)($_POST['sig_mode'] ?? 'draw') === 'type') ? 'type' : 'draw';
    $typedSig = trim((string)($_POST['typed_signature'] ?? ''));
    $sigB64 = trim((string)($_POST['signature_base64'] ?? ''));

    if ($customer_idErr === '' && !$accepted) {
        $formErr = "Please read and tick the Loan Agreement checkbox.";
    } elseif ($customer_idErr === '' && $sigMode === 'type' && mb_strlen($typedSig) < 2) {
        $formErr = "Please type the customer's full name as signature.";
    } elseif ($customer_idErr === '' && $sigMode === 'draw' && $sigB64 === '') {
        $formErr = "Please draw the customer's signature before submitting.";
    }

    if ($customer_idErr === '' && $formErr === '') {
        $relPath = '';
        $sigHash = '';
        $sigDataStore = '';
        if ($sigMode === 'type') {
            $sigHash = hash('sha256', 'type:' . $typedSig);
        } else {
            if (str_starts_with($sigB64, 'data:image/png;base64,')) {
                $sigB64 = substr($sigB64, strlen('data:image/png;base64,'));
            }
            $rawPng = base64_decode($sigB64, true);
            if ($rawPng === false || strlen($rawPng) < 100 || strlen($rawPng) > 512000 || substr($rawPng, 0, 8) !== "\x89PNG\r\n\x1a\n") {
                $formErr = "Invalid signature drawing. Please clear and draw again.";
            } else {
                $dir = __DIR__ . '/../uploads/signatures';
                if (!is_dir($dir)) {
                    mkdir($dir, 0755, true);
                }
                $fileName = 'sig_' . (int)$customer_id . '_' . date('YmdHis') . '_' . bin2hex(random_bytes(4)) . '.png';
                if (file_put_contents($dir . '/' . $fileName, $rawPng) !== false) {
                    $relPath = 'uploads/signatures/' . $fileName;
                }
                $sigDataStore = base64_encode($rawPng);
                $sigHash = hash('sha256', $rawPng);
            }
        }
    }

    if ($customer_idErr === '' && $formErr === '') {
        $timezone = new DateTimeZone("Asia/Kolkata");
        $now = new DateTime("now", $timezone);
        $t = $now->format('H:i:s');
        $d = $now->format('Y-m-d');
        $lat = trim((string)($_COOKIE["lat"] ?? ''));
        $long = trim((string)($_COOKIE["long"] ?? ''));

        try {
            $custCheck = $db_class->fetchOnePrepared(
                "SELECT customer_id FROM customer WHERE customer_id = ? AND branch_id = ? AND active_sts = 'Y' AND deleted_at IS NULL LIMIT 1",
                [(int)$customer_id, $agent_branch_id]
            );
            if ($custCheck === null) {
                $formErr = "Selected customer is not active in your branch.";
            } else {
                $db_class->beginTransaction();

                $loanRow = $db_class->fetchOnePrepared(
                    "SELECT loan_id FROM loan WHERE branch_id = ? AND (loan_status = 'Sales' OR loan_status = 'Re-Sales') ORDER BY loan_id ASC LIMIT 1 FOR UPDATE",
                    [$agent_branch_id]
                );

                if (!$loanRow) {
                    $db_class->rollBack();
                    $formErr = "No available loan slots in your branch right now. Please ask a Partner or Admin to add a deposit.";
                } else {
                    $loan_id = (int)$loanRow['loan_id'];

                    $db_class->prepareAndExecute(
                        "INSERT INTO loan_request (loan_id, customer_id, requested_by, requested_by_id, requested_date, requested_time, request_status, status_by, status_by_id, status_date, status_time, reason, latitude, longitude, branch_id)
                         VALUES (?, ?, ?, ?, ?, ?, 'Requested', '', 0, ?, ?, '', ?, ?, ?)",
                        [$loan_id, (int)$customer_id, $utype, $uid, $d, $t, $d, $t, $lat, $long, $agent_branch_id]
                    );
                    $newLrid = (int)$db_class->getPdo()->lastInsertId();

                    $signedAt = $now->format('Y-m-d H:i:s');
                    $db_class->prepareAndExecute(
                        "INSERT INTO loan_agreements (
                            customer_id, loan_request_id, loan_id, branch_id, agreement_version, language,
                            signature_mode, typed_signature, signature_path, signature_data, signature_hash, agreement_text_hash,
                            signed_at, ip_address, user_agent
                         ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)",
                        [
                            (int)$customer_id, $newLrid, $loan_id, $agent_branch_id, $agreementTpl['version'], $sigLang,
                            $sigMode, $typedSig, $relPath, $sigDataStore, $sigHash, $agreementTpl['text_hash'],
                            $signedAt, (string)($_SERVER['REMOTE_ADDR'] ?? ''), substr((string)($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 250)
                        ]
                    );

                    $db_class->prepareAndExecute(
                        "UPDATE loan SET loan_status = 'Requested' WHERE loan_id = ?",
                        [$loan_id]
                    );

                    $db_class->commit();
                    header("Location: loan.php?r=1&status=" . urlencode("Loan request submitted (Slot #" . $loan_id . ")"));
                    exit();
                }
            }
        } catch (Throwable $e) {
            if ($db_class->getPdo()->inTransaction()) {
                $db_class->rollBack();
            }
            error_log("Agent request-loan failed: " . $e->getMessage());
            $formErr = "Could not submit loan request. Please try again.";
        }
    }
}

$customers = $db_class->fetchAllPrepared(
    "SELECT customer_id, name, mobileno FROM customer WHERE branch_id = ? AND active_sts = 'Y' AND deleted_at IS NULL ORDER BY customer_id DESC",
    [$agent_branch_id]
);

$slotCounts = $db_class->fetchOnePrepared(
    "SELECT
        SUM(CASE WHEN loan_status IN ('Sales', 'Re-Sales') THEN 1 ELSE 0 END) AS available_slots,
        SUM(CASE WHEN loan_status = 'Requested' THEN 1 ELSE 0 END) AS requested_slots
     FROM loan WHERE branch_id = ?",
    [$agent_branch_id]
);
$availableSlots = (int)($slotCounts['available_slots'] ?? 0);
$requestedSlots = (int)($slotCounts['requested_slots'] ?? 0);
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
                        <div class="ff-center-wrap" style="max-width: 760px; margin: 0 auto;">
                            <div class="ff-page-head">
                                <div>
                                    <h1>Request Loan</h1>
                                    <p>Submit a new loan request from your branch loan pool</p>
                                </div>
                                <a href="loan.php" class="ff-btn ff-btn-outline ff-btn-sm">
                                    <i class="fe fe-arrow-left"></i> My Loans
                                </a>
                            </div>

                            <?php if ($formErr !== ''): ?>
                                <div class="ff-state-error mb-3">
                                    <i class="fe fe-alert-circle"></i> <?php echo htmlspecialchars($formErr); ?>
                                </div>
                            <?php endif; ?>

                            <div class="ff-grid-2 mb-3">
                                <div class="ff-card" style="padding: 18px 20px;">
                                    <div class="text-muted small fw-semibold">Available Branch Loan Slots</div>
                                    <div class="fs-2 fw-bold text-success mt-1"><?php echo $availableSlots; ?></div>
                                </div>
                                <div class="ff-card" style="padding: 18px 20px;">
                                    <div class="text-muted small fw-semibold">Pending Requested Slots</div>
                                    <div class="fs-2 fw-bold text-warning mt-1"><?php echo $requestedSlots; ?></div>
                                </div>
                            </div>

                            <div class="ff-card">
                                <div class="ff-card-header">
                                    <h3 class="ff-card-title">New Loan Request</h3>
                                </div>
                                <form method="post" action="request-loan.php" id="agentLoanReqForm">
                                    <div class="form-group mb-3">
                                        <label class="form-label fw-semibold">Select Customer <span class="text-danger">*</span></label>
                                        <select class="form-control form-select" name="customer_id" required>
                                            <option value="">Choose Customer</option>
                                            <?php foreach ($customers as $c): ?>
                                                <option value="<?php echo (int)$c['customer_id']; ?>" <?php echo ((string)$c['customer_id'] === (string)$customer_id) ? 'selected' : ''; ?>>
                                                    <?php echo htmlspecialchars($c['name'] . ' — ' . $c['mobileno']); ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                        <?php if ($customer_idErr !== ''): ?><span class="text-danger small"><?php echo htmlspecialchars($customer_idErr); ?></span><?php endif; ?>
                                    </div>

                                    <div class="alert alert-light border small text-muted mb-3">
                                        <i class="fe fe-info me-1"></i> Standard loan amount is <strong>Rs. 4,500</strong> per slot (2 × ₹2,500 at +14 &amp; +29 days, ₹70/day late fine).
                                    </div>

                                    <div class="border rounded p-3 mb-3" style="background:#fafafa;">
                                        <div class="d-flex justify-content-between align-items-center mb-2 flex-wrap gap-2">
                                            <strong style="font-size:14px;">Customer Loan Agreement &amp; Digital Signature</strong>
                                            <div class="btn-group btn-group-sm" role="group">
                                                <button type="button" class="btn btn-dark" id="btnLangEn" onclick="setAgLang('en')">English</button>
                                                <button type="button" class="btn btn-outline-dark" id="btnLangTa" onclick="setAgLang('ta')">தமிழ்</button>
                                            </div>
                                        </div>
                                        <input type="hidden" name="sig_lang" id="sigLangInput" value="en">

                                        <div id="agClausesEn" class="small" style="max-height:170px; overflow-y:auto; background:#fff; border:1px solid #e5e7eb; border-radius:8px; padding:10px; line-height:1.55;">
                                            <?php foreach ($agreementTpl['clauses_en'] as $line): ?>
                                                <p class="mb-1"><?php echo htmlspecialchars($line); ?></p>
                                            <?php endforeach; ?>
                                        </div>
                                        <div id="agClausesTa" class="small d-none" style="max-height:170px; overflow-y:auto; background:#fff; border:1px solid #e5e7eb; border-radius:8px; padding:10px; line-height:1.7;">
                                            <?php foreach ($agreementTpl['clauses_ta'] as $line): ?>
                                                <p class="mb-1"><?php echo htmlspecialchars($line); ?></p>
                                            <?php endforeach; ?>
                                        </div>

                                        <div class="mt-3">
                                            <div class="d-flex gap-2 mb-2">
                                                <button type="button" class="btn btn-sm btn-dark" id="btnModeDraw" onclick="setSigMode('draw')">Draw Signature</button>
                                                <button type="button" class="btn btn-sm btn-outline-dark" id="btnModeType" onclick="setSigMode('type')">Type Signature</button>
                                            </div>
                                            <input type="hidden" name="sig_mode" id="sigModeInput" value="draw">
                                            <input type="hidden" name="signature_base64" id="sigBase64Input" value="">

                                            <div id="drawSigWrap">
                                                <canvas id="agentSigCanvas" width="520" height="160" style="width:100%; max-width:520px; height:160px; background:#fff; border:1px solid #d1d5db; border-radius:8px; touch-action:none; display:block;"></canvas>
                                                <button type="button" class="btn btn-sm btn-link text-danger px-0" onclick="clearAgentSig()">Clear Signature</button>
                                            </div>
                                            <div id="typeSigWrap" class="d-none">
                                                <input type="text" name="typed_signature" id="typedSigInput" class="form-control" placeholder="Customer types full name as signature">
                                            </div>
                                        </div>

                                        <div class="form-check mt-2">
                                            <input class="form-check-input" type="checkbox" name="agree_terms" id="agreeTermsChk" value="1" required>
                                            <label class="form-check-label small fw-semibold" for="agreeTermsChk">
                                                Customer has read and agrees to the Loan Agreement terms above.
                                            </label>
                                        </div>
                                    </div>

                                    <div class="d-flex justify-content-end gap-2 mt-4">
                                        <a href="loan.php" class="ff-btn ff-btn-outline">Cancel</a>
                                        <button type="submit" class="ff-btn ff-btn-brand" <?php echo $availableSlots <= 0 ? 'disabled' : ''; ?>>
                                            <i class="fe fe-send"></i> Sign &amp; Submit Loan Request
                                        </button>
                                    </div>
                                </form>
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
      var canvas = document.getElementById('agentSigCanvas');
      if (!canvas) return;
      var ctx = canvas.getContext('2d');
      ctx.fillStyle = '#ffffff';
      ctx.fillRect(0, 0, canvas.width, canvas.height);
      ctx.strokeStyle = '#111111';
      ctx.lineWidth = 2.6;
      ctx.lineCap = 'round';
      ctx.lineJoin = 'round';
      var drawing = false, hasDrawn = false;

      function getPos(e) {
        var r = canvas.getBoundingClientRect();
        var clientX = e.touches ? e.touches[0].clientX : e.clientX;
        var clientY = e.touches ? e.touches[0].clientY : e.clientY;
        return {
          x: (clientX - r.left) * (canvas.width / r.width),
          y: (clientY - r.top) * (canvas.height / r.height)
        };
      }
      function start(e) { e.preventDefault(); drawing = true; hasDrawn = true; var p = getPos(e); ctx.beginPath(); ctx.moveTo(p.x, p.y); }
      function move(e) { if (!drawing) return; e.preventDefault(); var p = getPos(e); ctx.lineTo(p.x, p.y); ctx.stroke(); }
      function end() { drawing = false; }

      canvas.addEventListener('mousedown', start);
      canvas.addEventListener('mousemove', move);
      window.addEventListener('mouseup', end);
      canvas.addEventListener('touchstart', start, { passive: false });
      canvas.addEventListener('touchmove', move, { passive: false });
      canvas.addEventListener('touchend', end);

      window.clearAgentSig = function () {
        ctx.fillStyle = '#ffffff';
        ctx.fillRect(0, 0, canvas.width, canvas.height);
        hasDrawn = false;
        document.getElementById('sigBase64Input').value = '';
      };

      window.setAgLang = function (lang) {
        document.getElementById('sigLangInput').value = lang;
        document.getElementById('agClausesEn').classList.toggle('d-none', lang !== 'en');
        document.getElementById('agClausesTa').classList.toggle('d-none', lang !== 'ta');
        document.getElementById('btnLangEn').className = lang === 'en' ? 'btn btn-dark' : 'btn btn-outline-dark';
        document.getElementById('btnLangTa').className = lang === 'ta' ? 'btn btn-dark' : 'btn btn-outline-dark';
      };

      window.setSigMode = function (mode) {
        document.getElementById('sigModeInput').value = mode;
        document.getElementById('drawSigWrap').classList.toggle('d-none', mode !== 'draw');
        document.getElementById('typeSigWrap').classList.toggle('d-none', mode !== 'type');
        document.getElementById('btnModeDraw').className = mode === 'draw' ? 'btn btn-sm btn-dark' : 'btn btn-sm btn-outline-dark';
        document.getElementById('btnModeType').className = mode === 'type' ? 'btn btn-sm btn-dark' : 'btn btn-sm btn-outline-dark';
      };

      document.getElementById('agentLoanReqForm').addEventListener('submit', function (e) {
        var mode = document.getElementById('sigModeInput').value;
        if (mode === 'draw') {
          if (!hasDrawn) {
            e.preventDefault();
            alert('Please have the customer draw their signature.');
            return;
          }
          document.getElementById('sigBase64Input').value = canvas.toDataURL('image/png');
        } else {
          if (document.getElementById('typedSigInput').value.trim().length < 2) {
            e.preventDefault();
            alert('Please type the customer full name as signature.');
          }
        }
      });
    })();
    </script>
</body>
</html>
