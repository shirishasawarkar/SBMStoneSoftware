<?php
declare(strict_types=1);

require_once __DIR__ . '/_helpers.php';

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$pdo = getDB();

if ($method === 'GET') {
    $user = requirePermission('accounts', 'view');
    $plantId = resolvePlantId($pdo, $user);
    $customerId = (int) ($_GET['customer_id'] ?? 0);
    $fromDate = trim((string) ($_GET['from'] ?? ''));
    $toDate = trim((string) ($_GET['to'] ?? ''));

    if ($customerId <= 0) {
        jsonResponse(['success' => false, 'error' => 'customer_id is required.'], 422);
    }

    $custStmt = $pdo->prepare('
        SELECT id, plant_id, customer_name, contact_person, mobile, whatsapp_number, gstin, billing_address, credit_limit, credit_days, photo_path
        FROM customers
        WHERE id = ? AND plant_id = ?
        LIMIT 1
    ');
    $custStmt->execute([$customerId, $plantId]);
    $customer = $custStmt->fetch();
    if (!$customer) {
        jsonResponse(['success' => false, 'error' => 'Customer not found.'], 404);
    }
    $customer['whatsapp_number'] = $customer['whatsapp_number'] ?: $customer['mobile'];

    $business = getBusinessProfile($pdo, (int) $user['business_id']);
    $cleared = clearedTxnSql('t');

    // Brought-forward balance before $fromDate
    $openingBalance = 0.0;
    if ($fromDate !== '') {
        $obStmt = $pdo->prepare("
            SELECT COALESCE(SUM(CASE WHEN {$cleared} THEN t.debit_amount - t.credit_amount ELSE 0 END), 0)
            FROM account_transactions t
            WHERE t.plant_id = ? AND t.customer_id = ? AND t.txn_date < ?
        ");
        $obStmt->execute([$plantId, $customerId, $fromDate]);
        $openingBalance = round((float) $obStmt->fetchColumn(), 2);
    }

    // Chronological transactions in range
    $whereRange = 't.plant_id = ? AND t.customer_id = ?';
    $params = [$plantId, $customerId];
    if ($fromDate !== '') {
        $whereRange .= ' AND t.txn_date >= ?';
        $params[] = $fromDate;
    }
    if ($toDate !== '') {
        $whereRange .= ' AND t.txn_date <= ?';
        $params[] = $toDate;
    }

    $txStmt = $pdo->prepare("
        SELECT t.*, u.full_name AS created_by_name
        FROM account_transactions t
        LEFT JOIN users u ON u.id = t.created_by
        WHERE {$whereRange}
        ORDER BY t.txn_date ASC, t.id ASC
    ");
    $txStmt->execute($params);
    $rawTxns = $txStmt->fetchAll();

    $running = $openingBalance;
    $periodDebits = 0.0;
    $periodCredits = 0.0;
    $transactions = [];

    foreach ($rawTxns as $t) {
        $isCancelled = (int) $t['is_cancelled'] === 1;
        $isPendingOrBouncedCheque = ($t['payment_mode'] === 'CHEQUE' && in_array($t['cheque_status'], ['PENDING', 'BOUNCED'], true));
        $affectsBalance = !$isCancelled && !$isPendingOrBouncedCheque;

        $debit = round((float) $t['debit_amount'], 2);
        $credit = round((float) $t['credit_amount'], 2);

        if ($affectsBalance) {
            $running = round($running + $debit - $credit, 2);
            $periodDebits = round($periodDebits + $debit, 2);
            $periodCredits = round($periodCredits + $credit, 2);
        }

        $t['id'] = (int) $t['id'];
        $t['debit_amount'] = $debit;
        $t['credit_amount'] = $credit;
        $t['is_cancelled'] = $isCancelled ? 1 : 0;
        $t['affects_balance'] = $affectsBalance;
        $t['running_balance'] = $running;
        $transactions[] = $t;
    }

    // All cheques for tracker (pending, cleared, bounced)
    $chqStmt = $pdo->prepare("
        SELECT id, txn_date, voucher_no, credit_amount, cheque_no, cheque_date, cheque_status, bank_ref, remarks
        FROM account_transactions
        WHERE plant_id = ? AND customer_id = ? AND is_cancelled = 0 AND payment_mode = 'CHEQUE'
        ORDER BY FIELD(cheque_status, 'PENDING', 'CLEARED', 'BOUNCED'), txn_date DESC, id DESC
    ");
    $chqStmt->execute([$plantId, $customerId]);
    $allCheques = $chqStmt->fetchAll();
    $pendingCheques = array_values(array_filter($allCheques, static fn(array $c): bool => $c['cheque_status'] === 'PENDING'));

    $snapshot = getCustomerBalanceSnapshot($pdo, $plantId, $customerId);

    $remStmt = $pdo->prepare('
        SELECT w.*, u.full_name AS sent_by_name
        FROM whatsapp_reminder_logs w
        LEFT JOIN users u ON u.id = w.sent_by
        WHERE w.plant_id = ? AND w.customer_id = ?
        ORDER BY w.id DESC
        LIMIT 10
    ');
    $remStmt->execute([$plantId, $customerId]);
    $reminderLogs = $remStmt->fetchAll();

    jsonResponse([
        'success'         => true,
        'customer'        => $customer,
        'business'        => $business,
        'opening_balance' => $openingBalance,
        'period_debits'   => $periodDebits,
        'period_credits'  => $periodCredits,
        'closing_balance' => $running,
        'net_balance'     => $snapshot['net_balance'],
        'pending_cheques_total' => $snapshot['pending_cheques_total'],
        'transactions'    => $transactions,
        'pending_cheques' => $pendingCheques,
        'all_cheques'     => $allCheques,
        'reminder_logs'   => $reminderLogs,
    ]);
}

if ($method === 'POST') {
    $user = requirePermission('accounts', 'create');
    $plantId = resolvePlantId($pdo, $user);
    $input = getJsonInput();

    $customerId = (int) ($input['customer_id'] ?? 0);
    $txnDate = trim((string) ($input['txn_date'] ?? date('Y-m-d')));
    $txnType = strtoupper(trim((string) ($input['txn_type'] ?? 'PAYMENT_RECEIPT')));
    $amount = round((float) ($input['amount'] ?? 0), 2);
    $paymentMode = strtoupper(trim((string) ($input['payment_mode'] ?? 'CASH')));
    $refNo = trim((string) ($input['ref_no'] ?? ''));
    $chequeNo = trim((string) ($input['cheque_no'] ?? ''));
    $chequeDate = trim((string) ($input['cheque_date'] ?? '')) ?: null;
    $bankRef = trim((string) ($input['bank_ref'] ?? ''));
    $remarks = trim((string) ($input['remarks'] ?? ''));

    $allowedTypes = ['OPENING', 'BILL_SALE', 'PAYMENT_RECEIPT', 'ADVANCE_RECEIVED', 'ADVANCE_REFUND', 'CREDIT_NOTE', 'DEBIT_NOTE'];
    $allowedModes = ['NA', 'CASH', 'UPI', 'BANK_TRANSFER', 'CHEQUE'];

    if ($customerId <= 0 || $amount <= 0 || !in_array($txnType, $allowedTypes, true)) {
        jsonResponse(['success' => false, 'error' => 'Valid customer, transaction type, and positive amount are required.'], 422);
    }
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $txnDate)) {
        jsonResponse(['success' => false, 'error' => 'Invalid transaction date (YYYY-MM-DD).'], 422);
    }

    $isDebitType = in_array($txnType, ['OPENING', 'BILL_SALE', 'ADVANCE_REFUND', 'DEBIT_NOTE'], true);
    if (in_array($txnType, ['OPENING', 'BILL_SALE', 'DEBIT_NOTE'], true)) {
        $paymentMode = 'NA';
    } elseif (!in_array($paymentMode, $allowedModes, true) || $paymentMode === 'NA') {
        $paymentMode = 'CASH';
    }

    $chequeStatus = 'NA';
    if ($paymentMode === 'CHEQUE') {
        if ($chequeNo === '') {
            jsonResponse(['success' => false, 'error' => 'Cheque number is required for cheque payments.'], 422);
        }
        $chequeStatus = 'PENDING';
    } else {
        $chequeNo = '';
        $chequeDate = null;
    }

    // Verify customer belongs to plant
    $cChk = $pdo->prepare('SELECT id, customer_name, mobile, whatsapp_number FROM customers WHERE id = ? AND plant_id = ? LIMIT 1');
    $cChk->execute([$customerId, $plantId]);
    $customer = $cChk->fetch();
    if (!$customer) {
        jsonResponse(['success' => false, 'error' => 'Customer not found for this plant.'], 404);
    }

    $debitAmount = $isDebitType ? $amount : 0.00;
    $creditAmount = $isDebitType ? 0.00 : $amount;

    try {
        $pdo->beginTransaction();

        $voucherNo = trim((string) ($input['voucher_no'] ?? ''));
        if ($voucherNo === '') {
            $voucherNo = nextVoucherNumber($pdo, $plantId, $txnType);
        }

        $ins = $pdo->prepare('
            INSERT INTO account_transactions
                (plant_id, customer_id, txn_date, txn_type, voucher_no, ref_no, debit_amount, credit_amount,
                 payment_mode, cheque_no, cheque_date, cheque_status, bank_ref, remarks, is_cancelled, created_by)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 0, ?)
        ');
        $ins->execute([
            $plantId,
            $customerId,
            $txnDate,
            $txnType,
            $voucherNo,
            $refNo !== '' ? $refNo : null,
            $debitAmount,
            $creditAmount,
            $paymentMode,
            $chequeNo !== '' ? $chequeNo : null,
            $chequeDate,
            $chequeStatus,
            $bankRef !== '' ? $bankRef : null,
            $remarks !== '' ? $remarks : null,
            (int) $user['id'],
        ]);
        $txnId = (int) $pdo->lastInsertId();

        $pdo->commit();

        $snapshot = getCustomerBalanceSnapshot($pdo, $plantId, $customerId);

        jsonResponse([
            'success'               => true,
            'message'               => "Voucher {$voucherNo} saved.",
            'transaction_id'        => $txnId,
            'voucher_no'            => $voucherNo,
            'net_balance'           => $snapshot['net_balance'],
            'pending_cheques_total' => $snapshot['pending_cheques_total'],
            'transaction'           => [
                'id'            => $txnId,
                'customer_id'   => $customerId,
                'customer_name' => $customer['customer_name'],
                'whatsapp_number' => $customer['whatsapp_number'] ?: $customer['mobile'],
                'txn_date'      => $txnDate,
                'txn_type'      => $txnType,
                'voucher_no'    => $voucherNo,
                'amount'        => $amount,
                'payment_mode'  => $paymentMode,
                'cheque_status' => $chequeStatus,
            ],
        ], 201);
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        jsonResponse(['success' => false, 'error' => 'Failed to post voucher: ' . $e->getMessage()], 500);
    }
}

if ($method === 'PUT') {
    $user = requirePermission('accounts', 'edit');
    $plantId = resolvePlantId($pdo, $user);
    $input = getJsonInput();

    $txnId = (int) ($input['id'] ?? 0);
    $newStatus = strtoupper(trim((string) ($input['cheque_status'] ?? '')));
    $remarks = trim((string) ($input['remarks'] ?? ''));

    if ($txnId <= 0 || !in_array($newStatus, ['CLEARED', 'BOUNCED', 'PENDING'], true)) {
        jsonResponse(['success' => false, 'error' => 'Valid transaction id and cheque_status (CLEARED/BOUNCED) are required.'], 422);
    }

    $stmt = $pdo->prepare("
        SELECT id, customer_id, payment_mode, cheque_status, remarks
        FROM account_transactions
        WHERE id = ? AND plant_id = ? AND is_cancelled = 0
        LIMIT 1
    ");
    $stmt->execute([$txnId, $plantId]);
    $txn = $stmt->fetch();
    if (!$txn) {
        jsonResponse(['success' => false, 'error' => 'Transaction not found.'], 404);
    }
    if ($txn['payment_mode'] !== 'CHEQUE') {
        jsonResponse(['success' => false, 'error' => 'Only CHEQUE transactions can update cheque status.'], 422);
    }

    $updatedRemarks = $remarks !== '' ? $remarks : $txn['remarks'];
    $upd = $pdo->prepare('UPDATE account_transactions SET cheque_status = ?, remarks = ? WHERE id = ? AND plant_id = ?');
    $upd->execute([$newStatus, $updatedRemarks, $txnId, $plantId]);

    $snapshot = getCustomerBalanceSnapshot($pdo, $plantId, (int) $txn['customer_id']);

    jsonResponse([
        'success'               => true,
        'message'               => "Cheque marked {$newStatus}.",
        'cheque_status'         => $newStatus,
        'net_balance'           => $snapshot['net_balance'],
        'pending_cheques_total' => $snapshot['pending_cheques_total'],
    ]);
}

if ($method === 'DELETE') {
    $user = requirePermission('accounts', 'delete');
    if ((int) $user['role_id'] !== 1 && (int) $user['role_id'] !== 2 && !($user['permissions']['accounts']['delete'] ?? false)) {
        jsonResponse(['success' => false, 'error' => 'Forbidden: Only Owner or Plant Manager can cancel vouchers.'], 403);
    }
    $plantId = resolvePlantId($pdo, $user);
    $input = getJsonInput();
    $txnId = (int) ($input['id'] ?? $_GET['id'] ?? 0);

    if ($txnId <= 0) {
        jsonResponse(['success' => false, 'error' => 'Transaction id is required.'], 422);
    }

    $upd = $pdo->prepare('UPDATE account_transactions SET is_cancelled = 1 WHERE id = ? AND plant_id = ?');
    $upd->execute([$txnId, $plantId]);
    if ($upd->rowCount() === 0) {
        jsonResponse(['success' => false, 'error' => 'Transaction not found.'], 404);
    }

    jsonResponse(['success' => true, 'message' => 'Voucher cancelled.']);
}

jsonResponse(['success' => false, 'error' => 'Method not allowed'], 405);
