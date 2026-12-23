<?php
include("admin-session-header.php");

$type = (string)($_GET['type'] ?? 'customers');

function ff_csv_safe($val): string
{
    $s = (string)$val;
    if ($s !== '' && in_array($s[0], ['=', '+', '-', '@'], true)) {
        return "'" . $s;
    }
    return $s;
}

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="finfriend_' . preg_replace('/[^a-z0-9_]/', '', $type) . '_' . date('Ymd') . '.csv"');

$out = fopen('php://output', 'w');

if ($type === 'outstanding') {
    fputcsv($out, ['Schedule ID', 'Customer', 'Mobile', 'Due Date', 'Due Amount', 'Status']);
    $rows = $db_class->fetchAllPrepared(
        "SELECT ls.loan_schedule_id, c.name, c.mobileno, ls.loan_due_date, ls.loan_due_amount, ls.loan_payment_status
         FROM loan_schedule ls LEFT JOIN customer c ON c.customer_id = ls.customer_id
         WHERE ls.branch_id = ? AND ls.loan_payment_status = 'pending' ORDER BY ls.loan_due_date ASC",
        [$admin_branch_id]
    );
    foreach ($rows as $r) {
        fputcsv($out, array_map('ff_csv_safe', $r));
    }
} elseif ($type === 'collections') {
    fputcsv($out, ['Collection ID', 'Customer', 'Mobile', 'Paid Date', 'Mode', 'Total Amount', 'Status']);
    $rows = $db_class->fetchAllPrepared(
        "SELECT lc.loan_collection_id, c.name, c.mobileno, lc.loan_paid_date, lc.loan_payment_type, lc.total_amount, lc.collection_status
         FROM loan_collection lc LEFT JOIN customer c ON c.customer_id = lc.customer_id
         WHERE lc.branch_id = ? ORDER BY lc.loan_collection_id DESC LIMIT 1000",
        [$admin_branch_id]
    );
    foreach ($rows as $r) {
        fputcsv($out, array_map('ff_csv_safe', $r));
    }
} else {
    fputcsv($out, ['Customer ID', 'Name', 'Mobile', 'Email', 'Aadhaar (Masked)', 'PAN']);
    $rows = $db_class->fetchAllPrepared(
        "SELECT customer_id, name, mobileno, email_id, aadhar_card_no, pan_card_no
         FROM customer WHERE branch_id = ? AND deleted_at IS NULL ORDER BY customer_id DESC",
        [$admin_branch_id]
    );
    foreach ($rows as $r) {
        $d = preg_replace('/\D+/', '', (string)$r['aadhar_card_no']);
        $r['aadhar_card_no'] = strlen($d) >= 4 ? 'XXXX-XXXX-' . substr($d, -4) : '-';
        fputcsv($out, array_map('ff_csv_safe', $r));
    }
}
fclose($out);
exit();
