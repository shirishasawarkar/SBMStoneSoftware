<?php
declare(strict_types=1);

require_once __DIR__ . '/../middleware/auth.php';

$user    = requireAuth();
$pdo     = getDB();
$plantId = (int)($user['plant_id'] ?? 0);

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
    jsonResponse(['success' => false, 'error' => 'Method not allowed'], 405);
}
requirePermission($user, 'reports', 'can_view');

if ($plantId <= 0) {
    $stmt = $pdo->prepare('SELECT id FROM plants WHERE business_id = ? ORDER BY id ASC LIMIT 1');
    $stmt->execute([(int)$user['business_id']]);
    $plantId = (int)($stmt->fetchColumn() ?: 0);
}
if ($plantId <= 0) {
    jsonResponse(['success' => false, 'error' => 'No plant configured for user.'], 400);
}

$date = trim((string)($_GET['date'] ?? date('Y-m-d')));

// Inward MT
$inStmt = $pdo->prepare('SELECT COALESCE(SUM(net_weight_mt), 0) FROM inward_slips WHERE plant_id = ? AND status != "CANCELLED" AND DATE(COALESCE(tare_time, gross_time)) = ?');
$inStmt->execute([$plantId, $date]);
$inwardMt = round((float)$inStmt->fetchColumn(), 3);

// Dispatched MT & Sales
$dcStmt = $pdo->prepare('
    SELECT COALESCE(SUM(net_weight_mt), 0) AS mt,
           COALESCE(SUM(total_amount), 0) AS total_sales,
           COALESCE(SUM(CASE WHEN sale_type = "CASH" THEN total_amount ELSE 0 END), 0) AS cash_sales,
           COALESCE(SUM(CASE WHEN sale_type != "CASH" THEN total_amount ELSE 0 END), 0) AS credit_sales
    FROM delivery_challans
    WHERE plant_id = ? AND status != "CANCELLED" AND DATE(COALESCE(gross_time, tare_time)) = ?
');
$dcStmt->execute([$plantId, $date]);
$dc = $dcStmt->fetch();

// Cash Collected
$cashColStmt = $pdo->prepare("
    SELECT COALESCE(SUM(credit_amount), 0)
    FROM account_transactions
    WHERE plant_id = ? AND is_cancelled = 0 AND txn_date = ?
      AND payment_mode = 'CASH' AND cheque_status IN ('NA', 'CLEARED')
      AND credit_amount > 0
");
$cashColStmt->execute([$plantId, $date]);
$cashCollected = round((float)$cashColStmt->fetchColumn(), 2);

// Cash Expenses
$cashExpStmt = $pdo->prepare('
    SELECT COALESCE(SUM(amount), 0)
    FROM daily_expenses
    WHERE plant_id = ? AND payment_mode = "CASH" AND expense_date = ?
');
$cashExpStmt->execute([$plantId, $date]);
$cashExpenses = round((float)$cashExpStmt->fetchColumn(), 2);

// Diesel Issued + Anomalies
$dieStmt = $pdo->prepare('
    SELECT COALESCE(SUM(liters_issued), 0) AS liters,
           COALESCE(SUM(is_anomaly), 0) AS anomalies
    FROM diesel_issues
    WHERE plant_id = ? AND DATE(issue_date) = ?
');
$dieStmt->execute([$plantId, $date]);
$die = $dieStmt->fetch();

// Pending Approvals
$appStmt = $pdo->prepare('SELECT COUNT(*) FROM approval_requests WHERE plant_id = ? AND status = "PENDING"');
$appStmt->execute([$plantId]);
$pendingApprovals = (int)$appStmt->fetchColumn();

// Total Receivables
$recStmt = $pdo->prepare('SELECT COALESCE(SUM(opening_balance), 0) FROM customers WHERE plant_id = ? AND is_active = 1');
$recStmt->execute([$plantId]);
$totalReceivables = round((float)$recStmt->fetchColumn(), 2);

jsonResponse([
    'success' => true,
    'closing' => [
        'date'              => $date,
        'inward_mt'         => $inwardMt,
        'dispatched_mt'     => round((float)($dc['mt'] ?? 0), 3),
        'total_sales'       => round((float)($dc['total_sales'] ?? 0), 2),
        'cash_sales'        => round((float)($dc['cash_sales'] ?? 0), 2),
        'credit_sales'      => round((float)($dc['credit_sales'] ?? 0), 2),
        'cash_collected'    => $cashCollected,
        'cash_expenses'     => $cashExpenses,
        'net_cash_in_hand'  => round($cashCollected - $cashExpenses, 2),
        'diesel_issued_l'   => round((float)($die['liters'] ?? 0), 2),
        'diesel_anomalies'  => (int)($die['anomalies'] ?? 0),
        'pending_approvals' => $pendingApprovals,
        'total_receivables' => $totalReceivables,
    ],
]);
