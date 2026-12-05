<?php
declare(strict_types=1);

require_once __DIR__ . '/_helpers.php';

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$pdo = getDB();

if ($method === 'GET') {
    $user = requirePermission('accounts', 'view');
    $plantId = resolvePlantId($pdo, $user);
    $customerId = (int) ($_GET['customer_id'] ?? 0);

    $sql = '
        SELECT w.*, c.customer_name, u.full_name AS sent_by_name
        FROM whatsapp_reminder_logs w
        INNER JOIN customers c ON c.id = w.customer_id
        LEFT JOIN users u ON u.id = w.sent_by
        WHERE w.plant_id = ?
    ';
    $params = [$plantId];
    if ($customerId > 0) {
        $sql .= ' AND w.customer_id = ?';
        $params[] = $customerId;
    }
    $sql .= ' ORDER BY w.id DESC LIMIT 50';

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    jsonResponse([
        'success' => true,
        'logs'    => $stmt->fetchAll(),
    ]);
}

if ($method === 'POST') {
    $user = requirePermission('accounts', 'create');
    $plantId = resolvePlantId($pdo, $user);
    $input = getJsonInput();

    $customerId = (int) ($input['customer_id'] ?? 0);
    $waNumber = preg_replace('/\D+/', '', (string) ($input['whatsapp_number'] ?? ''));
    $msgType = strtoupper(trim((string) ($input['message_type'] ?? 'DUE_REMINDER')));
    $balanceSnap = round((float) ($input['balance_snapshot'] ?? 0), 2);
    $msgText = trim((string) ($input['message_text'] ?? ''));

    $allowedTypes = ['DUE_REMINDER', 'ADVANCE_STATEMENT', 'PAYMENT_RECEIPT', 'LEDGER_SUMMARY'];
    if ($customerId <= 0 || strlen($waNumber) < 10 || $msgText === '' || !in_array($msgType, $allowedTypes, true)) {
        jsonResponse(['success' => false, 'error' => 'Valid customer_id, whatsapp_number, message_type, and message_text are required.'], 422);
    }

    $stmt = $pdo->prepare("
        INSERT INTO whatsapp_reminder_logs
            (plant_id, customer_id, whatsapp_number, message_type, balance_snapshot, message_text, status, sent_by)
        VALUES (?, ?, ?, ?, ?, ?, 'OPENED_WA', ?)
    ");
    $stmt->execute([
        $plantId,
        $customerId,
        $waNumber,
        $msgType,
        $balanceSnap,
        $msgText,
        (int) $user['id'],
    ]);

    jsonResponse([
        'success' => true,
        'log_id'  => (int) $pdo->lastInsertId(),
        'status'  => 'OPENED_WA',
    ], 201);
}

if ($method === 'PUT') {
    $user = requirePermission('accounts', 'edit');
    $plantId = resolvePlantId($pdo, $user);
    $input = getJsonInput();

    $logId = (int) ($input['id'] ?? 0);
    $promisedDate = trim((string) ($input['promised_date'] ?? '')) ?: null;
    $promisedAmount = isset($input['promised_amount']) && $input['promised_amount'] !== '' ? round((float) $input['promised_amount'], 2) : null;
    $followupNotes = trim((string) ($input['followup_notes'] ?? '')) ?: null;

    if ($logId <= 0) {
        jsonResponse(['success' => false, 'error' => 'log id is required.'], 422);
    }
    if ($promisedDate !== null && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $promisedDate)) {
        jsonResponse(['success' => false, 'error' => 'Invalid promised_date format (YYYY-MM-DD).'], 422);
    }

    $upd = $pdo->prepare("
        UPDATE whatsapp_reminder_logs
        SET status = 'SENT_CONFIRMED',
            promised_date = ?,
            promised_amount = ?,
            followup_notes = ?
        WHERE id = ? AND plant_id = ?
    ");
    $upd->execute([$promisedDate, $promisedAmount, $followupNotes, $logId, $plantId]);
    if ($upd->rowCount() === 0) {
        jsonResponse(['success' => false, 'error' => 'Reminder log not found.'], 404);
    }

    jsonResponse([
        'success' => true,
        'message' => 'Reminder confirmed and follow-up saved.',
        'status'  => 'SENT_CONFIRMED',
    ]);
}

jsonResponse(['success' => false, 'error' => 'Method not allowed'], 405);
