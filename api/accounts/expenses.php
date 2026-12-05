<?php
declare(strict_types=1);

require_once __DIR__ . '/_helpers.php';

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$pdo = getDB();

if ($method === 'GET') {
    $user = requirePermission('accounts', 'view');
    $plantId = resolvePlantId($pdo, $user);

    $date = trim((string) ($_GET['date'] ?? date('Y-m-d')));
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
        $date = date('Y-m-d');
    }

    $expStmt = $pdo->prepare('
        SELECT e.*, u.full_name AS created_by_name
        FROM daily_expenses e
        LEFT JOIN users u ON u.id = e.created_by
        WHERE e.plant_id = ? AND e.expense_date = ?
        ORDER BY e.id DESC
    ');
    $expStmt->execute([$plantId, $date]);
    $expenses = $expStmt->fetchAll();

    $cashExpenses = 0.0;
    $totalExpenses = 0.0;
    foreach ($expenses as &$e) {
        $e['id'] = (int) $e['id'];
        $e['amount'] = round((float) $e['amount'], 2);
        $totalExpenses += $e['amount'];
        if ($e['payment_mode'] === 'CASH') {
            $cashExpenses += $e['amount'];
        }
    }

    $cashInStmt = $pdo->prepare("
        SELECT t.id, t.voucher_no, t.txn_type, t.credit_amount, t.remarks, c.customer_name
        FROM account_transactions t
        INNER JOIN customers c ON c.id = t.customer_id
        WHERE t.plant_id = ? AND t.is_cancelled = 0 AND t.txn_date = ?
          AND t.payment_mode = 'CASH' AND t.cheque_status IN ('NA', 'CLEARED')
          AND t.credit_amount > 0
        ORDER BY t.id DESC
    ");
    $cashInStmt->execute([$plantId, $date]);
    $cashReceipts = $cashInStmt->fetchAll();

    $cashCollected = 0.0;
    foreach ($cashReceipts as &$r) {
        $r['id'] = (int) $r['id'];
        $r['credit_amount'] = round((float) $r['credit_amount'], 2);
        $cashCollected += $r['credit_amount'];
    }

    jsonResponse([
        'success'         => true,
        'date'            => $date,
        'expenses'        => $expenses,
        'cash_receipts'   => $cashReceipts,
        'cash_collected'  => round($cashCollected, 2),
        'cash_expenses'   => round($cashExpenses, 2),
        'total_expenses'  => round($totalExpenses, 2),
        'net_cash_in_hand'=> round($cashCollected - $cashExpenses, 2),
    ]);
}

if ($method === 'POST') {
    $user = requirePermission('accounts', 'create');
    $plantId = resolvePlantId($pdo, $user);
    $input = getJsonInput();

    $expenseDate = trim((string) ($input['expense_date'] ?? date('Y-m-d')));
    $category = strtoupper(trim((string) ($input['category'] ?? 'OTHER')));
    $paidTo = trim((string) ($input['paid_to'] ?? ''));
    $amount = round((float) ($input['amount'] ?? 0), 2);
    $paymentMode = strtoupper(trim((string) ($input['payment_mode'] ?? 'CASH')));
    $remarks = trim((string) ($input['remarks'] ?? ''));

    $allowedCats = ['DIESEL_CASH', 'DRIVER_BHATTA', 'PLANT_REPAIR', 'FOOD_TEA', 'OFFICE', 'LABOUR_ADVANCE', 'OTHER'];
    $allowedModes = ['CASH', 'UPI', 'BANK_TRANSFER'];

    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $expenseDate) || $paidTo === '' || $amount <= 0) {
        jsonResponse(['success' => false, 'error' => 'Valid date, paid_to, and positive amount are required.'], 422);
    }
    if (!in_array($category, $allowedCats, true)) {
        $category = 'OTHER';
    }
    if (!in_array($paymentMode, $allowedModes, true)) {
        $paymentMode = 'CASH';
    }

    $stmt = $pdo->prepare('
        INSERT INTO daily_expenses (plant_id, expense_date, category, paid_to, amount, payment_mode, remarks, created_by)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?)
    ');
    $stmt->execute([
        $plantId,
        $expenseDate,
        $category,
        $paidTo,
        $amount,
        $paymentMode,
        $remarks !== '' ? $remarks : null,
        (int) $user['id'],
    ]);

    jsonResponse([
        'success'    => true,
        'message'    => 'Expense recorded.',
        'expense_id' => (int) $pdo->lastInsertId(),
    ], 201);
}

if ($method === 'DELETE') {
    $user = requirePermission('accounts', 'delete');
    $plantId = resolvePlantId($pdo, $user);
    $input = getJsonInput();
    $id = (int) ($input['id'] ?? $_GET['id'] ?? 0);

    if ($id <= 0) {
        jsonResponse(['success' => false, 'error' => 'Expense id is required.'], 422);
    }

    $del = $pdo->prepare('DELETE FROM daily_expenses WHERE id = ? AND plant_id = ?');
    $del->execute([$id, $plantId]);
    if ($del->rowCount() === 0) {
        jsonResponse(['success' => false, 'error' => 'Expense not found.'], 404);
    }

    jsonResponse(['success' => true, 'message' => 'Expense deleted.']);
}

jsonResponse(['success' => false, 'error' => 'Method not allowed'], 405);
