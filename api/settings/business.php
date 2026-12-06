<?php
declare(strict_types=1);

require_once __DIR__ . '/../middleware/auth.php';
require_once __DIR__ . '/../helpers/audit.php';

$user   = requireOwner();
$pdo    = getDB();
$bizId  = (int)$user['business_id'];
$method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');

$fetchData = static function (PDO $pdo, int $bizId): array {
    $bStmt = $pdo->prepare('SELECT * FROM businesses WHERE id = ? LIMIT 1');
    $bStmt->execute([$bizId]);
    $business = $bStmt->fetch() ?: null;

    $pStmt = $pdo->prepare('SELECT * FROM plants WHERE business_id = ? ORDER BY id ASC LIMIT 1');
    $pStmt->execute([$bizId]);
    $plant = $pStmt->fetch() ?: null;

    return [$business, $plant];
};

if ($method === 'GET') {
    [$business, $plant] = $fetchData($pdo, $bizId);
    if (!$business) {
        jsonResponse(['success' => false, 'error' => 'Business profile not found.'], 404);
    }
    jsonResponse([
        'success'  => true,
        'business' => $business,
        'plant'    => $plant,
    ]);
}

if ($method !== 'POST') {
    jsonResponse(['success' => false, 'error' => 'Method not allowed'], 405);
}

$contentType = $_SERVER['CONTENT_TYPE'] ?? '';
$isMultipart = stripos($contentType, 'multipart/form-data') !== false;
$input       = $isMultipart ? $_POST : getJsonInput();

[$oldBusiness, $oldPlant] = $fetchData($pdo, $bizId);
if (!$oldBusiness) {
    jsonResponse(['success' => false, 'error' => 'Business profile not found.'], 404);
}

$legalName           = trim((string)($input['legal_name'] ?? ''));
$tradeName           = trim((string)($input['trade_name'] ?? ''));
$gstin               = strtoupper(trim((string)($input['gstin'] ?? '')));
$pan                 = strtoupper(trim((string)($input['pan'] ?? '')));
$phone               = preg_replace('/\D+/', '', (string)($input['phone'] ?? '')) ?? '';
$email               = trim((string)($input['email'] ?? ''));
$financialYear       = trim((string)($input['financial_year'] ?? '2026-27'));
$defaultGstRate      = round((float)($input['default_gst_rate'] ?? 5.0), 2);
$defaultPaymentTerms = trim((string)($input['default_payment_terms'] ?? 'Net 15 Days'));
$bankName            = trim((string)($input['bank_name'] ?? ''));
$accountNumber       = trim((string)($input['account_number'] ?? ''));
$ifscCode            = strtoupper(trim((string)($input['ifsc_code'] ?? '')));
$upiId               = trim((string)($input['upi_id'] ?? ''));

$plantName           = trim((string)($input['plant_name'] ?? ''));
$plantAddress        = trim((string)($input['address'] ?? ''));
$gpsPin              = trim((string)($input['gps_pin'] ?? ''));
$capacityTph         = round((float)($input['capacity_tph'] ?? 0), 2);
$dieselOpening       = round((float)($input['diesel_opening_liters'] ?? 0), 2);
$crusherLicExpiry    = trim((string)($input['crusher_license_expiry'] ?? '')) ?: null;
$pollutionCtoExpiry  = trim((string)($input['pollution_cto_expiry'] ?? '')) ?: null;
$miningLeaseExpiry   = trim((string)($input['mining_lease_expiry'] ?? '')) ?: null;

if ($legalName === '' || strlen($phone) < 10) {
    jsonResponse(['success' => false, 'error' => 'Legal name and at least 10-digit phone number are required.'], 422);
}

$stateCode = trim((string)($input['state_code'] ?? '')) ?: null;
if ($gstin !== '') {
    if (!preg_match('/^[0-9]{2}[A-Z]{5}[0-9]{4}[A-Z]{1}[1-9A-Z]{1}Z[0-9A-Z]{1}$/', $gstin)) {
        jsonResponse(['success' => false, 'error' => 'Invalid 15-character GSTIN format.'], 422);
    }
    $stateCode = substr($gstin, 0, 2);
}

if ($pan !== '' && !preg_match('/^[A-Z]{5}[0-9]{4}[A-Z]{1}$/', $pan)) {
    jsonResponse(['success' => false, 'error' => 'Invalid 10-character PAN format.'], 422);
}

if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    jsonResponse(['success' => false, 'error' => 'Invalid email address format.'], 422);
}

foreach (['Crusher License Expiry' => $crusherLicExpiry, 'Pollution CTO Expiry' => $pollutionCtoExpiry, 'Mining Lease Expiry' => $miningLeaseExpiry] as $lbl => $dVal) {
    if ($dVal !== null && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $dVal)) {
        jsonResponse(['success' => false, 'error' => "{$lbl} must be in YYYY-MM-DD format."], 422);
    }
}

$logoPath = $oldBusiness['logo_path'] ?? null;
if (!empty($_FILES['logo']['tmp_name']) && (int)($_FILES['logo']['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK) {
    $allowedMime = ['image/png' => 'png', 'image/jpeg' => 'jpg', 'image/webp' => 'webp'];
    $finfo       = finfo_open(FILEINFO_MIME_TYPE);
    $mime        = $finfo !== false ? (string)finfo_file($finfo, (string)$_FILES['logo']['tmp_name']) : '';
    if ($finfo !== false) {
        finfo_close($finfo);
    }

    if (!isset($allowedMime[$mime])) {
        jsonResponse(['success' => false, 'error' => 'Logo must be PNG, JPG, or WEBP.'], 422);
    }
    if ((int)$_FILES['logo']['size'] > 2 * 1024 * 1024) {
        jsonResponse(['success' => false, 'error' => 'Logo size must be under 2 MB.'], 422);
    }

    $uploadDir = dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'uploads';
    if (!is_dir($uploadDir) && !mkdir($uploadDir, 0755, true) && !is_dir($uploadDir)) {
        jsonResponse(['success' => false, 'error' => 'Failed to create uploads directory.'], 500);
    }

    $filename = 'logo_biz_' . $bizId . '_' . time() . '.' . $allowedMime[$mime];
    $dest     = $uploadDir . DIRECTORY_SEPARATOR . $filename;
    if (!move_uploaded_file((string)$_FILES['logo']['tmp_name'], $dest)) {
        jsonResponse(['success' => false, 'error' => 'Failed to save uploaded logo.'], 500);
    }
    $logoPath = '/uploads/' . $filename;
}

try {
    $pdo->beginTransaction();

    $updBiz = $pdo->prepare('
        UPDATE businesses
        SET legal_name = ?,
            trade_name = ?,
            logo_path = ?,
            gstin = ?,
            pan = ?,
            state_code = ?,
            phone = ?,
            email = ?,
            financial_year = ?,
            default_gst_rate = ?,
            default_payment_terms = ?,
            bank_name = ?,
            account_number = ?,
            ifsc_code = ?,
            upi_id = ?
        WHERE id = ?
    ');
    $updBiz->execute([
        $legalName,
        $tradeName !== '' ? $tradeName : $legalName,
        $logoPath,
        $gstin !== '' ? $gstin : null,
        $pan !== '' ? $pan : null,
        $stateCode,
        $phone,
        $email !== '' ? $email : null,
        $financialYear !== '' ? $financialYear : '2026-27',
        $defaultGstRate,
        $defaultPaymentTerms !== '' ? $defaultPaymentTerms : 'Net 15 Days',
        $bankName !== '' ? $bankName : null,
        $accountNumber !== '' ? $accountNumber : null,
        $ifscCode !== '' ? $ifscCode : null,
        $upiId !== '' ? $upiId : null,
        $bizId,
    ]);

    $plantId = $oldPlant ? (int)$oldPlant['id'] : 0;
    if ($plantName !== '') {
        if ($plantId > 0) {
            $updPlant = $pdo->prepare('
                UPDATE plants
                SET plant_name = ?,
                    address = ?,
                    gps_pin = ?,
                    capacity_tph = ?,
                    crusher_license_expiry = ?,
                    pollution_cto_expiry = ?,
                    mining_lease_expiry = ?,
                    diesel_opening_liters = ?
                WHERE id = ? AND business_id = ?
            ');
            $updPlant->execute([
                $plantName,
                $plantAddress !== '' ? $plantAddress : null,
                $gpsPin !== '' ? $gpsPin : null,
                $capacityTph,
                $crusherLicExpiry,
                $pollutionCtoExpiry,
                $miningLeaseExpiry,
                $dieselOpening,
                $plantId,
                $bizId,
            ]);
        } else {
            $insPlant = $pdo->prepare('
                INSERT INTO plants
                    (business_id, plant_name, address, gps_pin, capacity_tph, crusher_license_expiry, pollution_cto_expiry, mining_lease_expiry, diesel_opening_liters)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
            ');
            $insPlant->execute([
                $bizId,
                $plantName,
                $plantAddress !== '' ? $plantAddress : null,
                $gpsPin !== '' ? $gpsPin : null,
                $capacityTph,
                $crusherLicExpiry,
                $pollutionCtoExpiry,
                $miningLeaseExpiry,
                $dieselOpening,
            ]);
            $plantId = (int)$pdo->lastInsertId();
        }
    }

    if ($plantId > 0) {
        logAuditEvent(
            $pdo,
            $plantId,
            (int)$user['id'],
            'settings',
            'businesses',
            $bizId,
            'UPDATE',
            "Updated business & plant profile ({$legalName})",
            ['business' => $oldBusiness, 'plant' => $oldPlant],
            ['legal_name' => $legalName, 'trade_name' => $tradeName, 'gstin' => $gstin, 'plant_name' => $plantName],
            'Super Admin My Business update'
        );
    }

    $pdo->commit();

    [$updatedBusiness, $updatedPlant] = $fetchData($pdo, $bizId);
    jsonResponse([
        'success'  => true,
        'message'  => 'Business and plant details updated successfully.',
        'business' => $updatedBusiness,
        'plant'    => $updatedPlant,
    ]);
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    jsonResponse(['success' => false, 'error' => 'Failed to save business details: ' . $e->getMessage()], 500);
}
