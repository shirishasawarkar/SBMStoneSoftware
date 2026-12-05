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
        $stmt = $pdo->prepare('SELECT * FROM suppliers WHERE id = ? AND plant_id = ? AND is_active = 1 LIMIT 1');
        $stmt->execute([$id, $plantId]);
        $sup = $stmt->fetch();
        if (!$sup) {
            jsonResponse(['success' => false, 'error' => 'Supplier not found.'], 404);
        }
        jsonResponse(['success' => true, 'supplier' => $sup]);
    }

    $q = trim((string) ($_GET['q'] ?? ''));
    $rawCat = trim((string) ($_GET['category'] ?? ''));
    $catMap = [
        'BOULDER_QUARRY' => 'Boulder / Quarry',
        'DIESEL'         => 'Diesel',
        'SPARE_PARTS'    => 'Spare Parts',
        'TRANSPORTER'    => 'Transporter',
        'OTHER'          => 'Other',
    ];
    $catFilter = $catMap[strtoupper($rawCat)] ?? $rawCat;

    $sql = 'SELECT * FROM suppliers WHERE plant_id = ? AND is_active = 1';
    $params = [$plantId];
    if ($catFilter !== '' && in_array($catFilter, ['Boulder / Quarry', 'Diesel', 'Spare Parts', 'Transporter', 'Other'], true)) {
        $sql .= ' AND category = ?';
        $params[] = $catFilter;
    }
    if ($q !== '') {
        $sql .= ' AND (supplier_name LIKE ? OR mobile LIKE ? OR gstin LIKE ? OR category LIKE ?)';
        $like = "%{$q}%";
        $params[] = $like;
        $params[] = $like;
        $params[] = $like;
        $params[] = $like;
    }
    $sql .= ' ORDER BY id DESC';

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    jsonResponse(['success' => true, 'suppliers' => $stmt->fetchAll()]);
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
            jsonResponse(['success' => false, 'error' => 'Supplier id is required.'], 422);
        }
        $eStmt = $pdo->prepare('SELECT * FROM suppliers WHERE id = ? AND plant_id = ? AND is_active = 1 LIMIT 1');
        $eStmt->execute([$id, $plantId]);
        $existing = $eStmt->fetch();
        if (!$existing) {
            jsonResponse(['success' => false, 'error' => 'Supplier not found.'], 404);
        }
    }

    $supplierName = trim((string) ($input['supplier_name'] ?? ''));
    $category = trim((string) ($input['category'] ?? 'Other'));
    $allowedCats = ['Boulder / Quarry', 'Diesel', 'Spare Parts', 'Transporter', 'Other'];
    if (!in_array($category, $allowedCats, true)) {
        $category = 'Other';
    }
    $contactPerson = trim((string) ($input['contact_person'] ?? '')) ?: null;
    $mobile = preg_replace('/\D+/', '', (string) ($input['mobile'] ?? '')) ?? '';
    $email = trim((string) ($input['email'] ?? '')) ?: null;
    $gstin = strtoupper(trim((string) ($input['gstin'] ?? ''))) ?: null;
    $address = trim((string) ($input['address'] ?? '')) ?: null;
    $openingBalance = round((float) ($input['opening_balance'] ?? 0), 2);
    $paymentTerms = trim((string) ($input['payment_terms'] ?? '15 Days')) ?: '15 Days';
    $remarks = trim((string) ($input['remarks'] ?? '')) ?: null;

    if ($supplierName === '' || strlen($mobile) < 10) {
        jsonResponse(['success' => false, 'error' => 'Supplier name and 10-digit mobile number are required.'], 422);
    }
    if ($gstin !== null && !preg_match('/^[0-9]{2}[A-Z]{5}[0-9]{4}[A-Z][1-9A-Z]Z[0-9A-Z]$/', $gstin)) {
        jsonResponse(['success' => false, 'error' => 'Invalid 15-character GSTIN format.'], 422);
    }
    if ($email !== null && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        jsonResponse(['success' => false, 'error' => 'Invalid email format.'], 422);
    }

    $uploadedPhoto = handleOptionalImageUpload('photo', 'suppliers');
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
                UPDATE suppliers
                SET supplier_name = ?, category = ?, contact_person = ?, mobile = ?, email = ?,
                    gstin = ?, address = ?, opening_balance = ?, payment_terms = ?, remarks = ?, photo_path = ?
                WHERE id = ? AND plant_id = ?
            ');
            $upd->execute([
                $supplierName, $category, $contactPerson, $mobile, $email,
                $gstin, $address, $openingBalance, $paymentTerms, $remarks, $newPhotoPath,
                $id, $plantId,
            ]);
            $supId = $id;
        } else {
            $ins = $pdo->prepare('
                INSERT INTO suppliers
                    (plant_id, supplier_name, category, contact_person, mobile, email, gstin,
                     address, opening_balance, payment_terms, remarks, photo_path, is_active)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1)
            ');
            $ins->execute([
                $plantId, $supplierName, $category, $contactPerson, $mobile, $email, $gstin,
                $address, $openingBalance, $paymentTerms, $remarks, $uploadedPhoto,
            ]);
            $supId = (int) $pdo->lastInsertId();
        }

        $out = $pdo->prepare('SELECT * FROM suppliers WHERE id = ? LIMIT 1');
        $out->execute([$supId]);
        jsonResponse([
            'success'  => true,
            'message'  => $overrideMethod === 'PUT' ? 'Supplier updated.' : 'Supplier saved.',
            'supplier' => $out->fetch(),
        ], $overrideMethod === 'PUT' ? 200 : 201);
    } catch (Throwable $e) {
        if ($uploadedPhoto !== null) {
            deleteUploadedImage($uploadedPhoto);
        }
        jsonResponse(['success' => false, 'error' => 'Failed to save supplier: ' . $e->getMessage()], 500);
    }
}

if ($method === 'DELETE') {
    $user = requirePermission('masters', 'delete');
    $plantId = resolvePlantId($pdo, $user);
    $input = getJsonInput();
    $id = (int) ($input['id'] ?? $_GET['id'] ?? 0);
    if ($id <= 0) {
        jsonResponse(['success' => false, 'error' => 'Supplier id is required.'], 422);
    }
    $pdo->prepare('UPDATE suppliers SET is_active = 0 WHERE id = ? AND plant_id = ?')->execute([$id, $plantId]);
    jsonResponse(['success' => true, 'message' => 'Supplier archived.']);
}

jsonResponse(['success' => false, 'error' => 'Method not allowed'], 405);
