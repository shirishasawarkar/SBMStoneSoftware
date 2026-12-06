<?php
declare(strict_types=1);

require_once __DIR__ . '/../middleware/auth.php';
require_once __DIR__ . '/../helpers/audit.php';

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
    requirePermission($user, 'reports', 'can_view');
    $month = trim((string)($_GET['month'] ?? ''));

    if ($month !== '') {
        $stmt = $pdo->prepare('SELECT * FROM monthly_overhead_costs WHERE plant_id = ? AND cost_month = ? ORDER BY id DESC');
        $stmt->execute([$plantId, $month]);
    } else {
        $stmt = $pdo->prepare('SELECT * FROM monthly_overhead_costs WHERE plant_id = ? ORDER BY cost_month DESC, id DESC LIMIT 100');
        $stmt->execute([$plantId]);
    }

    jsonResponse(['success' => true, 'overheads' => $stmt->fetchAll()]);
}

if ($method === 'POST') {
    requirePermission($user, 'accounts', 'can_create');
    $data = getJsonInput();

    $costMonth   = trim((string)($data['cost_month'] ?? date('Y-m')));
    $category    = strtoupper(trim((string)($data['category'] ?? 'OTHER')));
    $description = trim((string)($data['description'] ?? ''));
    $amount      = (float)($data['amount'] ?? 0);
    $remarks     = trim((string)($data['remarks'] ?? '')) ?: null;

    if (preg_match('/^\d{4}-\d{2}$/', $costMonth) !== 1) {
        jsonResponse(['success' => false, 'error' => 'Invalid cost_month format (YYYY-MM).'], 422);
    }
    if ($description === '' || $amount <= 0) {
        jsonResponse(['success' => false, 'error' => 'Description and positive amount are required.'], 422);
    }
    $validCats = ['ELECTRICITY_EB', 'QUARRY_LEASE', 'RAW_BOULDER_PURCHASE', 'MACHINERY_EMI', 'INSURANCE_TAX', 'OTHER'];
    if (!in_array($category, $validCats, true)) {
        $category = 'OTHER';
    }

    $ins = $pdo->prepare('
        INSERT INTO monthly_overhead_costs (plant_id, cost_month, category, description, amount, remarks, created_by)
        VALUES (?, ?, ?, ?, ?, ?, ?)
    ');
    $ins->execute([$plantId, $costMonth, $category, $description, $amount, $remarks, (int)$user['id']]);
    $newId = (int)$pdo->lastInsertId();

    logAuditEvent($pdo, $plantId, (int)$user['id'], 'analytics', 'monthly_overhead_costs', $newId, 'CREATE', "Added overhead {$category}: ₹{$amount} ({$costMonth})", null, $data);

    jsonResponse(['success' => true, 'id' => $newId, 'message' => 'Monthly overhead saved.'], 201);
}

if ($method === 'DELETE') {
    requirePermission($user, 'accounts', 'can_delete');
    $id = (int)($_GET['id'] ?? 0);
    if ($id <= 0) {
        jsonResponse(['success' => false, 'error' => 'Valid overhead id is required.'], 400);
    }
    $del = $pdo->prepare('DELETE FROM monthly_overhead_costs WHERE id = ? AND plant_id = ?');
    $del->execute([$id, $plantId]);
    if ($del->rowCount() === 0) {
        jsonResponse(['success' => false, 'error' => 'Overhead record not found.'], 404);
    }
    logAuditEvent($pdo, $plantId, (int)$user['id'], 'analytics', 'monthly_overhead_costs', $id, 'DELETE', "Deleted monthly overhead #{$id}");
    jsonResponse(['success' => true, 'message' => 'Overhead deleted.']);
}

jsonResponse(['success' => false, 'error' => 'Method not allowed'], 405);
