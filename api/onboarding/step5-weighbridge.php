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

$skip          = !empty($input['skip']);
$comPort       = trim((string)($input['com_port'] ?? 'COM3')) ?: 'COM3';
$baudRate      = max(1200, (int)($input['baud_rate'] ?? 9600));
$cameraIpUrl   = trim((string)($input['camera_ip_url'] ?? ''));
$printerFormat = (string)($input['printer_format'] ?? '80mm_Thermal');
$allowedFormats = ['80mm_Thermal', 'A5', 'A4'];
if (!in_array($printerFormat, $allowedFormats, true)) {
    $printerFormat = '80mm_Thermal';
}

try {
    $pdo->beginTransaction();

    if (!$skip) {
        $stmt = $pdo->prepare('
            INSERT INTO weighbridge_settings (plant_id, com_port, baud_rate, camera_ip_url, printer_format)
            VALUES (?, ?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE
                com_port = VALUES(com_port),
                baud_rate = VALUES(baud_rate),
                camera_ip_url = VALUES(camera_ip_url),
                printer_format = VALUES(printer_format)
        ');
        $stmt->execute([
            $plantId,
            $comPort,
            $baudRate,
            $cameraIpUrl !== '' ? $cameraIpUrl : null,
            $printerFormat,
        ]);
    }

    $pdo->prepare('UPDATE businesses SET onboarding_step = GREATEST(onboarding_step, 6) WHERE id = ?')->execute([$bizId]);
    $pdo->commit();

    jsonResponse([
        'success'         => true,
        'message'         => $skip ? 'Weighbridge setup skipped.' : 'Weighbridge & printer settings saved.',
        'onboarding_step' => 6,
    ]);
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    jsonResponse(['success' => false, 'error' => 'Failed to save weighbridge settings: ' . $e->getMessage()], 500);
}
