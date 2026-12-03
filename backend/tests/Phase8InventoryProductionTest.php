<?php

declare(strict_types=1);

/**
 * Phase 8 Inventory Ledger, Negative Stock Guard, Production Yield & Adjustment Tests.
 * Usage: C:\xampp\php\php.exe backend\tests\Phase8InventoryProductionTest.php
 */

use App\Bootstrap\AppKernel;
use App\Bootstrap\Autoloader;
use App\Http\Request;
use App\Http\Response;

$backendRoot = dirname(__DIR__);
require_once $backendRoot . '/src/Bootstrap/Autoloader.php';
Autoloader::register('App\\', $backendRoot . '/src');

$kernel = new AppKernel($backendRoot);
$pdo = $kernel->connection->getPdo();

$assert = static function (bool $cond, string $message): void {
    if (!$cond) {
        fwrite(STDERR, "FAIL: {$message}\n");
        exit(1);
    }
    echo "PASS: {$message}\n";
};

$dispatch = static function (
    AppKernel $kernel,
    string $method,
    string $path,
    array $body = [],
    array $headers = []
): array {
    $req = new Request(
        'test_' . bin2hex(random_bytes(4)),
        $method,
        $path,
        array_change_key_case($headers, CASE_LOWER),
        [],
        $body,
        [],
        json_encode($body) ?: ''
    );
    Response::$lastStatusCode = 200;
    ob_start();
    $kernel->handle($req);
    $raw = (string) ob_get_clean();
    $decoded = json_decode($raw, true);
    return ['status' => Response::$lastStatusCode, 'json' => is_array($decoded) ? $decoded : []];
};

$suffix = strtoupper(bin2hex(random_bytes(3)));
$rawProdId = null;
$finProdId = null;
$prodRecId = null;
$dispId = null;
$adjId = null;
$idem1 = 'p8_d1_' . $suffix;
$idem2 = 'p8_d2_' . $suffix;

try {
    $login = $dispatch($kernel, 'POST', '/v1/auth/login', [
        'email' => 'admin@sbmstone.local',
        'password' => 'SbmAdmin@2026',
    ]);
    $csrf = (string) ($login['json']['data']['csrf_token'] ?? '');
    $assert($login['status'] === 200, 'Login succeeds');

    // Create dedicated raw & finished test products
    $rp = $dispatch($kernel, 'POST', '/v1/products', [
        'sku' => 'R_' . $suffix, 'name' => 'Test Boulder', 'category' => 'RAW_MATERIAL', 'default_unit' => 'MT',
    ], ['X-CSRF-Token' => $csrf]);
    $rawProdId = (int) $rp['json']['data']['id'];

    $fp = $dispatch($kernel, 'POST', '/v1/products', [
        'sku' => 'F_' . $suffix, 'name' => 'Test 20mm', 'category' => 'FINISHED_GOOD', 'default_unit' => 'MT',
    ], ['X-CSRF-Token' => $csrf]);
    $finProdId = (int) $fp['json']['data']['id'];

    // 1. Inward 100 MT raw boulder
    $inw = $dispatch($kernel, 'POST', '/v1/inventory/inward', [
        'product_id' => $rawProdId, 'quantity' => '100.000', 'unit_code' => 'MT', 'reason' => 'Boulder trip 1',
    ], ['X-CSRF-Token' => $csrf]);
    $assert($inw['status'] === 201 && ($inw['json']['data']['balance_after_qty'] ?? '') === '100.000', 'Inward credits 100.000 MT');

    // 2. Production consuming 120 MT fails with 409 NEGATIVE_STOCK
    $badProd = $dispatch($kernel, 'POST', '/v1/production-records', [
        'shift_date' => '2026-12-03',
        'input_product_id' => $rawProdId,
        'input_consumed_qty' => '120.000',
        'outputs' => [['output_product_id' => $finProdId, 'output_qty' => '50.000']],
    ], ['X-CSRF-Token' => $csrf]);
    $assert($badProd['status'] === 409 && ($badProd['json']['error']['code'] ?? '') === 'NEGATIVE_STOCK', 'Over-consumption blocked with 409 NEGATIVE_STOCK');

    // 3. Valid production: consume 60 MT -> produce 45 MT (75.00% yield)
    $okProd = $dispatch($kernel, 'POST', '/v1/production-records', [
        'shift_date' => '2026-12-03',
        'input_product_id' => $rawProdId,
        'input_consumed_qty' => '60.000',
        'outputs' => [['output_product_id' => $finProdId, 'output_qty' => '45.000']],
    ], ['X-CSRF-Token' => $csrf]);
    $assert($okProd['status'] === 201 && ($okProd['json']['data']['outputs'][0]['yield_percent'] ?? '') === '75.00', 'Production batch posted with 75.00% yield');
    $prodRecId = (int) $okProd['json']['data']['id'];

    // 4. Dispatch 50 MT (exceeds 45 MT finished stock) -> blocked with 409 NEGATIVE_STOCK
    $badDisp = $dispatch($kernel, 'POST', '/v1/dispatches', [
        'customer_id' => 1, 'product_id' => $finProdId, 'dispatch_date' => '2026-12-03', 'quantity' => '50.000', 'rate_paise' => 68000,
    ], ['X-CSRF-Token' => $csrf, 'Idempotency-Key' => $idem1]);
    $assert($badDisp['status'] === 409 && ($badDisp['json']['error']['code'] ?? '') === 'NEGATIVE_STOCK', 'Dispatch exceeding stock blocked with 409 NEGATIVE_STOCK');

    // 5. Dispatch 25 MT -> succeeds (20 MT remaining)
    $okDisp = $dispatch($kernel, 'POST', '/v1/dispatches', [
        'customer_id' => 1, 'product_id' => $finProdId, 'dispatch_date' => '2026-12-03', 'quantity' => '25.000', 'rate_paise' => 68000,
    ], ['X-CSRF-Token' => $csrf, 'Idempotency-Key' => $idem2]);
    $assert($okDisp['status'] === 201, 'Dispatch within stock succeeds');
    $dispId = (int) $okDisp['json']['data']['id'];

    // 6. Authorized adjustment with allow_negative=true (-25 MT -> -5 MT balance)
    $adjReq = $dispatch($kernel, 'POST', '/v1/stock-adjustments', [
        'product_id' => $finProdId, 'adjustment_qty' => '-25.000', 'allow_negative' => true, 'reason' => 'Physical yard recount shortfall',
    ], ['X-CSRF-Token' => $csrf]);
    $assert($adjReq['status'] === 201, 'Stock adjustment requested');
    $adjId = (int) $adjReq['json']['data']['id'];

    $adjApp = $dispatch($kernel, 'POST', "/v1/stock-adjustments/{$adjId}/approve", [], ['X-CSRF-Token' => $csrf]);
    $assert($adjApp['status'] === 200 && ($adjApp['json']['data']['status'] ?? '') === 'APPROVED', 'Authorized negative adjustment approved');

    // 7. Ledger reconciliation check
    $mismatch = (int) $pdo->query(
        "SELECT COUNT(*) FROM inventory_items ii
         WHERE ii.product_id IN ({$rawProdId}, {$finProdId})
           AND ABS(ii.current_qty - COALESCE((SELECT SUM(qty_delta) FROM stock_transactions st WHERE st.inventory_item_id = ii.id), 0)) > 0.0001"
    )->fetchColumn();
    $assert($mismatch === 0, 'Sum of stock_transactions.qty_delta equals inventory_items.current_qty');

    echo "ALL PHASE 8 TESTS PASSED.\n";
} finally {
    if ($dispId) $pdo->prepare('DELETE FROM dispatches WHERE id = :id')->execute([':id' => $dispId]);
    if ($adjId) $pdo->prepare('DELETE FROM stock_adjustments WHERE id = :id')->execute([':id' => $adjId]);
    if ($prodRecId) $pdo->prepare('DELETE FROM production_records WHERE id = :id')->execute([':id' => $prodRecId]);
    if ($rawProdId || $finProdId) {
        $ids = implode(',', array_filter([$rawProdId, $finProdId]));
        $pdo->exec("DELETE FROM stock_transactions WHERE product_id IN ({$ids})");
        $pdo->exec("DELETE FROM inventory_items WHERE product_id IN ({$ids})");
        $pdo->exec("DELETE FROM products WHERE id IN ({$ids})");
    }
    $pdo->prepare('DELETE FROM idempotency_keys WHERE idempotency_key IN (:k1, :k2)')->execute([':k1' => $idem1, ':k2' => $idem2]);
}
