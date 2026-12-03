<?php

declare(strict_types=1);

/**
 * Phase 9 FinancialMath, Invoice Immutability, Credit/Debit Notes, Allocations & Outstanding Tests.
 * Usage: C:\xampp\php\php.exe backend\tests\Phase9AccountingTest.php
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

// Unit tests for FinancialMath integer paise precision
$calcOdd = FinancialMath::calculateLineTotals('10.000', 1005, 500, false);
// taxable = 10050, tax = round(10050 * 0.05) = 503 -> cgst = 251, sgst = 252
$assert($calcOdd['taxable_paise'] === 10050 && $calcOdd['cgst_paise'] + $calcOdd['sgst_paise'] === 503, 'FinancialMath splits odd tax paise without rounding drift');
$calcInter = FinancialMath::calculateLineTotals('18.250', 68000, 500, true);
$assert($calcInter['taxable_paise'] === 1241000 && $calcInter['igst_paise'] === 62050 && $calcInter['line_total_paise'] === 1303050, 'FinancialMath computes inter-state IGST in exact paise');

$suffix = strtoupper(bin2hex(random_bytes(3)));
$custId = null;
$dispId = null;
$invId = null;
$cdnId = null;
$advId = null;
$payId = null;
$allocIds = [];
$idemKeys = ['p9_d_' . $suffix, 'p9_f_' . $suffix, 'p9_cn_' . $suffix, 'p9_adv_' . $suffix, 'p9_pay_' . $suffix, 'p9_a1_' . $suffix, 'p9_a2_' . $suffix];

try {
    $login = $dispatch($kernel, 'POST', '/v1/auth/login', [
        'email' => 'admin@sbmstone.local',
        'password' => 'SbmAdmin@2026',
    ]);
    $csrf = (string) ($login['json']['data']['csrf_token'] ?? '');

    // Dedicated customer so outstanding reconciles from zero
    $c = $dispatch($kernel, 'POST', '/v1/customers', [
        'code' => 'P9C_' . $suffix,
        'name' => 'Phase 9 Test Customer',
    ], ['X-CSRF-Token' => $csrf]);
    $custId = (int) $c['json']['data']['id'];

    // Credit stock and dispatch 10.000 MT @ 1000.00 (100000 paise) -> taxable 1,000,000 + 5% GST 50,000 = 1,050,000 paise
    $dispatch($kernel, 'POST', '/v1/inventory/inward', [
        'product_id' => 2, 'quantity' => '20.000', 'unit_code' => 'MT', 'reason' => 'Phase 9 stock seed',
    ], ['X-CSRF-Token' => $csrf]);

    $dsp = $dispatch($kernel, 'POST', '/v1/dispatches', [
        'customer_id' => $custId, 'product_id' => 2, 'dispatch_date' => '2026-12-03', 'quantity' => '10.000', 'rate_paise' => 100000,
    ], ['X-CSRF-Token' => $csrf, 'Idempotency-Key' => $idemKeys[0]]);
    $dispId = (int) $dsp['json']['data']['id'];

    // Draft invoice
    $draft = $dispatch($kernel, 'POST', '/v1/invoices', [
        'customer_id' => $custId, 'dispatch_ids' => [$dispId], 'invoice_date' => '2026-12-03', 'due_date' => '2026-12-18',
    ], ['X-CSRF-Token' => $csrf]);
    $assert($draft['status'] === 201 && (int) ($draft['json']['data']['total_paise'] ?? 0) === 1050000, 'Draft invoice created for 1,050,000 paise');
    $invId = (int) $draft['json']['data']['id'];

    // Double billing same dispatch blocked with 409
    $doubleBill = $dispatch($kernel, 'POST', '/v1/invoices', [
        'customer_id' => $custId, 'dispatch_ids' => [$dispId], 'invoice_date' => '2026-12-03', 'due_date' => '2026-12-18',
    ], ['X-CSRF-Token' => $csrf]);
    $assert($doubleBill['status'] === 409, 'Double-billing same dispatch blocked with 409');

    // Finalize (idempotent)
    $fin = $dispatch($kernel, 'POST', "/v1/invoices/{$invId}/finalize", [], ['X-CSRF-Token' => $csrf, 'Idempotency-Key' => $idemKeys[1]]);
    $assert($fin['status'] === 200 && ($fin['json']['data']['status'] ?? '') === 'FINALIZED', 'Invoice finalized');

    // Finalized invoice edit/delete blocked with 409 INVOICE_IMMUTABLE
    $editFin = $dispatch($kernel, 'PUT', "/v1/invoices/{$invId}", [], ['X-CSRF-Token' => $csrf]);
    $delFin = $dispatch($kernel, 'DELETE', "/v1/invoices/{$invId}", [], ['X-CSRF-Token' => $csrf]);
    $assert(
        $editFin['status'] === 409 && $delFin['status'] === 409 && ($delFin['json']['error']['code'] ?? '') === 'INVOICE_IMMUTABLE',
        'Finalized invoice edit and delete blocked with 409 INVOICE_IMMUTABLE'
    );

    // Issue Credit Note of 50,000 paise -> receivable becomes 1,000,000 paise
    $cn = $dispatch($kernel, 'POST', '/v1/credit-debit-notes', [
        'invoice_id' => $invId, 'note_type' => 'CREDIT_NOTE', 'note_date' => '2026-12-03', 'total_paise' => 50000, 'reason' => 'Rate discount adjustment',
    ], ['X-CSRF-Token' => $csrf, 'Idempotency-Key' => $idemKeys[2]]);
    $assert($cn['status'] === 201, 'Credit note posted');
    $cdnId = (int) $cn['json']['data']['id'];

    // Record Advance (400,000 paise) + Receipt (600,000 paise) and allocate both to settle 1,000,000 paise
    $adv = $dispatch($kernel, 'POST', '/v1/advances', [
        'customer_id' => $custId, 'received_date' => '2026-12-03', 'amount_paise' => 400000,
    ], ['X-CSRF-Token' => $csrf, 'Idempotency-Key' => $idemKeys[3]]);
    $advId = (int) $adv['json']['data']['id'];

    $pay = $dispatch($kernel, 'POST', '/v1/payments', [
        'direction' => 'RECEIPT_FROM_CUSTOMER', 'party_id' => $custId, 'payment_date' => '2026-12-03', 'amount_paise' => 600000,
    ], ['X-CSRF-Token' => $csrf, 'Idempotency-Key' => $idemKeys[4]]);
    $payId = (int) $pay['json']['data']['id'];

    $a1 = $dispatch($kernel, 'POST', '/v1/payment-allocations', [
        'advance_id' => $advId, 'target_type' => 'INVOICE', 'target_id' => $invId, 'allocated_paise' => 400000,
    ], ['X-CSRF-Token' => $csrf, 'Idempotency-Key' => $idemKeys[5]]);
    $assert($a1['status'] === 201, 'Customer advance allocated to finalized invoice');
    $allocIds[] = (int) $a1['json']['data']['id'];

    $a2 = $dispatch($kernel, 'POST', '/v1/payment-allocations', [
        'payment_id' => $payId, 'target_type' => 'INVOICE', 'target_id' => $invId, 'allocated_paise' => 600000,
    ], ['X-CSRF-Token' => $csrf, 'Idempotency-Key' => $idemKeys[6]]);
    $assert($a2['status'] === 201, 'Customer receipt allocated to finalized invoice');
    $allocIds[] = (int) $a2['json']['data']['id'];

    // Derived outstanding check -> 0 paise receivable, 0 paise unallocated advance
    $out = $dispatch($kernel, 'GET', '/v1/ledger/outstanding');
    $custRow = null;
    foreach (($out['json']['data']['customers'] ?? []) as $row) {
        if ((int) $row['customer_id'] === $custId) {
            $custRow = $row;
            break;
        }
    }
    $assert(
        $custRow !== null && (int) $custRow['invoice_receivable_paise'] === 0 && (int) $custRow['advance_liability_paise'] === 0,
        'Derived customer outstanding reconciles cleanly to 0 paise'
    );

    echo "ALL PHASE 9 TESTS PASSED.\n";
} finally {
    foreach ($allocIds as $aid) $pdo->prepare('DELETE FROM payment_allocations WHERE id = :id')->execute([':id' => $aid]);
    if ($payId) $pdo->prepare('DELETE FROM payments WHERE id = :id')->execute([':id' => $payId]);
    if ($advId) $pdo->prepare('DELETE FROM advances WHERE id = :id')->execute([':id' => $advId]);
    if ($cdnId) $pdo->prepare('DELETE FROM credit_debit_notes WHERE id = :id')->execute([':id' => $cdnId]);
    if ($invId) $pdo->prepare('DELETE FROM invoices WHERE id = :id')->execute([':id' => $invId]);
    if ($dispId) {
        $pdo->prepare("DELETE FROM stock_transactions WHERE reference_type = 'dispatch' AND reference_id = :id")->execute([':id' => $dispId]);
        $pdo->prepare('DELETE FROM dispatches WHERE id = :id')->execute([':id' => $dispId]);
    }
    $pdo->prepare("DELETE FROM stock_transactions WHERE reason = 'Phase 9 stock seed'")->execute();
    $pdo->prepare('UPDATE inventory_items ii SET current_qty = COALESCE((SELECT SUM(qty_delta) FROM stock_transactions st WHERE st.inventory_item_id = ii.id), 0.000)')->execute();
    if ($custId) $pdo->prepare('DELETE FROM customers WHERE id = :id')->execute([':id' => $custId]);
    $inList = implode(',', array_map(static fn(string $k): string => $pdo->quote($k), $idemKeys));
    $pdo->exec("DELETE FROM idempotency_keys WHERE idempotency_key IN ({$inList})");
}
