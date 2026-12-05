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

// Customer cleared net balances
$balStmt = $pdo->prepare("
    SELECT
        c.id AS customer_id,
        COALESCE(SUM(CASE WHEN {$cleared} THEN t.debit_amount - t.credit_amount ELSE 0 END), 0) AS net_balance,
        MAX(CASE WHEN {$cleared} AND t.txn_type IN ('BILL_SALE', 'OPENING', 'DEBIT_NOTE') THEN t.txn_date ELSE NULL END) AS last_bill_date,
        MIN(CASE WHEN {$cleared} AND t.txn_type IN ('BILL_SALE', 'OPENING', 'DEBIT_NOTE') THEN t.txn_date ELSE NULL END) AS first_debit_date
    FROM customers c
    LEFT JOIN account_transactions t ON t.customer_id = c.id AND t.plant_id = c.plant_id
    WHERE c.plant_id = ? AND c.is_active = 1
    GROUP BY c.id
");
$balStmt->execute([$plantId]);
$customerRows = $balStmt->fetchAll();

$totalReceivables = 0.0;
$totalAdvancesHeld = 0.0;
$agingBuckets = [
    '0_15'  => 0.0,
    '16_30' => 0.0,
    '31_60' => 0.0,
    '60_plus' => 0.0,
];

$today = new DateTimeImmutable('today');

foreach ($customerRows as $row) {
    $net = round((float) $row['net_balance'], 2);
    if ($net > 0) {
        $totalReceivables += $net;
        $refDateStr = $row['last_bill_date'] ?: $row['first_debit_date'];
        $days = 0;
        if ($refDateStr) {
            $dt = DateTimeImmutable::createFromFormat('Y-m-d', $refDateStr);
            if ($dt) {
                $days = max(0, (int) $dt->diff($today)->format('%r%a'));
            }
        }
        if ($days <= 15) {
            $agingBuckets['0_15'] += $net;
        } elseif ($days <= 30) {
            $agingBuckets['16_30'] += $net;
        } elseif ($days <= 60) {
            $agingBuckets['31_60'] += $net;
        } else {
            $agingBuckets['60_plus'] += $net;
        }
    } elseif ($net < 0) {
        $totalAdvancesHeld += abs($net);
    }
}

// Pending cheques
$chqStmt = $pdo->prepare("
    SELECT COUNT(*) AS cnt, COALESCE(SUM(credit_amount), 0) AS amt
    FROM account_transactions
    WHERE plant_id = ? AND is_cancelled = 0 AND payment_mode = 'CHEQUE' AND cheque_status = 'PENDING'
");
$chqStmt->execute([$plantId]);
$chqRow = $chqStmt->fetch() ?: ['cnt' => 0, 'amt' => 0];

// Today's cash collected & expenses
$cashInStmt = $pdo->prepare("
    SELECT COALESCE(SUM(credit_amount), 0)
    FROM account_transactions
    WHERE plant_id = ? AND is_cancelled = 0 AND txn_date = CURDATE()
      AND payment_mode = 'CASH' AND cheque_status IN ('NA', 'CLEARED')
");
$cashInStmt->execute([$plantId]);
$todayCashCollected = round((float) $cashInStmt->fetchColumn(), 2);

$cashOutStmt = $pdo->prepare("
    SELECT COALESCE(SUM(amount), 0)
    FROM daily_expenses
    WHERE plant_id = ? AND expense_date = CURDATE() AND payment_mode = 'CASH'
");
$cashOutStmt->execute([$plantId]);
$todayCashExpenses = round((float) $cashOutStmt->fetchColumn(), 2);

// Missed Promise-to-Pay count (latest reminder per customer with promised_date < CURDATE() and still due > 0)
$ptpStmt = $pdo->prepare("
    SELECT w.customer_id, w.promised_date
    FROM whatsapp_reminder_logs w
    INNER JOIN (
        SELECT customer_id, MAX(id) AS max_id
        FROM whatsapp_reminder_logs
        WHERE plant_id = ?
        GROUP BY customer_id
    ) latest ON latest.max_id = w.id
    WHERE w.plant_id = ? AND w.promised_date IS NOT NULL AND w.promised_date < CURDATE()
");
$ptpStmt->execute([$plantId, $plantId]);
$dueMap = [];
foreach ($customerRows as $r) {
    $dueMap[(int) $r['customer_id']] = round((float) $r['net_balance'], 2);
}
$missedPtpCount = 0;
foreach ($ptpStmt->fetchAll() as $pRow) {
    if (($dueMap[(int) $pRow['customer_id']] ?? 0) > 0) {
        $missedPtpCount++;
    }
}

jsonResponse([
    'success'                => true,
    'total_receivables'      => round($totalReceivables, 2),
    'total_advances_held'    => round($totalAdvancesHeld, 2),
    'pending_cheques_amount' => round((float) $chqRow['amt'], 2),
    'pending_cheques_count'  => (int) $chqRow['cnt'],
    'today_cash_collected'   => $todayCashCollected,
    'today_cash_expenses'    => $todayCashExpenses,
    'net_cash_in_hand'       => round($todayCashCollected - $todayCashExpenses, 2),
    'missed_ptp_count'       => $missedPtpCount,
    'aging_buckets'          => [
        '0-15d'  => round($agingBuckets['0_15'], 2),
        '16-30d' => round($agingBuckets['16_30'], 2),
        '31-60d' => round($agingBuckets['31_60'], 2),
        '60+d'   => round($agingBuckets['60_plus'], 2),
    ],
    'business'               => $business,
]);
