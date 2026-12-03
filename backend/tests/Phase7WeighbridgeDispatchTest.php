<?php

declare(strict_types=1);

/**
 * Phase 7 Vehicles, Drivers, Weighbridge Math & Multi-Dispatch Booking Balance Tests.
 * Usage: C:\xampp\php\php.exe backend\tests\Phase7WeighbridgeDispatchTest.php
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
$vehId = null;
$drvId = null;
$wbId = null;
$wbVoidId = null;
$bkId = null;
$dispIds = [];
$idem1 = 'dsp1_' . $suffix;
$idem2 = 'dsp2_' . $suffix;
$idem3 = 'dsp3_' . $suffix;

try {
    $login = $dispatch($kernel, 'POST', '/v1/auth/login', [
        'email' => 'admin@sbmstone.local',
        'password' => 'SbmAdmin@2026',
    ]);
    $csrf = (string) ($login['json']['data']['csrf_token'] ?? '');
    $assert($login['status'] === 200, 'Login succeeds');

    // Vehicle & Driver
    $vh = $dispatch($kernel, 'POST', '/v1/vehicles', [
        'registration_no' => 'TS09' . $suffix,
        'ownership_type' => 'CUSTOMER',
        'default_tare_kg' => 10200,
    ], ['X-CSRF-Token' => $csrf]);
    $assert($vh['status'] === 201, 'Vehicle registered');
    $vehId = (int) $vh['json']['data']['id'];

    $dr = $dispatch($kernel, 'POST', '/v1/drivers', [
        'full_name' => 'Raju Driver',
        'phone' => '9000012345',
    ], ['X-CSRF-Token' => $csrf]);
    $assert($dr['status'] === 201, 'Driver registered');
    $drvId = (int) $dr['json']['data']['id'];

    // Invalid weights rejected with 422
    $badTare = $dispatch($kernel, 'POST', '/v1/weighbridge-entries', [
        'vehicle_no_snapshot' => 'TS09' . $suffix,
        'tare_weight_kg' => 0,
    ], ['X-CSRF-Token' => $csrf]);
    $assert($badTare['status'] === 422, 'Zero tare weight rejected with 422');

    $badGross = $dispatch($kernel, 'POST', '/v1/weighbridge-entries', [
        'vehicle_no_snapshot' => 'TS09' . $suffix,
        'tare_weight_kg' => 12000,
        'gross_weight_kg' => 11500,
    ], ['X-CSRF-Token' => $csrf]);
    $assert($badGross['status'] === 422, 'Gross < Tare rejected with 422');

    // Two-pass weighbridge: Tare first -> Complete with Gross -> Net = Gross - Tare
    $wb1 = $dispatch($kernel, 'POST', '/v1/weighbridge-entries', [
        'vehicle_id' => $vehId,
        'vehicle_no_snapshot' => 'TS09' . $suffix,
        'driver_id' => $drvId,
        'tare_weight_kg' => 10200,
    ], ['X-CSRF-Token' => $csrf]);
    $assert($wb1['status'] === 201 && ($wb1['json']['data']['status'] ?? '') === 'TARE_ONLY', 'Weighbridge Pass 1 creates TARE_ONLY');
    $wbId = (int) $wb1['json']['data']['id'];

    $wbDone = $dispatch($kernel, 'POST', "/v1/weighbridge-entries/{$wbId}/complete", [
        'gross_weight_kg' => 28450,
    ], ['X-CSRF-Token' => $csrf]);
    $assert(
        $wbDone['status'] === 200 && (int) ($wbDone['json']['data']['net_weight_kg'] ?? 0) === 18250,
        'Weighbridge Pass 2 calculates net_weight_kg = 18250'
    );

    // Voiding requires reason and logs audit
    $wb2 = $dispatch($kernel, 'POST', '/v1/weighbridge-entries', [
        'vehicle_no_snapshot' => 'TS09' . $suffix,
        'tare_weight_kg' => 9500,
    ], ['X-CSRF-Token' => $csrf]);
    $wbVoidId = (int) $wb2['json']['data']['id'];
    $voided = $dispatch($kernel, 'POST', "/v1/weighbridge-entries/{$wbVoidId}/void", ['reason' => 'Duplicate truck entry'], ['X-CSRF-Token' => $csrf]);
    $assert($voided['status'] === 200 && ($voided['json']['data']['status'] ?? '') === 'VOID', 'Weighbridge ticket voided');

    // Seed sufficient opening stock for Product 2 so Phase 8 ledger check succeeds during Dispatch test
    $inw = $dispatch($kernel, 'POST', '/v1/inventory/inward', [
        'product_id' => 2,
        'quantity' => '100.000',
        'unit_code' => 'MT',
        'reason' => 'Phase 7 dispatch test opening stock',
    ], ['X-CSRF-Token' => $csrf]);
    $assert($inw['status'] === 201, 'Opening stock credited for dispatch test');

    // Booking 50 MT -> Dispatch 18.250 -> Dispatch 31.750 (COMPLETED) -> Dispatch 0.001 (409 OVER_DISPATCH)
    $bk = $dispatch($kernel, 'POST', '/v1/bookings', [
        'customer_id' => 1,
        'product_id' => 2,
        'booking_date' => '2026-12-03',
        'booked_qty' => '50.000',
        'agreed_rate_paise' => 68000,
    ], ['X-CSRF-Token' => $csrf]);
    $bkId = (int) $bk['json']['data']['id'];

    $d1 = $dispatch($kernel, 'POST', '/v1/dispatches', [
        'customer_id' => 1,
        'booking_id' => $bkId,
        'weighbridge_entry_id' => $wbId,
        'product_id' => 2,
        'vehicle_id' => $vehId,
        'driver_id' => $drvId,
        'dispatch_date' => '2026-12-03',
        'quantity' => '18.250',
        'rate_paise' => 68000,
    ], ['X-CSRF-Token' => $csrf, 'Idempotency-Key' => $idem1]);
    $assert($d1['status'] === 201 && (int) ($d1['json']['data']['line_amount_paise'] ?? 0) === 1241000, 'Dispatch 1 created with exact paise line_amount');
    $dispIds[] = (int) $d1['json']['data']['id'];

    $d2 = $dispatch($kernel, 'POST', '/v1/dispatches', [
        'customer_id' => 1,
        'booking_id' => $bkId,
        'product_id' => 2,
        'dispatch_date' => '2026-12-03',
        'quantity' => '31.750',
        'rate_paise' => 68000,
    ], ['X-CSRF-Token' => $csrf, 'Idempotency-Key' => $idem2]);
    $assert($d2['status'] === 201, 'Dispatch 2 exhausts remaining booking balance');
    $dispIds[] = (int) $d2['json']['data']['id'];

    $bkStatus = (string) $pdo->query("SELECT status FROM bookings WHERE id = {$bkId}")->fetchColumn();
    $assert($bkStatus === 'COMPLETED', 'Booking status transitioned to COMPLETED');

    $dOver = $dispatch($kernel, 'POST', '/v1/dispatches', [
        'customer_id' => 1,
        'booking_id' => $bkId,
        'product_id' => 2,
        'dispatch_date' => '2026-12-03',
        'quantity' => '0.001',
        'rate_paise' => 68000,
    ], ['X-CSRF-Token' => $csrf, 'Idempotency-Key' => $idem3]);
    $assert($dOver['status'] === 409 && ($dOver['json']['error']['code'] ?? '') === 'OVER_DISPATCH', 'Over-dispatch blocked with 409 OVER_DISPATCH');

    $deliv = $dispatch($kernel, 'POST', "/v1/dispatches/{$dispIds[0]}/deliver", [], ['X-CSRF-Token' => $csrf]);
    $assert($deliv['status'] === 200 && ($deliv['json']['data']['delivery_status'] ?? '') === 'DELIVERED', 'Dispatch marked DELIVERED');

    echo "ALL PHASE 7 TESTS PASSED.\n";
} finally {
    foreach ($dispIds as $did) {
        $pdo->prepare("DELETE FROM stock_transactions WHERE reference_type = 'dispatch' AND reference_id = :id")->execute([':id' => $did]);
        $pdo->prepare('DELETE FROM dispatches WHERE id = :id')->execute([':id' => $did]);
    }
    $pdo->prepare("DELETE FROM stock_transactions WHERE reason = 'Phase 7 dispatch test opening stock'")->execute();
    $pdo->prepare('UPDATE inventory_items ii SET current_qty = COALESCE((SELECT SUM(qty_delta) FROM stock_transactions st WHERE st.inventory_item_id = ii.id), 0.000)')->execute();
    if ($bkId) $pdo->prepare('DELETE FROM bookings WHERE id = :id')->execute([':id' => $bkId]);
    if ($wbId) $pdo->prepare('DELETE FROM weighbridge_entries WHERE id = :id')->execute([':id' => $wbId]);
    if ($wbVoidId) $pdo->prepare('DELETE FROM weighbridge_entries WHERE id = :id')->execute([':id' => $wbVoidId]);
    if ($vehId) $pdo->prepare('DELETE FROM vehicles WHERE id = :id')->execute([':id' => $vehId]);
    if ($drvId) $pdo->prepare('DELETE FROM drivers WHERE id = :id')->execute([':id' => $drvId]);
    $pdo->prepare('DELETE FROM idempotency_keys WHERE idempotency_key IN (:k1, :k2, :k3)')->execute([':k1' => $idem1, ':k2' => $idem2, ':k3' => $idem3]);
}
