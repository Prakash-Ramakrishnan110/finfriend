<?php
include("admin-session-header.php");
require_once("../library/LoanCalculator.php");

$requestType = (string)($_REQUEST['request_type'] ?? 'Outstanding Amount');
$allowedTypes = [
    'Outstanding Amount' => 'All Pending',
    'Dues not paid before or on due date' => 'Due Today / Before',
    'Dues not paid within 15days of due date' => 'Overdue <= 15 Days',
    'Dues not paid after 15days of due date' => 'Overdue > 15 Days',
];
if (!array_key_exists($requestType, $allowedTypes)) {
    $requestType = 'Outstanding Amount';
}

$timezone = new DateTimeZone("Asia/Kolkata");
$now = new DateTime('now', $timezone);
$todaySlash = $now->format('Y/m/d');
$todayIso = $now->format('Y-m-d');
$dateL15 = (clone $now)->modify('-15 days')->format('Y/m/d');

$sql = "SELECT ls.loan_schedule_id, ls.loan_due_date, ls.loan_due_amount, c.name AS customer_name, c.mobileno
        FROM loan_schedule ls
        LEFT JOIN customer c ON c.customer_id = ls.customer_id
        WHERE ls.branch_id = ? AND ls.loan_payment_status = 'pending'";
$params = [$admin_branch_id];

if ($requestType === 'Dues not paid before or on due date') {
    $sql .= " AND ls.loan_due_date >= ?";
    $params[] = $todaySlash;
} elseif ($requestType === 'Dues not paid within 15days of due date') {
    $sql .= " AND ls.loan_due_date >= ? AND ls.loan_due_date < ?";
    $params[] = $dateL15;
    $params[] = $todaySlash;
} elseif ($requestType === 'Dues not paid after 15days of due date') {
    $sql .= " AND ls.loan_due_date < ?";
    $params[] = $dateL15;
}
$sql .= " ORDER BY ls.loan_due_date ASC LIMIT 200";

$dues = $db_class->fetchAllPrepared($sql, $params);
$totalPrincipal = 0.0;
$totalFine = 0.0;
foreach ($dues as &$d) {
    $calc = LoanCalculator::calculateOverdueFine(str_replace('/', '-', $d['loan_due_date']), $todayIso, LoanCalculator::DEFAULT_FINE_PER_DAY, (float)$d['loan_due_amount']);
    $d['fine_days'] = $calc['fine_days'];
    $d['fine_amount'] = $calc['fine_amount'];
    $d['total_amount'] = $calc['total_amount'];
    $totalPrincipal += (float)$d['loan_due_amount'];
    $totalFine += $calc['fine_amount'];
}
unset($d);

if (($_GET['export'] ?? '') === 'csv') {
    require_once("../library/csv_helper.php");
    $csvRows = array_map(static fn($r) => [
        $r['customer_name'] ?? '-',
        $r['mobileno'] ?? '-',
        $r['loan_due_date'],
        number_format((float)$r['loan_due_amount'], 2, '.', ''),
        $r['fine_days'],
        number_format((float)$r['fine_amount'], 2, '.', ''),
        number_format((float)$r['total_amount'], 2, '.', ''),
    ], $dues);
    ff_send_csv('outstanding-' . date('Y-m-d') . '.csv', ['Customer', 'Mobile', 'Due Date', 'Base Amount', 'Overdue Days', 'Fine', 'Total Due'], $csvRows);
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
      <div class="container-fluid" style="max-width:1360px;">
        <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px; margin-bottom:16px;">
          <div>
            <h1 style="margin:0; font-size:20px; font-weight:700; color:var(--ff-black);">Outstanding — <?= htmlspecialchars($allowedTypes[$requestType]) ?></h1>
            <div style="font-size:13px; color:var(--ff-muted);">Base: ₹<?= number_format($totalPrincipal, 2) ?> | Fines: ₹<?= number_format($totalFine, 2) ?></div>
          </div>
          <div style="display:flex; gap:8px; flex-wrap:wrap;">
            <?php foreach ($allowedTypes as $key => $label): ?>
              <a href="outstanding-amount.php?request_type=<?= urlencode($key) ?>" class="ff-btn <?= $requestType === $key ? 'ff-btn-brand' : 'ff-btn-outline' ?>" style="min-height:36px; font-size:13px;"><?= htmlspecialchars($label) ?></a>
            <?php endforeach; ?>
            <a href="outstanding-amount.php?request_type=<?= urlencode($requestType) ?>&amp;export=csv" class="ff-btn ff-btn-primary" style="min-height:36px; font-size:13px;">Export CSV</a>
          </div>
        </div>

        <section class="ff-card">
          <?php if (count($dues) === 0): ?>
            <div class="ff-state ff-state-empty">No outstanding dues in this category.</div>
          <?php else: ?>
            <div class="ff-table-wrap">
              <table class="ff-table">
                <thead>
                  <tr><th>Customer</th><th>Mobile</th><th>Due Date</th><th>Base</th><th>Overdue Days</th><th>Fine</th><th>Total Due</th></tr>
                </thead>
                <tbody>
                  <?php foreach ($dues as $due): ?>
                    <tr>
                      <td data-label="Customer"><strong><?= htmlspecialchars((string)($due['customer_name'] ?? '-')) ?></strong></td>
                      <td data-label="Mobile"><?= htmlspecialchars((string)($due['mobileno'] ?? '-')) ?></td>
                      <td data-label="Due Date"><?= htmlspecialchars((string)$due['loan_due_date']) ?></td>
                      <td data-label="Base">₹<?= number_format((float)$due['loan_due_amount'], 2) ?></td>
                      <td data-label="Overdue Days">
                        <span class="ff-badge <?= $due['fine_days'] > 0 ? 'ff-badge-danger' : 'ff-badge-warning' ?>"><?= (int)$due['fine_days'] ?> days</span>
                      </td>
                      <td data-label="Fine">₹<?= number_format($due['fine_amount'], 2) ?></td>
                      <td data-label="Total Due"><strong>₹<?= number_format($due['total_amount'], 2) ?></strong></td>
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
