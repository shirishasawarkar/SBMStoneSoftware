<?php
declare(strict_types=1);

require_once __DIR__ . '/../middleware/auth.php';

$user    = requireAuth();
$pdo     = getDB();
$plantId = (int)($user['plant_id'] ?? 0);
$method  = $_SERVER['REQUEST_METHOD'] ?? 'GET';

if ($plantId <= 0) {
    $stmt = $pdo->prepare('SELECT id FROM plants WHERE business_id = ? ORDER BY id ASC LIMIT 1');
    $stmt->execute([(int)$user['business_id']]);
    $plantId = (int)($stmt->fetchColumn() ?: 0);
}
if ($plantId <= 0) {
    jsonResponse(['success' => false, 'error' => 'No plant configured for user.'], 400);
}

if ($method === 'GET') {
    requirePermission($user, 'diesel_spares', 'can_view');

    $stmt = $pdo->prepare('
        SELECT spt.*, sp.part_name, sp.part_code, sp.unit, sp.category,
               s.supplier_name, pm.machine_name, v.registration_no AS vehicle_number
        FROM spare_part_txns spt
        INNER JOIN spare_parts sp ON sp.id = spt.part_id
        LEFT JOIN suppliers s ON s.id = spt.supplier_id
        LEFT JOIN plant_machines pm ON pm.id = spt.machine_id
        LEFT JOIN vehicles v ON v.id = spt.vehicle_id
        WHERE spt.plant_id = ?
        ORDER BY spt.txn_date DESC, spt.id DESC
        LIMIT 150
    ');
    $stmt->execute([$plantId]);

    jsonResponse(['success' => true, 'transactions' => $stmt->fetchAll()]);
}

if ($method === 'POST') {
    requirePermission($user, 'diesel_spares', 'can_create');
    $data = getJsonInput();

    $partId     = (int)($data['part_id'] ?? 0);
    $txnDate    = trim((string)($data['txn_date'] ?? date('Y-m-d')));
    $txnType    = strtoupper(trim((string)($data['txn_type'] ?? 'PURCHASE_IN')));
    $qty        = (float)($data['qty'] ?? 0);
    $unitCost   = (float)($data['unit_cost'] ?? 0);
    $supplierId = !empty($data['supplier_id']) ? (int)$data['supplier_id'] : null;
    $billNo     = trim((string)($data['bill_no'] ?? '')) ?: null;
    $machineId  = !empty($data['machine_id']) ? (int)$data['machine_id'] : null;
    $vehicleId  = !empty($data['vehicle_id']) ? (int)$data['vehicle_id'] : null;
    $remarks    = trim((string)($data['remarks'] ?? '')) ?: null;

    if ($partId <= 0 || $qty <= 0) {
        jsonResponse(['success' => false, 'error' => 'Part and positive quantity are required.'], 422);
    }
    if (!in_array($txnType, ['PURCHASE_IN', 'ISSUE_OUT', 'ADJUSTMENT'], true)) {
        jsonResponse(['success' => false, 'error' => 'Invalid transaction type.'], 422);
    }

    $pdo->beginTransaction();
    try {
        $pStmt = $pdo->prepare('SELECT * FROM spare_parts WHERE id = ? AND plant_id = ? AND is_active = 1 FOR UPDATE');
        $pStmt->execute([$partId, $plantId]);
        $part = $pStmt->fetch();
        if (!$part) {
            $pdo->rollBack();
            jsonResponse(['success' => false, 'error' => 'Spare part not found.'], 404);
        }

        $currQty  = (float)$part['current_qty'];
        $currCost = (float)$part['avg_unit_cost'];
        $nextReplDate = null;

        if ($txnType === 'PURCHASE_IN') {
            $newQty = $currQty + $qty;
            $effectiveCost = $unitCost > 0 ? $unitCost : $currCost;
            $newAvgCost = $newQty > 0
                ? round((($currQty * $currCost) + ($qty * $effectiveCost)) / $newQty, 2)
                : $effectiveCost;
            $totalCost = round($qty * $effectiveCost, 2);

            $upd = $pdo->prepare('UPDATE spare_parts SET current_qty = ?, avg_unit_cost = ? WHERE id = ?');
            $upd->execute([$newQty, $newAvgCost, $partId]);
        } elseif ($txnType === 'ISSUE_OUT') {
            if ($qty > $currQty) {
                $pdo->rollBack();
                jsonResponse(['success' => false, 'error' => 'Insufficient spare stock. Available: ' . $currQty], 422);
            }
            $newQty = $currQty - $qty;
            $effectiveCost = $unitCost > 0 ? $unitCost : $currCost;
            $totalCost = round($qty * $effectiveCost, 2);

            if (!empty($data['next_replacement_date'])) {
                $nextReplDate = trim((string)$data['next_replacement_date']);
            } elseif (!empty($part['expected_life_days']) && (int)$part['expected_life_days'] > 0) {
                $dt = new DateTimeImmutable($txnDate);
                $nextReplDate = $dt->modify('+' . (int)$part['expected_life_days'] . ' days')->format('Y-m-d');
            }

            $upd = $pdo->prepare('UPDATE spare_parts SET current_qty = ? WHERE id = ?');
            $upd->execute([$newQty, $partId]);
        } else {
            // ADJUSTMENT (sets or adjusts)
            $newQty = max(0, $currQty + $qty);
            $effectiveCost = $currCost;
            $totalCost = round($qty * $effectiveCost, 2);
            $upd = $pdo->prepare('UPDATE spare_parts SET current_qty = ? WHERE id = ?');
            $upd->execute([$newQty, $partId]);
        }

        $ins = $pdo->prepare('
            INSERT INTO spare_part_txns
                (plant_id, part_id, txn_date, txn_type, qty, unit_cost, total_cost, supplier_id, bill_no, machine_id, vehicle_id, next_replacement_date, remarks, created_by)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ');
        $ins->execute([
            $plantId, $partId, $txnDate, $txnType, $qty, $effectiveCost, $totalCost,
            $supplierId, $billNo, $machineId, $vehicleId, $nextReplDate, $remarks, (int)$user['id']
        ]);

        $pdo->commit();
        jsonResponse(['success' => true, 'id' => (int)$pdo->lastInsertId(), 'message' => 'Spare transaction recorded.'], 201);
    } catch (Throwable $e) {
        $pdo->rollBack();
        jsonResponse(['success' => false, 'error' => 'Failed to record spare transaction: ' . $e->getMessage()], 500);
    }
}

jsonResponse(['success' => false, 'error' => 'Method not allowed'], 405);
