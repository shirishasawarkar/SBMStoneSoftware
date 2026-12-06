<?php
declare(strict_types=1);

require_once __DIR__ . '/../middleware/auth.php';
require_once __DIR__ . '/../helpers/audit.php';
require_once __DIR__ . '/../helpers/stock.php';

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

if ($method === 'GET') {
    $user = requirePermission('production', 'view');
    $pdo  = getDB();
    $plantId = (int)$user['plant_id'];

    $fromDate = trim((string)($_GET['from_date'] ?? date('Y-m-01')));
    $toDate   = trim((string)($_GET['to_date'] ?? date('Y-m-d')));
    $status   = strtoupper(trim((string)($_GET['status'] ?? '')));

    $where  = ['ps.plant_id = ?', 'ps.shift_date BETWEEN ? AND ?'];
    $params = [$plantId, $fromDate, $toDate];
    if (in_array($status, ['DRAFT', 'POSTED', 'CANCELLED'], true)) {
        $where[]  = 'ps.status = ?';
        $params[] = $status;
    }

    $sql = '
        SELECT ps.*, m.material_name AS raw_material_name, u.full_name AS created_by_name
        FROM production_shifts ps
        INNER JOIN materials m ON m.id = ps.raw_material_id
        LEFT JOIN users u ON u.id = ps.created_by
        WHERE ' . implode(' AND ', $where) . '
        ORDER BY ps.shift_date DESC, ps.id DESC
    ';
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $shifts = $stmt->fetchAll();

    // Fetch outputs for all returned shifts
    $shiftIds = array_map(static fn($r) => (int)$r['id'], $shifts);
    $outputsByShift = [];
    if ($shiftIds) {
        $in = implode(',', array_fill(0, count($shiftIds), '?'));
        $outStmt = $pdo->prepare("
            SELECT po.*, m.material_name AS material_name, m.primary_unit AS unit
            FROM production_outputs po
            INNER JOIN materials m ON m.id = po.material_id
            WHERE po.shift_id IN ({$in})
            ORDER BY po.output_mt DESC, po.id ASC
        ");
        $outStmt->execute($shiftIds);
        foreach ($outStmt->fetchAll() as $o) {
            $outputsByShift[(int)$o['shift_id']][] = $o;
        }
    }

    $totalRawMt = 0.0;
    $totalOutMt = 0.0;
    $totalEbUnits = 0.0;
    $totalDowntimeMins = 0;
    $postedCount = 0;
    $yieldSum = 0.0;

    foreach ($shifts as &$s) {
        $sid = (int)$s['id'];
        $s['outputs'] = $outputsByShift[$sid] ?? [];
        if ($s['status'] === 'POSTED') {
            $totalRawMt += (float)$s['raw_input_mt'];
            $totalOutMt += (float)$s['total_output_mt'];
            $totalEbUnits += (float)$s['eb_units_consumed'];
            $totalDowntimeMins += (int)$s['total_downtime_mins'];
            $yieldSum += (float)$s['yield_percentage'];
            $postedCount++;
        }
    }
    unset($s);

    jsonResponse([
        'success' => true,
        'shifts'  => $shifts,
        'kpis'    => [
            'total_raw_mt'       => round($totalRawMt, 3),
            'total_output_mt'    => round($totalOutMt, 3),
            'avg_yield_pct'      => $postedCount > 0 ? round($yieldSum / $postedCount, 2) : 0.0,
            'total_eb_units'     => round($totalEbUnits, 2),
            'total_downtime_hrs' => round($totalDowntimeMins / 60, 2),
        ],
    ]);
}

if ($method === 'POST') {
    $user = requirePermission('production', 'create');
    $pdo  = getDB();
    $plantId = (int)$user['plant_id'];
    $userId  = (int)$user['id'];
    $data = getJsonBody();

    $shiftDate     = trim((string)($data['shift_date'] ?? date('Y-m-d')));
    $shiftName     = strtoupper(trim((string)($data['shift_name'] ?? 'DAY')));
    if (!in_array($shiftName, ['DAY', 'NIGHT', 'GENERAL'], true)) {
        $shiftName = 'DAY';
    }
    $supervisor    = trim((string)($data['supervisor_name'] ?? ''));
    $rawMaterialId = (int)($data['raw_material_id'] ?? 0);
    $rawInputMt    = round((float)($data['raw_input_mt'] ?? 0), 3);
    $hopperTrips   = max(0, (int)($data['hopper_trips_count'] ?? 0));
    $ebOpen        = isset($data['eb_meter_open']) && $data['eb_meter_open'] !== '' ? (float)$data['eb_meter_open'] : null;
    $ebClose       = isset($data['eb_meter_close']) && $data['eb_meter_close'] !== '' ? (float)$data['eb_meter_close'] : null;
    $ebUnits       = ($ebOpen !== null && $ebClose !== null && $ebClose >= $ebOpen) ? round($ebClose - $ebOpen, 2) : round((float)($data['eb_units_consumed'] ?? 0), 2);
    $dgHours       = round((float)($data['dg_hours_run'] ?? 0), 2);
    $dgDiesel      = round((float)($data['dg_diesel_liters'] ?? 0), 2);
    $runtimeHrs    = round((float)($data['total_runtime_hrs'] ?? 0), 2);
    $status        = strtoupper(trim((string)($data['status'] ?? 'POSTED')));
    if (!in_array($status, ['DRAFT', 'POSTED'], true)) {
        $status = 'POSTED';
    }
    $remarks       = trim((string)($data['remarks'] ?? ''));
    $outputs       = is_array($data['outputs'] ?? null) ? $data['outputs'] : [];
    $downtimes     = is_array($data['downtime_logs'] ?? null) ? $data['downtime_logs'] : [];

    if ($rawMaterialId <= 0 || $rawInputMt <= 0) {
        jsonResponse(['success' => false, 'error' => 'Valid raw material and positive raw input MT are required.'], 400);
    }

    $totalOutputMt = 0.0;
    $cleanOutputs  = [];
    foreach ($outputs as $o) {
        $mId = (int)($o['material_id'] ?? 0);
        $qty = round((float)($o['output_mt'] ?? 0), 3);
        if ($mId > 0 && $qty > 0) {
            $totalOutputMt += $qty;
            $cleanOutputs[] = ['material_id' => $mId, 'output_mt' => $qty];
        }
    }
    $totalOutputMt = round($totalOutputMt, 3);
    $wastageMt     = round($rawInputMt - $totalOutputMt, 3);
    $yieldPct      = $rawInputMt > 0 ? round(($totalOutputMt / $rawInputMt) * 100, 2) : 0.0;

    $totalDowntimeMins = 0;
    $cleanDowntimes = [];
    foreach ($downtimes as $dt) {
        $machId = (int)($dt['machine_id'] ?? 0);
        $startT = trim((string)($dt['start_time'] ?? ''));
        $endT   = trim((string)($dt['end_time'] ?? ''));
        $reason = trim((string)($dt['reason'] ?? ''));
        if ($machId > 0 && $startT !== '' && $endT !== '' && $reason !== '') {
            $mins = max(0, (int)round((strtotime($endT) - strtotime($startT)) / 60));
            $totalDowntimeMins += $mins;
            $cat = strtoupper(trim((string)($dt['category'] ?? 'OTHER')));
            $validCats = ['MECHANICAL', 'ELECTRICAL', 'BELT_CONVEYOR', 'SCREEN_MESH', 'POWER_CUT', 'NO_RAW_MATERIAL', 'WEATHER', 'OTHER'];
            if (!in_array($cat, $validCats, true)) {
                $cat = 'OTHER';
            }
            $cleanDowntimes[] = [
                'machine_id'    => $machId,
                'start_time'    => $startT,
                'end_time'      => $endT,
                'duration_mins' => $mins,
                'category'      => $cat,
                'reason'        => $reason,
                'action_taken'  => trim((string)($dt['action_taken'] ?? '')),
            ];
        }
    }

    try {
        $pdo->beginTransaction();

        $ins = $pdo->prepare('
            INSERT INTO production_shifts
                (plant_id, shift_date, shift_name, supervisor_name, raw_material_id, raw_input_mt, hopper_trips_count,
                 total_output_mt, wastage_mt, yield_percentage, eb_meter_open, eb_meter_close, eb_units_consumed,
                 dg_hours_run, dg_diesel_liters, total_runtime_hrs, total_downtime_mins, status, remarks, created_by)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ');
        $ins->execute([
            $plantId, $shiftDate, $shiftName, $supervisor ?: null, $rawMaterialId, $rawInputMt, $hopperTrips,
            $totalOutputMt, $wastageMt, $yieldPct, $ebOpen, $ebClose, $ebUnits,
            $dgHours, $dgDiesel, $runtimeHrs, $totalDowntimeMins, $status, $remarks ?: null, $userId,
        ]);
        $shiftId = (int)$pdo->lastInsertId();

        $outIns = $pdo->prepare('
            INSERT INTO production_outputs (shift_id, material_id, output_mt, output_percentage)
            VALUES (?, ?, ?, ?)
        ');
        foreach ($cleanOutputs as $co) {
            $pct = $totalOutputMt > 0 ? round(($co['output_mt'] / $totalOutputMt) * 100, 2) : 0.0;
            $outIns->execute([$shiftId, $co['material_id'], $co['output_mt'], $pct]);
        }

        if ($cleanDowntimes) {
            $dtIns = $pdo->prepare('
                INSERT INTO machine_downtime_logs
                    (plant_id, shift_id, machine_id, downtime_date, start_time, end_time, duration_mins, category, reason, action_taken, created_by)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ');
            foreach ($cleanDowntimes as $cdt) {
                $dtIns->execute([
                    $plantId, $shiftId, $cdt['machine_id'], $shiftDate, $cdt['start_time'], $cdt['end_time'],
                    $cdt['duration_mins'], $cdt['category'], $cdt['reason'], $cdt['action_taken'] ?: null, $userId,
                ]);
            }
        }

        // Atomic stock_ledger conversion when POSTED
        if ($status === 'POSTED') {
            appendStockLedger($pdo, $plantId, $rawMaterialId, 'PRODUCTION_OUT', 'production_shifts', $shiftId, 0.0, $rawInputMt, $userId);
            foreach ($cleanOutputs as $co) {
                appendStockLedger($pdo, $plantId, $co['material_id'], 'PRODUCTION_IN', 'production_shifts', $shiftId, $co['output_mt'], 0.0, $userId);
            }
        }

        logAuditEvent($pdo, $plantId, $userId, 'production', 'production_shifts', $shiftId, 'CREATE', "Logged {$shiftName} shift ({$rawInputMt} MT raw -> {$totalOutputMt} MT output)", null, ['raw_input_mt' => $rawInputMt, 'total_output_mt' => $totalOutputMt]);

        $pdo->commit();
        jsonResponse(['success' => true, 'id' => $shiftId, 'message' => 'Production shift saved successfully.'], 201);
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        jsonResponse(['success' => false, 'error' => 'Failed to save production shift: ' . $e->getMessage()], 500);
    }
}

if ($method === 'DELETE') {
    $user = requireAuth();
    if ((int)$user['role_id'] !== 1) {
        $canDel = $user['permissions']['production']['delete'] ?? false;
        $canApp = $user['permissions']['production']['approve'] ?? false;
        if (!$canDel && !$canApp) {
            jsonResponse(['success' => false, 'error' => 'Forbidden: Delete or Approve permission required to cancel shifts.'], 403);
        }
    }
    $pdo = getDB();
    $plantId = (int)$user['plant_id'];
    $userId  = (int)$user['id'];
    $id      = (int)($_GET['id'] ?? 0);
    if ($id <= 0) {
        jsonResponse(['success' => false, 'error' => 'Shift ID is required.'], 400);
    }

    try {
        $pdo->beginTransaction();

        $stmt = $pdo->prepare('SELECT * FROM production_shifts WHERE id = ? AND plant_id = ? LIMIT 1 FOR UPDATE');
        $stmt->execute([$id, $plantId]);
        $shift = $stmt->fetch();
        if (!$shift) {
            $pdo->rollBack();
            jsonResponse(['success' => false, 'error' => 'Production shift not found.'], 404);
        }
        if ($shift['status'] === 'CANCELLED') {
            $pdo->rollBack();
            jsonResponse(['success' => false, 'error' => 'Shift is already cancelled.'], 400);
        }

        $pdo->prepare("UPDATE production_shifts SET status = 'CANCELLED' WHERE id = ?")->execute([$id]);

        if ($shift['status'] === 'POSTED') {
            // Reverse raw material deduction
            appendStockLedger($pdo, $plantId, (int)$shift['raw_material_id'], 'ADJUSTMENT', 'production_shifts_cancel', $id, (float)$shift['raw_input_mt'], 0.0, $userId);
            // Reverse finished outputs
            $outStmt = $pdo->prepare('SELECT material_id, output_mt FROM production_outputs WHERE shift_id = ?');
            $outStmt->execute([$id]);
            foreach ($outStmt->fetchAll() as $out) {
                appendStockLedger($pdo, $plantId, (int)$out['material_id'], 'ADJUSTMENT', 'production_shifts_cancel', $id, 0.0, (float)$out['output_mt'], $userId);
            }
        }

        logAuditEvent($pdo, $plantId, $userId, 'production', 'production_shifts', $id, 'CANCEL', "Cancelled production shift #{$id}", $shift, ['status' => 'CANCELLED'], 'User cancelled production shift');

        $pdo->commit();
        jsonResponse(['success' => true, 'message' => 'Production shift cancelled and stock ledger reversed.']);
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        jsonResponse(['success' => false, 'error' => 'Failed to cancel shift: ' . $e->getMessage()], 500);
    }
}

jsonResponse(['success' => false, 'error' => 'Method not allowed'], 405);
