<?php

declare(strict_types=1);

/**
 * Phase 10 HR, Attendance Bulk Marking & Integer-Paise Payroll Tests.
 * Usage: C:\xampp\php\php.exe backend\tests\Phase10HrPayrollTest.php
 */

use App\Bootstrap\AppKernel;
use App\Bootstrap\Autoloader;
use App\Http\Request;
use App\Http\Response;
use App\Services\FinancialMath;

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

// Unit check for monthly proration
$assert(FinancialMath::prorateMonthly(3100000, '15.50', 31) === 1550000, 'FinancialMath prorates monthly salary in exact paise');

$suffix = strtoupper(bin2hex(random_bytes(3)));
$dailyEmpId = null;
$monthlyEmpId = null;
$payrollIds = [];
$idemKeys = ['p10_adv_' . $suffix, 'p10_app_' . $suffix, 'p10_pay_' . $suffix];

try {
    $login = $dispatch($kernel, 'POST', '/v1/auth/login', [
        'email' => 'admin@sbmstone.local',
        'password' => 'SbmAdmin@2026',
    ]);
    $csrf = (string) ($login['json']['data']['csrf_token'] ?? '');

    // Create daily labour + monthly staff
    $e1 = $dispatch($kernel, 'POST', '/v1/employees', [
        'employee_code' => 'EMP_D_' . $suffix,
        'full_name' => 'Phase 10 Daily Worker',
        'category' => 'LABOUR',
        'wage_type' => 'DAILY',
        'base_rate_paise' => 60000, // ₹600/day
        'overtime_hourly_paise' => 10000, // ₹100/hr
        'is_active' => true,
    ], ['X-CSRF-Token' => $csrf]);
    $assert($e1['status'] === 201, 'Daily wage employee created: ' . json_encode($e1['json']));
    $dailyEmpId = (int) $e1['json']['data']['id'];

    $e2 = $dispatch($kernel, 'POST', '/v1/employees', [
        'employee_code' => 'EMP_M_' . $suffix,
        'full_name' => 'Phase 10 Monthly Staff',
        'category' => 'STAFF',
        'wage_type' => 'MONTHLY',
        'base_rate_paise' => 3100000, // ₹31,000 for 31-day month = ₹1,000/day
        'overtime_hourly_paise' => 0,
        'is_active' => true,
    ], ['X-CSRF-Token' => $csrf]);
    $assert($e2['status'] === 201, 'Monthly salaried employee created');
    $monthlyEmpId = (int) $e2['json']['data']['id'];

    // Issue advance ₹500.00 (50000 paise)
    $adv = $dispatch($kernel, 'POST', "/v1/employees/{$dailyEmpId}/advances", [
        'advance_date' => '2026-12-01',
        'amount_paise' => 50000,
    ], ['X-CSRF-Token' => $csrf, 'Idempotency-Key' => $idemKeys[0]]);
    $assert($adv['status'] === 201 && (int) ($adv['json']['data']['advance_balance_paise'] ?? 0) === 50000, 'Employee advance balance incremented to 50,000 paise');

    // Duplicate single attendance rejected with 409
    $a1 = $dispatch($kernel, 'POST', '/v1/attendance', [
        'employee_id' => $dailyEmpId,
        'attendance_date' => '2026-12-01',
        'status' => 'PRESENT',
        'overtime_hours' => '2.50',
    ], ['X-CSRF-Token' => $csrf]);
    $assert($a1['status'] === 201, 'Single attendance created');

    $aDup = $dispatch($kernel, 'POST', '/v1/attendance', [
        'employee_id' => $dailyEmpId,
        'attendance_date' => '2026-12-01',
        'status' => 'ABSENT',
    ], ['X-CSRF-Token' => $csrf]);
    $assert($aDup['status'] === 409, 'Duplicate single attendance blocked with 409');

    // Bulk attendance upsert for half day + monthly staff 2 days
    $bulk = $dispatch($kernel, 'POST', '/v1/attendance/bulk', [
        'attendance_date' => '2026-12-02',
        'records' => [
            ['employee_id' => $dailyEmpId, 'status' => 'HALF_DAY', 'overtime_hours' => '0.00'],
            ['employee_id' => $monthlyEmpId, 'status' => 'PRESENT', 'overtime_hours' => '0.00'],
        ],
    ], ['X-CSRF-Token' => $csrf]);
    $assert($bulk['status'] === 200 && (int) ($bulk['json']['data']['processed_count'] ?? 0) === 2, 'Bulk attendance marked for 2 employees');

    // Daily payroll: 1.50 days * 60000 = 90000 + 2.50 OT * 10000 = 25000 => gross+OT = 115000; recover 20000 => net 95000
    $pr1 = $dispatch($kernel, 'POST', '/v1/payroll/run', [
        'period_month' => '2026-12',
        'employee_id' => $dailyEmpId,
        'other_deductions_paise' => 0,
        'advance_recovery_paise' => 20000,
    ], ['X-CSRF-Token' => $csrf]);
    $assert(
        $pr1['status'] === 201
        && (int) ($pr1['json']['data']['gross_wage_paise'] ?? 0) === 90000
        && (int) ($pr1['json']['data']['overtime_pay_paise'] ?? 0) === 25000
        && (int) ($pr1['json']['data']['net_payable_paise'] ?? 0) === 95000,
        'Daily wage + half day + overtime + advance recovery computed cleanly (95,000 paise net)'
    );
    $p1Id = (int) $pr1['json']['data']['id'];
    $payrollIds[] = $p1Id;

    // Monthly payroll: 1 day out of 31 days in Dec -> 100000 paise
    $pr2 = $dispatch($kernel, 'POST', '/v1/payroll/run', [
        'period_month' => '2026-12',
        'employee_id' => $monthlyEmpId,
    ], ['X-CSRF-Token' => $csrf]);
    $assert($pr2['status'] === 201 && (int) ($pr2['json']['data']['gross_wage_paise'] ?? 0) === 100000, 'Monthly prorated salary computed cleanly (100,000 paise)');
    $payrollIds[] = (int) $pr2['json']['data']['id'];

    // Approve daily payroll -> recovers 20,000 from advance balance (50,000 -> 30,000)
    $app = $dispatch($kernel, 'POST', "/v1/payroll/{$p1Id}/approve", [], ['X-CSRF-Token' => $csrf, 'Idempotency-Key' => $idemKeys[1]]);
    $assert($app['status'] === 200 && ($app['json']['data']['status'] ?? '') === 'APPROVED', 'Payroll approved');

    $chkEmp = $pdo->query("SELECT advance_balance_paise FROM employees WHERE id = {$dailyEmpId}")->fetch(PDO::FETCH_ASSOC);
    $assert((int) ($chkEmp['advance_balance_paise'] ?? -1) === 30000, 'Advance balance reduced cleanly to 30,000 paise upon approval');

    // Re-running approved payroll blocked with 409 PAYROLL_LOCKED
    $rerun = $dispatch($kernel, 'POST', '/v1/payroll/run', [
        'period_month' => '2026-12',
        'employee_id' => $dailyEmpId,
    ], ['X-CSRF-Token' => $csrf]);
    $assert($rerun['status'] === 409, 'Approved payroll locked against silent overwrite (409)');

    // Mark Paid
    $pay = $dispatch($kernel, 'POST', "/v1/payroll/{$p1Id}/pay", [
        'payment_mode' => 'CASH',
        'payment_reference' => 'VCH-P10',
    ], ['X-CSRF-Token' => $csrf, 'Idempotency-Key' => $idemKeys[2]]);
    $assert($pay['status'] === 200 && ($pay['json']['data']['status'] ?? '') === 'PAID', 'Payroll marked PAID');

    echo "ALL PHASE 10 TESTS PASSED.\n";
} finally {
    if ($payrollIds !== []) {
        $pdo->exec('DELETE FROM payroll WHERE id IN (' . implode(',', $payrollIds) . ')');
    }
    foreach (array_filter([$dailyEmpId, $monthlyEmpId]) as $eid) {
        $pdo->exec("DELETE FROM attendance WHERE employee_id = {$eid}");
        $pdo->exec("DELETE FROM employee_advances WHERE employee_id = {$eid}");
        $pdo->exec("DELETE FROM employees WHERE id = {$eid}");
    }
    $stmt = $pdo->prepare('DELETE FROM idempotency_keys WHERE idempotency_key = :k');
    foreach ($idemKeys as $k) {
        $stmt->execute([':k' => $k]);
    }
}
