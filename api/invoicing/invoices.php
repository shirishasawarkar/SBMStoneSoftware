<?php
declare(strict_types=1);

require_once __DIR__ . '/../middleware/auth.php';

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$pdo = getDB();

function getNextDocumentNumber(PDO $pdo, int $plantId, string $docType, string $defaultPrefix = 'INV-'): string
{
    $stmt = $pdo->prepare('
        SELECT id, prefix, next_number, padding
        FROM document_series
        WHERE plant_id = ? AND doc_type = ?
        LIMIT 1
        FOR UPDATE
    ');
    $stmt->execute([$plantId, $docType]);
    $series = $stmt->fetch();

    if (!$series) {
        $ins = $pdo->prepare('
            INSERT INTO document_series (plant_id, doc_type, prefix, next_number, padding)
            VALUES (?, ?, ?, 1, 4)
        ');
        $ins->execute([$plantId, $docType, $defaultPrefix]);
        $seriesId = (int)$pdo->lastInsertId();
        $prefix = $defaultPrefix;
        $num = 1;
        $padding = 4;
    } else {
        $seriesId = (int)$series['id'];
        $prefix = (string)$series['prefix'];
        $num = (int)$series['next_number'];
        $padding = max(3, (int)$series['padding']);
    }

    $upd = $pdo->prepare('UPDATE document_series SET next_number = next_number + 1 WHERE id = ?');
    $upd->execute([$seriesId]);

    return $prefix . str_pad((string)$num, $padding, '0', STR_PAD_LEFT);
}

if ($method === 'GET') {
    $user = requirePermission('invoicing', 'view');
    $plantId = (int)$user['plant_id'];
    $bizId = (int)$user['business_id'];

    $id = (int)($_GET['id'] ?? 0);
    if ($id > 0) {
        $invStmt = $pdo->prepare('
            SELECT gi.*,
                   c.customer_name, c.gstin AS customer_gstin, c.billing_address AS customer_address,
                   SUBSTRING(c.gstin, 1, 2) AS customer_state_code, c.mobile AS customer_phone, c.whatsapp_number AS customer_whatsapp
            FROM gst_invoices gi
            INNER JOIN customers c ON c.id = gi.customer_id
            WHERE gi.id = ? AND gi.plant_id = ?
            LIMIT 1
        ');
        $invStmt->execute([$id, $plantId]);
        $invoice = $invStmt->fetch();
        if (!$invoice) {
            jsonResponse(['success' => false, 'error' => 'Invoice not found'], 404);
        }

        $itemsStmt = $pdo->prepare('
            SELECT gii.*, m.material_name
            FROM gst_invoice_items gii
            LEFT JOIN materials m ON m.id = gii.material_id
            WHERE gii.invoice_id = ?
            ORDER BY gii.id ASC
        ');
        $itemsStmt->execute([$id]);
        $items = $itemsStmt->fetchAll();

        $dcStmt = $pdo->prepare('
            SELECT id, dc_no, vehicle_number, COALESCE(gross_time, tare_time) AS dispatch_date,
                   billed_qty, billing_unit, total_amount, royalty_pass_no
            FROM delivery_challans
            WHERE invoice_id = ? AND plant_id = ?
            ORDER BY id ASC
        ');
        $dcStmt->execute([$id, $plantId]);
        $linkedDcs = $dcStmt->fetchAll();

        $bizStmt = $pdo->prepare('
            SELECT id, legal_name, trade_name, logo_path, gstin, pan, state_code, NULL AS address, phone, email,
                   bank_name, account_number, ifsc_code, upi_id
            FROM businesses
            WHERE id = ?
            LIMIT 1
        ');
        $bizStmt->execute([$bizId]);
        $business = $bizStmt->fetch() ?: null;

        jsonResponse([
            'success' => true,
            'invoice' => $invoice,
            'items' => $items,
            'linked_dcs' => $linkedDcs,
            'business' => $business,
        ]);
    }

    $from = trim((string)($_GET['from'] ?? ''));
    $to = trim((string)($_GET['to'] ?? ''));
    $customerId = (int)($_GET['customer_id'] ?? 0);
    $status = trim((string)($_GET['status'] ?? ''));
    $b2bType = trim((string)($_GET['b2b_b2c'] ?? ''));

    $where = ['gi.plant_id = ?'];
    $params = [$plantId];

    if ($from !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $from)) {
        $where[] = 'gi.invoice_date >= ?';
        $params[] = $from;
    }
    if ($to !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $to)) {
        $where[] = 'gi.invoice_date <= ?';
        $params[] = $to;
    }
    if ($customerId > 0) {
        $where[] = 'gi.customer_id = ?';
        $params[] = $customerId;
    }
    if (in_array($status, ['ISSUED', 'CANCELLED'], true)) {
        $where[] = 'gi.status = ?';
        $params[] = $status;
    }
    if ($b2bType === 'B2B') {
        $where[] = "c.gstin IS NOT NULL AND TRIM(c.gstin) <> ''";
    } elseif ($b2bType === 'B2C') {
        $where[] = "(c.gstin IS NULL OR TRIM(c.gstin) = '')";
    }

    $listSql = "
        SELECT gi.*,
               c.customer_name, c.gstin AS customer_gstin, c.whatsapp_number AS customer_whatsapp, c.mobile AS customer_phone,
               (SELECT COUNT(*) FROM delivery_challans dc WHERE dc.invoice_id = gi.id) AS dc_count
        FROM gst_invoices gi
        INNER JOIN customers c ON c.id = gi.customer_id
        WHERE " . implode(' AND ', $where) . "
        ORDER BY gi.invoice_date DESC, gi.id DESC
        LIMIT 250
    ";
    $listStmt = $pdo->prepare($listSql);
    $listStmt->execute($params);
    $invoices = $listStmt->fetchAll();

    // Summary KPIs
    $monthStart = date('Y-m-01');
    $monthEnd = date('Y-m-t');
    $kpiStmt = $pdo->prepare("
        SELECT
            COALESCE(SUM(CASE WHEN status = 'ISSUED' AND invoice_date BETWEEN ? AND ? THEN grand_total ELSE 0 END), 0) AS month_invoiced,
            COALESCE(SUM(CASE WHEN status = 'ISSUED' AND invoice_date BETWEEN ? AND ? THEN (cgst_amount + sgst_amount + igst_amount) ELSE 0 END), 0) AS month_gst,
            SUM(CASE WHEN status = 'CANCELLED' THEN 1 ELSE 0 END) AS cancelled_count
        FROM gst_invoices
        WHERE plant_id = ?
    ");
    $kpiStmt->execute([$monthStart, $monthEnd, $monthStart, $monthEnd, $plantId]);
    $kpi = $kpiStmt->fetch() ?: ['month_invoiced' => 0, 'month_gst' => 0, 'cancelled_count' => 0];

    $unbilledStmt = $pdo->prepare("
        SELECT COUNT(*) AS cnt, COALESCE(SUM(total_amount), 0) AS val
        FROM delivery_challans
        WHERE plant_id = ? AND status = 'DISPATCHED' AND invoice_id IS NULL
    ");
    $unbilledStmt->execute([$plantId]);
    $unbilled = $unbilledStmt->fetch() ?: ['cnt' => 0, 'val' => 0];

    jsonResponse([
        'success' => true,
        'invoices' => $invoices,
        'kpis' => [
            'month_invoiced' => (float)$kpi['month_invoiced'],
            'month_gst' => (float)$kpi['month_gst'],
            'cancelled_count' => (int)$kpi['cancelled_count'],
            'unbilled_challans_count' => (int)$unbilled['cnt'],
            'unbilled_challans_value' => (float)$unbilled['val'],
        ],
    ]);
}

if ($method === 'POST') {
    $user = requirePermission('invoicing', 'create');
    $plantId = (int)$user['plant_id'];
    $bizId = (int)$user['business_id'];
    $userId = (int)$user['id'];
    $input = getJsonInput();

    $customerId = (int)($input['customer_id'] ?? 0);
    $invoiceDate = trim((string)($input['invoice_date'] ?? date('Y-m-d')));
    $dueDate = trim((string)($input['due_date'] ?? '')) ?: null;
    $invoiceType = trim((string)($input['invoice_type'] ?? 'CONSOLIDATED_DC'));
    $discountAmount = max(0.0, round((float)($input['discount_amount'] ?? 0), 2));
    $ewayBillNo = trim((string)($input['eway_bill_no'] ?? '')) ?: null;
    $ewayValidUntil = trim((string)($input['eway_valid_until'] ?? '')) ?: null;
    $notes = trim((string)($input['notes'] ?? '')) ?: null;
    $placeOfSupply = trim((string)($input['place_of_supply'] ?? '')) ?: null;

    if ($customerId <= 0) {
        jsonResponse(['success' => false, 'error' => 'Customer is required'], 422);
    }
    if (!in_array($invoiceType, ['CONSOLIDATED_DC', 'STANDALONE'], true)) {
        jsonResponse(['success' => false, 'error' => 'Invalid invoice_type'], 422);
    }

    // Verify customer & detect supply type
    $cStmt = $pdo->prepare('SELECT id, customer_name, gstin, SUBSTRING(gstin, 1, 2) AS state_code FROM customers WHERE id = ? AND plant_id = ? LIMIT 1');
    $cStmt->execute([$customerId, $plantId]);
    $customer = $cStmt->fetch();
    if (!$customer) {
        jsonResponse(['success' => false, 'error' => 'Customer not found'], 404);
    }

    $bizStmt = $pdo->prepare('SELECT state_code, gstin FROM businesses WHERE id = ? LIMIT 1');
    $bizStmt->execute([$bizId]);
    $biz = $bizStmt->fetch() ?: ['state_code' => '', 'gstin' => ''];
    $bizStateCode = trim((string)($biz['state_code'] ?? ''));
    if ($bizStateCode === '' && !empty($biz['gstin']) && strlen((string)$biz['gstin']) >= 2) {
        $bizStateCode = substr((string)$biz['gstin'], 0, 2);
    }

    $custGstin = strtoupper(trim((string)($customer['gstin'] ?? '')));
    $supplyType = 'INTRA_STATE';
    if ($custGstin !== '' && strlen($custGstin) >= 2 && $bizStateCode !== '') {
        $supplyType = (substr($custGstin, 0, 2) === $bizStateCode) ? 'INTRA_STATE' : 'INTER_STATE';
    }
    if (!empty($input['supply_type']) && in_array($input['supply_type'], ['INTRA_STATE', 'INTER_STATE'], true)) {
        $supplyType = (string)$input['supply_type'];
    }

    try {
        $pdo->beginTransaction();

        $invoiceNo = getNextDocumentNumber($pdo, $plantId, 'GST_INVOICE', 'INV-');
        $itemsToInsert = [];
        $billingFrom = null;
        $billingTo = null;
        $sumDcTotal = 0.0;
        $dcIds = [];

        if ($invoiceType === 'CONSOLIDATED_DC') {
            $rawDcIds = $input['dc_ids'] ?? [];
            if (!is_array($rawDcIds) || count($rawDcIds) === 0) {
                $pdo->rollBack();
                jsonResponse(['success' => false, 'error' => 'Select at least one unbilled Delivery Challan'], 422);
            }
            $dcIds = array_values(array_unique(array_filter(array_map('intval', $rawDcIds), fn($v) => $v > 0)));
            if (count($dcIds) === 0) {
                $pdo->rollBack();
                jsonResponse(['success' => false, 'error' => 'Invalid Delivery Challan IDs'], 422);
            }

            $placeholders = implode(',', array_fill(0, count($dcIds), '?'));
            $dcStmt = $pdo->prepare("
                SELECT dc.*, m.material_name, m.hsn_code
                FROM delivery_challans dc
                INNER JOIN materials m ON m.id = dc.material_id
                WHERE dc.plant_id = ? AND dc.customer_id = ? AND dc.id IN ($placeholders)
                FOR UPDATE
            ");
            $dcStmt->execute(array_merge([$plantId, $customerId], $dcIds));
            $dcs = $dcStmt->fetchAll();

            if (count($dcs) !== count($dcIds)) {
                $pdo->rollBack();
                jsonResponse(['success' => false, 'error' => 'One or more Delivery Challans not found for this customer'], 422);
            }

            foreach ($dcs as $dc) {
                if ($dc['status'] !== 'DISPATCHED' || !empty($dc['invoice_id'])) {
                    $pdo->rollBack();
                    jsonResponse(['success' => false, 'error' => "Challan {$dc['dc_no']} is already invoiced or not dispatched"], 422);
                }

                $dDate = substr((string)($dc['gross_time'] ?: $dc['tare_time']), 0, 10);
                if ($billingFrom === null || $dDate < $billingFrom) {
                    $billingFrom = $dDate;
                }
                if ($billingTo === null || $dDate > $billingTo) {
                    $billingTo = $dDate;
                }

                $qty = (float)$dc['billed_qty'];
                $rate = (float)$dc['rate_per_unit'];
                $taxable = round((float)$dc['subtotal'], 2);
                $gstRate = (float)$dc['gst_rate'];
                $gstAmt = round($taxable * ($gstRate / 100), 2);
                $cgst = $supplyType === 'INTRA_STATE' ? round($gstAmt / 2, 2) : 0.0;
                $sgst = $supplyType === 'INTRA_STATE' ? round($gstAmt - $cgst, 2) : 0.0;
                $igst = $supplyType === 'INTER_STATE' ? $gstAmt : 0.0;
                $lineTotal = round($taxable + $cgst + $sgst + $igst, 2);

                $sumDcTotal += (float)$dc['total_amount'];

                $itemsToInsert[] = [
                    'dc_id' => (int)$dc['id'],
                    'dc_no' => (string)$dc['dc_no'],
                    'material_id' => (int)$dc['material_id'],
                    'description' => (string)$dc['material_name'] . ' (DC: ' . $dc['dc_no'] . ', Veh: ' . $dc['vehicle_number'] . ')',
                    'hsn_code' => (string)($dc['hsn_code'] ?: '2517'),
                    'billing_unit' => (string)$dc['billing_unit'],
                    'qty' => $qty,
                    'rate' => $rate,
                    'taxable_amount' => $taxable,
                    'gst_rate' => $gstRate,
                    'cgst_amount' => $cgst,
                    'sgst_amount' => $sgst,
                    'igst_amount' => $igst,
                    'line_total' => $lineTotal,
                ];
            }
        } else {
            $rawItems = $input['items'] ?? [];
            if (!is_array($rawItems) || count($rawItems) === 0) {
                $pdo->rollBack();
                jsonResponse(['success' => false, 'error' => 'Add at least one line item'], 422);
            }

            foreach ($rawItems as $row) {
                $matId = (int)($row['material_id'] ?? 0);
                $qty = (float)($row['qty'] ?? 0);
                $rate = (float)($row['rate'] ?? 0);
                $gstRate = (float)($row['gst_rate'] ?? 5.0);
                $unit = trim((string)($row['billing_unit'] ?? 'MT'));
                $hsn = trim((string)($row['hsn_code'] ?? '2517')) ?: '2517';
                $desc = trim((string)($row['description'] ?? ''));

                if ($matId <= 0 || $qty <= 0 || $rate < 0) {
                    $pdo->rollBack();
                    jsonResponse(['success' => false, 'error' => 'Each item requires valid material, qty > 0, and rate >= 0'], 422);
                }
                if (!in_array($unit, ['MT', 'CFT', 'BRASS'], true)) {
                    $unit = 'MT';
                }

                if ($desc === '') {
                    $mStmt = $pdo->prepare('SELECT material_name FROM materials WHERE id = ? LIMIT 1');
                    $mStmt->execute([$matId]);
                    $desc = (string)($mStmt->fetchColumn() ?: 'Crushed Aggregate');
                }

                $taxable = round($qty * $rate, 2);
                $gstAmt = round($taxable * ($gstRate / 100), 2);
                $cgst = $supplyType === 'INTRA_STATE' ? round($gstAmt / 2, 2) : 0.0;
                $sgst = $supplyType === 'INTRA_STATE' ? round($gstAmt - $cgst, 2) : 0.0;
                $igst = $supplyType === 'INTER_STATE' ? $gstAmt : 0.0;
                $lineTotal = round($taxable + $cgst + $sgst + $igst, 2);

                $itemsToInsert[] = [
                    'dc_id' => null,
                    'dc_no' => null,
                    'material_id' => $matId,
                    'description' => $desc,
                    'hsn_code' => $hsn,
                    'billing_unit' => $unit,
                    'qty' => $qty,
                    'rate' => $rate,
                    'taxable_amount' => $taxable,
                    'gst_rate' => $gstRate,
                    'cgst_amount' => $cgst,
                    'sgst_amount' => $sgst,
                    'igst_amount' => $igst,
                    'line_total' => $lineTotal,
                ];
            }
        }

        $totalTaxable = 0.0;
        $totalCgst = 0.0;
        $totalSgst = 0.0;
        $totalIgst = 0.0;
        foreach ($itemsToInsert as $it) {
            $totalTaxable += $it['taxable_amount'];
            $totalCgst += $it['cgst_amount'];
            $totalSgst += $it['sgst_amount'];
            $totalIgst += $it['igst_amount'];
        }

        $rawGrand = ($totalTaxable + $totalCgst + $totalSgst + $totalIgst) - $discountAmount;
        if ($rawGrand < 0) {
            $rawGrand = 0.0;
        }
        $grandTotal = round($rawGrand, 0);
        $roundOff = round($grandTotal - $rawGrand, 2);

        $invIns = $pdo->prepare('
            INSERT INTO gst_invoices (
                plant_id, invoice_no, invoice_date, due_date, customer_id, invoice_type,
                supply_type, place_of_supply, billing_period_from, billing_period_to,
                taxable_value, cgst_amount, sgst_amount, igst_amount, discount_amount,
                round_off, grand_total, eway_bill_no, eway_valid_until, status, notes, created_by
            ) VALUES (
                ?, ?, ?, ?, ?, ?,
                ?, ?, ?, ?,
                ?, ?, ?, ?, ?,
                ?, ?, ?, ?, "ISSUED", ?, ?
            )
        ');
        $invIns->execute([
            $plantId, $invoiceNo, $invoiceDate, $dueDate, $customerId, $invoiceType,
            $supplyType, $placeOfSupply, $billingFrom, $billingTo,
            round($totalTaxable, 2), round($totalCgst, 2), round($totalSgst, 2), round($totalIgst, 2), $discountAmount,
            $roundOff, $grandTotal, $ewayBillNo, $ewayValidUntil, $notes, $userId,
        ]);
        $invoiceId = (int)$pdo->lastInsertId();

        $itemIns = $pdo->prepare('
            INSERT INTO gst_invoice_items (
                invoice_id, dc_id, dc_no, material_id, description, hsn_code,
                billing_unit, qty, rate, taxable_amount, gst_rate,
                cgst_amount, sgst_amount, igst_amount, line_total
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ');
        foreach ($itemsToInsert as $it) {
            $itemIns->execute([
                $invoiceId, $it['dc_id'], $it['dc_no'], $it['material_id'], $it['description'], $it['hsn_code'],
                $it['billing_unit'], $it['qty'], $it['rate'], $it['taxable_amount'], $it['gst_rate'],
                $it['cgst_amount'], $it['sgst_amount'], $it['igst_amount'], $it['line_total'],
            ]);
        }

        if ($invoiceType === 'CONSOLIDATED_DC' && count($dcIds) > 0) {
            $placeholders = implode(',', array_fill(0, count($dcIds), '?'));
            $dcUpd = $pdo->prepare("
                UPDATE delivery_challans
                SET status = 'INVOICED', invoice_id = ?
                WHERE plant_id = ? AND id IN ($placeholders)
            ");
            $dcUpd->execute(array_merge([$invoiceId, $plantId], $dcIds));

            // Prevent double-billing: only post difference if grand_total != sum of DC total_amount
            $diff = round($grandTotal - $sumDcTotal, 2);
            if (abs($diff) >= 0.01) {
                $adjType = $diff > 0 ? 'DEBIT_NOTE' : 'CREDIT_NOTE';
                $debitAmt = $diff > 0 ? $diff : 0.0;
                $creditAmt = $diff < 0 ? abs($diff) : 0.0;
                $adjStmt = $pdo->prepare('
                    INSERT INTO account_transactions (
                        plant_id, txn_date, customer_id, txn_type, payment_mode,
                        debit_amount, credit_amount, ref_no, ref_table, ref_id, remarks, created_by
                    ) VALUES (?, ?, ?, ?, "CREDIT", ?, ?, ?, "gst_invoices", ?, ?, ?)
                ');
                $adjStmt->execute([
                    $plantId, $invoiceDate, $customerId, $adjType,
                    $debitAmt, $creditAmt, $invoiceNo, $invoiceId,
                    "Invoice discount/round-off adjustment for {$invoiceNo}", $userId,
                ]);
            }
        } else {
            // Standalone invoice posts fresh BILL_SALE
            $billStmt = $pdo->prepare('
                INSERT INTO account_transactions (
                    plant_id, txn_date, customer_id, txn_type, payment_mode,
                    debit_amount, credit_amount, ref_no, ref_table, ref_id, remarks, created_by
                ) VALUES (?, ?, ?, "BILL_SALE", "CREDIT", ?, 0.00, ?, "gst_invoices", ?, ?, ?)
            ');
            $billStmt->execute([
                $plantId, $invoiceDate, $customerId, $grandTotal,
                $invoiceNo, $invoiceId, "Standalone GST Invoice {$invoiceNo}", $userId,
            ]);
        }

        $pdo->commit();
        jsonResponse([
            'success' => true,
            'id' => $invoiceId,
            'invoice_no' => $invoiceNo,
            'grand_total' => $grandTotal,
            'supply_type' => $supplyType,
        ], 201);
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        jsonResponse(['success' => false, 'error' => 'Failed to create GST invoice: ' . $e->getMessage()], 500);
    }
}

if ($method === 'PUT') {
    $user = requirePermission('invoicing', 'edit');
    $plantId = (int)$user['plant_id'];
    $input = getJsonInput();
    $id = (int)($input['id'] ?? 0);

    if ($id <= 0) {
        jsonResponse(['success' => false, 'error' => 'Invoice ID is required'], 422);
    }

    $ewayBillNo = trim((string)($input['eway_bill_no'] ?? '')) ?: null;
    $ewayValidUntil = trim((string)($input['eway_valid_until'] ?? '')) ?: null;
    $notes = trim((string)($input['notes'] ?? '')) ?: null;

    $upd = $pdo->prepare('
        UPDATE gst_invoices
        SET eway_bill_no = ?, eway_valid_until = ?, notes = ?
        WHERE id = ? AND plant_id = ? AND status = "ISSUED"
    ');
    $upd->execute([$ewayBillNo, $ewayValidUntil, $notes, $id, $plantId]);

    jsonResponse(['success' => true, 'message' => 'Invoice updated']);
}

if ($method === 'DELETE') {
    $user = requirePermission('invoicing', 'delete');
    $plantId = (int)$user['plant_id'];
    $userId = (int)$user['id'];
    $input = getJsonInput();

    $id = (int)($input['id'] ?? ($_GET['id'] ?? 0));
    $reason = trim((string)($input['cancel_reason'] ?? ''));

    if ($id <= 0 || $reason === '') {
        jsonResponse(['success' => false, 'error' => 'Invoice ID and cancel_reason are required'], 422);
    }

    try {
        $pdo->beginTransaction();

        $chk = $pdo->prepare('SELECT id, status FROM gst_invoices WHERE id = ? AND plant_id = ? LIMIT 1 FOR UPDATE');
        $chk->execute([$id, $plantId]);
        $inv = $chk->fetch();
        if (!$inv) {
            $pdo->rollBack();
            jsonResponse(['success' => false, 'error' => 'Invoice not found'], 404);
        }
        if ($inv['status'] === 'CANCELLED') {
            $pdo->rollBack();
            jsonResponse(['success' => false, 'error' => 'Invoice is already cancelled'], 422);
        }

        $updInv = $pdo->prepare('
            UPDATE gst_invoices
            SET status = "CANCELLED", cancel_reason = ?, cancelled_by = ?
            WHERE id = ? AND plant_id = ?
        ');
        $updInv->execute([$reason, $userId, $id, $plantId]);

        $revDc = $pdo->prepare('
            UPDATE delivery_challans
            SET status = "DISPATCHED", invoice_id = NULL
            WHERE invoice_id = ? AND plant_id = ?
        ');
        $revDc->execute([$id, $plantId]);

        $revAcc = $pdo->prepare('
            UPDATE account_transactions
            SET is_cancelled = 1
            WHERE plant_id = ? AND ref_table = "gst_invoices" AND ref_id = ?
        ');
        $revAcc->execute([$plantId, $id]);

        $pdo->commit();
        jsonResponse(['success' => true, 'message' => 'Invoice cancelled and linked challans reverted']);
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        jsonResponse(['success' => false, 'error' => 'Failed to cancel invoice: ' . $e->getMessage()], 500);
    }
}

jsonResponse(['success' => false, 'error' => 'Method not allowed'], 405);
