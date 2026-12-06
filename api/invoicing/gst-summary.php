<?php
declare(strict_types=1);

require_once __DIR__ . '/../middleware/auth.php';

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'GET') {
    jsonResponse(['success' => false, 'error' => 'Method not allowed'], 405);
}

$user = requirePermission('invoicing', 'view');
$pdo = getDB();
$plantId = (int)$user['plant_id'];

$month = trim((string)($_GET['month'] ?? date('Y-m')));
if (!preg_match('/^\d{4}-\d{2}$/', $month)) {
    $month = date('Y-m');
}
$fromDate = $month . '-01';
$toDate = date('Y-m-t', strtotime($fromDate));
$export = strtolower(trim((string)($_GET['export'] ?? '')));

// Fetch all ISSUED invoices for the month
$invStmt = $pdo->prepare("
    SELECT gi.id, gi.invoice_no, gi.invoice_date, gi.invoice_type, gi.supply_type, gi.place_of_supply,
           gi.taxable_value, gi.cgst_amount, gi.sgst_amount, gi.igst_amount, gi.discount_amount, gi.round_off, gi.grand_total,
           c.id AS customer_id, c.customer_name, c.gstin AS customer_gstin, SUBSTRING(c.gstin, 1, 2) AS customer_state_code
    FROM gst_invoices gi
    INNER JOIN customers c ON c.id = gi.customer_id
    WHERE gi.plant_id = ? AND gi.status = 'ISSUED'
      AND gi.invoice_date BETWEEN ? AND ?
    ORDER BY gi.invoice_date ASC, gi.id ASC
");
$invStmt->execute([$plantId, $fromDate, $toDate]);
$invoices = $invStmt->fetchAll();

$b2b = [];
$b2c = [];
$totals = [
    'invoice_count' => 0,
    'b2b_count'     => 0,
    'b2c_count'     => 0,
    'taxable_value' => 0.0,
    'cgst_amount'   => 0.0,
    'sgst_amount'   => 0.0,
    'igst_amount'   => 0.0,
    'total_tax'     => 0.0,
    'grand_total'   => 0.0,
];

foreach ($invoices as $inv) {
    $gstin = strtoupper(trim((string)($inv['customer_gstin'] ?? '')));
    $isB2B = $gstin !== '';
    $taxable = (float)$inv['taxable_value'];
    $cgst = (float)$inv['cgst_amount'];
    $sgst = (float)$inv['sgst_amount'];
    $igst = (float)$inv['igst_amount'];
    $grand = (float)$inv['grand_total'];

    $totals['invoice_count']++;
    $totals['taxable_value'] += $taxable;
    $totals['cgst_amount'] += $cgst;
    $totals['sgst_amount'] += $sgst;
    $totals['igst_amount'] += $igst;
    $totals['total_tax'] += ($cgst + $sgst + $igst);
    $totals['grand_total'] += $grand;

    $row = [
        'id'              => (int)$inv['id'],
        'invoice_no'      => $inv['invoice_no'],
        'invoice_date'    => $inv['invoice_date'],
        'customer_name'   => $inv['customer_name'],
        'customer_gstin'  => $gstin,
        'supply_type'     => $inv['supply_type'],
        'place_of_supply' => $inv['place_of_supply'],
        'taxable_value'   => round($taxable, 2),
        'cgst_amount'     => round($cgst, 2),
        'sgst_amount'     => round($sgst, 2),
        'igst_amount'     => round($igst, 2),
        'total_tax'       => round($cgst + $sgst + $igst, 2),
        'grand_total'     => round($grand, 2),
    ];

    if ($isB2B) {
        $totals['b2b_count']++;
        $b2b[] = $row;
    } else {
        $totals['b2c_count']++;
        $b2c[] = $row;
    }
}

foreach ($totals as $k => $v) {
    if (is_float($v)) {
        $totals[$k] = round($v, 2);
    }
}

// HSN-Wise Summary
$hsnStmt = $pdo->prepare("
    SELECT gii.hsn_code, gii.billing_unit,
           SUM(gii.qty) AS total_qty,
           SUM(gii.taxable_amount) AS taxable_value,
           SUM(gii.cgst_amount) AS cgst_amount,
           SUM(gii.sgst_amount) AS sgst_amount,
           SUM(gii.igst_amount) AS igst_amount,
           SUM(gii.line_total) AS total_value
    FROM gst_invoice_items gii
    INNER JOIN gst_invoices gi ON gi.id = gii.invoice_id
    WHERE gi.plant_id = ? AND gi.status = 'ISSUED'
      AND gi.invoice_date BETWEEN ? AND ?
    GROUP BY gii.hsn_code, gii.billing_unit
    ORDER BY gii.hsn_code ASC, gii.billing_unit ASC
");
$hsnStmt->execute([$plantId, $fromDate, $toDate]);
$hsnSummary = [];
foreach ($hsnStmt->fetchAll() as $h) {
    $cgst = round((float)$h['cgst_amount'], 2);
    $sgst = round((float)$h['sgst_amount'], 2);
    $igst = round((float)$h['igst_amount'], 2);
    $hsnSummary[] = [
        'hsn_code'      => $h['hsn_code'],
        'billing_unit'  => $h['billing_unit'],
        'total_qty'     => round((float)$h['total_qty'], 3),
        'taxable_value' => round((float)$h['taxable_value'], 2),
        'cgst_amount'   => $cgst,
        'sgst_amount'   => $sgst,
        'igst_amount'   => $igst,
        'total_tax'     => round($cgst + $sgst + $igst, 2),
        'total_value'   => round((float)$h['total_value'], 2),
    ];
}

if ($export === 'csv') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="GSTR1_Summary_' . $month . '.csv"');
    $out = fopen('php://output', 'w');

    fputcsv($out, ['GSTR-1 MONTHLY SUMMARY', $month]);
    fputcsv($out, ['Total Invoices', $totals['invoice_count'], 'B2B', $totals['b2b_count'], 'B2C', $totals['b2c_count']]);
    fputcsv($out, ['Taxable Value', $totals['taxable_value'], 'CGST', $totals['cgst_amount'], 'SGST', $totals['sgst_amount'], 'IGST', $totals['igst_amount'], 'Grand Total', $totals['grand_total']]);
    fputcsv($out, []);

    fputcsv($out, ['SECTION: B2B INVOICES (REGISTERED)']);
    fputcsv($out, ['Invoice No', 'Date', 'Customer Name', 'GSTIN', 'Supply Type', 'Place of Supply', 'Taxable Value', 'CGST', 'SGST', 'IGST', 'Grand Total']);
    foreach ($b2b as $r) {
        fputcsv($out, [$r['invoice_no'], $r['invoice_date'], $r['customer_name'], $r['customer_gstin'], $r['supply_type'], $r['place_of_supply'], $r['taxable_value'], $r['cgst_amount'], $r['sgst_amount'], $r['igst_amount'], $r['grand_total']]);
    }
    fputcsv($out, []);

    fputcsv($out, ['SECTION: B2C INVOICES (UNREGISTERED)']);
    fputcsv($out, ['Invoice No', 'Date', 'Customer Name', 'Supply Type', 'Place of Supply', 'Taxable Value', 'CGST', 'SGST', 'IGST', 'Grand Total']);
    foreach ($b2c as $r) {
        fputcsv($out, [$r['invoice_no'], $r['invoice_date'], $r['customer_name'], $r['supply_type'], $r['place_of_supply'], $r['taxable_value'], $r['cgst_amount'], $r['sgst_amount'], $r['igst_amount'], $r['grand_total']]);
    }
    fputcsv($out, []);

    fputcsv($out, ['SECTION: HSN-WISE SUMMARY']);
    fputcsv($out, ['HSN Code', 'Unit', 'Total Qty', 'Taxable Value', 'CGST', 'SGST', 'IGST', 'Total Tax', 'Total Value']);
    foreach ($hsnSummary as $h) {
        fputcsv($out, [$h['hsn_code'], $h['billing_unit'], $h['total_qty'], $h['taxable_value'], $h['cgst_amount'], $h['sgst_amount'], $h['igst_amount'], $h['total_tax'], $h['total_value']]);
    }
    fclose($out);
    exit;
}

jsonResponse([
    'success'     => true,
    'month'       => $month,
    'from_date'   => $fromDate,
    'to_date'     => $toDate,
    'totals'      => $totals,
    'b2b'         => $b2b,
    'b2c'         => $b2c,
    'hsn_summary' => $hsnSummary,
]);
