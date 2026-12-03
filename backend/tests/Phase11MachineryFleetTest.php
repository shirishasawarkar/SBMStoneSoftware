<?php

declare(strict_types=1);

/**
 * Phase 11 Machinery, Hour-Meter Monotonicity, Preventive Maintenance & Fuel Cost Tests.
 * Usage: C:\xampp\php\php.exe backend\tests\Phase11MachineryFleetTest.php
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
$machId = null;
$schedId = null;

try {
    $login = $dispatch($kernel, 'POST', '/v1/auth/login', [
        'email' => 'admin@sbmstone.local',
        'password' => 'SbmAdmin@2026',
    ]);
    $csrf = (string) ($login['json']['data']['csrf_token'] ?? '');

    // Register crusher machine at 1200.00 hrs
    $m = $dispatch($kernel, 'POST', '/v1/machinery', [
        'machine_code' => 'JAW_' . $suffix,
        'name' => 'Phase 11 Jaw Crusher',
        'category' => 'JAW_CRUSHER',
        'hour_meter_reading' => '1200.00',
    ], ['X-CSRF-Token' => $csrf]);
    $assert($m['status'] === 201, 'Machinery registered at 1200.00 hrs');
    $machId = (int) $m['json']['data']['id'];

    // Hour-meter regression blocked (422) without override
    $regBlock = $dispatch($kernel, 'POST', "/v1/machinery/{$machId}/meter", [
        'hour_meter_reading' => '1150.00',
    ], ['X-CSRF-Token' => $csrf]);
    $assert($regBlock['status'] === 422, 'Hour-meter regression blocked (422) without override');

    // Explicit override with reason succeeds and creates audit log
    $regAllow = $dispatch($kernel, 'POST', "/v1/machinery/{$machId}/meter", [
        'hour_meter_reading' => '1190.00',
        'allow_meter_override' => true,
        'override_reason' => 'Replaced faulty hour meter sensor',
    ], ['X-CSRF-Token' => $csrf]);
    $assert($regAllow['status'] === 200 && (string) ($regAllow['json']['data']['hour_meter_reading'] ?? '') === '1190.00', 'Hour-meter regression allowed with explicit override & reason');

    // Preventive schedule every 200 hours -> next due at 1390.00
    $sc = $dispatch($kernel, 'POST', '/v1/maintenance/schedules', [
        'machinery_id' => $machId,
        'task_name' => 'Jaw Oil Change',
        'interval_hours' => '200.00',
        'interval_days' => 90,
    ], ['X-CSRF-Token' => $csrf]);
    $assert($sc['status'] === 201 && (string) ($sc['json']['data']['next_due_hours'] ?? '') === '1390.00' && ($sc['json']['data']['due_status'] ?? '') === 'OK', 'Preventive schedule created (due 1390.00 hrs, status OK)');
    $schedId = (int) $sc['json']['data']['id'];

    // Advance meter to 1395.00 -> schedule alert flips to OVERDUE
    $adv = $dispatch($kernel, 'POST', "/v1/machinery/{$machId}/meter", [
        'hour_meter_reading' => '1395.00',
    ], ['X-CSRF-Token' => $csrf]);
    $assert($adv['status'] === 200, 'Hour meter updated to 1395.00');

    $schedList = $dispatch($kernel, 'GET', '/v1/maintenance/schedules');
    $found = array_values(array_filter($schedList['json']['data'] ?? [], fn ($r) => (int) $r['id'] === $schedId));
    $assert(count($found) === 1 && ($found[0]['due_status'] ?? '') === 'OVERDUE', 'Schedule due alert accurately flagged OVERDUE: ' . json_encode($schedList['json']));

    // Record maintenance tied to schedule -> total cost = parts 450000 + labour 150000 = 600000 paise, rolls next_due_hours to 1600.00
    $rec = $dispatch($kernel, 'POST', '/v1/maintenance/records', [
        'machinery_id' => $machId,
        'schedule_id' => $schedId,
        'maintenance_type' => 'PREVENTIVE',
        'service_date' => '2026-12-03',
        'hour_meter_at_service' => '1400.00',
        'description' => 'Completed 200-hr service',
        'parts_cost_paise' => 450000,
        'labour_cost_paise' => 150000,
    ], ['X-CSRF-Token' => $csrf]);
    $assert($rec['status'] === 201 && (int) ($rec['json']['data']['total_cost_paise'] ?? 0) === 600000, 'Maintenance record saved with exact 600,000 paise total');

    // Fuel log: 25.500 L @ 9600 paise = 244800 + trip cost 50000 = 294800 paise
    $fuel = $dispatch($kernel, 'POST', '/v1/fleet/fuel-logs', [
        'machinery_id' => $machId,
        'log_date' => '2026-12-03',
        'fuel_type' => 'DIESEL',
        'liters' => '25.500',
        'rate_per_liter_paise' => 9600,
        'trip_cost_paise' => 50000,
    ], ['X-CSRF-Token' => $csrf]);
    $assert($fuel['status'] === 201 && (int) ($fuel['json']['data']['fuel_cost_paise'] ?? 0) === 244800 && (int) ($fuel['json']['data']['total_cost_paise'] ?? 0) === 294800, 'Fuel + trip cost computed in exact integer paise (294,800)');

    echo "ALL PHASE 11 TESTS PASSED.\n";
} finally {
    if ($machId !== null) {
        $pdo->exec("DELETE FROM fleet_fuel_logs WHERE machinery_id = {$machId}");
        $pdo->exec("DELETE FROM maintenance_records WHERE machinery_id = {$machId}");
        $pdo->exec("DELETE FROM maintenance_schedules WHERE machinery_id = {$machId}");
        $pdo->exec("DELETE FROM machinery WHERE id = {$machId}");
    }
}
