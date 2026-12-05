<?php
declare(strict_types=1);

require_once __DIR__ . '/_helpers.php';

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'GET') {
    jsonResponse(['success' => false, 'error' => 'Method not allowed'], 405);
}

$user = requirePermission('accounts', 'view');
$pdo = getDB();
$plantId = resolvePlantId($pdo, $user);
$business = getBusinessProfile($pdo, (int) $user['business_id']);
$cleared = clearedTxnSql('t');

$filter = (string) ($_GET['filter'] ?? 'all');
$fromDate = trim((string) ($_GET['from'] ?? ''));
$toDate = trim((string) ($_GET['to'] ?? ''));
$search = trim((string) ($_GET['q'] ?? ''));

$params = [$plantId];
$whereExtra = '';
if ($search !== '') {
    $whereExtra = ' AND (c.customer_name LIKE ? OR c.mobile LIKE ? OR c.gstin LIKE ?)';
    $like = '%' . $search . '%';
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
}

$custStmt = $pdo->prepare("
    SELECT c.id, c.customer_name, c.contact_person, c.mobile, c.whatsapp_number,
           c.gstin, c.credit_limit, c.credit_days, c.opening_balance, c.photo_path
    FROM customers c
    WHERE c.plant_id = ? AND c.is_active = 1 {$whereExtra}
    ORDER BY c.customer_name ASC
");
$custStmt->execute($params);
$customers = $custStmt->fetchAll();

$todayStr = date('Y-m-d');
$results = [];

$aggStmt = $pdo->prepare("
    SELECT
        COALESCE(SUM(CASE WHEN {$cleared} AND t.txn_type = 'OPENING' THEN t.debit_amount - t.credit_amount ELSE 0 END), 0) AS opening_txns,
        COALESCE(SUM(CASE WHEN {$cleared} AND (? = '' OR t.txn_date < ?) THEN t.debit_amount - t.credit_amount ELSE 0 END), 0) AS previous_balance,
        COALESCE(SUM(CASE WHEN {$cleared} AND (? = '' OR t.txn_date >= ?) AND (? = '' OR t.txn_date <= ?) AND t.txn_type IN ('BILL_SALE', 'DEBIT_NOTE', 'ADVANCE_REFUND', 'OPENING') THEN t.debit_amount ELSE 0 END), 0) AS total_billed,
        COALESCE(SUM(CASE WHEN {$cleared} AND (? = '' OR t.txn_date >= ?) AND (? = '' OR t.txn_date <= ?) AND t.txn_type IN ('PAYMENT_RECEIPT', 'ADVANCE_RECEIVED', 'CREDIT_NOTE') THEN t.credit_amount ELSE 0 END), 0) AS total_paid_or_advance,
        COALESCE(SUM(CASE WHEN t.is_cancelled = 0 AND t.payment_mode = 'CHEQUE' AND t.cheque_status = 'PENDING' THEN t.credit_amount ELSE 0 END), 0) AS pending_cheques_total,
        COALESCE(SUM(CASE WHEN {$cleared} THEN t.debit_amount - t.credit_amount ELSE 0 END), 0) AS net_balance
    FROM account_transactions t
    WHERE t.plant_id = ? AND t.customer_id = ?
");

$lastPayStmt = $pdo->prepare("
    SELECT txn_date, credit_amount
    FROM account_transactions t
    WHERE t.plant_id = ? AND t.customer_id = ?
      AND {$cleared}
      AND t.txn_type IN ('PAYMENT_RECEIPT', 'ADVANCE_RECEIVED')
    ORDER BY t.txn_date DESC, t.id DESC
    LIMIT 1
");

$lastRemStmt = $pdo->prepare("
    SELECT DATE(created_at) AS reminder_date, promised_date, promised_amount, status, followup_notes
    FROM whatsapp_reminder_logs
    WHERE plant_id = ? AND customer_id = ?
    ORDER BY id DESC
    LIMIT 1
");

foreach ($customers as $c) {
    $cid = (int) $c['id'];
    $aggStmt->execute([
        $fromDate, $fromDate,
        $fromDate, $fromDate, $toDate, $toDate,
        $fromDate, $fromDate, $toDate, $toDate,
        $plantId, $cid,
    ]);
    $agg = $aggStmt->fetch() ?: [];

    $netBalance = round((float) ($agg['net_balance'] ?? 0), 2);
    $pendingCheques = round((float) ($agg['pending_cheques_total'] ?? 0), 2);

    $lastPayStmt->execute([$plantId, $cid]);
    $lastPay = $lastPayStmt->fetch();

    $lastRemStmt->execute([$plantId, $cid]);
    $lastRem = $lastRemStmt->fetch();

    $promisedDate = $lastRem['promised_date'] ?? null;
    $isPtpOverdue = $promisedDate !== null && $promisedDate !== '' && $promisedDate < $todayStr && $netBalance > 0;

    if ($filter === 'due_only' && $netBalance <= 0) {
        continue;
    }
    if ($filter === 'advance_only' && $netBalance >= 0) {
        continue;
    }
    if ($filter === 'overdue_ptp' && !$isPtpOverdue) {
        continue;
    }

    $results[] = [
        'id'                    => $cid,
        'customer_name'         => $c['customer_name'],
        'contact_person'        => $c['contact_person'],
        'mobile'                => $c['mobile'],
        'whatsapp_number'       => $c['whatsapp_number'] ?: $c['mobile'],
        'gstin'                 => $c['gstin'],
        'photo_path'            => $c['photo_path'] ?? null,
        'credit_limit'          => round((float) $c['credit_limit'], 2),
        'credit_days'           => (int) $c['credit_days'],
        'opening_balance'       => round((float) ($agg['opening_txns'] ?? 0), 2),
        'previous_balance'      => $fromDate !== '' ? round((float) ($agg['previous_balance'] ?? 0), 2) : 0.0,
        'total_billed'          => round((float) ($agg['total_billed'] ?? 0), 2),
        'total_paid_or_advance' => round((float) ($agg['total_paid_or_advance'] ?? 0), 2),
        'pending_cheques_total' => $pendingCheques,
        'net_balance'           => $netBalance,
        'last_payment_date'     => $lastPay['txn_date'] ?? null,
        'last_payment_amount'   => $lastPay ? round((float) $lastPay['credit_amount'], 2) : null,
        'last_reminder_date'    => $lastRem['reminder_date'] ?? null,
        'promised_date'         => $promisedDate,
        'promised_amount'       => isset($lastRem['promised_amount']) && $lastRem['promised_amount'] !== null ? round((float) $lastRem['promised_amount'], 2) : null,
        'followup_notes'        => $lastRem['followup_notes'] ?? null,
        'is_ptp_overdue'        => $isPtpOverdue,
    ];
}

jsonResponse([
    'success'   => true,
    'customers' => $results,
    'business'  => $business,
]);
