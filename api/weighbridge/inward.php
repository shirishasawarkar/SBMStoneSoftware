<?php
declare(strict_types=1);

require_once __DIR__ . '/_wb_helpers.php';

$method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
$pdo = getDB();

if ($method === 'GET') {
    $user = requirePermission('weighbridge', 'view');
    $plantId = resolvePlantId($pdo, $user);

    $date = trim((string) ($_GET['date'] ?? ''));
    $supplierId = (int) ($_GET['supplier_id'] ?? 0);
    $status = strtoupper(trim((string) ($_GET['status'] ?? '')));

    $where = 'i.plant_id = ?';
    $params = [$plantId];
    if ($date !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
        $where .= ' AND DATE(i.gross_time) = ?';
        $params[] = $date;
    }
    if ($supplierId > 0) {
        $where .= ' AND i.supplier_id = ?';
        $params[] = $supplierId;
    }
    if (in_array($status, ['PENDING_TARE', 'COMPLETED', 'CANCELLED'], true)) {
        $where .= ' AND i.status = ?';
        $params[] = $status;
    }

    $stmt = $pdo->prepare("
        SELECT i.*, s.supplier_name, m.material_name, u.full_name AS created_by_name
        FROM inward_slips i
        INNER JOIN suppliers s ON s.id = i.supplier_id
        INNER JOIN materials m ON m.id = i.material_id
        LEFT JOIN users u ON u.id = i.created_by
        WHERE {$where}
        ORDER BY i.id DESC
        LIMIT 100
    ");
    $stmt->execute($params);
    $slips = $stmt->fetchAll();

    $pendStmt = $pdo->prepare("
        SELECT i.*, s.supplier_name, m.material_name
        FROM inward_slips i
        INNER JOIN suppliers s ON s.id = i.supplier_id
        INNER JOIN materials m ON m.id = i.material_id
        WHERE i.plant_id = ? AND i.status = 'PENDING_TARE'
        ORDER BY i.id DESC
    ");
    $pendStmt->execute([$plantId]);

    jsonResponse([
        'success'       => true,
        'slips'         => $slips,
        'pending_slips' => $pendStmt->fetchAll(),
    ]);
}

if ($method === 'POST') {
    $user = requirePermission('weighbridge', 'create');
    $plantId = resolvePlantId($pdo, $user);
    $input = getJsonInput();

    $supplierId = (int) ($input['supplier_id'] ?? 0);
    $vehicleId = !empty($input['vehicle_id']) ? (int) $input['vehicle_id'] : null;
    $vehicleNo = strtoupper(preg_replace('/\s+/', '', (string) ($input['vehicle_number'] ?? '')) ?? '');
    $driverName = trim((string) ($input['driver_name'] ?? '')) ?: null;
    $materialId = (int) ($input['material_id'] ?? 0);
    $grossMt = round((float) ($input['gross_weight_mt'] ?? 0), 3);
    $grossPhoto = trim((string) ($input['gross_photo_path'] ?? '')) ?: null;
    $remarks = trim((string) ($input['remarks'] ?? '')) ?: null;
    $isManual = !empty($input['is_manual_weight']);
    if ($isManual && (int) $user['role_id'] !== 1 && (int) $user['role_id'] !== 2 && !($user['permissions']['weighbridge']['approve'] ?? false)) {
        jsonResponse(['success' => false, 'error' => 'Forbidden: Manual weight entry requires approval permission.'], 403);
    }

    if ($supplierId <= 0 || $vehicleNo === '' || $materialId <= 0 || $grossMt <= 0) {
        jsonResponse(['success' => false, 'error' => 'Supplier, vehicle number, material, and gross weight (> 0) are required.'], 422);
    }

    try {
        $pdo->beginTransaction();

        $slipNo = nextWeighbridgeDocNo($pdo, $plantId, 'INWARD_SLIP', 'INW-26-', 'inward_slips', 'slip_no');

        $ins = $pdo->prepare("
            INSERT INTO inward_slips
                (plant_id, slip_no, supplier_id, vehicle_id, vehicle_number, driver_name, material_id,
                 gross_weight_mt, gross_time, gross_photo_path, status, remarks, created_by)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW(), ?, 'PENDING_TARE', ?, ?)
        ");
        $ins->execute([
            $plantId, $slipNo, $supplierId, $vehicleId, $vehicleNo, $driverName,
            $materialId, $grossMt, $grossPhoto, $remarks, (int) $user['id'],
        ]);
        $slipId = (int) $pdo->lastInsertId();

        if ($isManual) {
            recordWbAudit($pdo, $plantId, 'INWARD', $slipId, 'MANUAL_WEIGHT', null, ['gross_weight_mt' => $grossMt], 'Manual 1st weighment', (int) $user['id']);
        }

        $pdo->commit();

        jsonResponse([
            'success' => true,
            'message' => "Inward slip {$slipNo} created (Pending Tare).",
            'slip_id' => $slipId,
            'slip_no' => $slipNo,
        ], 201);
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        jsonResponse(['success' => false, 'error' => 'Failed to create inward slip: ' . $e->getMessage()], 500);
    }
}

if ($method === 'PUT') {
    $user = requirePermission('weighbridge', 'edit');
    $plantId = resolvePlantId($pdo, $user);
    $input = getJsonInput();

    $slipId = (int) ($input['id'] ?? 0);
    $tareMt = round((float) ($input['tare_weight_mt'] ?? 0), 3);
    $tarePhoto = trim((string) ($input['tare_photo_path'] ?? '')) ?: null;
    $isManual = !empty($input['is_manual_weight']);
    if ($isManual && (int) $user['role_id'] !== 1 && (int) $user['role_id'] !== 2 && !($user['permissions']['weighbridge']['approve'] ?? false)) {
        jsonResponse(['success' => false, 'error' => 'Forbidden: Manual weight entry requires approval permission.'], 403);
    }

    if ($slipId <= 0 || $tareMt <= 0) {
        jsonResponse(['success' => false, 'error' => 'Slip id and positive tare weight are required.'], 422);
    }

    try {
        $pdo->beginTransaction();

        $sStmt = $pdo->prepare("SELECT * FROM inward_slips WHERE id = ? AND plant_id = ? LIMIT 1 FOR UPDATE");
        $sStmt->execute([$slipId, $plantId]);
        $slip = $sStmt->fetch();
        if (!$slip) {
            $pdo->rollBack();
            jsonResponse(['success' => false, 'error' => 'Inward slip not found.'], 404);
        }
        if ($slip['status'] !== 'PENDING_TARE') {
            $pdo->rollBack();
            jsonResponse(['success' => false, 'error' => 'Inward slip is already completed or cancelled.'], 422);
        }

        $grossMt = round((float) $slip['gross_weight_mt'], 3);
        if ($grossMt <= $tareMt) {
            $pdo->rollBack();
            jsonResponse(['success' => false, 'error' => 'Gross weight must be greater than tare weight.'], 422);
        }
        $netMt = round($grossMt - $tareMt, 3);

        $upd = $pdo->prepare("
            UPDATE inward_slips
            SET tare_weight_mt = ?, net_weight_mt = ?, tare_time = NOW(), tare_photo_path = ?, status = 'COMPLETED'
            WHERE id = ? AND plant_id = ?
        ");
        $upd->execute([$tareMt, $netMt, $tarePhoto, $slipId, $plantId]);

        $newStockBal = appendStockLedger(
            $pdo,
            $plantId,
            (int) $slip['material_id'],
            'INWARD',
            'inward_slips',
            $slipId,
            $netMt,
            0.0,
            (int) $user['id']
        );

        if ($isManual) {
            recordWbAudit($pdo, $plantId, 'INWARD', $slipId, 'MANUAL_WEIGHT', null, ['tare_weight_mt' => $tareMt, 'net_weight_mt' => $netMt], 'Manual 2nd weighment', (int) $user['id']);
        }

        $pdo->commit();

        jsonResponse([
            'success'           => true,
            'message'           => "Inward slip {$slip['slip_no']} completed. Net: {$netMt} MT.",
            'slip_no'           => $slip['slip_no'],
            'net_weight_mt'     => $netMt,
            'new_stock_balance' => $newStockBal,
        ]);
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        jsonResponse(['success' => false, 'error' => 'Failed to complete inward slip: ' . $e->getMessage()], 500);
    }
}

if ($method === 'DELETE') {
    $user = requirePermission('weighbridge', 'delete');
    $plantId = resolvePlantId($pdo, $user);
    $input = getJsonInput();

    $slipId = (int) ($input['id'] ?? $_GET['id'] ?? 0);
    $reason = trim((string) ($input['cancel_reason'] ?? ''));
    if ($slipId <= 0 || $reason === '') {
        jsonResponse(['success' => false, 'error' => 'Slip id and cancel_reason are required.'], 422);
    }

    try {
        $pdo->beginTransaction();

        $sStmt = $pdo->prepare("SELECT * FROM inward_slips WHERE id = ? AND plant_id = ? LIMIT 1 FOR UPDATE");
        $sStmt->execute([$slipId, $plantId]);
        $slip = $sStmt->fetch();
        if (!$slip || $slip['status'] === 'CANCELLED') {
            $pdo->rollBack();
            jsonResponse(['success' => false, 'error' => 'Inward slip not found or already cancelled.'], 404);
        }

        $wasCompleted = ($slip['status'] === 'COMPLETED');
        $pdo->prepare("UPDATE inward_slips SET status = 'CANCELLED', cancelled_by = ?, cancel_reason = ? WHERE id = ?")
            ->execute([(int) $user['id'], $reason, $slipId]);

        if ($wasCompleted && (float) $slip['net_weight_mt'] > 0) {
            appendStockLedger(
                $pdo,
                $plantId,
                (int) $slip['material_id'],
                'ADJUSTMENT',
                'inward_slips',
                $slipId,
                0.0,
                (float) $slip['net_weight_mt'],
                (int) $user['id']
            );
        }

        recordWbAudit($pdo, $plantId, 'INWARD', $slipId, 'CANCELLED', ['status' => $slip['status']], ['status' => 'CANCELLED'], $reason, (int) $user['id']);

        $pdo->commit();
        jsonResponse(['success' => true, 'message' => "Inward slip {$slip['slip_no']} cancelled."]);
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        jsonResponse(['success' => false, 'error' => 'Failed to cancel inward slip: ' . $e->getMessage()], 500);
    }
}

jsonResponse(['success' => false, 'error' => 'Method not allowed'], 405);
