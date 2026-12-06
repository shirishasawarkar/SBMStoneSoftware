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
    requirePermission($user, 'settings', 'can_view');
    $attDate = trim((string)($_GET['date'] ?? date('Y-m-d')));

    $stmt = $pdo->prepare('
        SELECT e.id AS employee_id, e.emp_code, e.full_name, e.role_title, e.wage_type,
               COALESCE(al.shift_name, "DAY") AS shift_name,
               COALESCE(al.status, "PRESENT") AS status,
               COALESCE(al.overtime_hrs, 0) AS overtime_hrs,
               COALESCE(al.trips_count, 0) AS trips_count,
               COALESCE(al.remarks, "") AS remarks,
               (al.id IS NOT NULL) AS is_marked
        FROM employees e
        LEFT JOIN attendance_logs al ON al.employee_id = e.id AND al.att_date = ?
        WHERE e.plant_id = ? AND e.is_active = 1
        ORDER BY e.full_name ASC
    ');
    $stmt->execute([$attDate, $plantId]);

    jsonResponse(['success' => true, 'date' => $attDate, 'rows' => $stmt->fetchAll()]);
}

if ($method === 'POST') {
    requirePermission($user, 'settings', 'can_create');
    $data = getJsonInput();

    $attDate = trim((string)($data['date'] ?? date('Y-m-d')));
    $records = $data['records'] ?? [];
    if (!is_array($records) || count($records) === 0) {
        jsonResponse(['success' => false, 'error' => 'Attendance records array is required.'], 422);
    }

    $pdo->beginTransaction();
    try {
        $upsert = $pdo->prepare('
            INSERT INTO attendance_logs
                (plant_id, employee_id, att_date, shift_name, status, overtime_hrs, trips_count, remarks, marked_by)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE
                shift_name = VALUES(shift_name),
                status = VALUES(status),
                overtime_hrs = VALUES(overtime_hrs),
                trips_count = VALUES(trips_count),
                remarks = VALUES(remarks),
                marked_by = VALUES(marked_by)
        ');

        $saved = 0;
        foreach ($records as $rec) {
            $empId = (int)($rec['employee_id'] ?? 0);
            if ($empId <= 0) {
                continue;
            }
            $shift = strtoupper(trim((string)($rec['shift_name'] ?? 'DAY')));
            if (!in_array($shift, ['DAY', 'NIGHT', 'GENERAL'], true)) {
                $shift = 'DAY';
            }
            $status = strtoupper(trim((string)($rec['status'] ?? 'PRESENT')));
            if (!in_array($status, ['PRESENT', 'HALF_DAY', 'ABSENT', 'LEAVE'], true)) {
                $status = 'PRESENT';
            }
            $otHrs      = (float)($rec['overtime_hrs'] ?? 0);
            $tripsCount = (int)($rec['trips_count'] ?? 0);
            $remarks    = trim((string)($rec['remarks'] ?? '')) ?: null;

            $upsert->execute([
                $plantId, $empId, $attDate, $shift, $status, $otHrs, $tripsCount, $remarks, (int)$user['id']
            ]);
            $saved++;
        }

        $pdo->commit();
        jsonResponse(['success' => true, 'saved_count' => $saved, 'message' => 'Attendance saved for ' . $attDate . '.']);
    } catch (Throwable $e) {
        $pdo->rollBack();
        jsonResponse(['success' => false, 'error' => 'Failed to save attendance: ' . $e->getMessage()], 500);
    }
}

jsonResponse(['success' => false, 'error' => 'Method not allowed'], 405);
