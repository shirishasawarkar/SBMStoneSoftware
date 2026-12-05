<?php
declare(strict_types=1);

require_once __DIR__ . '/../middleware/auth.php';

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    jsonResponse(['success' => false, 'error' => 'Method not allowed'], 405);
}

$user  = requireOwner();
$pdo   = getDB();
$bizId = (int)$user['business_id'];
$input = getJsonInput();

$plantStmt = $pdo->prepare('SELECT id FROM plants WHERE business_id = ? ORDER BY id ASC LIMIT 1');
$plantStmt->execute([$bizId]);
$plant = $plantStmt->fetch();
if (!$plant) {
    jsonResponse(['success' => false, 'error' => 'Please complete Step 2 (Plant Setup) first.'], 422);
}
$plantId = (int)$plant['id'];

$defaultGstRate      = (float)($input['default_gst_rate'] ?? 5.00);
$defaultPaymentTerms = trim((string)($input['default_payment_terms'] ?? 'Net 15 Days'));
$bankName            = trim((string)($input['bank_name'] ?? ''));
$accountNumber       = trim((string)($input['account_number'] ?? ''));
$ifscCode            = strtoupper(trim((string)($input['ifsc_code'] ?? '')));
$upiId               = trim((string)($input['upi_id'] ?? ''));
$series              = is_array($input['document_series'] ?? null) ? $input['document_series'] : [];

$allowedDocTypes = ['DC', 'GST_INVOICE', 'INWARD_SLIP', 'RECEIPT'];

try {
    $pdo->beginTransaction();

    $pdo->prepare('
        UPDATE businesses
        SET default_gst_rate = ?,
            default_payment_terms = ?,
            bank_name = ?,
            account_number = ?,
            ifsc_code = ?,
            upi_id = ?,
            onboarding_step = GREATEST(onboarding_step, 4)
        WHERE id = ?
    ')->execute([
        $defaultGstRate,
        $defaultPaymentTerms !== '' ? $defaultPaymentTerms : 'Net 15 Days',
        $bankName !== '' ? $bankName : null,
        $accountNumber !== '' ? $accountNumber : null,
        $ifscCode !== '' ? $ifscCode : null,
        $upiId !== '' ? $upiId : null,
        $bizId,
    ]);

    $upsertSeries = $pdo->prepare('
        INSERT INTO document_series (plant_id, doc_type, prefix, starting_number, current_number)
        VALUES (?, ?, ?, ?, ?)
        ON DUPLICATE KEY UPDATE
            prefix = VALUES(prefix),
            starting_number = VALUES(starting_number),
            current_number = GREATEST(current_number, VALUES(starting_number))
    ');

    foreach ($series as $row) {
        $docType = (string)($row['doc_type'] ?? '');
        $prefix  = trim((string)($row['prefix'] ?? ''));
        $startNo = max(1, (int)($row['starting_number'] ?? 1));
        if (!in_array($docType, $allowedDocTypes, true) || $prefix === '') {
            continue;
        }
        $upsertSeries->execute([$plantId, $docType, $prefix, $startNo, $startNo]);
    }

    $pdo->commit();

    jsonResponse([
        'success'         => true,
        'message'         => 'Billing, numbering & bank details saved.',
        'onboarding_step' => 4,
    ]);
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    jsonResponse(['success' => false, 'error' => 'Failed to save billing details: ' . $e->getMessage()], 500);
}
