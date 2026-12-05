<?php
declare(strict_types=1);

require_once __DIR__ . '/../middleware/auth.php';

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    jsonResponse(['success' => false, 'error' => 'Method not allowed'], 405);
}

$user  = requireOwner();
$pdo   = getDB();
$bizId = (int)$user['business_id'];
$input = getJsonInput();

$plantStmt = $pdo->prepare('SELECT id FROM plants WHERE business_id = ? ORDER BY id ASC LIMIT 1');
$plantStmt->execute([$bizId]);
$plant = $plantStmt->fetch();
if (!$plant) {
    jsonResponse(['success' => false, 'error' => 'Please complete Step 2 (Plant Setup) first.'], 422);
}
$plantId = (int)$plant['id'];

$dieselOpening = max(0, (float)($input['diesel_opening_liters'] ?? 0));
$materials     = is_array($input['materials'] ?? null) ? $input['materials'] : [];

if (count($materials) === 0) {
    jsonResponse(['success' => false, 'error' => 'Please select at least one material.'], 422);
}

$allowedUnits = ['MT', 'CFT', 'BRASS'];

try {
    $pdo->beginTransaction();

    $pdo->prepare('UPDATE plants SET diesel_opening_liters = ? WHERE id = ?')->execute([$dieselOpening, $plantId]);

    $pdo->prepare('DELETE FROM materials WHERE plant_id = ?')->execute([$plantId]);
    $ins = $pdo->prepare('
        INSERT INTO materials (plant_id, material_name, category, hsn_code, gst_rate, primary_unit, conversion_factor, opening_stock, is_active)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, 1)
    ');

    foreach ($materials as $mat) {
        $name = trim((string)($mat['material_name'] ?? ''));
        if ($name === '') {
            continue;
        }
        $category = (($mat['category'] ?? 'FINISHED') === 'RAW') ? 'RAW' : 'FINISHED';
        $hsn      = trim((string)($mat['hsn_code'] ?? '2517')) ?: '2517';
        $gstRate  = (float)($mat['gst_rate'] ?? 5.00);
        $unit     = in_array($mat['primary_unit'] ?? 'MT', $allowedUnits, true) ? $mat['primary_unit'] : 'MT';
        $conv     = max(0.0001, (float)($mat['conversion_factor'] ?? 1.0));
        $opening  = max(0, (float)($mat['opening_stock'] ?? 0));

        $ins->execute([$plantId, $name, $category, $hsn, $gstRate, $unit, $conv, $opening]);
    }

    $pdo->prepare('UPDATE businesses SET onboarding_step = GREATEST(onboarding_step, 5) WHERE id = ?')->execute([$bizId]);
    $pdo->commit();

    jsonResponse([
        'success'         => true,
        'message'         => 'Aggregate catalog & opening stock saved.',
        'onboarding_step' => 5,
    ]);
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    jsonResponse(['success' => false, 'error' => 'Failed to save materials: ' . $e->getMessage()], 500);
}
