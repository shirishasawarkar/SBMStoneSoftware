<?php

declare(strict_types=1);

/**
 * Phase 5 Customer, Supplier, Product & Effective-Dated Rate Resolution Tests.
 * Usage: C:\xampp\php\php.exe backend\tests\Phase5MasterDataTest.php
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
    array $headers = [],
    array $query = []
): array {
    $req = new Request(
        'test_' . bin2hex(random_bytes(4)),
        $method,
        $path,
        array_change_key_case($headers, CASE_LOWER),
        $query,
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
$custId = null;
$supId = null;
$prodId = null;
$co2Id = null;

try {
    $login = $dispatch($kernel, 'POST', '/v1/auth/login', [
        'email' => 'admin@sbmstone.local',
        'password' => 'SbmAdmin@2026',
    ]);
    $csrf = (string) ($login['json']['data']['csrf_token'] ?? '');
    $assert($login['status'] === 200, 'Login succeeds');

    // Create Customer & check duplicate conflict
    $c1 = $dispatch($kernel, 'POST', '/v1/customers', [
        'code' => 'C_' . $suffix,
        'name' => 'Phase 5 Builder',
        'credit_limit_paise' => 1250050,
        'credit_days' => 45,
    ], ['X-CSRF-Token' => $csrf]);
    $assert($c1['status'] === 201 && (int) ($c1['json']['data']['credit_limit_paise'] ?? 0) === 1250050, 'Customer created with integer paise credit limit');
    $custId = (int) $c1['json']['data']['id'];

    $cDup = $dispatch($kernel, 'POST', '/v1/customers', [
        'code' => 'C_' . $suffix,
        'name' => 'Duplicate Builder',
    ], ['X-CSRF-Token' => $csrf]);
    $assert($cDup['status'] === 409, 'Duplicate customer code rejected with 409');

    // Create Supplier & Product
    $s1 = $dispatch($kernel, 'POST', '/v1/suppliers', [
        'code' => 'S_' . $suffix,
        'name' => 'Phase 5 Diesel Co',
        'supplier_type' => 'DIESEL',
    ], ['X-CSRF-Token' => $csrf]);
    $assert($s1['status'] === 201, 'Supplier created');
    $supId = (int) $s1['json']['data']['id'];

    $p1 = $dispatch($kernel, 'POST', '/v1/products', [
        'sku' => 'SKU_' . $suffix,
        'name' => '40mm Metal',
        'category' => 'FINISHED_GOOD',
        'hsn_code' => '25171010',
        'default_unit' => 'MT',
        'gst_rate_bps' => 500,
    ], ['X-CSRF-Token' => $csrf]);
    $assert($p1['status'] === 201, 'Product created');
    $prodId = (int) $p1['json']['data']['id'];

    // Historical & effective-dated rates:
    // 1. Standard rate 650.00 (65000 paise) from 2026-01-01 to 2026-06-30
    $r1 = $dispatch($kernel, 'POST', '/v1/product-rates', [
        'plant_id' => 1,
        'product_id' => $prodId,
        'rate_paise' => 65000,
        'effective_from' => '2026-01-01',
        'effective_to' => '2026-06-30',
    ], ['X-CSRF-Token' => $csrf]);
    $assert($r1['status'] === 201, 'Historical plant standard rate created');

    // 2. Newer standard rate 700.00 (70000 paise) from 2026-07-01
    $r2 = $dispatch($kernel, 'POST', '/v1/product-rates', [
        'plant_id' => 1,
        'product_id' => $prodId,
        'rate_paise' => 70000,
        'effective_from' => '2026-07-01',
    ], ['X-CSRF-Token' => $csrf]);
    $assert($r2['status'] === 201, 'Newer plant standard rate created');

    // 3. Customer-specific override 675.00 (67500 paise) from 2026-08-01
    $r3 = $dispatch($kernel, 'POST', '/v1/product-rates', [
        'plant_id' => 1,
        'product_id' => $prodId,
        'customer_id' => $custId,
        'rate_paise' => 67500,
        'effective_from' => '2026-08-01',
    ], ['X-CSRF-Token' => $csrf]);
    $assert($r3['status'] === 201, 'Customer override rate created');

    // Resolve on 2026-03-15 -> 65000 (PLANT_STANDARD)
    $resPast = $dispatch($kernel, 'GET', '/v1/product-rates/resolve', [], [], [
        'plant_id' => 1, 'product_id' => $prodId, 'customer_id' => $custId, 'on_date' => '2026-03-15',
    ]);
    $assert((int) ($resPast['json']['data']['rate_paise'] ?? 0) === 65000, 'Historical date resolves old 65000 paise rate');

    // Resolve on 2026-07-15 -> 70000 (PLANT_STANDARD)
    $resMid = $dispatch($kernel, 'GET', '/v1/product-rates/resolve', [], [], [
        'plant_id' => 1, 'product_id' => $prodId, 'customer_id' => $custId, 'on_date' => '2026-07-15',
    ]);
    $assert((int) ($resMid['json']['data']['rate_paise'] ?? 0) === 70000, 'Mid date resolves new 70000 paise plant standard rate');

    // Resolve on 2026-09-01 with customer -> 67500 (CUSTOMER_OVERRIDE)
    $resCust = $dispatch($kernel, 'GET', '/v1/product-rates/resolve', [], [], [
        'plant_id' => 1, 'product_id' => $prodId, 'customer_id' => $custId, 'on_date' => '2026-09-01',
    ]);
    $assert(
        (int) ($resCust['json']['data']['rate_paise'] ?? 0) === 67500 && ($resCust['json']['data']['scope'] ?? '') === 'CUSTOMER_OVERRIDE',
        'Customer override takes precedence over plant standard rate'
    );

    // Cross-company isolation check
    $co2 = $dispatch($kernel, 'POST', '/v1/companies', [
        'code' => 'CO2_' . $suffix,
        'legal_name' => 'Second Co Ltd',
        'trade_name' => 'Second Co',
    ], ['X-CSRF-Token' => $csrf]);
    $co2Id = (int) $co2['json']['data']['id'];
    $cross = $dispatch($kernel, 'PUT', "/v1/customers/{$custId}", [
        'code' => 'C_' . $suffix,
        'name' => 'Tamper',
    ], ['X-CSRF-Token' => $csrf, 'X-Company-Id' => (string) $co2Id]);
    $assert($cross['status'] === 404, 'Cross-company customer update blocked with 404');

    echo "ALL PHASE 5 TESTS PASSED.\n";
} finally {
    if ($prodId) {
        $pdo->prepare('DELETE FROM product_rates WHERE product_id = :pid')->execute([':pid' => $prodId]);
        $pdo->prepare('DELETE FROM products WHERE id = :pid')->execute([':pid' => $prodId]);
    }
    if ($custId) {
        $pdo->prepare('DELETE FROM customers WHERE id = :cid')->execute([':cid' => $custId]);
    }
    if ($supId) {
        $pdo->prepare('DELETE FROM suppliers WHERE id = :sid')->execute([':sid' => $supId]);
    }
    if ($co2Id) {
        $pdo->prepare('DELETE FROM companies WHERE id = :id')->execute([':id' => $co2Id]);
    }
}
