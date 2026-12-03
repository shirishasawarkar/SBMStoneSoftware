<?php

declare(strict_types=1);

/**
 * Phase 15 SaaS Tenant Provisioning, Plan Quotas, Suspension Lockout & Cross-Tenant Isolation Tests.
 * Usage: C:\xampp\php\php.exe backend\tests\Phase15SaasReadinessTest.php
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
    return ['status' => Response::$lastStatusCode, 'json' => is_array($decoded) ? $decoded : []];
};

$suffix = strtoupper(bin2hex(random_bytes(3)));
$tenantCompanyId = null;
$tenantOwnerId = null;
$custCompany1Id = null;

try {
    // Seed a customer inside Company 1 to test cross-tenant isolation later
    $loginAdmin = $dispatch($kernel, 'POST', '/v1/auth/login', [
        'email' => 'admin@sbmstone.local',
        'password' => 'SbmAdmin@2026',
    ]);
    $adminCsrf = (string) ($loginAdmin['json']['data']['csrf_token'] ?? '');

    $c1 = $dispatch($kernel, 'POST', '/v1/customers', [
        'code' => 'C1_ISO_' . $suffix,
        'name' => 'Company 1 Confidential Customer',
    ], ['X-CSRF-Token' => $adminCsrf]);
    $custCompany1Id = (int) ($c1['json']['data']['id'] ?? 0);

    // 1. Provision new tenant on STARTER plan (plan_id=1 => max_plants=1, max_users=5)
    $prov = $dispatch($kernel, 'POST', '/v1/admin/tenants', [
        'company_code' => 'SAAS_' . $suffix,
        'legal_name' => 'Phase 15 Stone Quarry Pvt Ltd',
        'plant_code' => 'SQ-P1',
        'plant_name' => 'SQ Plant 1',
        'owner_email' => "owner15_{$suffix}@example.local",
        'owner_name' => 'Tenant 15 Owner',
        'owner_password' => 'Owner@12345',
        'plan_id' => 1,
        'tenant_status' => 'ACTIVE',
    ], ['X-CSRF-Token' => $adminCsrf]);
    $assert($prov['status'] === 201 && ($prov['json']['data']['plan_code'] ?? '') === 'STARTER', 'New tenant provisioned atomically on STARTER plan');
    $tenantCompanyId = (int) $prov['json']['data']['company_id'];
    $tenantOwnerId = (int) $prov['json']['data']['owner_user_id'];

    // 2. Login as new Tenant Owner -> verify super-admin endpoint forbidden (403)
    $ownerLogin = $dispatch($kernel, 'POST', '/v1/auth/login', [
        'email' => "owner15_{$suffix}@example.local",
        'password' => 'Owner@12345',
    ]);
    $assert($ownerLogin['status'] === 200, 'Tenant owner logged in');
    $ownerCsrf = (string) ($ownerLogin['json']['data']['csrf_token'] ?? '');

    $saDenied = $dispatch($kernel, 'GET', '/v1/admin/tenants');
    $assert($saDenied['status'] === 403, 'Non-super-admin blocked from /v1/admin/tenants (403)');

    // 3. Cross-tenant isolation: Tenant Owner tries reading Company 1 customer/outstanding/compliance/reports via header override
    $crossCompany = $dispatch($kernel, 'GET', '/v1/customers', [], ['X-Company-Id' => '1']);
    $assert($crossCompany['status'] === 403, 'Cross-company X-Company-Id override blocked with 403 TENANT_ACCESS_DENIED');

    $crossStmt = $dispatch($kernel, 'GET', "/v1/reports/statements/CUSTOMER/{$custCompany1Id}");
    $assert($crossStmt['status'] === 404, 'Company 1 customer statement isolated from Tenant 2 (404)');

    // 4. Plan quota check: STARTER allows max_plants=1 (initial plant already exists -> 2nd plant returns 409 QUOTA_EXCEEDED)
    $addPlant = $dispatch($kernel, 'POST', '/v1/plants', [
        'code' => 'SQ-P2',
        'name' => 'Blocked Second Plant',
    ], ['X-CSRF-Token' => $ownerCsrf]);
    $assert(
        $addPlant['status'] === 409 && ($addPlant['json']['error']['code'] ?? '') === 'QUOTA_EXCEEDED',
        'Creating plant beyond STARTER max_plants=1 blocked with 409 QUOTA_EXCEEDED'
    );

    // 5. Super Admin suspends tenant -> Tenant Owner API & subsequent login blocked with 403 TENANT_SUSPENDED
    $reAdmin = $dispatch($kernel, 'POST', '/v1/auth/login', ['email' => 'admin@sbmstone.local', 'password' => 'SbmAdmin@2026']);
    $adminCsrf2 = (string) ($reAdmin['json']['data']['csrf_token'] ?? '');
    $susp = $dispatch($kernel, 'PATCH', "/v1/admin/tenants/{$tenantCompanyId}/status", [
        'tenant_status' => 'SUSPENDED',
    ], ['X-CSRF-Token' => $adminCsrf2]);
    $assert($susp['status'] === 200 && ($susp['json']['data']['tenant_status'] ?? '') === 'SUSPENDED', 'Super admin suspended tenant');

    $suspLogin = $dispatch($kernel, 'POST', '/v1/auth/login', [
        'email' => "owner15_{$suffix}@example.local",
        'password' => 'Owner@12345',
    ]);
    $assert(
        $suspLogin['status'] === 403 && ($suspLogin['json']['error']['code'] ?? '') === 'TENANT_SUSPENDED',
        'Suspended tenant owner login blocked with 403 TENANT_SUSPENDED'
    );

    echo "ALL PHASE 15 TESTS PASSED.\n";
} finally {
    if ($custCompany1Id) {
        $pdo->exec("DELETE FROM customers WHERE id = {$custCompany1Id}");
    }
    if ($tenantCompanyId !== null) {
        $pdo->exec("DELETE FROM subscription_events WHERE company_id = {$tenantCompanyId}");
        $pdo->exec("DELETE FROM company_subscriptions WHERE company_id = {$tenantCompanyId}");
        $pdo->exec("DELETE FROM user_company_roles WHERE company_id = {$tenantCompanyId}");
        $pdo->exec("DELETE FROM plants WHERE company_id = {$tenantCompanyId}");
        $pdo->exec("DELETE FROM companies WHERE id = {$tenantCompanyId}");
    }
    if ($tenantOwnerId !== null) {
        $pdo->exec("DELETE FROM users WHERE id = {$tenantOwnerId}");
    }
}
