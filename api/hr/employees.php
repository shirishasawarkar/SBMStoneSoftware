<?php
declare(strict_types=1);

require_once __DIR__ . '/../middleware/auth.php';
require_once __DIR__ . '/../helpers/upload.php';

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

    $stmt = $pdo->prepare('
        SELECT e.*,
               COALESCE((SELECT SUM(sa.amount) FROM staff_advances sa WHERE sa.employee_id = e.id AND sa.is_recovered = 0), 0) AS unrecovered_advance
        FROM employees e
        WHERE e.plant_id = ? AND e.is_active = 1
        ORDER BY e.full_name ASC
    ');
    $stmt->execute([$plantId]);

    jsonResponse(['success' => true, 'employees' => $stmt->fetchAll()]);
}

if ($method === 'POST') {
    requirePermission($user, 'settings', 'can_create');

    // Supports multipart/form-data (for optional photo) or JSON
    $isMultipart = !empty($_POST) || !empty($_FILES);
    $data = $isMultipart ? $_POST : getJsonInput();

    $empCode        = strtoupper(trim((string)($data['emp_code'] ?? '')));
    $fullName       = trim((string)($data['full_name'] ?? ''));
    $roleTitle      = trim((string)($data['role_title'] ?? ''));
    $mobile         = trim((string)($data['mobile'] ?? ''));
    $wageType       = strtoupper(trim((string)($data['wage_type'] ?? 'MONTHLY')));
    $baseSalary     = (float)($data['base_salary'] ?? 0);
    $overtimeRateHr = (float)($data['overtime_rate_hr'] ?? 0);
    $tripBhattaRate = (float)($data['trip_bhatta_rate'] ?? 0);
    $joiningDate    = trim((string)($data['joining_date'] ?? '')) ?: null;

    if ($fullName === '' || $roleTitle === '' || $mobile === '' || $baseSalary <= 0) {
        jsonResponse(['success' => false, 'error' => 'Full name, role, mobile, and base salary are required.'], 422);
    }
    if ($empCode === '') {
        $empCode = 'EMP-' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 5));
    }
    if (!in_array($wageType, ['MONTHLY', 'DAILY'], true)) {
        $wageType = 'MONTHLY';
    }

    $photoPath = $isMultipart ? handleOptionalImageUpload('photo', 'employees') : null;

    $ins = $pdo->prepare('
        INSERT INTO employees
            (plant_id, emp_code, full_name, role_title, mobile, wage_type, base_salary, overtime_rate_hr, trip_bhatta_rate, joining_date, photo_path)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
    ');
    $ins->execute([
        $plantId, $empCode, $fullName, $roleTitle, $mobile, $wageType,
        $baseSalary, $overtimeRateHr, $tripBhattaRate, $joiningDate, $photoPath
    ]);

    jsonResponse(['success' => true, 'id' => (int)$pdo->lastInsertId(), 'message' => 'Employee added.'], 201);
}

if ($method === 'DELETE') {
    requirePermission($user, 'settings', 'can_delete');
    $id = (int)($_GET['id'] ?? 0);
    if ($id <= 0) {
        jsonResponse(['success' => false, 'error' => 'Valid employee id is required.'], 400);
    }
    $upd = $pdo->prepare('UPDATE employees SET is_active = 0 WHERE id = ? AND plant_id = ?');
    $upd->execute([$id, $plantId]);
    if ($upd->rowCount() === 0) {
        jsonResponse(['success' => false, 'error' => 'Employee not found.'], 404);
    }
    jsonResponse(['success' => true, 'message' => 'Employee deactivated.']);
}

jsonResponse(['success' => false, 'error' => 'Method not allowed'], 405);
