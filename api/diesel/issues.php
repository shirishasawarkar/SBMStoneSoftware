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

function getLiveTankBalance(PDO $pdo, int $plantId): float
{
    $p = $pdo->prepare('SELECT COALESCE(diesel_opening_liters, 0) FROM plants WHERE id = ?');
    $p->execute([$plantId]);
    $opening = (float)$p->fetchColumn();

    $in = $pdo->prepare('SELECT COALESCE(SUM(liters_added), 0) FROM diesel_purchases WHERE plant_id = ?');
    $in->execute([$plantId]);
    $purchased = (float)$in->fetchColumn();

    $out = $pdo->prepare('SELECT COALESCE(SUM(liters_issued), 0) FROM diesel_issues WHERE plant_id = ?');
    $out->execute([$plantId]);
    $issued = (float)$out->fetchColumn();

    return round($opening + $purchased - $issued, 2);
}

if ($method === 'GET') {
    requirePermission($user, 'diesel_spares', 'can_view');

    if (!empty($_GET['last_reading'])) {
        $targetType = strtoupper(trim((string)($_GET['target_type'] ?? 'VEHICLE')));
        $targetId   = (int)($_GET['target_id'] ?? 0);
        if ($targetId <= 0) {
            jsonResponse(['success' => true, 'last_reading' => null, 'meter_type' => $targetType === 'MACHINE' ? 'HOURS' : 'KM']);
        }

        if ($targetType === 'MACHINE') {
            $stmt = $pdo->prepare('
                SELECT curr_reading, meter_type, issue_date
                FROM diesel_issues
                WHERE plant_id = ? AND target_type = "MACHINE" AND machine_id = ? AND curr_reading IS NOT NULL
                ORDER BY issue_date DESC, id DESC LIMIT 1
            ');
        } else {
            $stmt = $pdo->prepare('
                SELECT curr_reading, meter_type, issue_date
                FROM diesel_issues
                WHERE plant_id = ? AND target_type = "VEHICLE" AND vehicle_id = ? AND curr_reading IS NOT NULL
                ORDER BY issue_date DESC, id DESC LIMIT 1
            ');
        }
        $stmt->execute([$plantId, $targetId]);
        $row = $stmt->fetch();
        jsonResponse([
            'success'      => true,
            'last_reading' => $row ? (float)$row['curr_reading'] : null,
            'meter_type'   => $row['meter_type'] ?? ($targetType === 'MACHINE' ? 'HOURS' : 'KM'),
            'last_date'    => $row['issue_date'] ?? null,
        ]);
    }

    $where = ['di.plant_id = ?'];
    $params = [$plantId];

    if (!empty($_GET['target_type'])) {
        $where[] = 'di.target_type = ?';
        $params[] = strtoupper(trim((string)$_GET['target_type']));
    }
    if (isset($_GET['anomaly_only']) && $_GET['anomaly_only'] === '1') {
        $where[] = 'di.is_anomaly = 1';
    }

    $sql = '
        SELECT di.*, v.registration_no AS vehicle_number, v.vehicle_type, pm.machine_name, pm.machine_type
        FROM diesel_issues di
        LEFT JOIN vehicles v ON v.id = di.vehicle_id
        LEFT JOIN plant_machines pm ON pm.id = di.machine_id
        WHERE ' . implode(' AND ', $where) . '
        ORDER BY di.issue_date DESC, di.id DESC
        LIMIT 200
    ';
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);

    jsonResponse([
        'success'      => true,
        'live_balance' => getLiveTankBalance($pdo, $plantId),
        'issues'       => $stmt->fetchAll(),
    ]);
}

if ($method === 'POST') {
    requirePermission($user, 'diesel_spares', 'can_create');
    $data = getJsonInput();

    $issueDate    = trim((string)($data['issue_date'] ?? date('Y-m-d H:i:s')));
    $targetType   = strtoupper(trim((string)($data['target_type'] ?? 'VEHICLE')));
    $vehicleId    = $targetType === 'VEHICLE' && !empty($data['vehicle_id']) ? (int)$data['vehicle_id'] : null;
    $machineId    = $targetType === 'MACHINE' && !empty($data['machine_id']) ? (int)$data['machine_id'] : null;
    $litersIssued = (float)($data['liters_issued'] ?? 0);
    $meterType    = strtoupper(trim((string)($data['meter_type'] ?? ($targetType === 'MACHINE' ? 'HOURS' : 'KM'))));
    $prevReading  = isset($data['prev_reading']) && $data['prev_reading'] !== '' ? (float)$data['prev_reading'] : null;
    $currReading  = isset($data['curr_reading']) && $data['curr_reading'] !== '' ? (float)$data['curr_reading'] : null;
    $issuedTo     = trim((string)($data['issued_to_name'] ?? '')) ?: null;
    $remarks      = trim((string)($data['remarks'] ?? '')) ?: null;

    if ($litersIssued <= 0) {
        jsonResponse(['success' => false, 'error' => 'Liters issued must be greater than zero.'], 422);
    }
    if ($targetType === 'VEHICLE' && !$vehicleId) {
        jsonResponse(['success' => false, 'error' => 'Please select a vehicle.'], 422);
    }
    if ($targetType === 'MACHINE' && !$machineId) {
        jsonResponse(['success' => false, 'error' => 'Please select a plant machine.'], 422);
    }

    $liveBalance = getLiveTankBalance($pdo, $plantId);
    if ($litersIssued > $liveBalance) {
        jsonResponse([
            'success' => false,
            'error'   => 'Insufficient tank balance. Available: ' . number_format($liveBalance, 2) . ' L.',
        ], 422);
    }

    $usageDelta      = null;
    $efficiencyValue = null;
    $expectedMin     = null;
    $expectedMax     = null;
    $isAnomaly       = 0;

    if ($meterType !== 'NONE' && $prevReading !== null && $currReading !== null) {
        if ($currReading < $prevReading) {
            jsonResponse(['success' => false, 'error' => 'Current reading cannot be less than previous reading.'], 422);
        }
        $usageDelta = round($currReading - $prevReading, 2);
        if ($usageDelta > 0) {
            if ($meterType === 'KM') {
                // km/L for vehicles
                $efficiencyValue = round($usageDelta / $litersIssued, 2);
                $expectedMin = isset($data['expected_min']) && $data['expected_min'] !== '' ? (float)$data['expected_min'] : 2.00;
                $expectedMax = isset($data['expected_max']) && $data['expected_max'] !== '' ? (float)$data['expected_max'] : 10.00;
                if ($efficiencyValue < $expectedMin || $efficiencyValue > $expectedMax) {
                    $isAnomaly = 1;
                }
            } elseif ($meterType === 'HOURS') {
                // L/hr for machines / DG sets
                $efficiencyValue = round($litersIssued / $usageDelta, 2);
                $expectedMin = isset($data['expected_min']) && $data['expected_min'] !== '' ? (float)$data['expected_min'] : 2.00;
                $expectedMax = isset($data['expected_max']) && $data['expected_max'] !== '' ? (float)$data['expected_max'] : 18.00;
                if ($efficiencyValue < $expectedMin || $efficiencyValue > $expectedMax) {
                    $isAnomaly = 1;
                }
            }
        }
    }

    $ins = $pdo->prepare('
        INSERT INTO diesel_issues
            (plant_id, issue_date, target_type, vehicle_id, machine_id, liters_issued, meter_type,
             prev_reading, curr_reading, usage_delta, efficiency_value, expected_min, expected_max,
             is_anomaly, issued_to_name, remarks, created_by)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
    ');
    $ins->execute([
        $plantId, $issueDate, $targetType, $vehicleId, $machineId, $litersIssued, $meterType,
        $prevReading, $currReading, $usageDelta, $efficiencyValue, $expectedMin, $expectedMax,
        $isAnomaly, $issuedTo, $remarks, (int)$user['id']
    ]);

    jsonResponse([
        'success'          => true,
        'id'               => (int)$pdo->lastInsertId(),
        'is_anomaly'       => $isAnomaly,
        'efficiency_value' => $efficiencyValue,
        'message'          => $isAnomaly ? 'Diesel issued — ANOMALY FLAGGED!' : 'Diesel issued successfully.',
    ], 201);
}

if ($method === 'DELETE') {
    requirePermission($user, 'diesel_spares', 'can_delete');
    $id = (int)($_GET['id'] ?? 0);
    if ($id <= 0) {
        jsonResponse(['success' => false, 'error' => 'Valid issue id is required.'], 400);
    }
    $del = $pdo->prepare('DELETE FROM diesel_issues WHERE id = ? AND plant_id = ?');
    $del->execute([$id, $plantId]);
    if ($del->rowCount() === 0) {
        jsonResponse(['success' => false, 'error' => 'Issue record not found.'], 404);
    }
    jsonResponse(['success' => true, 'message' => 'Diesel issue deleted.']);
}

jsonResponse(['success' => false, 'error' => 'Method not allowed'], 405);
