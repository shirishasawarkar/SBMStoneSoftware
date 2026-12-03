<?php

declare(strict_types=1);

/**
 * Phase 12 Compliance Expiry vs Renewal Independence, Secure Upload/Download & Tenant Isolation Tests.
 * Usage: C:\xampp\php\php.exe backend\tests\Phase12ComplianceTest.php
 */

use App\Bootstrap\AppKernel;
use App\Bootstrap\Autoloader;
use App\Http\Request;
use App\Http\Response;
use App\Services\ComplianceExpiryEvaluator;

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
    return ['status' => Response::$lastStatusCode, 'raw' => $raw, 'json' => is_array($decoded) ? $decoded : []];
};

// Pure evaluator checks
$expPast = ComplianceExpiryEvaluator::evaluate('2026-11-30', 30, '2026-12-03');
$assert($expPast['expiry_status'] === 'EXPIRED' && $expPast['days_remaining'] === -3, 'ComplianceExpiryEvaluator flags past date as EXPIRED');
$expSoon = ComplianceExpiryEvaluator::evaluate('2026-12-20', 30, '2026-12-03');
$assert($expSoon['expiry_status'] === 'EXPIRING_SOON' && $expSoon['days_remaining'] === 17, 'ComplianceExpiryEvaluator flags date within lead days as EXPIRING_SOON');

$suffix = strtoupper(bin2hex(random_bytes(3)));
$docId = null;
$otherCompanyId = null;
$otherPlantId = null;
$fileKeyToDelete = null;

try {
    $login = $dispatch($kernel, 'POST', '/v1/auth/login', [
        'email' => 'admin@sbmstone.local',
        'password' => 'SbmAdmin@2026',
    ]);
    $csrf = (string) ($login['json']['data']['csrf_token'] ?? '');

    // Minimal valid PDF bytes
    $pdfBytes = "%PDF-1.4\n1 0 obj<<>>endobj\ntrailer<<>>\n%%EOF";

    $create = $dispatch($kernel, 'POST', '/v1/compliance-documents', [
        'document_type' => 'CTO',
        'document_number' => 'CTO_' . $suffix,
        'title' => 'PCB Consent to Operate',
        'expiry_date' => '2026-11-01', // expired
        'file_name' => 'cto.pdf',
        'file_base64' => base64_encode($pdfBytes),
    ], ['X-CSRF-Token' => $csrf]);
    $assert(
        $create['status'] === 201
        && ($create['json']['data']['expiry_status'] ?? '') === 'EXPIRED'
        && ($create['json']['data']['renewal_status'] ?? '') === 'NONE',
        'Expired compliance document registered with PDF stored'
    );
    $docId = (int) $create['json']['data']['id'];
    $fileKeyToDelete = (string) ($create['json']['data']['file_key'] ?? '');

    // Mark renewal_status = APPLIED -> expiry_status MUST STILL REMAIN EXPIRED!
    $ren = $dispatch($kernel, 'PATCH', "/v1/compliance-documents/{$docId}/renewal-status", [
        'renewal_status' => 'APPLIED',
        'renewal_applied_at' => '2026-12-01',
        'renewal_reference' => 'PCB-REN-99',
    ], ['X-CSRF-Token' => $csrf]);
    $assert(
        $ren['status'] === 200
        && ($ren['json']['data']['renewal_status'] ?? '') === 'APPLIED'
        && ($ren['json']['data']['expiry_status'] ?? '') === 'EXPIRED'
        && ($ren['json']['data']['expiry_date'] ?? '') === '2026-11-01',
        'Renewal APPLIED keeps EXPIRED flag and original expiry_date intact'
    );

    // Reject disallowed MIME type (text/plain / executable script)
    $badUpload = $dispatch($kernel, 'POST', "/v1/compliance-documents/{$docId}/file", [
        'file_name' => 'bad.sh',
        'file_base64' => base64_encode("#!/bin/sh\necho hi"),
    ], ['X-CSRF-Token' => $csrf]);
    $assert($badUpload['status'] === 422, 'Disallowed MIME upload rejected with 422');

    // Authorized file download streams PDF bytes
    $dl = $dispatch($kernel, 'GET', "/v1/compliance-documents/{$docId}/file");
    $assert($dl['status'] === 200 && str_starts_with($dl['raw'], '%PDF-1.4'), 'Authorized download streams stored PDF');

    // Cross-company download denial check (switch context to temporary company 2)
    $pdo->prepare("INSERT INTO companies (code, legal_name, trade_name) VALUES (:c, 'Other Quarry Co Pvt Ltd', 'Other Quarry Co')")->execute([':c' => 'OC_' . $suffix]);
    $otherCompanyId = (int) $pdo->lastInsertId();
    $pdo->prepare("INSERT INTO plants (company_id, code, name) VALUES (:cid, 'OP1', 'Other Plant')")->execute([':cid' => $otherCompanyId]);
    $otherPlantId = (int) $pdo->lastInsertId();

    $dispatch($kernel, 'POST', '/v1/auth/switch-context', [
        'company_id' => $otherCompanyId,
        'plant_id' => $otherPlantId,
    ], ['X-CSRF-Token' => $csrf]);

    $crossDl = $dispatch($kernel, 'GET', "/v1/compliance-documents/{$docId}/file");
    $assert($crossDl['status'] === 404, 'Cross-company compliance file download denied with 404');

    // Restore default context
    $dispatch($kernel, 'POST', '/v1/auth/switch-context', ['company_id' => 1, 'plant_id' => 1], ['X-CSRF-Token' => $csrf]);

    echo "ALL PHASE 12 TESTS PASSED.\n";
} finally {
    if ($docId !== null) {
        $pdo->exec("DELETE FROM compliance_documents WHERE id = {$docId}");
    }
    if ($otherPlantId !== null) {
        $pdo->exec("DELETE FROM plants WHERE id = {$otherPlantId}");
    }
    if ($otherCompanyId !== null) {
        $pdo->exec("DELETE FROM companies WHERE id = {$otherCompanyId}");
    }
    if ($fileKeyToDelete) {
        $full = $backendRoot . '/storage/uploads/' . str_replace('/', DIRECTORY_SEPARATOR, $fileKeyToDelete);
        if (is_file($full)) {
            @unlink($full);
        }
    }
}
