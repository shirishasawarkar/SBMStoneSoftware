<?php
declare(strict_types=1);

require_once __DIR__ . '/../accounts/_helpers.php';

$method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
$pdo = getDB();

if ($method === 'GET') {
    $user = requirePermission('masters', 'view');
    $plantId = resolvePlantId($pdo, $user);
    $category = strtoupper(trim((string) ($_GET['category'] ?? '')));

    $sql = 'SELECT * FROM materials WHERE plant_id = ? AND is_active = 1';
    $params = [$plantId];
    if (in_array($category, ['RAW', 'FINISHED'], true)) {
        $sql .= ' AND category = ?';
        $params[] = $category;
    }
    $sql .= ' ORDER BY category ASC, id ASC';

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    jsonResponse(['success' => true, 'materials' => $stmt->fetchAll()]);
}

if ($method === 'POST') {
    $user = requirePermission('masters', 'create');
    $plantId = resolvePlantId($pdo, $user);
    $input = getJsonInput();

    $name = trim((string) ($input['material_name'] ?? ''));
    $category = strtoupper(trim((string) ($input['category'] ?? 'FINISHED')));
    $hsn = trim((string) ($input['hsn_code'] ?? '2517')) ?: '2517';
    $gst = max(0.0, (float) ($input['gst_rate'] ?? 5.0));
    $unit = strtoupper(trim((string) ($input['primary_unit'] ?? 'MT')));
    $conv = max(0.0001, (float) ($input['conversion_factor'] ?? 1.0));
    $opening = max(0.0, (float) ($input['opening_stock'] ?? 0.0));

    if ($name === '') {
        jsonResponse(['success' => false, 'error' => 'material_name is required.'], 422);
    }
    if (!in_array($category, ['RAW', 'FINISHED'], true)) {
        $category = 'FINISHED';
    }
    if (!in_array($unit, ['MT', 'CFT', 'BRASS'], true)) {
        $unit = 'MT';
    }

    $ins = $pdo->prepare('
        INSERT INTO materials (plant_id, material_name, category, hsn_code, gst_rate, primary_unit, conversion_factor, opening_stock, is_active)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, 1)
    ');
    $ins->execute([$plantId, $name, $category, $hsn, $gst, $unit, $conv, $opening]);

    jsonResponse([
        'success'     => true,
        'material_id' => (int) $pdo->lastInsertId(),
        'message'     => 'Material added.',
    ], 201);
}

if ($method === 'PUT') {
    $user = requirePermission('masters', 'edit');
    $plantId = resolvePlantId($pdo, $user);
    $input = getJsonInput();

    $id = (int) ($input['id'] ?? 0);
    $name = trim((string) ($input['material_name'] ?? ''));
    if ($id <= 0 || $name === '') {
        jsonResponse(['success' => false, 'error' => 'Material id and material_name are required.'], 422);
    }

    $category = strtoupper(trim((string) ($input['category'] ?? 'FINISHED')));
    $hsn = trim((string) ($input['hsn_code'] ?? '2517')) ?: '2517';
    $gst = max(0.0, (float) ($input['gst_rate'] ?? 5.0));
    $unit = strtoupper(trim((string) ($input['primary_unit'] ?? 'MT')));
    $conv = max(0.0001, (float) ($input['conversion_factor'] ?? 1.0));
    $opening = max(0.0, (float) ($input['opening_stock'] ?? 0.0));

    if (!in_array($category, ['RAW', 'FINISHED'], true)) {
        $category = 'FINISHED';
    }
    if (!in_array($unit, ['MT', 'CFT', 'BRASS'], true)) {
        $unit = 'MT';
    }

    $upd = $pdo->prepare('
        UPDATE materials
        SET material_name = ?, category = ?, hsn_code = ?, gst_rate = ?,
            primary_unit = ?, conversion_factor = ?, opening_stock = ?
        WHERE id = ? AND plant_id = ?
    ');
    $upd->execute([$name, $category, $hsn, $gst, $unit, $conv, $opening, $id, $plantId]);

    jsonResponse(['success' => true, 'message' => 'Material updated.']);
}

if ($method === 'DELETE') {
    $user = requirePermission('masters', 'delete');
    $plantId = resolvePlantId($pdo, $user);
    $input = getJsonInput();
    $id = (int) ($input['id'] ?? $_GET['id'] ?? 0);
    if ($id <= 0) {
        jsonResponse(['success' => false, 'error' => 'Material id is required.'], 422);
    }

    $pdo->prepare('UPDATE materials SET is_active = 0 WHERE id = ? AND plant_id = ?')->execute([$id, $plantId]);
    jsonResponse(['success' => true, 'message' => 'Material deactivated.']);
}

jsonResponse(['success' => false, 'error' => 'Method not allowed'], 405);
