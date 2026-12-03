<?php

declare(strict_types=1);

/**
 * Phase 3 Auth, CSRF, Rate-Limit, RBAC & Multi-Tenant Isolation Integration Tests.
 * Usage: C:\xampp\php\php.exe backend\tests\Phase3AuthSecurityTest.php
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
    $status = Response::$lastStatusCode;
    $decoded = json_decode($raw, true);
    return ['status' => $status, 'json' => is_array($decoded) ? $decoded : [], 'raw' => $raw];
};

$testIp = '127.0.0.99';
$_SERVER['REMOTE_ADDR'] = $testIp;
$restrictedEmail = 'phase3_plant1_viewer_' . bin2hex(random_bytes(3)) . '@sbmstone.local';

try {
    // Clean any old attempts from test IP
    $pdo->prepare('DELETE FROM login_attempts WHERE ip_address = :ip')->execute([':ip' => $testIp]);

    // 1. Unauthenticated /v1/auth/me -> 401
    $res = $dispatch($kernel, 'GET', '/v1/auth/me');
    $assert($res['status'] === 401 && ($res['json']['error']['code'] ?? '') === 'UNAUTHENTICATED', 'Unauthenticated /v1/auth/me returns 401');

    // 2. Brute force throttling: 5 bad logins -> 6th returns 429
    for ($i = 1; $i <= 5; $i++) {
        $bad = $dispatch($kernel, 'POST', '/v1/auth/login', [
            'email' => 'admin@sbmstone.local',
            'password' => 'WrongPass!' . $i,
        ]);
        $assert($bad['status'] === 401, "Failed login attempt {$i} returns 401");
    }
    $locked = $dispatch($kernel, 'POST', '/v1/auth/login', [
        'email' => 'admin@sbmstone.local',
        'password' => 'SbmAdmin@2026',
    ]);
    $assert($locked['status'] === 429 && ($locked['json']['error']['code'] ?? '') === 'RATE_LIMITED', 'Rate limiter blocks 6th attempt with 429');

    // Clear test IP attempts for valid login test
    $pdo->prepare('DELETE FROM login_attempts WHERE ip_address = :ip')->execute([':ip' => $testIp]);

    // 3. Valid login
    $login = $dispatch($kernel, 'POST', '/v1/auth/login', [
        'email' => 'admin@sbmstone.local',
        'password' => 'SbmAdmin@2026',
    ]);
    $assert($login['status'] === 200 && ($login['json']['success'] ?? false) === true, 'Valid login returns 200');
    $csrf = (string) ($login['json']['data']['csrf_token'] ?? '');
    $assert(strlen($csrf) === 64, 'Login returns 64-char hex CSRF token');

    // 4. CSRF check on mutating endpoint
    $noCsrf = $dispatch($kernel, 'POST', '/v1/auth/switch-context', ['company_id' => 1, 'plant_id' => 2]);
    $assert($noCsrf['status'] === 403 && ($noCsrf['json']['error']['code'] ?? '') === 'CSRF_INVALID', 'Missing CSRF token rejected with 403 CSRF_INVALID');

    // 5. Valid CSRF context switch to Plant 2
    $switchOk = $dispatch($kernel, 'POST', '/v1/auth/switch-context', ['company_id' => 1, 'plant_id' => 2], [
        'X-CSRF-Token' => $csrf,
    ]);
    $assert(
        $switchOk['status'] === 200 && (int) ($switchOk['json']['data']['active_context']['plant_id'] ?? 0) === 2,
        'Valid CSRF context switch updates plant_id to 2'
    );

    // 6. Unauthorized company switch -> 403
    $badCo = $dispatch($kernel, 'POST', '/v1/auth/switch-context', ['company_id' => 99999], [
        'X-CSRF-Token' => $csrf,
    ]);
    $assert($badCo['status'] === 403 && ($badCo['json']['error']['code'] ?? '') === 'TENANT_ACCESS_DENIED', 'Non-existent company switch returns 403 TENANT_ACCESS_DENIED');

    // 7. Logout clears session
    $logout = $dispatch($kernel, 'POST', '/v1/auth/logout', [], ['X-CSRF-Token' => $csrf]);
    $assert($logout['status'] === 200, 'Logout succeeds with 200');
    $afterLogout = $dispatch($kernel, 'GET', '/v1/auth/me');
    $assert($afterLogout['status'] === 401, 'Session destroyed after logout');

    // 8. Plant-restricted VIEWER isolation & RBAC permission check
    $hash = password_hash('ViewerPass@2026', PASSWORD_DEFAULT);
    $stmtU = $pdo->prepare(
        "INSERT INTO users (email, full_name, password_hash, is_super_admin, is_active)
         VALUES (:email, 'Plant 1 Viewer', :hash, 0, 1)"
    );
    $stmtU->execute([':email' => $restrictedEmail, ':hash' => $hash]);
    $viewerId = (int) $pdo->lastInsertId();

    $stmtUcr = $pdo->prepare(
        "INSERT INTO user_company_roles (user_id, company_id, role_id, all_plants, is_active)
         VALUES (:uid, 1, 6, 0, 1)"
    );
    $stmtUcr->execute([':uid' => $viewerId]);
    $ucrId = (int) $pdo->lastInsertId();
    $pdo->prepare("INSERT INTO user_plant_access (user_company_role_id, plant_id) VALUES (:ucr, 1)")->execute([':ucr' => $ucrId]);

    $viewerLogin = $dispatch($kernel, 'POST', '/v1/auth/login', [
        'email' => $restrictedEmail,
        'password' => 'ViewerPass@2026',
    ]);
    $viewerCsrf = (string) ($viewerLogin['json']['data']['csrf_token'] ?? '');
    $assert($viewerLogin['status'] === 200, 'Restricted viewer login returns 200');

    $plant2Denied = $dispatch($kernel, 'POST', '/v1/auth/switch-context', ['company_id' => 1, 'plant_id' => 2], [
        'X-CSRF-Token' => $viewerCsrf,
    ]);
    $assert($plant2Denied['status'] === 403 && ($plant2Denied['json']['error']['code'] ?? '') === 'TENANT_ACCESS_DENIED', 'Plant 1 restricted user denied access to Plant 2');

    // Audit log verification
    $auditCount = (int) $pdo->query("SELECT COUNT(*) FROM audit_logs WHERE action IN ('AUTH_LOGIN_SUCCESS','AUTH_LOGIN_FAILED','AUTH_LOGOUT')")->fetchColumn();
    $assert($auditCount >= 3, 'Audit logs recorded auth events');

    echo "ALL PHASE 3 TESTS PASSED.\n";
} finally {
    $pdo->prepare('DELETE FROM users WHERE email = :email')->execute([':email' => $restrictedEmail]);
    $pdo->prepare('DELETE FROM login_attempts WHERE ip_address = :ip')->execute([':ip' => $testIp]);
}
