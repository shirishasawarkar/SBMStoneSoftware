<?php
declare(strict_types=1);

require_once __DIR__ . '/../middleware/auth.php';

/**
 * Resolve single-plant ID for the authenticated user.
 */
function resolvePlantId(PDO $pdo, array $user): int
{
    if (!empty($user['plant_id'])) {
        return (int) $user['plant_id'];
    }
    $stmt = $pdo->prepare('SELECT id FROM plants WHERE business_id = ? ORDER BY id ASC LIMIT 1');
    $stmt->execute([(int) $user['business_id']]);
    $row = $stmt->fetch();
    if (!$row) {
        jsonResponse(['success' => false, 'error' => 'No plant configured for this business.'], 422);
    }
    return (int) $row['id'];
}

/**
 * Fetch business profile (name, GSTIN, logo, bank/UPI details) for statements & WhatsApp messages.
 */
function getBusinessProfile(PDO $pdo, int $businessId): array
{
    $stmt = $pdo->prepare('
        SELECT id, legal_name, trade_name, logo_path, gstin, state_code, phone, email,
               financial_year, default_gst_rate, default_payment_terms,
               bank_name, account_number, ifsc_code, upi_id
        FROM businesses
        WHERE id = ?
        LIMIT 1
    ');
    $stmt->execute([$businessId]);
    return $stmt->fetch() ?: [];
}

/**
 * SQL predicate for transactions that affect cleared customer balance.
 * Pending and Bounced cheques are excluded until marked CLEARED.
 */
function clearedTxnSql(string $alias = 't'): string
{
    $p = $alias !== '' ? "{$alias}." : '';
    return "{$p}is_cancelled = 0 AND NOT ({$p}payment_mode = 'CHEQUE' AND {$p}cheque_status IN ('PENDING', 'BOUNCED'))";
}

/**
 * Compute cleared net balance and pending cheques for a single customer.
 */
function getCustomerBalanceSnapshot(PDO $pdo, int $plantId, int $customerId): array
{
    $cleared = clearedTxnSql('t');
    $stmt = $pdo->prepare("
        SELECT
            COALESCE(SUM(CASE WHEN {$cleared} THEN t.debit_amount - t.credit_amount ELSE 0 END), 0) AS net_balance,
            COALESCE(SUM(CASE WHEN t.is_cancelled = 0 AND t.payment_mode = 'CHEQUE' AND t.cheque_status = 'PENDING' THEN t.credit_amount ELSE 0 END), 0) AS pending_cheques_total
        FROM account_transactions t
        WHERE t.plant_id = ? AND t.customer_id = ?
    ");
    $stmt->execute([$plantId, $customerId]);
    $row = $stmt->fetch() ?: ['net_balance' => 0, 'pending_cheques_total' => 0];
    return [
        'net_balance'           => round((float) $row['net_balance'], 2),
        'pending_cheques_total' => round((float) $row['pending_cheques_total'], 2),
    ];
}

/**
 * Generate next sequential voucher number inside an active DB transaction.
 */
function nextVoucherNumber(PDO $pdo, int $plantId, string $txnType): string
{
    $seriesDocType = in_array($txnType, ['PAYMENT_RECEIPT', 'ADVANCE_RECEIVED'], true) ? 'RECEIPT' : null;

    if ($seriesDocType !== null) {
        $stmt = $pdo->prepare('
            SELECT id, prefix, current_number
            FROM document_series
            WHERE plant_id = ? AND doc_type = ?
            LIMIT 1
            FOR UPDATE
        ');
        $stmt->execute([$plantId, $seriesDocType]);
        $series = $stmt->fetch();
        if ($series) {
            $num = (int) $series['current_number'];
            $voucher = $series['prefix'] . str_pad((string) $num, 3, '0', STR_PAD_LEFT);
            $pdo->prepare('UPDATE document_series SET current_number = current_number + 1 WHERE id = ?')
                ->execute([(int) $series['id']]);
            return $voucher;
        }
    }

    $prefixMap = [
        'OPENING'          => 'OPN-26-',
        'BILL_SALE'        => 'INV-26-',
        'PAYMENT_RECEIPT'  => 'RCP-26-',
        'ADVANCE_RECEIVED' => 'RCP-26-',
        'ADVANCE_REFUND'   => 'REF-26-',
        'CREDIT_NOTE'      => 'CN-26-',
        'DEBIT_NOTE'       => 'DN-26-',
    ];
    $prefix = $prefixMap[$txnType] ?? 'VCH-26-';
    $cntStmt = $pdo->prepare('SELECT COUNT(*) FROM account_transactions WHERE plant_id = ? AND voucher_no LIKE ?');
    $cntStmt->execute([$plantId, $prefix . '%']);
    $seq = ((int) $cntStmt->fetchColumn()) + 1;

    $candidate = $prefix . str_pad((string) $seq, 3, '0', STR_PAD_LEFT);
    $chk = $pdo->prepare('SELECT 1 FROM account_transactions WHERE plant_id = ? AND voucher_no = ? LIMIT 1');
    while (true) {
        $chk->execute([$plantId, $candidate]);
        if (!$chk->fetch()) {
            return $candidate;
        }
        $seq++;
        $candidate = $prefix . str_pad((string) $seq, 3, '0', STR_PAD_LEFT);
    }
}
