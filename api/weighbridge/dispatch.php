<?php
declare(strict_types=1);

require_once __DIR__ . '/_wb_helpers.php';

$method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
$pdo = getDB();

if ($method === 'GET') {
    $user = requirePermission('dispatch', 'view');
    $plantId = resolvePlantId($pdo, $user);
    $business = getBusinessProfile($pdo, (int) $user['business_id']);

    $date = trim((string) ($_GET['date'] ?? ''));
    $customerId = (int) ($_GET['customer_id'] ?? 0);
    $materialId = (int) ($_GET['material_id'] ?? 0);
    $status = strtoupper(trim((string) ($_GET['status'] ?? '')));

    $where = 'd.plant_id = ?';
    $params = [$plantId];
    if ($date !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
        $where .= ' AND DATE(d.tare_time) = ?';
        $params[] = $date;
    }
    if ($customerId > 0) {
        $where .= ' AND d.customer_id = ?';
        $params[] = $customerId;
    }
    if ($materialId > 0) {
        $where .= ' AND d.material_id = ?';
        $params[] = $materialId;
    }
    if (in_array($status, ['PENDING_GROSS', 'DISPATCHED', 'INVOICED', 'CANCELLED'], true)) {
        $where .= ' AND d.status = ?';
        $params[] = $status;
    }

    $stmt = $pdo->prepare("
        SELECT d.*, c.customer_name, c.mobile AS customer_mobile, c.whatsapp_number,
               cs.site_name, m.material_name, u.full_name AS created_by_name
        FROM delivery_challans d
        INNER JOIN customers c ON c.id = d.customer_id
        LEFT JOIN customer_sites cs ON cs.id = d.site_id
        INNER JOIN materials m ON m.id = d.material_id
        LEFT JOIN users u ON u.id = d.created_by
        WHERE {$where}
        ORDER BY d.id DESC
        LIMIT 100
    ");
    $stmt->execute($params);
    $challans = $stmt->fetchAll();

    $pendStmt = $pdo->prepare("
        SELECT d.*, c.customer_name, cs.site_name, m.material_name
        FROM delivery_challans d
        INNER JOIN customers c ON c.id = d.customer_id
        LEFT JOIN customer_sites cs ON cs.id = d.site_id
        INNER JOIN materials m ON m.id = d.material_id
        WHERE d.plant_id = ? AND d.status = 'PENDING_GROSS'
        ORDER BY d.id DESC
    ");
    $pendStmt->execute([$plantId]);

    jsonResponse([
        'success'          => true,
        'challans'         => $challans,
        'pending_challans' => $pendStmt->fetchAll(),
        'business'         => $business,
    ]);
}

if ($method === 'POST') {
    $user = requirePermission('dispatch', 'create');
    $plantId = resolvePlantId($pdo, $user);
    $input = getJsonInput();

    $customerId = (int) ($input['customer_id'] ?? 0);
    $siteId = !empty($input['site_id']) ? (int) $input['site_id'] : null;
    $vehicleId = !empty($input['vehicle_id']) ? (int) $input['vehicle_id'] : null;
    $vehicleNo = strtoupper(preg_replace('/\s+/', '', (string) ($input['vehicle_number'] ?? '')) ?? '');
    $driverName = trim((string) ($input['driver_name'] ?? '')) ?: null;
    $driverMobile = preg_replace('/\D+/', '', (string) ($input['driver_mobile'] ?? '')) ?: null;
    $materialId = (int) ($input['material_id'] ?? 0);
    $saleType = strtoupper(trim((string) ($input['sale_type'] ?? 'CREDIT')));
    if (!in_array($saleType, ['CASH', 'CREDIT'], true)) {
        $saleType = 'CREDIT';
    }
    $tareMt = round((float) ($input['tare_weight_mt'] ?? 0), 3);
    $useSavedTare = !empty($input['use_saved_tare']);
    $tarePhoto = trim((string) ($input['tare_photo_path'] ?? '')) ?: null;
    $royaltyPassNo = trim((string) ($input['royalty_pass_no'] ?? '')) ?: null;
    $remarks = trim((string) ($input['remarks'] ?? '')) ?: null;
    $creditOverride = !empty($input['credit_override']);
    $isManual = !empty($input['is_manual_weight']);
    if ($isManual && (int) $user['role_id'] !== 1 && (int) $user['role_id'] !== 2 && !($user['permissions']['dispatch']['approve'] ?? false)) {
        jsonResponse(['success' => false, 'error' => 'Forbidden: Manual weight entry requires approval permission.'], 403);
    }

    if ($useSavedTare && $tareMt <= 0 && $vehicleNo !== '') {
        $vt = $pdo->prepare('SELECT id, tare_weight_mt FROM vehicles WHERE plant_id = ? AND registration_no = ? AND is_active = 1 LIMIT 1');
        $vt->execute([$plantId, $vehicleNo]);
        $vRow = $vt->fetch();
        if ($vRow && (float) $vRow['tare_weight_mt'] > 0) {
            $tareMt = round((float) $vRow['tare_weight_mt'], 3);
            $vehicleId = $vehicleId ?? (int) $vRow['id'];
        }
    }

    if ($customerId <= 0 || $vehicleNo === '' || $materialId <= 0 || $tareMt <= 0) {
        jsonResponse(['success' => false, 'error' => 'Customer, vehicle number, material, and tare weight (> 0) are required.'], 422);
    }

    // Load customer + credit limit check
    $cStmt = $pdo->prepare('SELECT id, customer_name, credit_limit FROM customers WHERE id = ? AND plant_id = ? AND is_active = 1 LIMIT 1');
    $cStmt->execute([$customerId, $plantId]);
    $customer = $cStmt->fetch();
    if (!$customer) {
        jsonResponse(['success' => false, 'error' => 'Customer not found.'], 404);
    }

    $creditOverrideBy = null;
    $creditLimit = round((float) $customer['credit_limit'], 2);
    if ($saleType === 'CREDIT' && $creditLimit > 0) {
        $bal = getCustomerBalanceSnapshot($pdo, $plantId, $customerId);
        if ($bal['net_balance'] > $creditLimit) {
            if (!$creditOverride) {
                jsonResponse([
                    'success'           => false,
                    'code'              => 'CREDIT_LIMIT_EXCEEDED',
                    'requires_override' => true,
                    'current_due'       => $bal['net_balance'],
                    'credit_limit'      => $creditLimit,
                    'error'             => "Credit limit exceeded: {$customer['customer_name']} owes ₹" . number_format($bal['net_balance'], 2) . " (Limit: ₹" . number_format($creditLimit, 2) . "). Owner/Manager override required.",
                ], 409);
            }
            if ((int) $user['role_id'] !== 1 && (int) $user['role_id'] !== 2 && !($user['permissions']['dispatch']['approve'] ?? false)) {
                jsonResponse(['success' => false, 'error' => 'Forbidden: Only Owner or Plant Manager can approve credit limit override.'], 403);
            }
            $creditOverrideBy = (int) $user['id'];
        }
    }

    // Load material GST & default unit
    $mStmt = $pdo->prepare('SELECT id, gst_rate, primary_unit FROM materials WHERE id = ? AND plant_id = ? LIMIT 1');
    $mStmt->execute([$materialId, $plantId]);
    $material = $mStmt->fetch();
    if (!$material) {
        jsonResponse(['success' => false, 'error' => 'Material not found.'], 404);
    }

    // Auto-lookup rate card (site override -> customer default)
    $rcRow = null;
    if ($siteId !== null && $siteId > 0) {
        $rcStmt = $pdo->prepare('
            SELECT * FROM rate_cards
            WHERE plant_id = ? AND customer_id = ? AND site_id = ? AND material_id = ? AND is_active = 1 AND effective_from <= CURDATE()
            ORDER BY effective_from DESC, id DESC LIMIT 1
        ');
        $rcStmt->execute([$plantId, $customerId, $siteId, $materialId]);
        $rcRow = $rcStmt->fetch() ?: null;
    }
    if ($rcRow === null) {
        $rcDef = $pdo->prepare('
            SELECT * FROM rate_cards
            WHERE plant_id = ? AND customer_id = ? AND site_id IS NULL AND material_id = ? AND is_active = 1 AND effective_from <= CURDATE()
            ORDER BY effective_from DESC, id DESC LIMIT 1
        ');
        $rcDef->execute([$plantId, $customerId, $materialId]);
        $rcRow = $rcDef->fetch() ?: null;
    }

    $billingUnit = strtoupper(trim((string) ($input['billing_unit'] ?? ($rcRow['billing_unit'] ?? $material['primary_unit']))));
    if (!in_array($billingUnit, ['MT', 'CFT', 'BRASS'], true)) {
        $billingUnit = 'MT';
    }
    $matRate = isset($input['material_rate']) && $input['material_rate'] !== ''
        ? round((float) $input['material_rate'], 2)
        : ($rcRow ? round((float) $rcRow['material_rate'], 2) : 0.0);
    $transRate = isset($input['transport_rate']) && $input['transport_rate'] !== ''
        ? round((float) $input['transport_rate'], 2)
        : ($rcRow ? round((float) $rcRow['transport_rate'], 2) : 0.0);
    $royRate = isset($input['royalty_rate']) && $input['royalty_rate'] !== ''
        ? round((float) $input['royalty_rate'], 2)
        : ($rcRow ? round((float) $rcRow['royalty_rate'], 2) : 0.0);
    $gstRate = isset($input['gst_rate']) && $input['gst_rate'] !== ''
        ? round((float) $input['gst_rate'], 2)
        : round((float) $material['gst_rate'], 2);

    try {
        $pdo->beginTransaction();

        $dcNo = nextWeighbridgeDocNo($pdo, $plantId, 'DC', 'DC-26-', 'delivery_challans', 'dc_no');

        $ins = $pdo->prepare("
            INSERT INTO delivery_challans
                (plant_id, dc_no, customer_id, site_id, vehicle_id, vehicle_number, driver_name, driver_mobile,
                 material_id, sale_type, tare_weight_mt, billing_unit, material_rate, transport_rate, royalty_rate,
                 gst_rate, royalty_pass_no, tare_time, tare_photo_path, status, credit_override_by, remarks, created_by)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), ?, 'PENDING_GROSS', ?, ?, ?)
        ");
        $ins->execute([
            $plantId, $dcNo, $customerId, $siteId, $vehicleId, $vehicleNo, $driverName, $driverMobile,
            $materialId, $saleType, $tareMt, $billingUnit, $matRate, $transRate, $royRate,
            $gstRate, $royaltyPassNo, $tarePhoto, $creditOverrideBy, $remarks, (int) $user['id'],
        ]);
        $dcId = (int) $pdo->lastInsertId();

        if ($creditOverrideBy !== null) {
            recordWbAudit($pdo, $plantId, 'DISPATCH', $dcId, 'CREDIT_OVERRIDE', ['credit_limit' => $creditLimit], ['credit_override_by' => $creditOverrideBy], 'Credit limit override approved', (int) $user['id']);
        }
        if ($rcRow && abs($matRate - (float) $rcRow['material_rate']) > 0.01) {
            recordWbAudit($pdo, $plantId, 'DISPATCH', $dcId, 'RATE_OVERRIDE', ['material_rate' => (float) $rcRow['material_rate']], ['material_rate' => $matRate], 'Manual rate override', (int) $user['id']);
        }
        if ($isManual) {
            recordWbAudit($pdo, $plantId, 'DISPATCH', $dcId, 'MANUAL_WEIGHT', null, ['tare_weight_mt' => $tareMt], 'Manual 1st tare weighment', (int) $user['id']);
        }

        $pdo->commit();

        jsonResponse([
            'success' => true,
            'message' => "Delivery Challan {$dcNo} created (Pending Gross).",
            'dc_id'   => $dcId,
            'dc_no'   => $dcNo,
        ], 201);
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        jsonResponse(['success' => false, 'error' => 'Failed to create delivery challan: ' . $e->getMessage()], 500);
    }
}

if ($method === 'PUT') {
    $user = requirePermission('dispatch', 'edit');
    $plantId = resolvePlantId($pdo, $user);
    $input = getJsonInput();

    $dcId = (int) ($input['id'] ?? 0);
    $grossMt = round((float) ($input['gross_weight_mt'] ?? 0), 3);
    $grossPhoto = trim((string) ($input['gross_photo_path'] ?? '')) ?: null;
    $cashCollected = !empty($input['cash_collected']);
    $isManual = !empty($input['is_manual_weight']);
    if ($isManual && (int) $user['role_id'] !== 1 && (int) $user['role_id'] !== 2 && !($user['permissions']['dispatch']['approve'] ?? false)) {
        jsonResponse(['success' => false, 'error' => 'Forbidden: Manual weight entry requires approval permission.'], 403);
    }

    if ($dcId <= 0 || $grossMt <= 0) {
        jsonResponse(['success' => false, 'error' => 'Challan id and positive gross weight are required.'], 422);
    }

    try {
        $pdo->beginTransaction();

        $dStmt = $pdo->prepare('
            SELECT d.*, m.material_name, m.conversion_factor, c.customer_name, c.mobile AS customer_mobile, c.whatsapp_number
            FROM delivery_challans d
            INNER JOIN materials m ON m.id = d.material_id
            INNER JOIN customers c ON c.id = d.customer_id
            WHERE d.id = ? AND d.plant_id = ?
            LIMIT 1
            FOR UPDATE
        ');
        $dStmt->execute([$dcId, $plantId]);
        $dc = $dStmt->fetch();
        if (!$dc) {
            $pdo->rollBack();
            jsonResponse(['success' => false, 'error' => 'Delivery challan not found.'], 404);
        }
        if ($dc['status'] !== 'PENDING_GROSS') {
            $pdo->rollBack();
            jsonResponse(['success' => false, 'error' => 'Delivery challan is already dispatched or cancelled.'], 422);
        }

        $tareMt = round((float) $dc['tare_weight_mt'], 3);
        if ($grossMt <= $tareMt) {
            $pdo->rollBack();
            jsonResponse(['success' => false, 'error' => 'Gross weight must be greater than tare weight.'], 422);
        }
        $netMt = round($grossMt - $tareMt, 3);

        $conv = max(0.0001, (float) $dc['conversion_factor']);
        $billedQty = ($dc['billing_unit'] === 'MT') ? $netMt : round($netMt * $conv, 3);

        $unitTotalRate = (float) $dc['material_rate'] + (float) $dc['transport_rate'] + (float) $dc['royalty_rate'];
        $subtotal = round($billedQty * $unitTotalRate, 2);
        $gstAmount = round($subtotal * ((float) $dc['gst_rate']) / 100.0, 2);
        $totalAmount = round($subtotal + $gstAmount, 2);

        $upd = $pdo->prepare("
            UPDATE delivery_challans
            SET gross_weight_mt = ?, net_weight_mt = ?, billed_qty = ?,
                subtotal = ?, gst_amount = ?, total_amount = ?,
                gross_time = NOW(), gross_photo_path = ?, status = 'DISPATCHED'
            WHERE id = ? AND plant_id = ?
        ");
        $upd->execute([$grossMt, $netMt, $billedQty, $subtotal, $gstAmount, $totalAmount, $grossPhoto, $dcId, $plantId]);

        // 1. Deduct from stock_ledger
        $newStockBal = appendStockLedger(
            $pdo,
            $plantId,
            (int) $dc['material_id'],
            'DISPATCH',
            'delivery_challans',
            $dcId,
            0.0,
            $netMt,
            (int) $user['id']
        );

        // 2. Auto-post BILL_SALE to account_transactions
        if ($totalAmount > 0) {
            $pdo->prepare("
                INSERT INTO account_transactions
                    (plant_id, customer_id, txn_date, txn_type, voucher_no, ref_no, debit_amount, credit_amount,
                     payment_mode, cheque_status, remarks, is_cancelled, created_by)
                VALUES (?, ?, CURDATE(), 'BILL_SALE', ?, ?, ?, 0.00, 'NA', 'NA', ?, 0, ?)
            ")->execute([
                $plantId,
                (int) $dc['customer_id'],
                $dc['dc_no'],
                $dc['dc_no'],
                $totalAmount,
                "{$dc['material_name']} {$netMt} MT ({$dc['vehicle_number']})",
                (int) $user['id'],
            ]);

            if ($dc['sale_type'] === 'CASH' && $cashCollected) {
                $rcpNo = nextVoucherNumber($pdo, $plantId, 'PAYMENT_RECEIPT');
                $pdo->prepare("
                    INSERT INTO account_transactions
                        (plant_id, customer_id, txn_date, txn_type, voucher_no, ref_no, debit_amount, credit_amount,
                         payment_mode, cheque_status, remarks, is_cancelled, created_by)
                    VALUES (?, ?, CURDATE(), 'PAYMENT_RECEIPT', ?, ?, 0.00, ?, 'CASH', 'NA', ?, 0, ?)
                ")->execute([
                    $plantId,
                    (int) $dc['customer_id'],
                    $rcpNo,
                    $dc['dc_no'],
                    $totalAmount,
                    "Cash collected against {$dc['dc_no']}",
                    (int) $user['id'],
                ]);
            }
        }

        if ($isManual) {
            recordWbAudit($pdo, $plantId, 'DISPATCH', $dcId, 'MANUAL_WEIGHT', null, ['gross_weight_mt' => $grossMt, 'net_weight_mt' => $netMt], 'Manual 2nd gross weighment', (int) $user['id']);
        }

        $pdo->commit();

        $outStmt = $pdo->prepare('
            SELECT d.*, c.customer_name, c.mobile AS customer_mobile, c.whatsapp_number, cs.site_name, m.material_name
            FROM delivery_challans d
            INNER JOIN customers c ON c.id = d.customer_id
            LEFT JOIN customer_sites cs ON cs.id = d.site_id
            INNER JOIN materials m ON m.id = d.material_id
            WHERE d.id = ? LIMIT 1
        ');
        $outStmt->execute([$dcId]);

        jsonResponse([
            'success'           => true,
            'message'           => "DC {$dc['dc_no']} dispatched. Net: {$netMt} MT · Total: ₹" . number_format($totalAmount, 2),
            'challan'           => $outStmt->fetch(),
            'new_stock_balance' => $newStockBal,
        ]);
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        jsonResponse(['success' => false, 'error' => 'Failed to dispatch challan: ' . $e->getMessage()], 500);
    }
}

if ($method === 'DELETE') {
    $user = requirePermission('dispatch', 'delete');
    $plantId = resolvePlantId($pdo, $user);
    $input = getJsonInput();

    $dcId = (int) ($input['id'] ?? $_GET['id'] ?? 0);
    $reason = trim((string) ($input['cancel_reason'] ?? ''));
    if ($dcId <= 0 || $reason === '') {
        jsonResponse(['success' => false, 'error' => 'Challan id and cancel_reason are required.'], 422);
    }

    try {
        $pdo->beginTransaction();

        $dStmt = $pdo->prepare('SELECT * FROM delivery_challans WHERE id = ? AND plant_id = ? LIMIT 1 FOR UPDATE');
        $dStmt->execute([$dcId, $plantId]);
        $dc = $dStmt->fetch();
        if (!$dc || $dc['status'] === 'CANCELLED') {
            $pdo->rollBack();
            jsonResponse(['success' => false, 'error' => 'Delivery challan not found or already cancelled.'], 404);
        }

        $wasDispatched = in_array($dc['status'], ['DISPATCHED', 'INVOICED'], true);
        $pdo->prepare("UPDATE delivery_challans SET status = 'CANCELLED', cancelled_by = ?, cancel_reason = ? WHERE id = ?")
            ->execute([(int) $user['id'], $reason, $dcId]);

        if ($wasDispatched && (float) $dc['net_weight_mt'] > 0) {
            appendStockLedger(
                $pdo,
                $plantId,
                (int) $dc['material_id'],
                'ADJUSTMENT',
                'delivery_challans',
                $dcId,
                (float) $dc['net_weight_mt'],
                0.0,
                (int) $user['id']
            );
            $pdo->prepare('UPDATE account_transactions SET is_cancelled = 1 WHERE plant_id = ? AND ref_no = ?')
                ->execute([$plantId, $dc['dc_no']]);
        }

        recordWbAudit($pdo, $plantId, 'DISPATCH', $dcId, 'CANCELLED', ['status' => $dc['status']], ['status' => 'CANCELLED'], $reason, (int) $user['id']);

        $pdo->commit();
        jsonResponse(['success' => true, 'message' => "DC {$dc['dc_no']} cancelled."]);
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        jsonResponse(['success' => false, 'error' => 'Failed to cancel challan: ' . $e->getMessage()], 500);
    }
}

jsonResponse(['success' => false, 'error' => 'Method not allowed'], 405);
