<?php

declare(strict_types=1);

/**
 * Phase 4 Company, Plant, User, Role & Settings Integration Tests.
 * Usage: C:\xampp\php\php.exe backend\tests\Phase4AdminTest.php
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

$suffix = bin2hex(random_bytes(3));
$plantCode = 'PT_' . strtoupper($suffix);
$mgrEmail = "phase4_mgr_{$suffix}@sbmstone.local";
$createdPlantId = null;
$createdUserId = null;

try {
    // Login as super admin
    $login = $dispatch($kernel, 'POST', '/v1/auth/login', [
        'email' => 'admin@sbmstone.local',
        'password' => 'SbmAdmin@2026',
    ]);
    $assert($login['status'] === 200, 'Owner login succeeds');
    $csrf = (string) ($login['json']['data']['csrf_token'] ?? '');

    // Create & update Plant
    $plCreate = $dispatch($kernel, 'POST', '/v1/plants', [
        'code' => $plantCode,
        'name' => 'Phase 4 Test Plant',
        'state_code' => '36',
        'weighbridge_unit' => 'KG',
    ], ['X-CSRF-Token' => $csrf]);
    $assert($plCreate['status'] === 201, 'Plant created with 201');
    $createdPlantId = (int) ($plCreate['json']['data']['id'] ?? 0);

    $plUpdate = $dispatch($kernel, 'PUT', "/v1/plants/{$createdPlantId}", [
        'code' => $plantCode,
        'name' => 'Phase 4 Updated Plant',
        'state_code' => '36',
        'weighbridge_unit' => 'KG',
    ], ['X-CSRF-Token' => $csrf]);
    $assert($plUpdate['status'] === 200 && ($plUpdate['json']['data']['name'] ?? '') === 'Phase 4 Updated Plant', 'Plant update succeeds');

    // Weak password rejected
    $weakUser = $dispatch($kernel, 'POST', '/v1/users', [
        'email' => $mgrEmail,
        'full_name' => 'Test Mgr',
        'password' => 'short',
        'role_id' => 2,
        'all_plants' => false,
        'plant_ids' => [1],
    ], ['X-CSRF-Token' => $csrf]);
    $assert($weakUser['status'] === 422, 'Weak password (<10 chars) rejected with 422');

    // Create valid user restricted to Plant 1
    $goodUser = $dispatch($kernel, 'POST', '/v1/users', [
        'email' => $mgrEmail,
        'full_name' => 'Test Plant Manager',
        'password' => 'ManagerPass@2026',
        'role_id' => 2,
        'all_plants' => false,
        'plant_ids' => [1],
    ], ['X-CSRF-Token' => $csrf]);
    $assert($goodUser['status'] === 201 && !isset($goodUser['json']['data']['password_hash']), 'Valid user created without exposing password_hash');
    $createdUserId = (int) ($goodUser['json']['data']['id'] ?? 0);

    // Settings update & audit check
    $setRes = $dispatch($kernel, 'PUT', '/v1/settings', [
        'settings' => ['invoice_prefix' => 'INV-TEST-' . $suffix],
    ], ['X-CSRF-Token' => $csrf]);
    $assert($setRes['status'] === 200, 'Company settings updated');

    // Logout super admin and login as non-super-admin Plant Manager
    $dispatch($kernel, 'POST', '/v1/auth/logout', [], ['X-CSRF-Token' => $csrf]);
    $mgrLogin = $dispatch($kernel, 'POST', '/v1/auth/login', [
        'email' => $mgrEmail,
        'password' => 'ManagerPass@2026',
    ]);
    $mgrCsrf = (string) ($mgrLogin['json']['data']['csrf_token'] ?? '');
    $assert($mgrLogin['status'] === 200, 'Plant manager login succeeds');

    // Non-super-admin cannot create new company
    $coDeny = $dispatch($kernel, 'POST', '/v1/companies', [
        'code' => 'UNAUTH',
        'legal_name' => 'Unauthorized Co',
        'trade_name' => 'Unauth',
    ], ['X-CSRF-Token' => $mgrCsrf]);
    $assert($coDeny['status'] === 403, 'Non-super-admin blocked from creating companies');

    // Non-super-admin cannot escalate own role (even with user.manage if granted, test explicit self-escalation check)
    $userManageDenied = $dispatch($kernel, 'PUT', "/v1/users/{$createdUserId}", [
        'full_name' => 'Test Plant Manager',
        'role_id' => 1,
        'all_plants' => true,
    ], ['X-CSRF-Token' => $mgrCsrf]);
    $assert($userManageDenied['status'] === 403, 'Plant manager blocked from self-privilege escalation');

    // Verify audit log captured PLANT_UPDATE with before/after JSON
    $auditRow = $pdo->query("SELECT before_json, after_json FROM audit_logs WHERE action = 'PLANT_UPDATE' AND entity_id = '{$createdPlantId}' LIMIT 1")->fetch();
    $assert($auditRow !== false && !empty($auditRow['before_json']) && !empty($auditRow['after_json']), 'Audit log records before_json and after_json');

    echo "ALL PHASE 4 TESTS PASSED.\n";
} finally {
    if ($createdUserId) {
        $pdo->prepare('DELETE FROM users WHERE id = :id')->execute([':id' => $createdUserId]);
    }
    if ($createdPlantId) {
        $pdo->prepare('DELETE FROM plants WHERE id = :id')->execute([':id' => $createdPlantId]);
    }
    $pdo->prepare("DELETE FROM company_settings WHERE setting_key = 'invoice_prefix' AND company_id = 1")->execute();
}
