<?php
/**
 * Shared CSV / Excel export helper (UTF-8 with BOM for clean Excel opening).
 */
function ff_send_csv(string $filename, array $headers, array $rows): void
{
    if (ob_get_level() > 0) {
        ob_end_clean();
    }
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . preg_replace('/[^a-zA-Z0-9_.-]/', '_', $filename) . '"');
    $out = fopen('php://output', 'w');
    // UTF-8 BOM for Microsoft Excel
    fwrite($out, "\xEF\xBB\xBF");
    fputcsv($out, $headers);
    foreach ($rows as $row) {
        fputcsv($out, $row);
    }
    fclose($out);
    exit();
}
