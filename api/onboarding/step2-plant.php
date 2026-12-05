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

$plantName   = trim((string)($input['plant_name'] ?? ''));
$address     = trim((string)($input['address'] ?? ''));
$gpsPin      = trim((string)($input['gps_pin'] ?? ''));
$capacityTph = (float)($input['capacity_tph'] ?? 0);

$crusherExpiry  = trim((string)($input['crusher_license_expiry'] ?? '')) ?: null;
$pollutionExpiry = trim((string)($input['pollution_cto_expiry'] ?? '')) ?: null;
$miningExpiry   = trim((string)($input['mining_lease_expiry'] ?? '')) ?: null;
$machines       = is_array($input['machines'] ?? null) ? $input['machines'] : [];

if ($plantName === '' || $capacityTph <= 0) {
    jsonResponse(['success' => false, 'error' => 'Plant name and capacity (TPH > 0) are required.'], 422);
}

$allowedTypes = ['Jaw Crusher', 'Cone Crusher', 'VSI', 'Vibrating Screen', 'DG Set', 'Weighbridge', 'Other'];

try {
    $pdo->beginTransaction();

    $existing = $pdo->prepare('SELECT id FROM plants WHERE business_id = ? ORDER BY id ASC LIMIT 1');
    $existing->execute([$bizId]);
    $plantRow = $existing->fetch();

    if ($plantRow) {
        $plantId = (int)$plantRow['id'];
        $upd = $pdo->prepare('
            UPDATE plants
            SET plant_name = ?, address = ?, gps_pin = ?, capacity_tph = ?,
                crusher_license_expiry = ?, pollution_cto_expiry = ?, mining_lease_expiry = ?
            WHERE id = ? AND business_id = ?
        ');
        $upd->execute([
            $plantName,
            $address !== '' ? $address : null,
            $gpsPin !== '' ? $gpsPin : null,
            $capacityTph,
            $crusherExpiry,
            $pollutionExpiry,
            $miningExpiry,
            $plantId,
            $bizId,
        ]);
    } else {
        $ins = $pdo->prepare('
            INSERT INTO plants (business_id, plant_name, address, gps_pin, capacity_tph, crusher_license_expiry, pollution_cto_expiry, mining_lease_expiry)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)
        ');
        $ins->execute([
            $bizId,
            $plantName,
            $address !== '' ? $address : null,
            $gpsPin !== '' ? $gpsPin : null,
            $capacityTph,
            $crusherExpiry,
            $pollutionExpiry,
            $miningExpiry,
        ]);
        $plantId = (int)$pdo->lastInsertId();
    }

    // Link owner to this plant if not yet linked
    $pdo->prepare('UPDATE users SET plant_id = ? WHERE id = ? AND plant_id IS NULL')->execute([$plantId, (int)$user['id']]);

    // Replace machines
    $pdo->prepare('DELETE FROM plant_machines WHERE plant_id = ?')->execute([$plantId]);
    $mIns = $pdo->prepare('INSERT INTO plant_machines (plant_id, machine_name, machine_type, status) VALUES (?, ?, ?, ?)');
    foreach ($machines as $m) {
        $mName = trim((string)($m['machine_name'] ?? ''));
        $mType = (string)($m['machine_type'] ?? 'Other');
        if ($mName === '') {
            continue;
        }
        if (!in_array($mType, $allowedTypes, true)) {
            $mType = 'Other';
        }
        $mIns->execute([$plantId, $mName, $mType, 'ACTIVE']);
    }

    $pdo->prepare('UPDATE businesses SET onboarding_step = GREATEST(onboarding_step, 3) WHERE id = ?')->execute([$bizId]);
    $pdo->commit();

    jsonResponse([
        'success'         => true,
        'message'         => 'Plant & machinery setup saved.',
        'plant_id'        => $plantId,
        'onboarding_step' => 3,
    ]);
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    jsonResponse(['success' => false, 'error' => 'Failed to save plant setup: ' . $e->getMessage()], 500);
}
