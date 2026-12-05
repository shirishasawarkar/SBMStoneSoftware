<?php
declare(strict_types=1);

require_once __DIR__ . '/_wb_helpers.php';

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    jsonResponse(['success' => false, 'error' => 'Method not allowed'], 405);
}

$user = requirePermission('weighbridge', 'create');
$pdo = getDB();
$plantId = resolvePlantId($pdo, $user);
$input = getJsonInput();
$items = is_array($input['items'] ?? null) ? $input['items'] : [];

if ($items === []) {
    jsonResponse(['success' => false, 'error' => 'No offline weighment items provided.'], 422);
}

$synced = [];

try {
    $pdo->beginTransaction();

    foreach ($items as $item) {
        $kind = strtoupper(trim((string) ($item['kind'] ?? 'INWARD')));
        if ($kind === 'INWARD') {
            $slipNo = nextWeighbridgeDocNo($pdo, $plantId, 'INWARD_SLIP', 'INW-26-', 'inward_slips', 'slip_no');
            $grossMt = round((float) ($item['gross_weight_mt'] ?? 0), 3);
            $tareMt = isset($item['tare_weight_mt']) && (float) $item['tare_weight_mt'] > 0 ? round((float) $item['tare_weight_mt'], 3) : null;
            $netMt = ($tareMt !== null && $grossMt > $tareMt) ? round($grossMt - $tareMt, 3) : null;
            $status = $netMt !== null ? 'COMPLETED' : 'PENDING_TARE';

            $pdo->prepare('
                INSERT INTO inward_slips
                    (plant_id, slip_no, supplier_id, vehicle_number, driver_name, material_id,
                     gross_weight_mt, tare_weight_mt, net_weight_mt, gross_time, tare_time, status, remarks, created_by)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), ?, ?, ?, ?)
            ')->execute([
                $plantId, $slipNo, (int) ($item['supplier_id'] ?? 1),
                strtoupper(preg_replace('/\s+/', '', (string) ($item['vehicle_number'] ?? 'OFFLINE')) ?? 'OFFLINE'),
                $item['driver_name'] ?? null, (int) ($item['material_id'] ?? 1),
                $grossMt, $tareMt, $netMt, $netMt !== null ? date('Y-m-d H:i:s') : null,
                $status, 'Synced from offline queue', (int) $user['id'],
            ]);
            $slipId = (int) $pdo->lastInsertId();
            if ($netMt !== null) {
                appendStockLedger($pdo, $plantId, (int) ($item['material_id'] ?? 1), 'INWARD', 'inward_slips', $slipId, $netMt, 0.0, (int) $user['id']);
            }
            $synced[] = ['kind' => 'INWARD', 'slip_no' => $slipNo, 'id' => $slipId];
        } else {
            $dcNo = nextWeighbridgeDocNo($pdo, $plantId, 'DC', 'DC-26-', 'delivery_challans', 'dc_no');
            $tareMt = round((float) ($item['tare_weight_mt'] ?? 0), 3);
            $grossMt = isset($item['gross_weight_mt']) && (float) $item['gross_weight_mt'] > $tareMt ? round((float) $item['gross_weight_mt'], 3) : null;
            $netMt = $grossMt !== null ? round($grossMt - $tareMt, 3) : null;
            $status = $netMt !== null ? 'DISPATCHED' : 'PENDING_GROSS';
            $matRate = round((float) ($item['material_rate'] ?? 0), 2);
            $subtotal = $netMt !== null ? round($netMt * $matRate, 2) : 0.0;
            $gstAmt = round($subtotal * 0.05, 2);
            $totalAmt = round($subtotal + $gstAmt, 2);

            $pdo->prepare('
                INSERT INTO delivery_challans
                    (plant_id, dc_no, customer_id, vehicle_number, material_id, sale_type,
                     tare_weight_mt, gross_weight_mt, net_weight_mt, billing_unit, billed_qty,
                     material_rate, subtotal, gst_rate, gst_amount, total_amount, tare_time, gross_time, status, remarks, created_by)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 5.00, ?, ?, NOW(), ?, ?, ?, ?)
            ')->execute([
                $plantId, $dcNo, (int) ($item['customer_id'] ?? 1),
                strtoupper(preg_replace('/\s+/', '', (string) ($item['vehicle_number'] ?? 'OFFLINE')) ?? 'OFFLINE'),
                (int) ($item['material_id'] ?? 2), $item['sale_type'] ?? 'CREDIT',
                $tareMt, $grossMt, $netMt, 'MT', $netMt,
                $matRate, $subtotal, $gstAmt, $totalAmt,
                $netMt !== null ? date('Y-m-d H:i:s') : null, $status, 'Synced from offline queue', (int) $user['id'],
            ]);
            $dcId = (int) $pdo->lastInsertId();
            if ($netMt !== null) {
                appendStockLedger($pdo, $plantId, (int) ($item['material_id'] ?? 2), 'DISPATCH', 'delivery_challans', $dcId, 0.0, $netMt, (int) $user['id']);
                if ($totalAmt > 0) {
                    $pdo->prepare("
                        INSERT INTO account_transactions
                            (plant_id, customer_id, txn_date, txn_type, voucher_no, ref_no, debit_amount, credit_amount,
                             payment_mode, cheque_status, remarks, is_cancelled, created_by)
                        VALUES (?, ?, CURDATE(), 'BILL_SALE', ?, ?, ?, 0.00, 'NA', 'NA', ?, 0, ?)
                    ")->execute([$plantId, (int) ($item['customer_id'] ?? 1), $dcNo, $dcNo, $totalAmt, "Offline sync {$dcNo}", (int) $user['id']]);
                }
            }
            $synced[] = ['kind' => 'DISPATCH', 'slip_no' => $dcNo, 'id' => $dcId];
        }
    }

    $pdo->commit();
    jsonResponse(['success' => true, 'synced_slips' => $synced], 201);
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    jsonResponse(['success' => false, 'error' => 'Failed to sync offline queue: ' . $e->getMessage()], 500);
}
