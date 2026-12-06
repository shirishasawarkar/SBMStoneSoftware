<?php
declare(strict_types=1);

require_once __DIR__ . '/../middleware/auth.php';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
    jsonResponse(['success' => false, 'error' => 'Method not allowed'], 405);
}

$user = requirePermission('reports', 'view');
$pdo  = getDB();

$plantId = (int)($user['plant_id'] ?? 0);
if ($plantId <= 0) {
    $pStmt = $pdo->prepare('SELECT id FROM plants WHERE business_id = ? ORDER BY id ASC LIMIT 1');
    $pStmt->execute([(int)$user['business_id']]);
    $plantId = (int)($pStmt->fetchColumn() ?: 0);
}
if ($plantId <= 0) {
    jsonResponse(['success' => false, 'error' => 'No plant configured for user.'], 400);
}

$isOwner = ((int)$user['role_id'] === 1 && ($user['role_code'] ?? 'OWNER') === 'OWNER');
$canView = static function (string $module) use ($user, $isOwner): bool {
    if ($isOwner) {
        return true;
    }
    return !empty($user['permissions'][$module]['view']);
};

$type   = strtolower(trim((string)($_GET['type'] ?? 'dispatches')));
$format = strtolower(trim((string)($_GET['format'] ?? 'json')));
$from   = trim((string)($_GET['from'] ?? date('Y-m-01')));
$to     = trim((string)($_GET['to'] ?? date('Y-m-d')));

if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $from)) {
    $from = date('Y-m-01');
}
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $to)) {
    $to = date('Y-m-d');
}

// Enforce role-wise report access
$financialReports = ['customer_dues', 'cashbook', 'gst_invoices'];
if (in_array($type, $financialReports, true) && !$isOwner && !$canView('accounts') && !$canView('invoicing')) {
    jsonResponse(['success' => false, 'error' => 'Forbidden: Financial report access requires Accounts or Invoicing permission.'], 403);
}

$title   = 'Report';
$columns = [];
$rows    = [];
$summary = [];

if ($type === 'dispatches') {
    $title = 'Sales Dispatch Register';
    $columns = ['DC No', 'Date', 'Customer', 'Site', 'Vehicle', 'Material', 'Sale Type', 'Net MT', 'Billed Qty', 'Unit', 'Rate', 'GST', 'Total Amount', 'Status'];
    $stmt = $pdo->prepare('
        SELECT d.dc_no, DATE(COALESCE(d.gross_time, d.tare_time, d.created_at)) AS dt,
               c.customer_name, COALESCE(cs.site_name, "-") AS site_name,
               d.vehicle_number, m.material_name, d.sale_type,
               COALESCE(d.net_weight_mt, 0) AS net_mt,
               COALESCE(d.billed_qty, 0) AS billed_qty,
               d.billing_unit, d.material_rate, d.gst_amount, d.total_amount, d.status
        FROM delivery_challans d
        INNER JOIN customers c ON c.id = d.customer_id
        LEFT JOIN customer_sites cs ON cs.id = d.site_id
        INNER JOIN materials m ON m.id = d.material_id
        WHERE d.plant_id = ?
          AND DATE(COALESCE(d.gross_time, d.tare_time, d.created_at)) BETWEEN ? AND ?
        ORDER BY d.id DESC
        LIMIT 1000
    ');
    $stmt->execute([$plantId, $from, $to]);
    $totalMt = 0.0;
    $totalAmt = 0.0;
    foreach ($stmt->fetchAll() as $r) {
        if ($r['status'] !== 'CANCELLED') {
            $totalMt += (float)$r['net_mt'];
            $totalAmt += (float)$r['total_amount'];
        }
        $rows[] = [
            $r['dc_no'], $r['dt'], $r['customer_name'], $r['site_name'],
            $r['vehicle_number'], $r['material_name'], $r['sale_type'],
            number_format((float)$r['net_mt'], 3, '.', ''),
            number_format((float)$r['billed_qty'], 3, '.', ''),
            $r['billing_unit'],
            number_format((float)$r['material_rate'], 2, '.', ''),
            number_format((float)$r['gst_amount'], 2, '.', ''),
            number_format((float)$r['total_amount'], 2, '.', ''),
            $r['status'],
        ];
    }
    $summary = ['Total Challans' => count($rows), 'Net Dispatched MT' => number_format($totalMt, 3), 'Total Value (₹)' => number_format($totalAmt, 2)];
} elseif ($type === 'inward') {
    $title = 'Raw Material Inward Register';
    $columns = ['Slip No', 'Date', 'Supplier', 'Vehicle', 'Material', 'Gross MT', 'Tare MT', 'Net MT', 'Status'];
    $stmt = $pdo->prepare('
        SELECT i.slip_no, DATE(COALESCE(i.tare_time, i.gross_time, i.created_at)) AS dt,
               s.supplier_name, i.vehicle_number, m.material_name,
               i.gross_weight_mt, COALESCE(i.tare_weight_mt, 0) AS tare_mt, COALESCE(i.net_weight_mt, 0) AS net_mt, i.status
        FROM inward_slips i
        INNER JOIN suppliers s ON s.id = i.supplier_id
        INNER JOIN materials m ON m.id = i.material_id
        WHERE i.plant_id = ?
          AND DATE(COALESCE(i.tare_time, i.gross_time, i.created_at)) BETWEEN ? AND ?
        ORDER BY i.id DESC
        LIMIT 1000
    ');
    $stmt->execute([$plantId, $from, $to]);
    $totalMt = 0.0;
    foreach ($stmt->fetchAll() as $r) {
        if ($r['status'] === 'COMPLETED') {
            $totalMt += (float)$r['net_mt'];
        }
        $rows[] = [
            $r['slip_no'], $r['dt'], $r['supplier_name'], $r['vehicle_number'], $r['material_name'],
            number_format((float)$r['gross_weight_mt'], 3, '.', ''),
            number_format((float)$r['tare_mt'], 3, '.', ''),
            number_format((float)$r['net_mt'], 3, '.', ''),
            $r['status'],
        ];
    }
    $summary = ['Total Slips' => count($rows), 'Net Inward MT' => number_format($totalMt, 3)];
} elseif ($type === 'stock_ledger') {
    $title = 'Stock Movement & Balance Ledger';
    $columns = ['Date/Time', 'Material', 'Category', 'Txn Type', 'Reference', 'Qty In', 'Qty Out', 'Balance After'];
    $stmt = $pdo->prepare('
        SELECT sl.created_at, m.material_name, m.category, sl.txn_type,
               CONCAT(sl.ref_table, "#", sl.ref_id) AS ref_label,
               sl.qty_in, sl.qty_out, sl.balance_after
        FROM stock_ledger sl
        INNER JOIN materials m ON m.id = sl.material_id
        WHERE sl.plant_id = ? AND DATE(sl.created_at) BETWEEN ? AND ?
        ORDER BY sl.id DESC
        LIMIT 1000
    ');
    $stmt->execute([$plantId, $from, $to]);
    $totIn = 0.0;
    $totOut = 0.0;
    foreach ($stmt->fetchAll() as $r) {
        $totIn += (float)$r['qty_in'];
        $totOut += (float)$r['qty_out'];
        $rows[] = [
            $r['created_at'], $r['material_name'], $r['category'], $r['txn_type'], $r['ref_label'],
            number_format((float)$r['qty_in'], 3, '.', ''),
            number_format((float)$r['qty_out'], 3, '.', ''),
            number_format((float)$r['balance_after'], 3, '.', ''),
        ];
    }
    $summary = ['Entries' => count($rows), 'Total In (MT)' => number_format($totIn, 3), 'Total Out (MT)' => number_format($totOut, 3)];
} elseif ($type === 'customer_dues') {
    $title = 'Customer Khata & Outstanding Dues';
    $columns = ['Customer Name', 'Mobile', 'Payment Terms', 'Credit Limit (₹)', 'Total Debits (₹)', 'Total Credits (₹)', 'Cleared Net Balance (₹)', 'Status'];
    $stmt = $pdo->prepare("
        SELECT c.customer_name, c.mobile, c.payment_terms, c.credit_limit,
               COALESCE(SUM(CASE WHEN t.is_cancelled = 0 AND NOT (t.payment_mode = 'CHEQUE' AND t.cheque_status IN ('PENDING', 'BOUNCED')) THEN t.debit_amount ELSE 0 END), 0) AS total_debit,
               COALESCE(SUM(CASE WHEN t.is_cancelled = 0 AND NOT (t.payment_mode = 'CHEQUE' AND t.cheque_status IN ('PENDING', 'BOUNCED')) THEN t.credit_amount ELSE 0 END), 0) AS total_credit
        FROM customers c
        LEFT JOIN account_transactions t ON t.customer_id = c.id AND t.plant_id = c.plant_id
        WHERE c.plant_id = ? AND c.is_active = 1
        GROUP BY c.id
        ORDER BY c.customer_name ASC
    ");
    $stmt->execute([$plantId]);
    $totDue = 0.0;
    $totAdv = 0.0;
    foreach ($stmt->fetchAll() as $r) {
        $net = round((float)$r['total_debit'] - (float)$r['total_credit'], 2);
        if ($net > 0) {
            $totDue += $net;
        } elseif ($net < 0) {
            $totAdv += abs($net);
        }
        $rows[] = [
            $r['customer_name'], $r['mobile'], $r['payment_terms'],
            number_format((float)$r['credit_limit'], 2, '.', ''),
            number_format((float)$r['total_debit'], 2, '.', ''),
            number_format((float)$r['total_credit'], 2, '.', ''),
            number_format($net, 2, '.', ''),
            $net > 0 ? 'RECEIVABLE' : ($net < 0 ? 'ADVANCE' : 'SETTLED'),
        ];
    }
    $summary = ['Customers' => count($rows), 'Total Receivables (₹)' => number_format($totDue, 2), 'Advances Held (₹)' => number_format($totAdv, 2)];
} elseif ($type === 'cashbook') {
    $title = 'Daily Cashbook & Site Expenses';
    $columns = ['Date', 'Category', 'Paid To', 'Payment Mode', 'Amount (₹)', 'Remarks'];
    $stmt = $pdo->prepare('
        SELECT expense_date, category, paid_to, payment_mode, amount, COALESCE(remarks, "") AS remarks
        FROM daily_expenses
        WHERE plant_id = ? AND expense_date BETWEEN ? AND ?
        ORDER BY expense_date DESC, id DESC
        LIMIT 1000
    ');
    $stmt->execute([$plantId, $from, $to]);
    $totExp = 0.0;
    foreach ($stmt->fetchAll() as $r) {
        $totExp += (float)$r['amount'];
        $rows[] = [
            $r['expense_date'], $r['category'], $r['paid_to'], $r['payment_mode'],
            number_format((float)$r['amount'], 2, '.', ''),
            $r['remarks'],
        ];
    }
    $summary = ['Expense Entries' => count($rows), 'Total Site Expenses (₹)' => number_format($totExp, 2)];
} elseif ($type === 'gst_invoices') {
    $title = 'GST Sales Invoice Register';
    $columns = ['Invoice No', 'Date', 'Customer', 'GSTIN', 'Taxable (₹)', 'CGST (₹)', 'SGST (₹)', 'IGST (₹)', 'Grand Total (₹)', 'Status'];
    $stmt = $pdo->prepare('
        SELECT g.invoice_no, g.invoice_date, c.customer_name, COALESCE(c.gstin, "") AS gstin,
               g.taxable_amount, g.cgst_amount, g.sgst_amount, g.igst_amount, g.grand_total, g.status
        FROM gst_invoices g
        INNER JOIN customers c ON c.id = g.customer_id
        WHERE g.plant_id = ? AND g.invoice_date BETWEEN ? AND ?
        ORDER BY g.invoice_date DESC, g.id DESC
        LIMIT 1000
    ');
    $stmt->execute([$plantId, $from, $to]);
    $totGrand = 0.0;
    foreach ($stmt->fetchAll() as $r) {
        if ($r['status'] === 'ISSUED') {
            $totGrand += (float)$r['grand_total'];
        }
        $rows[] = [
            $r['invoice_no'], $r['invoice_date'], $r['customer_name'], $r['gstin'],
            number_format((float)$r['taxable_amount'], 2, '.', ''),
            number_format((float)$r['cgst_amount'], 2, '.', ''),
            number_format((float)$r['sgst_amount'], 2, '.', ''),
            number_format((float)$r['igst_amount'], 2, '.', ''),
            number_format((float)$r['grand_total'], 2, '.', ''),
            $r['status'],
        ];
    }
    $summary = ['Invoices' => count($rows), 'Issued Grand Total (₹)' => number_format($totGrand, 2)];
} else {
    jsonResponse(['success' => false, 'error' => 'Unsupported report type.'], 422);
}

$safeCsvCell = static function ($val): string {
    $str = (string)$val;
    if ($str !== '' && in_array($str[0], ['=', '+', '-', '@'], true) && !is_numeric($str)) {
        return "'" . $str;
    }
    return $str;
};

if ($format === 'csv') {
    $filename = "sbm_{$type}_{$from}_to_{$to}.csv";
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    echo "\xEF\xBB\xBF";
    $out = fopen('php://output', 'w');
    fputcsv($out, $columns);
    foreach ($rows as $row) {
        fputcsv($out, array_map($safeCsvCell, $row));
    }
    fclose($out);
    exit;
}

if ($format === 'xls') {
    $filename = "sbm_{$type}_{$from}_to_{$to}.xls";
    header('Content-Type: application/vnd.ms-excel; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    echo '<meta charset="UTF-8"><table border="1"><thead><tr>';
    foreach ($columns as $col) {
        echo '<th>' . htmlspecialchars($col, ENT_QUOTES, 'UTF-8') . '</th>';
    }
    echo '</tr></thead><tbody>';
    foreach ($rows as $row) {
        echo '<tr>';
        foreach ($row as $cell) {
            echo '<td>' . htmlspecialchars($safeCsvCell($cell), ENT_QUOTES, 'UTF-8') . '</td>';
        }
        echo '</tr>';
    }
    echo '</tbody></table>';
    exit;
}

jsonResponse([
    'success' => true,
    'type'    => $type,
    'title'   => $title,
    'from'    => $from,
    'to'      => $to,
    'columns' => $columns,
    'rows'    => $rows,
    'summary' => $summary,
]);
