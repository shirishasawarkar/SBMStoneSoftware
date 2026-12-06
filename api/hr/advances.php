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

    $stmt = $pdo->prepare('
        SELECT sa.*, e.full_name, e.emp_code, e.role_title
        FROM staff_advances sa
        INNER JOIN employees e ON e.id = sa.employee_id
        WHERE sa.plant_id = ?
        ORDER BY sa.advance_date DESC, sa.id DESC
        LIMIT 150
    ');
    $stmt->execute([$plantId]);

    jsonResponse(['success' => true, 'advances' => $stmt->fetchAll()]);
}

if ($method === 'POST') {
    requirePermission($user, 'accounts', 'can_create');
    $data = getJsonInput();

    $employeeId     = (int)($data['employee_id'] ?? 0);
    $advanceDate    = trim((string)($data['advance_date'] ?? date('Y-m-d')));
    $amount         = (float)($data['amount'] ?? 0);
    $paymentMode    = strtoupper(trim((string)($data['payment_mode'] ?? 'CASH')));
    $remarks        = trim((string)($data['remarks'] ?? '')) ?: null;
    $postToCashbook = !empty($data['post_to_cashbook']);

    if ($employeeId <= 0 || $amount <= 0) {
        jsonResponse(['success' => false, 'error' => 'Employee and positive advance amount are required.'], 422);
    }
    if (!in_array($paymentMode, ['CASH', 'UPI', 'BANK_TRANSFER'], true)) {
        $paymentMode = 'CASH';
    }

    $pdo->beginTransaction();
    try {
        $empStmt = $pdo->prepare('SELECT full_name FROM employees WHERE id = ? AND plant_id = ?');
        $empStmt->execute([$employeeId, $plantId]);
        $empName = $empStmt->fetchColumn();
        if (!$empName) {
            $pdo->rollBack();
            jsonResponse(['success' => false, 'error' => 'Employee not found.'], 404);
        }

        $ins = $pdo->prepare('
            INSERT INTO staff_advances
                (plant_id, employee_id, advance_date, amount, payment_mode, remarks, created_by)
            VALUES (?, ?, ?, ?, ?, ?, ?)
        ');
        $ins->execute([$plantId, $employeeId, $advanceDate, $amount, $paymentMode, $remarks, (int)$user['id']]);
        $advId = (int)$pdo->lastInsertId();

        if ($paymentMode === 'CASH' && $postToCashbook) {
            $exp = $pdo->prepare('
                INSERT INTO daily_expenses
                    (plant_id, expense_date, category, description, amount, payment_mode, paid_to, remarks, created_by)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
            ');
            $exp->execute([
                $plantId,
                $advanceDate,
                'LABOUR_ADVANCE',
                'Staff Advance - ' . $empName,
                $amount,
                'CASH',
                $empName,
                $remarks,
                (int)$user['id']
            ]);
        }

        $pdo->commit();
        jsonResponse(['success' => true, 'id' => $advId, 'message' => 'Staff advance recorded.'], 201);
    } catch (Throwable $e) {
        $pdo->rollBack();
        jsonResponse(['success' => false, 'error' => 'Failed to save advance: ' . $e->getMessage()], 500);
    }
}

if ($method === 'DELETE') {
    requirePermission($user, 'accounts', 'can_delete');
    $id = (int)($_GET['id'] ?? 0);
    if ($id <= 0) {
        jsonResponse(['success' => false, 'error' => 'Valid advance id is required.'], 400);
    }
    $del = $pdo->prepare('DELETE FROM staff_advances WHERE id = ? AND plant_id = ? AND is_recovered = 0');
    $del->execute([$id, $plantId]);
    if ($del->rowCount() === 0) {
        jsonResponse(['success' => false, 'error' => 'Advance not found or already recovered.'], 404);
    }
    jsonResponse(['success' => true, 'message' => 'Staff advance deleted.']);
}

jsonResponse(['success' => false, 'error' => 'Method not allowed'], 405);
