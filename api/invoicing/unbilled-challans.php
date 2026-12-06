<?php
declare(strict_types=1);

require_once __DIR__ . '/../middleware/auth.php';

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'GET') {
    jsonResponse(['success' => false, 'error' => 'Method not allowed'], 405);
}

$user = requirePermission('invoicing', 'view');
$pdo = getDB();
$plantId = (int)$user['plant_id'];
$bizId = (int)$user['business_id'];

$customerId = (int)($_GET['customer_id'] ?? 0);
$siteId = (int)($_GET['site_id'] ?? 0);
$fromDate = trim((string)($_GET['from'] ?? ''));
$toDate = trim((string)($_GET['to'] ?? ''));

$bizStmt = $pdo->prepare('SELECT state_code, gstin FROM businesses WHERE id = ? LIMIT 1');
$bizStmt->execute([$bizId]);
$biz = $bizStmt->fetch() ?: ['state_code' => '', 'gstin' => ''];
$bizStateCode = trim((string)($biz['state_code'] ?? ''));
if ($bizStateCode === '' && !empty($biz['gstin']) && strlen((string)$biz['gstin']) >= 2) {
    $bizStateCode = substr((string)$biz['gstin'], 0, 2);
}

$customer = null;
$supplyType = 'INTRA_STATE';
if ($customerId > 0) {
    $cStmt = $pdo->prepare('
        SELECT id, customer_name, gstin, billing_address, SUBSTRING(gstin, 1, 2) AS state_code, whatsapp_number AS whatsapp_no, mobile AS phone
        FROM customers
        WHERE id = ? AND plant_id = ?
        LIMIT 1
    ');
    $cStmt->execute([$customerId, $plantId]);
    $customer = $cStmt->fetch() ?: null;

    if ($customer) {
        $custGstin = strtoupper(trim((string)($customer['gstin'] ?? '')));
        if ($custGstin !== '' && strlen($custGstin) >= 2 && $bizStateCode !== '') {
            $supplyType = (substr($custGstin, 0, 2) === $bizStateCode) ? 'INTRA_STATE' : 'INTER_STATE';
        }
    }
}

$where = ["dc.plant_id = ?", "dc.status = 'DISPATCHED'", "dc.invoice_id IS NULL"];
$params = [$plantId];

if ($customerId > 0) {
    $where[] = "dc.customer_id = ?";
    $params[] = $customerId;
}
if ($siteId > 0) {
    $where[] = "dc.site_id = ?";
    $params[] = $siteId;
}
if ($fromDate !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $fromDate)) {
    $where[] = "DATE(COALESCE(dc.gross_time, dc.tare_time)) >= ?";
    $params[] = $fromDate;
}
if ($toDate !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $toDate)) {
    $where[] = "DATE(COALESCE(dc.gross_time, dc.tare_time)) <= ?";
    $params[] = $toDate;
}

$sql = "
    SELECT
        dc.id,
        dc.dc_no,
        dc.customer_id,
        dc.site_id,
        dc.material_id,
        dc.vehicle_number,
        ROUND(dc.net_weight_mt * 1000, 0) AS net_weight_kg,
        dc.net_weight_mt,
        dc.billed_qty,
        dc.billing_unit,
        (dc.material_rate + dc.transport_rate + dc.royalty_rate) AS rate_per_unit,
        dc.subtotal,
        dc.gst_rate,
        dc.gst_amount,
        dc.total_amount,
        dc.royalty_pass_no,
        dc.tare_time,
        dc.gross_time,
        COALESCE(dc.gross_time, dc.tare_time) AS dispatch_date,
        c.customer_name,
        c.gstin AS customer_gstin,
        cs.site_name,
        m.material_name,
        m.hsn_code
    FROM delivery_challans dc
    INNER JOIN customers c ON c.id = dc.customer_id
    INNER JOIN materials m ON m.id = dc.material_id
    LEFT JOIN customer_sites cs ON cs.id = dc.site_id
    WHERE " . implode(' AND ', $where) . "
    ORDER BY COALESCE(dc.gross_time, dc.tare_time) ASC, dc.id ASC
";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$challans = $stmt->fetchAll();

jsonResponse([
    'success' => true,
    'business_state_code' => $bizStateCode,
    'supply_type' => $supplyType,
    'customer' => $customer,
    'challans' => $challans,
]);
