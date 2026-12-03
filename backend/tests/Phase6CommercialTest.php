<?php

declare(strict_types=1);

/**
 * Phase 6 Quotations, Bookings, Sales Orders & Idempotent Advances Tests.
 * Usage: C:\xampp\php\php.exe backend\tests\Phase6CommercialTest.php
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

$quoteId = null;
$bookingId = null;
$orderId = null;
$advId = null;
$idemKey = 'adv_test_' . bin2hex(random_bytes(4));

try {
    $login = $dispatch($kernel, 'POST', '/v1/auth/login', [
        'email' => 'admin@sbmstone.local',
        'password' => 'SbmAdmin@2026',
    ]);
    $csrf = (string) ($login['json']['data']['csrf_token'] ?? '');
    $assert($login['status'] === 200, 'Login succeeds');

    // 1. Create Quotation (100 MT @ 680.00 + 5% GST = 68,000 * 100 = 6,800,000 + 340,000 = 7,140,000 paise)
    $qt = $dispatch($kernel, 'POST', '/v1/quotations', [
        'customer_id' => 1,
        'quote_date' => '2026-12-03',
        'valid_until' => '2026-12-31',
        'items' => [
            ['product_id' => 2, 'quantity' => '100.000', 'unit_code' => 'MT', 'unit_rate_paise' => 68000, 'gst_rate_bps' => 500],
        ],
    ], ['X-CSRF-Token' => $csrf]);
    $assert($qt['status'] === 201 && (int) ($qt['json']['data']['total_paise'] ?? 0) === 7140000, 'Quotation created with exact integer paise GST total');
    $quoteId = (int) $qt['json']['data']['id'];

    // Accept & Convert to Booking
    $acc = $dispatch($kernel, 'POST', "/v1/quotations/{$quoteId}/status", ['status' => 'ACCEPTED'], ['X-CSRF-Token' => $csrf]);
    $assert($acc['status'] === 200, 'Quotation accepted');

    $conv = $dispatch($kernel, 'POST', "/v1/quotations/{$quoteId}/convert-booking", [], ['X-CSRF-Token' => $csrf]);
    $assert($conv['status'] === 201 && count($conv['json']['data'] ?? []) === 1, 'Accepted quotation converted to booking');
    $bookingId = (int) $conv['json']['data'][0]['id'];

    // Cancel 20 MT succeeds; cancelling 90 MT fails with 409
    $cancelOk = $dispatch($kernel, 'POST', "/v1/bookings/{$bookingId}/cancel", ['cancel_qty' => '20.000'], ['X-CSRF-Token' => $csrf]);
    $assert($cancelOk['status'] === 200 && (string) ($cancelOk['json']['data']['remaining_qty'] ?? '') === '80.000', 'Partial booking cancellation updates remaining_qty to 80.000');

    $cancelOver = $dispatch($kernel, 'POST', "/v1/bookings/{$bookingId}/cancel", ['cancel_qty' => '90.000'], ['X-CSRF-Token' => $csrf]);
    $assert($cancelOver['status'] === 409, 'Over-cancellation rejected with 409');

    // Sales Order linked to booking
    $so = $dispatch($kernel, 'POST', '/v1/sales-orders', [
        'customer_id' => 1,
        'booking_id' => $bookingId,
        'product_id' => 2,
        'order_date' => '2026-12-03',
        'ordered_qty' => '25.000',
        'delivery_site' => 'ORR Exit 9',
    ], ['X-CSRF-Token' => $csrf]);
    $assert($so['status'] === 201, 'Sales Order linked to booking');
    $orderId = (int) $so['json']['data']['id'];

    // Advance without Idempotency-Key -> 422
    $advNoKey = $dispatch($kernel, 'POST', '/v1/advances', [
        'customer_id' => 1,
        'booking_id' => $bookingId,
        'received_date' => '2026-12-03',
        'amount_paise' => 5000000,
    ], ['X-CSRF-Token' => $csrf]);
    $assert($advNoKey['status'] === 422, 'Advance without Idempotency-Key rejected with 422');

    // Advance with Idempotency-Key + replay + conflict
    $advPayload = [
        'customer_id' => 1,
        'booking_id' => $bookingId,
        'received_date' => '2026-12-03',
        'amount_paise' => 5000000,
        'payment_mode' => 'NEFT_RTGS',
    ];
    $adv1 = $dispatch($kernel, 'POST', '/v1/advances', $advPayload, ['X-CSRF-Token' => $csrf, 'Idempotency-Key' => $idemKey]);
    $assert($adv1['status'] === 201, 'Advance recorded with 201');
    $advId = (int) $adv1['json']['data']['id'];

    $advReplay = $dispatch($kernel, 'POST', '/v1/advances', $advPayload, ['X-CSRF-Token' => $csrf, 'Idempotency-Key' => $idemKey]);
    $assert($advReplay['status'] === 201 && (int) ($advReplay['json']['data']['id'] ?? 0) === $advId, 'Idempotent replay returns same advance without duplicate');

    $advConflict = $dispatch($kernel, 'POST', '/v1/advances', array_merge($advPayload, ['amount_paise' => 999]), [
        'X-CSRF-Token' => $csrf,
        'Idempotency-Key' => $idemKey,
    ]);
    $assert($advConflict['status'] === 409, 'Reusing Idempotency-Key with different payload returns 409');

    echo "ALL PHASE 6 TESTS PASSED.\n";
} finally {
    if ($advId) $pdo->prepare('DELETE FROM advances WHERE id = :id')->execute([':id' => $advId]);
    if ($orderId) $pdo->prepare('DELETE FROM sales_orders WHERE id = :id')->execute([':id' => $orderId]);
    if ($bookingId) $pdo->prepare('DELETE FROM bookings WHERE id = :id')->execute([':id' => $bookingId]);
    if ($quoteId) $pdo->prepare('DELETE FROM quotations WHERE id = :id')->execute([':id' => $quoteId]);
    $pdo->prepare('DELETE FROM idempotency_keys WHERE idempotency_key = :k')->execute([':k' => $idemKey]);
}
