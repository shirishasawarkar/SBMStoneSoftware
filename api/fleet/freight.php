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
    requirePermission($user, 'accounts', 'can_view');

    if (!empty($_GET['unsettled_trips'])) {
        // Unsettled Hired vehicle trips from delivery_challans and inward_slips
        $dcStmt = $pdo->prepare('
            SELECT "DISPATCH_DC" AS ref_type, dc.id AS ref_id, dc.dc_number AS ref_no,
                   DATE(dc.dc_date) AS trip_date, dc.vehicle_id, dc.vehicle_number,
                   dc.net_weight_mt AS qty_mt, v.owner_party_id AS supplier_id,
                   v.transporter_name
            FROM delivery_challans dc
            INNER JOIN vehicles v ON v.id = dc.vehicle_id
            LEFT JOIN freight_settlements fs ON fs.ref_type = "DISPATCH_DC" AND fs.ref_id = dc.id AND fs.plant_id = dc.plant_id
            WHERE dc.plant_id = ? AND v.ownership_type = "Hired" AND fs.id IS NULL
            ORDER BY dc.dc_date DESC, dc.id DESC
            LIMIT 50
        ');
        $dcStmt->execute([$plantId]);

        $inStmt = $pdo->prepare('
            SELECT "INWARD_SLIP" AS ref_type, ins.id AS ref_id, ins.slip_number AS ref_no,
                   DATE(ins.slip_date) AS trip_date, ins.vehicle_id, ins.vehicle_number,
                   ins.net_weight_mt AS qty_mt, v.owner_party_id AS supplier_id,
                   v.transporter_name
            FROM inward_slips ins
            INNER JOIN vehicles v ON v.id = ins.vehicle_id
            LEFT JOIN freight_settlements fs ON fs.ref_type = "INWARD_SLIP" AND fs.ref_id = ins.id AND fs.plant_id = ins.plant_id
            WHERE ins.plant_id = ? AND v.ownership_type = "Hired" AND fs.id IS NULL
            ORDER BY ins.slip_date DESC, ins.id DESC
            LIMIT 50
        ');
        $inStmt->execute([$plantId]);

        $trips = array_merge($dcStmt->fetchAll(), $inStmt->fetchAll());
        usort($trips, static fn(array $a, array $b): int => strcmp((string)$b['trip_date'], (string)$a['trip_date']));

        jsonResponse(['success' => true, 'unsettled_trips' => $trips]);
    }

    $settlements = $pdo->prepare('
        SELECT fs.*, s.supplier_name
        FROM freight_settlements fs
        LEFT JOIN suppliers s ON s.id = fs.supplier_id
        WHERE fs.plant_id = ?
        ORDER BY fs.trip_date DESC, fs.id DESC
        LIMIT 150
    ');
    $settlements->execute([$plantId]);
    $rows = $settlements->fetchAll();

    $unpaidTotal = 0.0;
    $monthTotal  = 0.0;
    $currMonth   = date('Y-m');
    foreach ($rows as $r) {
        if ($r['payment_status'] === 'UNPAID') {
            $unpaidTotal += (float)$r['net_payable'];
        }
        if (str_starts_with((string)$r['trip_date'], $currMonth)) {
            $monthTotal += (float)$r['net_payable'];
        }
    }

    jsonResponse([
        'success'     => true,
        'summary'     => [
            'unpaid_total' => round($unpaidTotal, 2),
            'month_total'  => round($monthTotal, 2),
        ],
        'settlements' => $rows,
    ]);
}

if ($method === 'POST') {
    requirePermission($user, 'accounts', 'can_create');
    $data = getJsonInput();

    $tripDate      = trim((string)($data['trip_date'] ?? date('Y-m-d')));
    $supplierId    = (int)($data['supplier_id'] ?? 0);
    $vehicleId     = !empty($data['vehicle_id']) ? (int)$data['vehicle_id'] : null;
    $vehicleNumber = strtoupper(trim((string)($data['vehicle_number'] ?? '')));
    $refType       = strtoupper(trim((string)($data['ref_type'] ?? 'MANUAL')));
    $refId         = !empty($data['ref_id']) ? (int)$data['ref_id'] : null;
    $refNo         = trim((string)($data['ref_no'] ?? '')) ?: null;
    $qtyMt         = (float)($data['qty_mt'] ?? 0);
    $freightRate   = (float)($data['freight_rate'] ?? 0);
    $rateBasis     = strtoupper(trim((string)($data['rate_basis'] ?? 'PER_MT')));
    $dieselAdvance = (float)($data['diesel_advance'] ?? 0);
    $cashAdvance   = (float)($data['cash_advance'] ?? 0);
    $remarks       = trim((string)($data['remarks'] ?? '')) ?: null;

    if ($supplierId <= 0 || $vehicleNumber === '' || $freightRate <= 0) {
        jsonResponse(['success' => false, 'error' => 'Transporter, vehicle number, and freight rate are required.'], 422);
    }
    if (!in_array($refType, ['DISPATCH_DC', 'INWARD_SLIP', 'MANUAL'], true)) {
        $refType = 'MANUAL';
    }
    if (!in_array($rateBasis, ['PER_MT', 'PER_TRIP'], true)) {
        $rateBasis = 'PER_MT';
    }

    $grossFreight = $rateBasis === 'PER_TRIP'
        ? round($freightRate, 2)
        : round($qtyMt * $freightRate, 2);
    $netPayable = round($grossFreight - $dieselAdvance - $cashAdvance, 2);

    $ins = $pdo->prepare('
        INSERT INTO freight_settlements
            (plant_id, trip_date, supplier_id, vehicle_id, vehicle_number, ref_type, ref_id, ref_no,
             qty_mt, freight_rate, rate_basis, gross_freight, diesel_advance, cash_advance, net_payable,
             payment_status, remarks, created_by)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, "UNPAID", ?, ?)
    ');
    $ins->execute([
        $plantId, $tripDate, $supplierId, $vehicleId, $vehicleNumber, $refType, $refId, $refNo,
        $qtyMt, $freightRate, $rateBasis, $grossFreight, $dieselAdvance, $cashAdvance, $netPayable,
        $remarks, (int)$user['id']
    ]);

    jsonResponse(['success' => true, 'id' => (int)$pdo->lastInsertId(), 'message' => 'Freight settlement saved.'], 201);
}

if ($method === 'PUT') {
    requirePermission($user, 'accounts', 'can_edit');
    $data = getJsonInput();

    $id             = (int)($data['id'] ?? 0);
    $paidDate       = trim((string)($data['paid_date'] ?? date('Y-m-d')));
    $postToCashbook = !empty($data['post_to_cashbook']);

    if ($id <= 0) {
        jsonResponse(['success' => false, 'error' => 'Valid settlement id is required.'], 400);
    }

    $pdo->beginTransaction();
    try {
        $sStmt = $pdo->prepare('SELECT * FROM freight_settlements WHERE id = ? AND plant_id = ? FOR UPDATE');
        $sStmt->execute([$id, $plantId]);
        $row = $sStmt->fetch();
        if (!$row) {
            $pdo->rollBack();
            jsonResponse(['success' => false, 'error' => 'Freight settlement not found.'], 404);
        }

        $upd = $pdo->prepare('UPDATE freight_settlements SET payment_status = "PAID", paid_date = ? WHERE id = ?');
        $upd->execute([$paidDate, $id]);

        if ($postToCashbook && $row['payment_status'] !== 'PAID') {
            $exp = $pdo->prepare('
                INSERT INTO daily_expenses
                    (plant_id, expense_date, category, description, amount, payment_mode, paid_to, remarks, created_by)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
            ');
            $exp->execute([
                $plantId,
                $paidDate,
                'FREIGHT_CASH',
                'Hired Freight Paid (' . $row['vehicle_number'] . ($row['ref_no'] ? ' / ' . $row['ref_no'] : '') . ')',
                (float)$row['net_payable'],
                'CASH',
                $row['vehicle_number'],
                $row['remarks'],
                (int)$user['id']
            ]);
        }

        $pdo->commit();
        jsonResponse(['success' => true, 'message' => 'Freight marked as PAID.']);
    } catch (Throwable $e) {
        $pdo->rollBack();
        jsonResponse(['success' => false, 'error' => 'Failed to mark paid: ' . $e->getMessage()], 500);
    }
}

if ($method === 'DELETE') {
    requirePermission($user, 'accounts', 'can_delete');
    $id = (int)($_GET['id'] ?? 0);
    if ($id <= 0) {
        jsonResponse(['success' => false, 'error' => 'Valid settlement id is required.'], 400);
    }
    $del = $pdo->prepare('DELETE FROM freight_settlements WHERE id = ? AND plant_id = ? AND payment_status = "UNPAID"');
    $del->execute([$id, $plantId]);
    if ($del->rowCount() === 0) {
        jsonResponse(['success' => false, 'error' => 'Record not found or already paid.'], 404);
    }
    jsonResponse(['success' => true, 'message' => 'Freight settlement deleted.']);
}

jsonResponse(['success' => false, 'error' => 'Method not allowed'], 405);
