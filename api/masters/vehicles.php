<?php
declare(strict_types=1);

require_once __DIR__ . '/../accounts/_helpers.php';
require_once __DIR__ . '/../helpers/upload.php';

$method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
$pdo = getDB();

if ($method === 'GET') {
    $user = requirePermission('masters', 'view');
    $plantId = resolvePlantId($pdo, $user);

    $id = (int) ($_GET['id'] ?? 0);
    if ($id > 0) {
        $stmt = $pdo->prepare('
            SELECT v.*, v.registration_no AS vehicle_number, v.tare_weight_mt AS default_tare_mt, v.load_capacity_mt AS capacity_mt,
                   c.customer_name AS linked_customer_name, s.supplier_name AS linked_supplier_name
            FROM vehicles v
            LEFT JOIN customers c ON c.id = COALESCE(v.linked_customer_id, CASE WHEN v.ownership_type = "Customer" THEN v.owner_party_id ELSE NULL END)
            LEFT JOIN suppliers s ON s.id = CASE WHEN v.ownership_type = "Hired" THEN v.owner_party_id ELSE NULL END
            WHERE v.id = ? AND v.plant_id = ? AND v.is_active = 1
            LIMIT 1
        ');
        $stmt->execute([$id, $plantId]);
        $veh = $stmt->fetch();
        if (!$veh) {
            jsonResponse(['success' => false, 'error' => 'Vehicle not found.'], 404);
        }
        jsonResponse(['success' => true, 'vehicle' => $veh]);
    }

    $q = trim((string) ($_GET['q'] ?? ''));
    $ownershipFilter = strtoupper(trim((string) ($_GET['ownership_type'] ?? '')));
    $ownershipMap = ['OWNED' => 'Owned', 'HIRED' => 'Hired', 'CUSTOMER' => 'Customer'];

    $sql = '
        SELECT v.*, v.registration_no AS vehicle_number, v.tare_weight_mt AS default_tare_mt, v.load_capacity_mt AS capacity_mt,
               c.customer_name AS linked_customer_name, s.supplier_name AS linked_supplier_name
        FROM vehicles v
        LEFT JOIN customers c ON c.id = COALESCE(v.linked_customer_id, CASE WHEN v.ownership_type = "Customer" THEN v.owner_party_id ELSE NULL END)
        LEFT JOIN suppliers s ON s.id = CASE WHEN v.ownership_type = "Hired" THEN v.owner_party_id ELSE NULL END
        WHERE v.plant_id = ? AND v.is_active = 1
    ';
    $params = [$plantId];
    if (isset($ownershipMap[$ownershipFilter])) {
        $sql .= ' AND v.ownership_type = ?';
        $params[] = $ownershipMap[$ownershipFilter];
    }
    if ($q !== '') {
        $sql .= ' AND (v.registration_no LIKE ? OR v.driver_name LIKE ? OR v.transporter_name LIKE ?)';
        $like = "%{$q}%";
        $params[] = $like;
        $params[] = $like;
        $params[] = $like;
    }
    $sql .= ' ORDER BY v.id DESC';

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $rows = $stmt->fetchAll();

    $todayStr = date('Y-m-d');
    $soonStr = date('Y-m-d', strtotime('+30 days'));
    foreach ($rows as &$r) {
        $dates = array_filter([
            $r['rc_expiry'] ?? null,
            $r['insurance_expiry'] ?? null,
            $r['fitness_expiry'] ?? null,
            $r['permit_expiry'] ?? null,
        ]);
        if ($dates === []) {
            $r['expiry_status'] = 'VALID';
            $r['earliest_expiry'] = null;
        } else {
            sort($dates);
            $earliest = $dates[0];
            $r['earliest_expiry'] = $earliest;
            $r['expiry_status'] = $earliest < $todayStr ? 'EXPIRED' : ($earliest <= $soonStr ? 'EXPIRING_SOON' : 'VALID');
        }
    }
    jsonResponse(['success' => true, 'vehicles' => $rows]);
}

if ($method === 'POST') {
    $contentType = $_SERVER['CONTENT_TYPE'] ?? '';
    $isMultipart = stripos($contentType, 'multipart/form-data') !== false;
    $input = $isMultipart ? $_POST : getJsonInput();
    $overrideMethod = strtoupper(trim((string) ($input['_method'] ?? 'POST')));

    $user = $overrideMethod === 'PUT'
        ? requirePermission('masters', 'edit')
        : requirePermission('masters', 'create');
    $plantId = resolvePlantId($pdo, $user);

    $id = (int) ($input['id'] ?? 0);
    $existing = null;
    if ($overrideMethod === 'PUT') {
        if ($id <= 0) {
            jsonResponse(['success' => false, 'error' => 'Vehicle id is required.'], 422);
        }
        $eStmt = $pdo->prepare('SELECT * FROM vehicles WHERE id = ? AND plant_id = ? AND is_active = 1 LIMIT 1');
        $eStmt->execute([$id, $plantId]);
        $existing = $eStmt->fetch();
        if (!$existing) {
            jsonResponse(['success' => false, 'error' => 'Vehicle not found.'], 404);
        }
    }

    $regNo = strtoupper(preg_replace('/\s+/', '', (string) ($input['registration_no'] ?? $input['vehicle_number'] ?? '')) ?? '');
    $rawType = trim((string) ($input['vehicle_type'] ?? 'Tipper'));
    $typeMap = ['TIPPER' => 'Tipper', 'HYVA' => 'Hyva', 'TRACTOR' => 'Tractor', 'TAURUS' => 'Taurus', 'TRAILER' => 'Trailer', 'OTHER' => 'Other'];
    $vehicleType = $typeMap[strtoupper($rawType)] ?? $rawType;
    $rawOwner = trim((string) ($input['ownership_type'] ?? 'Owned'));
    $ownerMap = ['OWNED' => 'Owned', 'HIRED' => 'Hired', 'CUSTOMER' => 'Customer'];
    $ownershipType = $ownerMap[strtoupper($rawOwner)] ?? $rawOwner;

    $ownerPartyId = !empty($input['owner_party_id']) ? (int) $input['owner_party_id'] : null;
    $linkedCustId = !empty($input['linked_customer_id']) ? (int) $input['linked_customer_id'] : ($ownershipType === 'Customer' ? $ownerPartyId : null);
    if ($ownerPartyId === null && $linkedCustId !== null) {
        $ownerPartyId = $linkedCustId;
    }
    $transporterName = trim((string) ($input['transporter_name'] ?? '')) ?: null;
    $tareMt = max(0.0, (float) ($input['tare_weight_mt'] ?? $input['default_tare_mt'] ?? 0));
    $capacityMt = max(0.0, (float) ($input['load_capacity_mt'] ?? $input['capacity_mt'] ?? 0));
    $driverName = trim((string) ($input['driver_name'] ?? '')) ?: null;
    $driverMobile = preg_replace('/\D+/', '', (string) ($input['driver_mobile'] ?? '')) ?: null;

    $rcExpiry = trim((string) ($input['rc_expiry'] ?? '')) ?: null;
    $insuranceExpiry = trim((string) ($input['insurance_expiry'] ?? '')) ?: null;
    $fitnessExpiry = trim((string) ($input['fitness_expiry'] ?? '')) ?: null;
    $permitExpiry = trim((string) ($input['permit_expiry'] ?? '')) ?: null;

    $allowedTypes = ['Tipper', 'Hyva', 'Tractor', 'Taurus', 'Trailer', 'Other'];
    $allowedOwnership = ['Owned', 'Hired', 'Customer'];
    if (!in_array($vehicleType, $allowedTypes, true)) {
        $vehicleType = 'Other';
    }
    if (!in_array($ownershipType, $allowedOwnership, true)) {
        $ownershipType = 'Owned';
    }

    if ($regNo === '' || strlen($regNo) < 4) {
        jsonResponse(['success' => false, 'error' => 'Valid vehicle registration number is required.'], 422);
    }

    // Duplicate registration check
    $dupStmt = $pdo->prepare('SELECT id FROM vehicles WHERE plant_id = ? AND registration_no = ? AND id != ? LIMIT 1');
    $dupStmt->execute([$plantId, $regNo, $id]);
    if ($dupStmt->fetch()) {
        jsonResponse(['success' => false, 'error' => "Vehicle {$regNo} is already registered."], 409);
    }

    $uploadedPhoto = handleOptionalImageUpload('photo', 'vehicles');
    $removePhoto = filter_var($input['remove_photo'] ?? false, FILTER_VALIDATE_BOOLEAN);

    try {
        if ($overrideMethod === 'PUT' && $existing) {
            $newPhotoPath = $existing['photo_path'];
            if ($uploadedPhoto !== null) {
                deleteUploadedImage($existing['photo_path']);
                $newPhotoPath = $uploadedPhoto;
            } elseif ($removePhoto) {
                deleteUploadedImage($existing['photo_path']);
                $newPhotoPath = null;
            }

            $upd = $pdo->prepare('
                UPDATE vehicles
                SET registration_no = ?, vehicle_type = ?, ownership_type = ?, owner_party_id = ?, linked_customer_id = ?,
                    transporter_name = ?, tare_weight_mt = ?, load_capacity_mt = ?, driver_name = ?,
                    driver_mobile = ?, rc_expiry = ?, insurance_expiry = ?, fitness_expiry = ?,
                    permit_expiry = ?, photo_path = ?
                WHERE id = ? AND plant_id = ?
            ');
            $upd->execute([
                $regNo, $vehicleType, $ownershipType, $ownerPartyId, $linkedCustId, $transporterName,
                $tareMt, $capacityMt, $driverName, $driverMobile,
                $rcExpiry, $insuranceExpiry, $fitnessExpiry, $permitExpiry, $newPhotoPath,
                $id, $plantId,
            ]);
            $vehId = $id;
        } else {
            $ins = $pdo->prepare('
                INSERT INTO vehicles
                    (plant_id, registration_no, vehicle_type, ownership_type, owner_party_id, linked_customer_id,
                     transporter_name, tare_weight_mt, load_capacity_mt, driver_name, driver_mobile,
                     rc_expiry, insurance_expiry, fitness_expiry, permit_expiry, photo_path, is_active)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1)
            ');
            $ins->execute([
                $plantId, $regNo, $vehicleType, $ownershipType, $ownerPartyId, $linkedCustId,
                $transporterName, $tareMt, $capacityMt, $driverName, $driverMobile,
                $rcExpiry, $insuranceExpiry, $fitnessExpiry, $permitExpiry, $uploadedPhoto,
            ]);
            $vehId = (int) $pdo->lastInsertId();
        }

        $out = $pdo->prepare('SELECT * FROM vehicles WHERE id = ? LIMIT 1');
        $out->execute([$vehId]);
        jsonResponse([
            'success' => true,
            'message' => $overrideMethod === 'PUT' ? 'Vehicle updated.' : 'Vehicle registered.',
            'vehicle' => $out->fetch(),
        ], $overrideMethod === 'PUT' ? 200 : 201);
    } catch (Throwable $e) {
        if ($uploadedPhoto !== null) {
            deleteUploadedImage($uploadedPhoto);
        }
        jsonResponse(['success' => false, 'error' => 'Failed to save vehicle: ' . $e->getMessage()], 500);
    }
}

if ($method === 'DELETE') {
    $user = requirePermission('masters', 'delete');
    $plantId = resolvePlantId($pdo, $user);
    $input = getJsonInput();
    $id = (int) ($input['id'] ?? $_GET['id'] ?? 0);
    if ($id <= 0) {
        jsonResponse(['success' => false, 'error' => 'Vehicle id is required.'], 422);
    }
    $pdo->prepare('UPDATE vehicles SET is_active = 0 WHERE id = ? AND plant_id = ?')->execute([$id, $plantId]);
    jsonResponse(['success' => true, 'message' => 'Vehicle archived.']);
}

jsonResponse(['success' => false, 'error' => 'Method not allowed'], 405);
