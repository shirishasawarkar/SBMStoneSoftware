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

    $parts = $pdo->prepare('
        SELECT sp.*,
               (sp.current_qty <= sp.reorder_level) AS is_low_stock
        FROM spare_parts sp
        WHERE sp.plant_id = ? AND sp.is_active = 1
        ORDER BY is_low_stock DESC, sp.part_name ASC
    ');
    $parts->execute([$plantId]);
    $rows = $parts->fetchAll();

    $lowStockCount = 0;
    foreach ($rows as $r) {
        if ((int)$r['is_low_stock'] === 1) {
            $lowStockCount++;
        }
    }

    // Upcoming wear-part replacements (due within 15 days or overdue)
    $replStmt = $pdo->prepare('
        SELECT spt.id, spt.part_id, sp.part_name, sp.category, spt.txn_date AS last_issued_date,
               spt.next_replacement_date, spt.machine_id, pm.machine_name, spt.vehicle_id, v.registration_no AS vehicle_number,
               DATEDIFF(spt.next_replacement_date, CURDATE()) AS days_left
        FROM spare_part_txns spt
        INNER JOIN spare_parts sp ON sp.id = spt.part_id
        LEFT JOIN plant_machines pm ON pm.id = spt.machine_id
        LEFT JOIN vehicles v ON v.id = spt.vehicle_id
        WHERE spt.plant_id = ?
          AND spt.txn_type = "ISSUE_OUT"
          AND spt.next_replacement_date IS NOT NULL
          AND spt.next_replacement_date <= DATE_ADD(CURDATE(), INTERVAL 15 DAY)
        ORDER BY spt.next_replacement_date ASC
        LIMIT 50
    ');
    $replStmt->execute([$plantId]);

    jsonResponse([
        'success'               => true,
        'parts'                 => $rows,
        'low_stock_count'       => $lowStockCount,
        'upcoming_replacements' => $replStmt->fetchAll(),
    ]);
}

if ($method === 'POST') {
    requirePermission($user, 'diesel_spares', 'can_create');
    $data = getJsonInput();

    $partName         = trim((string)($data['part_name'] ?? ''));
    $partCode         = trim((string)($data['part_code'] ?? '')) ?: null;
    $category         = strtoupper(trim((string)($data['category'] ?? 'OTHER')));
    $unit             = trim((string)($data['unit'] ?? 'PCS')) ?: 'PCS';
    $openingQty       = (float)($data['opening_qty'] ?? 0);
    $reorderLevel     = (float)($data['reorder_level'] ?? 2);
    $avgUnitCost      = (float)($data['avg_unit_cost'] ?? 0);
    $expectedLifeDays = isset($data['expected_life_days']) && $data['expected_life_days'] !== ''
        ? (int)$data['expected_life_days'] : null;

    if ($partName === '') {
        jsonResponse(['success' => false, 'error' => 'Part name is required.'], 422);
    }

    $validCats = ['JAW_PLATE', 'CONE_MANTLE', 'SCREEN_MESH', 'CONVEYOR_BELT', 'BEARING', 'LUBRICANT', 'HYDRAULIC', 'ELECTRICAL', 'OTHER'];
    if (!in_array($category, $validCats, true)) {
        $category = 'OTHER';
    }

    $ins = $pdo->prepare('
        INSERT INTO spare_parts
            (plant_id, part_code, part_name, category, unit, opening_qty, current_qty, reorder_level, avg_unit_cost, expected_life_days)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
    ');
    $ins->execute([
        $plantId, $partCode, $partName, $category, $unit,
        $openingQty, $openingQty, $reorderLevel, $avgUnitCost, $expectedLifeDays
    ]);

    jsonResponse(['success' => true, 'id' => (int)$pdo->lastInsertId(), 'message' => 'Spare part added.'], 201);
}

if ($method === 'DELETE') {
    requirePermission($user, 'diesel_spares', 'can_delete');
    $id = (int)($_GET['id'] ?? 0);
    if ($id <= 0) {
        jsonResponse(['success' => false, 'error' => 'Valid part id is required.'], 400);
    }
    $upd = $pdo->prepare('UPDATE spare_parts SET is_active = 0 WHERE id = ? AND plant_id = ?');
    $upd->execute([$id, $plantId]);
    if ($upd->rowCount() === 0) {
        jsonResponse(['success' => false, 'error' => 'Spare part not found.'], 404);
    }
    jsonResponse(['success' => true, 'message' => 'Spare part archived.']);
}

jsonResponse(['success' => false, 'error' => 'Method not allowed'], 405);
