<?php
declare(strict_types=1);

require_once __DIR__ . '/../middleware/auth.php';

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    jsonResponse(['success' => false, 'error' => 'Method not allowed'], 405);
}

$user = requireOwner();
$pdo  = getDB();
$bizId = (int)$user['business_id'];

$contentType = $_SERVER['CONTENT_TYPE'] ?? '';
$isMultipart = stripos($contentType, 'multipart/form-data') !== false;
$input = $isMultipart ? $_POST : getJsonInput();

$legalName     = trim((string)($input['legal_name'] ?? ''));
$tradeName     = trim((string)($input['trade_name'] ?? ''));
$gstin         = strtoupper(trim((string)($input['gstin'] ?? '')));
$pan           = strtoupper(trim((string)($input['pan'] ?? '')));
$phone         = preg_replace('/\D+/', '', (string)($input['phone'] ?? ''));
$email         = trim((string)($input['email'] ?? ''));
$financialYear = trim((string)($input['financial_year'] ?? '2026-27'));

if ($legalName === '' || strlen($phone) < 10) {
    jsonResponse(['success' => false, 'error' => 'Legal name and 10-digit phone number are required.'], 422);
}

$stateCode = null;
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
    jsonResponse(['success' => false, 'error' => 'Invalid email format.'], 422);
}

$logoPath = null;
if (!empty($_FILES['logo']['tmp_name']) && $_FILES['logo']['error'] === UPLOAD_ERR_OK) {
    $allowedMime = ['image/png' => 'png', 'image/jpeg' => 'jpg', 'image/webp' => 'webp'];
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime = finfo_file($finfo, $_FILES['logo']['tmp_name']);
    finfo_close($finfo);

    if (!isset($allowedMime[$mime])) {
        jsonResponse(['success' => false, 'error' => 'Logo must be PNG, JPG, or WEBP.'], 422);
    }
    if ($_FILES['logo']['size'] > 2 * 1024 * 1024) {
        jsonResponse(['success' => false, 'error' => 'Logo size must be under 2 MB.'], 422);
    }

    $uploadDir = dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'uploads';
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }
    $filename = 'logo_biz_' . $bizId . '_' . time() . '.' . $allowedMime[$mime];
    $dest = $uploadDir . DIRECTORY_SEPARATOR . $filename;
    if (!move_uploaded_file($_FILES['logo']['tmp_name'], $dest)) {
        jsonResponse(['success' => false, 'error' => 'Failed to save uploaded logo.'], 500);
    }
    $logoPath = '/uploads/' . $filename;
}

$sql = '
    UPDATE businesses
    SET legal_name = ?,
        trade_name = ?,
        gstin = ?,
        pan = ?,
        state_code = ?,
        phone = ?,
        email = ?,
        financial_year = ?,
        onboarding_step = GREATEST(onboarding_step, 2)
';
$params = [
    $legalName,
    $tradeName !== '' ? $tradeName : $legalName,
    $gstin !== '' ? $gstin : null,
    $pan !== '' ? $pan : null,
    $stateCode,
    $phone,
    $email !== '' ? $email : null,
    $financialYear !== '' ? $financialYear : '2026-27',
];

if ($logoPath !== null) {
    $sql .= ', logo_path = ?';
    $params[] = $logoPath;
}

$sql .= ' WHERE id = ?';
$params[] = $bizId;

$stmt = $pdo->prepare($sql);
$stmt->execute($params);

jsonResponse([
    'success'         => true,
    'message'         => 'Business & tax profile saved.',
    'onboarding_step' => 2,
    'state_code'      => $stateCode,
    'logo_path'       => $logoPath,
]);
