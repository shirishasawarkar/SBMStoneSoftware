<?php
declare(strict_types=1);

require_once __DIR__ . '/../middleware/auth.php';

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

if ($method === 'GET') {
    $user = requirePermission('production', 'view');
    $pdo  = getDB();
    $plantId = (int)$user['plant_id'];

    $stmt = $pdo->prepare('
        SELECT m.id AS material_id, m.material_name AS material_name, m.category, m.primary_unit AS unit,
               COALESCE(p.default_percentage, 0.00) AS default_percentage
        FROM materials m
        LEFT JOIN production_yield_presets p ON p.material_id = m.id AND p.plant_id = m.plant_id
        WHERE m.plant_id = ? AND m.is_active = 1
        ORDER BY m.id ASC
    ');
    $stmt->execute([$plantId]);
    jsonResponse(['success' => true, 'presets' => $stmt->fetchAll()]);
}

if ($method === 'POST') {
    $user = requirePermission('production', 'create');
    $pdo  = getDB();
    $plantId = (int)$user['plant_id'];
    $data = getJsonBody();
    $presets = is_array($data['presets'] ?? null) ? $data['presets'] : [];

    try {
        $pdo->beginTransaction();
        $stmt = $pdo->prepare('
            INSERT INTO production_yield_presets (plant_id, material_id, default_percentage)
            VALUES (?, ?, ?)
            ON DUPLICATE KEY UPDATE default_percentage = VALUES(default_percentage)
        ');
        foreach ($presets as $p) {
            $matId = (int)($p['material_id'] ?? 0);
            $pct   = round((float)($p['default_percentage'] ?? 0), 2);
            if ($matId > 0) {
                $stmt->execute([$plantId, $matId, max(0, min(100, $pct))]);
            }
        }
        $pdo->commit();
        jsonResponse(['success' => true, 'message' => 'Plant yield presets saved.']);
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        jsonResponse(['success' => false, 'error' => 'Failed to save presets: ' . $e->getMessage()], 500);
    }
}

jsonResponse(['success' => false, 'error' => 'Method not allowed'], 405);
