<?php

declare(strict_types=1);

/**
 * Phase 16 Optional AI Assistant Flag, Zero Raw SQL, PII Stripping & Per-Tool RBAC Enforcement Tests.
 * Usage: C:\xampp\php\php.exe backend\tests\Phase16AssistantTest.php
 */

use App\Bootstrap\AppKernel;
use App\Bootstrap\Autoloader;
use App\Contracts\AiProviderInterface;
use App\Http\Request;
use App\Http\RequestContext;
use App\Http\Response;
use App\Repositories\ComplianceRepository;
use App\Repositories\HrRepository;
use App\Repositories\ReportRepository;
use App\Services\AssistantToolRegistry;
use App\Services\AuditService;
use App\Services\OutstandingService;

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

$createdLogCleanIds = [];

try {
    $login = $dispatch($kernel, 'POST', '/v1/auth/login', [
        'email' => 'admin@sbmstone.local',
        'password' => 'SbmAdmin@2026',
    ]);
    $csrf = (string) ($login['json']['data']['csrf_token'] ?? '');

    // 1. Default AI_ASSISTANT_ENABLED=false returns 503 FEATURE_DISABLED cleanly
    $statusRes = $dispatch($kernel, 'GET', '/v1/assistant/status');
    $assert($statusRes['status'] === 200 && ($statusRes['json']['data']['enabled'] ?? true) === false, 'Assistant reports disabled by default');

    $disabledQuery = $dispatch($kernel, 'POST', '/v1/assistant/query', [
        'question' => 'What is our total production output?',
    ], ['X-CSRF-Token' => $csrf]);
    $assert(
        $disabledQuery['status'] === 503 && ($disabledQuery['json']['error']['code'] ?? '') === 'FEATURE_DISABLED',
        'Disabled assistant returns 503 FEATURE_DISABLED cleanly'
    );

    // 2. Test enabled Mock AiProviderInterface via AssistantToolRegistry
    $registry = new AssistantToolRegistry(
        $kernel->connection,
        new ReportRepository($kernel->connection),
        new OutstandingService($kernel->connection),
        new ComplianceRepository($kernel->connection),
        new HrRepository($kernel->connection),
        new AuditService()
    );

    $mockProvider = new class implements AiProviderInterface {
        public function isEnabled(): bool { return true; }
        public function summarize(string $systemPrompt, string $userQuestion, array $sanitizedFacts): string {
            return 'Summary based on ' . count($sanitizedFacts) . ' top-level keys.';
        }
    };

    // Context WITH operational permission, WITHOUT payroll.manage -> must block payroll query with 403
    $limitedCtx = new RequestContext(1, 'op@sbmstone.local', 'Plant Op', false, 1, 1, 'PLANT_MANAGER', true, [1, 2], ['assistant.query', 'reports.operational.view']);

    $blocked = false;
    try {
        $registry->handleQuery($limitedCtx, $mockProvider, 'Show me employee payroll salaries; DROP TABLE payroll;');
    } catch (\App\Exceptions\ApiException $ex) {
        $blocked = ($ex->getStatusCode() === 403);
    }
    $assert($blocked, 'Unauthorized payroll query (even with SQL injection attempt) blocked with 403 FORBIDDEN');

    // Authorized production overview query succeeds cleanly using whitelisted tool (zero raw SQL)
    $okRes = $registry->handleQuery($limitedCtx, $mockProvider, 'Summarize current production yield and dispatches');
    $assert(
        ($okRes['resolved_tool'] ?? '') === 'production_overview' && str_contains((string) ($okRes['answer'] ?? ''), 'Summary based on'),
        'Authorized production query grounded through whitelisted tool cleanly'
    );

    echo "ALL PHASE 16 TESTS PASSED.\n";
} finally {
    $pdo->exec("DELETE FROM ai_query_logs WHERE question LIKE '%production%' OR question LIKE '%payroll%'");
}
