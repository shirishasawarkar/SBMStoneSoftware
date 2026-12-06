<?php
declare(strict_types=1);

require_once __DIR__ . '/../middleware/auth.php';
require_once __DIR__ . '/../helpers/audit.php';

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

if ($method === 'GET') {
    $user = requirePermission('production', 'view');
    $pdo  = getDB();
    $plantId = (int)$user['plant_id'];

    $fromDate  = trim((string)($_GET['from_date'] ?? date('Y-m-01')));
    $toDate    = trim((string)($_GET['to_date'] ?? date('Y-m-d')));
    $machineId = (int)($_GET['machine_id'] ?? 0);
    $category  = strtoupper(trim((string)($_GET['category'] ?? '')));

    $where  = ['d.plant_id = ?', 'd.downtime_date BETWEEN ? AND ?'];
    $params = [$plantId, $fromDate, $toDate];

    if ($machineId > 0) {
        $where[]  = 'd.machine_id = ?';
        $params[] = $machineId;
    }
    if ($category !== '') {
        $where[]  = 'd.category = ?';
        $params[] = $category;
    }

    $stmt = $pdo->prepare('
        SELECT d.*, pm.machine_name, pm.machine_type, u.full_name AS created_by_name
        FROM machine_downtime_logs d
        INNER JOIN plant_machines pm ON pm.id = d.machine_id
        LEFT JOIN users u ON u.id = d.created_by
        WHERE ' . implode(' AND ', $where) . '
        ORDER BY d.downtime_date DESC, d.start_time DESC, d.id DESC
    ');
    $stmt->execute($params);
    $logs = $stmt->fetchAll();

    $byMachine = [];
    $byCategory = [];
    $totalMins = 0;
    foreach ($logs as $l) {
        $mins = (int)$l['duration_mins'];
        $totalMins += $mins;
        $mName = $l['machine_name'];
        $cat   = $l['category'];
        $byMachine[$mName] = ($byMachine[$mName] ?? 0) + $mins;
        $byCategory[$cat]  = ($byCategory[$cat] ?? 0) + $mins;
    }
    arsort($byMachine);
    arsort($byCategory);

    jsonResponse([
        'success' => true,
        'logs'    => $logs,
        'summary' => [
            'total_mins'  => $totalMins,
            'total_hrs'   => round($totalMins / 60, 2),
            'by_machine'  => $byMachine,
            'by_category' => $byCategory,
            'top_cause'   => $byCategory ? array_key_first($byCategory) : null,
        ],
    ]);
}

if ($method === 'POST') {
    $user = requirePermission('production', 'create');
    $pdo  = getDB();
    $plantId = (int)$user['plant_id'];
    $userId  = (int)$user['id'];
    $data = getJsonBody();

    $machineId    = (int)($data['machine_id'] ?? 0);
    $shiftId      = !empty($data['shift_id']) ? (int)$data['shift_id'] : null;
    $downtimeDate = trim((string)($data['downtime_date'] ?? date('Y-m-d')));
    $startTime    = trim((string)($data['start_time'] ?? ''));
    $endTime      = trim((string)($data['end_time'] ?? ''));
    $category     = strtoupper(trim((string)($data['category'] ?? 'OTHER')));
    $reason       = trim((string)($data['reason'] ?? ''));
    $actionTaken  = trim((string)($data['action_taken'] ?? ''));

    $validCats = ['MECHANICAL', 'ELECTRICAL', 'BELT_CONVEYOR', 'SCREEN_MESH', 'POWER_CUT', 'NO_RAW_MATERIAL', 'WEATHER', 'OTHER'];
    if (!in_array($category, $validCats, true)) {
        $category = 'OTHER';
    }

    if ($machineId <= 0 || $startTime === '' || $endTime === '' || $reason === '') {
        jsonResponse(['success' => false, 'error' => 'Machine, start time, end time, and reason are required.'], 400);
    }

    $mins = max(0, (int)round((strtotime($endTime) - strtotime($startTime)) / 60));

    $stmt = $pdo->prepare('
        INSERT INTO machine_downtime_logs
            (plant_id, shift_id, machine_id, downtime_date, start_time, end_time, duration_mins, category, reason, action_taken, created_by)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
    ');
    $stmt->execute([
        $plantId, $shiftId, $machineId, $downtimeDate, $startTime, $endTime, $mins, $category, $reason, $actionTaken ?: null, $userId,
    ]);
    $id = (int)$pdo->lastInsertId();

    logAuditEvent($pdo, $plantId, $userId, 'production', 'machine_downtime_logs', $id, 'CREATE', "Logged {$mins} mins downtime ({$category})");
    jsonResponse(['success' => true, 'id' => $id, 'duration_mins' => $mins], 201);
}

if ($method === 'DELETE') {
    $user = requirePermission('production', 'delete');
    $pdo  = getDB();
    $plantId = (int)$user['plant_id'];
    $userId  = (int)$user['id'];
    $id = (int)($_GET['id'] ?? 0);
    if ($id <= 0) {
        jsonResponse(['success' => false, 'error' => 'ID is required.'], 400);
    }

    $stmt = $pdo->prepare('DELETE FROM machine_downtime_logs WHERE id = ? AND plant_id = ?');
    $stmt->execute([$id, $plantId]);
    if ($stmt->rowCount() === 0) {
        jsonResponse(['success' => false, 'error' => 'Downtime log not found.'], 404);
    }
    logAuditEvent($pdo, $plantId, $userId, 'production', 'machine_downtime_logs', $id, 'DELETE', "Deleted downtime log #{$id}");
    jsonResponse(['success' => true, 'message' => 'Downtime log deleted.']);
}

jsonResponse(['success' => false, 'error' => 'Method not allowed'], 405);
