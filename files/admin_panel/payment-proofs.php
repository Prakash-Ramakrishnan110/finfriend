<?php
include("admin-session-header.php");
require_once("../library/audit_helper.php");
require_once("../library/security_helper.php");
require_once("../library/AppPushHelper.php");

$db_class->prepareAndExecute(
    "CREATE TABLE IF NOT EXISTS payment_proofs (
        id INT AUTO_INCREMENT PRIMARY KEY,
        customer_id BIGINT NOT NULL,
        loan_disbursed_id INT NOT NULL DEFAULT 0,
        schedule_id INT NOT NULL DEFAULT 0,
        method VARCHAR(30) NOT NULL,
        amount DECIMAL(12,2) NOT NULL,
        utr_or_ref VARCHAR(120) NOT NULL,
        razorpay_order_id VARCHAR(120) NOT NULL DEFAULT '',
        status VARCHAR(20) NOT NULL DEFAULT 'pending',
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
    )"
);

$msg = '';
$err = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!ff_verify_csrf()) {
        $err = 'Invalid or expired form token. Please refresh and try again.';
    } else {
        $proofId = (int)($_POST['proof_id'] ?? 0);
        $act = trim((string)($_POST['action'] ?? ''));

        $proof = $proofId > 0 ? $db_class->fetchOnePrepared(
            "SELECT pp.*, c.branch_id, c.name AS customer_name
             FROM payment_proofs pp
             INNER JOIN customer c ON c.customer_id = pp.customer_id
             WHERE pp.id = ? LIMIT 1",
            [$proofId]
        ) : null;

        if ($proof === null) {
            $err = 'Payment proof not found.';
        } elseif (!ff_can_access_branch($db_class, $utype, (int)$uid, $admin_district_id, $isSuperAdmin, (int)$proof['branch_id'])) {
            ff_deny_access($db_class, $utype, (int)$uid, 'Payment proof belongs to another district.', 'payment_proofs', $proofId);
        } elseif ((string)$proof['status'] !== 'pending') {
            $err = 'This payment proof has already been processed.';
        } elseif ($act === 'reject') {
            $db_class->prepareAndExecute("UPDATE payment_proofs SET status = 'rejected' WHERE id = ? AND status = 'pending'", [$proofId]);
            ff_audit_log($db_class, $utype, (int)$uid, 'payment_proof_rejected', 'payment_proofs', $proofId, [
                'utr' => (string)$proof['utr_or_ref'],
                'amount' => (float)$proof['amount'],
            ]);
            AppPushHelper::notifyCustomer(
                $db_class,
                (int)$proof['customer_id'],
                'Payment Verification Rejected',
                'Your submitted payment reference (' . (string)$proof['utr_or_ref'] . ') could not be verified. Please check your UTR or contact your branch.',
                'payment',
                false
            );
            $msg = 'Payment proof #' . $proofId . ' rejected.';
        } elseif ($act === 'approve') {
            $utr = trim((string)$proof['utr_or_ref']);
            $dupTxn = $utr !== '' ? $db_class->fetchOnePrepared(
                "SELECT loan_collection_id FROM loan_collection WHERE transaction_id = ? LIMIT 1",
                [$utr]
            ) : null;

            if ($dupTxn !== null) {
                $err = 'Duplicate UTR / Reference (' . $utr . ') is already recorded on receipt #' . (int)$dupTxn['loan_collection_id'] . '.';
            } else {
                $tz = new DateTimeZone('Asia/Kolkata');
                $now = new DateTime('now', $tz);
                $d = $now->format('Y-m-d');
                $t = $now->format('H:i:s');

                $db_class->beginTransaction();
                try {
                    $sched = null;
                    $schedId = (int)$proof['schedule_id'];
                    if ($schedId > 0) {
                        $sched = $db_class->fetchOnePrepared(
                            "SELECT * FROM loan_schedule WHERE loan_schedule_id = ? AND customer_id = ? AND loan_payment_status = 'pending' LIMIT 1 FOR UPDATE",
                            [$schedId, (int)$proof['customer_id']]
                        );
                    }
                    if ($sched === null) {
                        $ldidHint = (int)$proof['loan_disbursed_id'];
                        if ($ldidHint > 0) {
                            $sched = $db_class->fetchOnePrepared(
                                "SELECT * FROM loan_schedule WHERE loan_disbursed_id = ? AND customer_id = ? AND loan_payment_status = 'pending' ORDER BY loan_due_date ASC LIMIT 1 FOR UPDATE",
                                [$ldidHint, (int)$proof['customer_id']]
                            );
                        } else {
                            $sched = $db_class->fetchOnePrepared(
                                "SELECT * FROM loan_schedule WHERE customer_id = ? AND loan_payment_status = 'pending' ORDER BY loan_due_date ASC LIMIT 1 FOR UPDATE",
                                [(int)$proof['customer_id']]
                            );
                        }
                    }

                    if ($sched === null) {
                        throw new RuntimeException('No pending installment found for this customer.');
                    }

                    $lsid = (int)$sched['loan_schedule_id'];
                    $ldid = (int)$sched['loan_disbursed_id'];
                    $paidAmt = round((float)$proof['amount'], 2);
                    $baseDue = (float)$sched['loan_due_amount'];
                    $fineAmt = max(0.0, round($paidAmt - $baseDue, 2));
                    $payType = strtolower((string)$proof['method']) === 'upi' ? 'upi' : 'razorpay';

                    $db_class->prepareAndExecute(
                        "UPDATE loan_schedule
                         SET loan_payment_status = 'Paid', loan_payment_type = ?, loan_fine_amount = ?, total_amount = ?,
                             loan_paid_date = ?, loan_paid_time = ?, loan_paid_by = ?, loan_paid_by_id = ?
                         WHERE loan_schedule_id = ?",
                        [$payType, $fineAmt, $paidAmt, $d, $t, $utype, $uid, $lsid]
                    );

                    $pendingMore = $db_class->fetchOnePrepared(
                        "SELECT loan_schedule_id FROM loan_schedule WHERE loan_disbursed_id = ? AND loan_payment_status = 'pending' LIMIT 1",
                        [$ldid]
                    );
                    if ($pendingMore === null && $ldid > 0) {
                        $db_class->prepareAndExecute("UPDATE loan_disbursed SET status = 'Paid' WHERE loan_disbursed_id = ?", [$ldid]);
                    }

                    $db_class->prepareAndExecute(
                        "INSERT INTO loan_collection (
                            loan_schedule_id, loan_id, customer_id, loan_requested_by, loan_request_by_id,
                            loan_disbursed_id, loan_payment_status, loan_payment_type, fine_days, fine_amount,
                            total_amount, loan_paid_date, loan_paid_time, loan_paid_by, loan_paid_by_id,
                            collection_status, collection_by, collection_by_id, collection_date, collection_time,
                            transaction_id, branch_id
                         ) VALUES (?, ?, ?, ?, ?, ?, 'Paid', ?, 0, ?, ?, ?, ?, ?, ?, 'paid', ?, ?, ?, ?, ?, ?)",
                        [
                            $lsid,
                            (int)$sched['loan_id'],
                            (int)$sched['customer_id'],
                            (string)$sched['loan_requested_by'],
                            (int)$sched['loan_requested_by_id'],
                            $ldid,
                            $payType,
                            $fineAmt,
                            $paidAmt,
                            $d,
                            $t,
                            $utype,
                            $uid,
                            $utype,
                            $uid,
                            $d,
                            $t,
                            $utr,
                            (int)$proof['branch_id'],
                        ]
                    );

                    $db_class->prepareAndExecute("UPDATE payment_proofs SET status = 'verified' WHERE id = ?", [$proofId]);
                    $db_class->commit();

                    ff_audit_log($db_class, $utype, (int)$uid, 'payment_proof_approved', 'payment_proofs', $proofId, [
                        'utr' => $utr,
                        'amount' => $paidAmt,
                        'loan_schedule_id' => $lsid,
                    ]);
                    AppPushHelper::notifyCustomer(
                        $db_class,
                        (int)$sched['customer_id'],
                        'Payment Confirmed (₹' . number_format($paidAmt, 0) . ')',
                        'Your payment of ₹' . number_format($paidAmt, 2) . ' (Ref: ' . $utr . ') has been verified and credited to your account.',
                        'payment',
                        true
                    );
                    if ($pendingMore === null && $ldid > 0) {
                        AppPushHelper::notifyCustomer(
                            $db_class,
                            (int)$sched['customer_id'],
                            'Loan Closed — No Dues Ready',
                            'Congratulations! Your loan #' . (int)$sched['loan_id'] . ' is fully paid. Your No Dues Certificate is now available in Receipts.',
                            'loan',
                            true
                        );
                    }
                    $msg = 'Payment proof #' . $proofId . ' confirmed and installment #' . $lsid . ' marked Paid.';
                } catch (Throwable $e) {
                    $db_class->rollback();
                    $err = $e->getMessage();
                }
            }
        }
    }
}

$statusFilter = trim((string)($_GET['status'] ?? 'pending'));
if (!in_array($statusFilter, ['pending', 'verified', 'rejected', 'all'], true)) {
    $statusFilter = 'pending';
}
[$bScopeSql, $bScopeParams] = ff_branch_scope_clause('c.branch_id', $isSuperAdmin, $admin_district_branch_ids);
$where = $bScopeSql;
$params = $bScopeParams;
if ($statusFilter !== 'all') {
    $where .= " AND pp.status = ?";
    $params[] = $statusFilter;
}

$proofs = $db_class->fetchAllPrepared(
    "SELECT pp.*, c.name AS customer_name, c.mobileno, b.name AS branch_name
     FROM payment_proofs pp
     INNER JOIN customer c ON c.customer_id = pp.customer_id
     LEFT JOIN branch b ON b.branch_id = c.branch_id
     WHERE {$where}
     ORDER BY pp.id DESC LIMIT 200",
    $params
);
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
      <div class="container-fluid" style="max-width:1360px;">
        <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px; margin-bottom:16px;">
          <div>
            <h1 style="margin:0; font-size:20px; font-weight:700; color:var(--ff-black);">Online Payment Proofs (UPI / UTR)</h1>
            <div style="font-size:13px; color:var(--ff-muted);">Verify customer-submitted UTRs before marking installments Paid</div>
          </div>
          <div style="display:flex; gap:8px; flex-wrap:wrap;">
            <?php foreach (['pending' => 'Pending', 'verified' => 'Verified', 'rejected' => 'Rejected', 'all' => 'All'] as $k => $lbl): ?>
              <a href="payment-proofs.php?status=<?= $k ?>" class="ff-btn ff-btn-sm <?= $statusFilter === $k ? 'ff-btn-primary' : 'ff-btn-outline' ?>"><?= $lbl ?></a>
            <?php endforeach; ?>
          </div>
        </div>

        <?php if ($msg !== ''): ?><div class="ff-state ff-state-success" style="margin-bottom:14px;"><?= htmlspecialchars($msg) ?></div><?php endif; ?>
        <?php if ($err !== ''): ?><div class="ff-state ff-state-danger" style="margin-bottom:14px;"><?= htmlspecialchars($err) ?></div><?php endif; ?>

        <section class="ff-card">
          <?php if (count($proofs) === 0): ?>
            <div class="ff-state ff-state-empty">No payment proofs found for this filter.</div>
          <?php else: ?>
            <div class="ff-table-wrap">
              <table class="ff-table">
                <thead>
                  <tr><th>ID</th><th>Customer</th><th>Branch</th><th>Method</th><th>UTR / Ref</th><th>Amount</th><th>Status</th><th>Submitted</th><th>Action</th></tr>
                </thead>
                <tbody>
                  <?php foreach ($proofs as $p):
                      $st = (string)$p['status'];
                      $badge = $st === 'verified' ? 'ff-badge-success' : ($st === 'rejected' ? 'ff-badge-danger' : 'ff-badge-warning');
                  ?>
                    <tr>
                      <td data-label="ID">#<?= (int)$p['id'] ?></td>
                      <td data-label="Customer"><strong><?= htmlspecialchars((string)$p['customer_name']) ?></strong><br><small style="color:var(--ff-muted);"><?= htmlspecialchars((string)$p['mobileno']) ?></small></td>
                      <td data-label="Branch"><?= htmlspecialchars((string)($p['branch_name'] ?? '-')) ?></td>
                      <td data-label="Method"><?= htmlspecialchars(strtoupper((string)$p['method'])) ?></td>
                      <td data-label="UTR / Ref"><code><?= htmlspecialchars((string)$p['utr_or_ref']) ?></code></td>
                      <td data-label="Amount"><strong>₹<?= number_format((float)$p['amount'], 2) ?></strong></td>
                      <td data-label="Status"><span class="ff-badge <?= $badge ?>"><?= htmlspecialchars(ucfirst($st)) ?></span></td>
                      <td data-label="Submitted"><?= htmlspecialchars((string)$p['created_at']) ?></td>
                      <td data-label="Action">
                        <?php if ($st === 'pending'): ?>
                          <div style="display:flex; gap:6px; flex-wrap:wrap;">
                            <form method="post" action="payment-proofs.php?status=<?= urlencode($statusFilter) ?>" style="display:inline;" onsubmit="return confirm('Confirm UTR <?= htmlspecialchars((string)$p['utr_or_ref']) ?> and mark installment Paid?');">
                              <?= ff_csrf_field() ?>
                              <input type="hidden" name="proof_id" value="<?= (int)$p['id'] ?>">
                              <input type="hidden" name="action" value="approve">
                              <button type="submit" class="ff-btn ff-btn-success" style="min-height:32px; font-size:12px;">Confirm &amp; Mark Paid</button>
                            </form>
                            <form method="post" action="payment-proofs.php?status=<?= urlencode($statusFilter) ?>" style="display:inline;" onsubmit="return confirm('Reject this payment proof?');">
                              <?= ff_csrf_field() ?>
                              <input type="hidden" name="proof_id" value="<?= (int)$p['id'] ?>">
                              <input type="hidden" name="action" value="reject">
                              <button type="submit" class="ff-btn ff-btn-outline" style="min-height:32px; font-size:12px; color:var(--ff-danger);">Reject</button>
                            </form>
                          </div>
                        <?php else: ?>
                          <span style="font-size:12px; color:var(--ff-muted);">Processed</span>
                        <?php endif; ?>
                      </td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          <?php endif; ?>
        </section>
      </div>
    </div>
  </div>
  <?php include("footer.php"); ?>
</div>
</body>
</html>
