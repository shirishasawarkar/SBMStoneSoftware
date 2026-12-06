<?php
declare(strict_types=1);

require_once __DIR__ . '/../middleware/auth.php';
require_once __DIR__ . '/../helpers/audit.php';
require_once __DIR__ . '/../helpers/stock.php';

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

if ($method === 'GET') {
    $user = requirePermission('inventory', 'view');
    $pdo  = getDB();
    $plantId = (int)$user['plant_id'];
    $materialId = (int)($_GET['material_id'] ?? 0);

    if ($materialId > 0) {
        $stmt = $pdo->prepare('
            SELECT sl.*, m.material_name AS material_name, u.full_name AS created_by_name
            FROM stock_ledger sl
            INNER JOIN materials m ON m.id = sl.material_id
            LEFT JOIN users u ON u.id = sl.created_by
            WHERE sl.plant_id = ? AND sl.material_id = ?
            ORDER BY sl.id DESC
            LIMIT 200
        ');
        $stmt->execute([$plantId, $materialId]);
        jsonResponse(['success' => true, 'ledger' => $stmt->fetchAll()]);
    }

    $stmt = $pdo->prepare('
        SELECT m.id, m.material_name AS name, m.material_name, m.category, m.primary_unit AS unit, m.opening_stock,
               COALESCE(SUM(CASE WHEN sl.txn_type = "INWARD" THEN sl.qty_in ELSE 0 END), 0) AS inward_mt,
               COALESCE(SUM(CASE WHEN sl.txn_type = "PRODUCTION_IN" THEN sl.qty_in ELSE 0 END), 0) AS produced_mt,
               COALESCE(SUM(CASE WHEN sl.txn_type = "PRODUCTION_OUT" THEN sl.qty_out ELSE 0 END), 0) AS consumed_mt,
               COALESCE(SUM(CASE WHEN sl.txn_type = "DISPATCH" THEN sl.qty_out ELSE 0 END), 0) AS dispatched_mt,
               COALESCE(SUM(CASE WHEN sl.txn_type = "ADJUSTMENT" THEN (sl.qty_in - sl.qty_out) ELSE 0 END), 0) AS adjustment_mt,
               (m.opening_stock + COALESCE(SUM(sl.qty_in), 0) - COALESCE(SUM(sl.qty_out), 0)) AS closing_stock_mt
        FROM materials m
        LEFT JOIN stock_ledger sl ON sl.material_id = m.id AND sl.plant_id = m.plant_id
        WHERE m.plant_id = ? AND m.is_active = 1
        GROUP BY m.id
        ORDER BY m.id ASC
    ');
    $stmt->execute([$plantId]);
    $materials = $stmt->fetchAll();

    jsonResponse(['success' => true, 'materials' => $materials]);
}

if ($method === 'POST') {
    $user = requirePermission('inventory', 'approve');
    $pdo  = getDB();
    $plantId = (int)$user['plant_id'];
    $userId  = (int)$user['id'];
    $data = getJsonBody();

    $materialId      = (int)($data['material_id'] ?? 0);
    $physicalStockMt = round((float)($data['physical_stock_mt'] ?? 0), 3);
    $adjustmentDate  = trim((string)($data['adjustment_date'] ?? date('Y-m-d')));
    $reason          = trim((string)($data['reason'] ?? ''));

    if ($materialId <= 0 || $reason === '') {
        jsonResponse(['success' => false, 'error' => 'Material and audit reason are required.'], 400);
    }

    try {
        $pdo->beginTransaction();

        $systemStockMt = getMaterialStockBalance($pdo, $plantId, $materialId, true);
        $varianceMt    = round($physicalStockMt - $systemStockMt, 3);

        $ins = $pdo->prepare('
            INSERT INTO stock_adjustments
                (plant_id, adjustment_date, material_id, system_stock_mt, physical_stock_mt, variance_mt, reason, approved_by)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)
        ');
        $ins->execute([
            $plantId, $adjustmentDate, $materialId, $systemStockMt, $physicalStockMt, $varianceMt, $reason, $userId,
        ]);
        $adjId = (int)$pdo->lastInsertId();

        if ($varianceMt > 0) {
            appendStockLedger($pdo, $plantId, $materialId, 'ADJUSTMENT', 'stock_adjustments', $adjId, $varianceMt, 0.0, $userId);
        } elseif ($varianceMt < 0) {
            appendStockLedger($pdo, $plantId, $materialId, 'ADJUSTMENT', 'stock_adjustments', $adjId, 0.0, abs($varianceMt), $userId);
        }

        logAuditEvent(
            $pdo, $plantId, $userId, 'inventory', 'stock_adjustments', $adjId, 'OVERRIDE',
            "Physical stock audit: System {$systemStockMt} MT -> Physical {$physicalStockMt} MT (Variance: {$varianceMt} MT)",
            ['system_stock_mt' => $systemStockMt],
            ['physical_stock_mt' => $physicalStockMt, 'variance_mt' => $varianceMt],
            $reason
        );

        $pdo->commit();
        jsonResponse([
            'success'         => true,
            'id'              => $adjId,
            'system_stock_mt' => $systemStockMt,
            'variance_mt'     => $varianceMt,
            'message'         => 'Physical stock adjustment posted.',
        ], 201);
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        jsonResponse(['success' => false, 'error' => 'Failed to post adjustment: ' . $e->getMessage()], 500);
    }
}

jsonResponse(['success' => false, 'error' => 'Method not allowed'], 405);
