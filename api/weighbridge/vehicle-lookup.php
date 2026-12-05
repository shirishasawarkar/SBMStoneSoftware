<?php
declare(strict_types=1);

require_once __DIR__ . '/_wb_helpers.php';

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'GET') {
    jsonResponse(['success' => false, 'error' => 'Method not allowed'], 405);
}

$user = requirePermission('weighbridge', 'view');
$pdo = getDB();
$plantId = resolvePlantId($pdo, $user);

$regNo = strtoupper(preg_replace('/\s+/', '', (string) ($_GET['vehicle_number'] ?? '')) ?? '');
if ($regNo === '') {
    jsonResponse(['success' => false, 'error' => 'vehicle_number is required.'], 422);
}

$vStmt = $pdo->prepare('
    SELECT v.*, v.registration_no AS vehicle_number, v.tare_weight_mt AS default_tare_mt,
           v.load_capacity_mt AS capacity_mt,
           c.customer_name AS linked_customer_name, s.supplier_name AS linked_supplier_name
    FROM vehicles v
    LEFT JOIN customers c ON c.id = COALESCE(v.linked_customer_id, CASE WHEN v.ownership_type = "Customer" THEN v.owner_party_id ELSE NULL END)
    LEFT JOIN suppliers s ON s.id = CASE WHEN v.ownership_type = "Hired" THEN v.owner_party_id ELSE NULL END
    WHERE v.plant_id = ? AND v.registration_no = ? AND v.is_active = 1
    LIMIT 1
');
$vStmt->execute([$plantId, $regNo]);
$vehicle = $vStmt->fetch() ?: null;

$inwStmt = $pdo->prepare("
    SELECT i.*, s.supplier_name, m.material_name
    FROM inward_slips i
    INNER JOIN suppliers s ON s.id = i.supplier_id
    INNER JOIN materials m ON m.id = i.material_id
    WHERE i.plant_id = ? AND i.vehicle_number = ? AND i.status = 'PENDING_TARE'
    ORDER BY i.id DESC
    LIMIT 1
");
$inwStmt->execute([$plantId, $regNo]);
$openInward = $inwStmt->fetch() ?: null;

$dcStmt = $pdo->prepare("
    SELECT d.*, c.customer_name, cs.site_name, m.material_name
    FROM delivery_challans d
    INNER JOIN customers c ON c.id = d.customer_id
    LEFT JOIN customer_sites cs ON cs.id = d.site_id
    INNER JOIN materials m ON m.id = d.material_id
    WHERE d.plant_id = ? AND d.vehicle_number = ? AND d.status = 'PENDING_GROSS'
    ORDER BY d.id DESC
    LIMIT 1
");
$dcStmt->execute([$plantId, $regNo]);
$openDispatch = $dcStmt->fetch() ?: null;

jsonResponse([
    'success'       => true,
    'vehicle'       => $vehicle,
    'open_inward'   => $openInward,
    'open_dispatch' => $openDispatch,
]);
