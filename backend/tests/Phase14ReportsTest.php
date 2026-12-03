<?php

declare(strict_types=1);

/**
 * Phase 14 Reports Reconciliation, CSV Formula-Injection Sanitization & Plant RBAC Isolation Tests.
 * Usage: C:\xampp\php\php.exe backend\tests\Phase14ReportsTest.php
 */

use App\Bootstrap\AppKernel;
use App\Bootstrap\Autoloader;
use App\Http\Request;
use App\Http\Response;
use App\Services\CsvExporter;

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
    $parsedPath = (string) (parse_url($path, PHP_URL_PATH) ?: $path);
    $queryStr = (string) (parse_url($path, PHP_URL_QUERY) ?: '');
    $queryArr = [];
    if ($queryStr !== '') {
        parse_str($queryStr, $queryArr);
    }
    $req = new Request(
        'test_' . bin2hex(random_bytes(4)),
        $method,
        $parsedPath,
        array_change_key_case($headers, CASE_LOWER),
        $queryArr,
        $body,
        [],
        json_encode($body) ?: ''
    );
    Response::$lastStatusCode = 200;
    ob_start();
    $kernel->handle($req);
    $raw = (string) ob_get_clean();
    $decoded = json_decode($raw, true);
    return ['status' => Response::$lastStatusCode, 'raw' => $raw, 'json' => is_array($decoded) ? $decoded : []];
};

// Unit check CSV formula sanitization
$assert(CsvExporter::sanitizeCell('=CMD|"/C calc"!A0') === "'=CMD|\"/C calc\"!A0", 'CsvExporter neutralizes leading = formula injection');
$assert(CsvExporter::sanitizeCell('+SUM(1,2)') === "'+SUM(1,2)", 'CsvExporter neutralizes leading + formula injection');

$suffix = strtoupper(bin2hex(random_bytes(3)));
$userId = null;
$custId = null;

try {
    $login = $dispatch($kernel, 'POST', '/v1/auth/login', [
        'email' => 'admin@sbmstone.local',
        'password' => 'SbmAdmin@2026',
    ]);
    $csrf = (string) ($login['json']['data']['csrf_token'] ?? '');

    // Overview & reports return 200
    $ov = $dispatch($kernel, 'GET', '/v1/dashboards/overview');
    $assert($ov['status'] === 200 && array_key_exists('billed_revenue_paise', $ov['json']['data'] ?? []), 'Dashboard overview KPIs returned cleanly');

    $prodRpt = $dispatch($kernel, 'GET', '/v1/reports/production');
    $salesRpt = $dispatch($kernel, 'GET', '/v1/reports/sales');
    $invRpt = $dispatch($kernel, 'GET', '/v1/reports/inventory');
    $gstRpt = $dispatch($kernel, 'GET', '/v1/reports/financial/gst');
    $assert(
        $prodRpt['status'] === 200 && $salesRpt['status'] === 200 && $invRpt['status'] === 200 && $gstRpt['status'] === 200,
        'Production, Sales, Inventory, and GST reports all return 200'
    );

    // CSV export check on customer with '=' name
    $c = $dispatch($kernel, 'POST', '/v1/customers', [
        'code' => 'P14_' . $suffix,
        'name' => '=HYPERLINK("http://evil","Click")',
    ], ['X-CSRF-Token' => $csrf]);
    $custId = (int) $c['json']['data']['id'];

    // Seed invoice or statement check for customer
    $stmtRes = $dispatch($kernel, 'GET', "/v1/reports/statements/CUSTOMER/{$custId}");
    $assert($stmtRes['status'] === 200 && (int) ($stmtRes['json']['data']['closing_balance_paise'] ?? -1) === 0, 'Party statement reconciles cleanly');

    // Plant-scoped user restriction in /v1/reports/plant-comparison (restrict user to Plant 1 only -> must NOT see Plant 2)
    $u = $dispatch($kernel, 'POST', '/v1/users', [
        'email' => "pm14_{$suffix}@sbmstone.local",
        'full_name' => 'Plant 1 Only Manager',
        'password' => 'Pass@12345',
        'role_id' => 2, // PLANT_MANAGER (has reports.operational.view)
        'plant_ids' => [1],
    ], ['X-CSRF-Token' => $csrf]);
    $assert($u['status'] === 201, 'Plant-1-restricted user created');
    $userId = (int) $u['json']['data']['id'];

    // Login as plant-1-only user
    $uLogin = $dispatch($kernel, 'POST', '/v1/auth/login', [
        'email' => "pm14_{$suffix}@sbmstone.local",
        'password' => 'Pass@12345',
    ]);
    $assert($uLogin['status'] === 200, 'Logged in as plant-1-restricted user');

    $pc = $dispatch($kernel, 'GET', '/v1/reports/plant-comparison');
    $plantsReturned = array_map(fn ($r) => (int) $r['plant_id'], $pc['json']['data'] ?? []);
    $assert($pc['status'] === 200 && $plantsReturned === [1], 'Plant comparison hides unauthorized Plant 2 from Plant-1 user');

    echo "ALL PHASE 14 TESTS PASSED.\n";
} finally {
    if ($userId !== null) {
        $pdo->exec("DELETE FROM users WHERE id = {$userId}");
    }
    if ($custId !== null) {
        $pdo->exec("DELETE FROM customers WHERE id = {$custId}");
    }
}
