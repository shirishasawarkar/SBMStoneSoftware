<?php
declare(strict_types=1);

require_once __DIR__ . '/../middleware/auth.php';

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'GET') {
    jsonResponse(['success' => false, 'error' => 'Method not allowed'], 405);
}

$user = requireAuth();
$pdo  = getDB();
$bizId = (int)$user['business_id'];

$bizStmt = $pdo->prepare('SELECT * FROM businesses WHERE id = ? LIMIT 1');
$bizStmt->execute([$bizId]);
$business = $bizStmt->fetch() ?: null;

$plantStmt = $pdo->prepare('SELECT * FROM plants WHERE business_id = ? ORDER BY id ASC LIMIT 1');
$plantStmt->execute([$bizId]);
$plant = $plantStmt->fetch() ?: null;

$machines = [];
$docSeries = [];
$materials = [];
$weighbridge = null;

if ($plant) {
    $plantId = (int)$plant['id'];

    $mStmt = $pdo->prepare('SELECT * FROM plant_machines WHERE plant_id = ? ORDER BY id ASC');
    $mStmt->execute([$plantId]);
    $machines = $mStmt->fetchAll();

    $dStmt = $pdo->prepare('SELECT * FROM document_series WHERE plant_id = ? ORDER BY id ASC');
    $dStmt->execute([$plantId]);
    $docSeries = $dStmt->fetchAll();

    $matStmt = $pdo->prepare('SELECT * FROM materials WHERE plant_id = ? ORDER BY id ASC');
    $matStmt->execute([$plantId]);
    $materials = $matStmt->fetchAll();

    $wbStmt = $pdo->prepare('SELECT * FROM weighbridge_settings WHERE plant_id = ? LIMIT 1');
    $wbStmt->execute([$plantId]);
    $weighbridge = $wbStmt->fetch() ?: null;
}

$staffStmt = $pdo->prepare('
    SELECT u.id, u.full_name, u.mobile, u.email, u.role_id, u.is_active, r.role_name
    FROM users u
    INNER JOIN roles r ON r.id = u.role_id
    WHERE u.business_id = ? AND u.id != ?
    ORDER BY u.id ASC
');
$staffStmt->execute([$bizId, (int)$user['id']]);
$staff = $staffStmt->fetchAll();

$rolesStmt = $pdo->query('SELECT id, role_name, description FROM roles ORDER BY id ASC');
$roles = $rolesStmt->fetchAll();

jsonResponse([
    'success'              => true,
    'onboarding_step'      => $business ? (int)$business['onboarding_step'] : 1,
    'onboarding_completed' => $business ? (int)$business['onboarding_completed'] : 0,
    'business'             => $business,
    'plant'                => $plant,
    'machines'             => $machines,
    'document_series'      => $docSeries,
    'materials'            => $materials,
    'weighbridge'          => $weighbridge,
    'staff'                => $staff,
    'roles'                => $roles,
]);
