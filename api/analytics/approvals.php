<?php
declare(strict_types=1);

require_once __DIR__ . '/../middleware/auth.php';
require_once __DIR__ . '/../helpers/audit.php';

$user    = requireAuth();
$pdo     = getDB();
$plantId = (int)($user['plant_id'] ?? 0);
$method  = $_SERVER['REQUEST_METHOD'] ?? 'GET';

if ($plantId <= 0) {
    $stmt = $pdo->prepare('SELECT id FROM plants WHERE business_id = ? ORDER BY id ASC LIMIT 1');
    $stmt->execute([(int)$user['business_id']]);
    $plantId = (int)($stmt->fetchColumn() ?: 0);
}
if ($plantId <= 0) {
    jsonResponse(['success' => false, 'error' => 'No plant configured for user.'], 400);
}

if ($method === 'GET') {
    requirePermission($user, 'reports', 'can_view');
    $status = strtoupper(trim((string)($_GET['status'] ?? 'PENDING')));
    if (!in_array($status, ['PENDING', 'APPROVED', 'REJECTED', 'ALL'], true)) {
        $status = 'PENDING';
    }

    $where  = ['ar.plant_id = ?'];
    $params = [$plantId];
    if ($status !== 'ALL') {
        $where[]  = 'ar.status = ?';
        $params[] = $status;
    }

    $stmt = $pdo->prepare('
        SELECT ar.*,
               req.full_name AS requested_by_name,
               rev.full_name AS reviewed_by_name
        FROM approval_requests ar
        INNER JOIN users req ON req.id = ar.requested_by
        LEFT JOIN users rev ON rev.id = ar.reviewed_by
        WHERE ' . implode(' AND ', $where) . '
        ORDER BY ar.created_at DESC, ar.id DESC
        LIMIT 150
    ');
    $stmt->execute($params);

    $pendStmt = $pdo->prepare('SELECT COUNT(*) FROM approval_requests WHERE plant_id = ? AND status = "PENDING"');
    $pendStmt->execute([$plantId]);

    jsonResponse([
        'success'       => true,
        'pending_count' => (int)$pendStmt->fetchColumn(),
        'requests'      => $stmt->fetchAll(),
    ]);
}

if ($method === 'POST') {
    $data = getJsonInput();
    $reqType = strtoupper(trim((string)($data['request_type'] ?? 'OTHER')));
    $validTypes = ['CREDIT_OVERRIDE', 'RATE_OVERRIDE', 'SLIP_CANCEL', 'INVOICE_CANCEL', 'LEDGER_CANCEL', 'HIGH_EXPENSE', 'STOCK_ADJUSTMENT', 'OTHER'];
    if (!in_array($reqType, $validTypes, true)) {
        $reqType = 'OTHER';
    }

    $moduleName      = trim((string)($data['module_name'] ?? 'general'));
    $entityTable     = trim((string)($data['entity_table'] ?? '')) ?: null;
    $entityId        = !empty($data['entity_id']) ? (int)$data['entity_id'] : null;
    $referenceNo     = trim((string)($data['reference_no'] ?? '')) ?: null;
    $requestedAmount = isset($data['requested_amount']) && $data['requested_amount'] !== '' ? (float)$data['requested_amount'] : null;
    $detailsJson     = isset($data['details_json']) ? json_encode($data['details_json'], JSON_UNESCAPED_UNICODE) : null;
    $reason          = trim((string)($data['reason'] ?? ''));

    if ($reason === '') {
        jsonResponse(['success' => false, 'error' => 'Reason is required for approval request.'], 422);
    }

    $ins = $pdo->prepare('
        INSERT INTO approval_requests
            (plant_id, request_type, module_name, entity_table, entity_id, reference_no, requested_amount, details_json, reason, status, requested_by)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, "PENDING", ?)
    ');
    $ins->execute([
        $plantId, $reqType, $moduleName, $entityTable, $entityId, $referenceNo,
        $requestedAmount, $detailsJson, $reason, (int)$user['id']
    ]);
    $newId = (int)$pdo->lastInsertId();

    logAuditEvent($pdo, $plantId, (int)$user['id'], $moduleName, 'approval_requests', $newId, 'CREATE', "Submitted {$reqType} approval request", null, $data, $reason);

    jsonResponse(['success' => true, 'id' => $newId, 'message' => 'Approval request submitted.'], 201);
}

if ($method === 'PUT') {
    $data = getJsonInput();
    $id          = (int)($data['id'] ?? 0);
    $decision    = strtoupper(trim((string)($data['status'] ?? '')));
    $reviewNotes = trim((string)($data['review_notes'] ?? '')) ?: null;

    if ($id <= 0 || !in_array($decision, ['APPROVED', 'REJECTED'], true)) {
        jsonResponse(['success' => false, 'error' => 'Valid request id and status (APPROVED/REJECTED) are required.'], 422);
    }

    $isSuper = in_array($user['role_name'] ?? '', ['Super Admin', 'Plant Manager'], true);
    if (!$isSuper) {
        requirePermission($user, 'reports', 'can_approve');
    }

    $pdo->beginTransaction();
    try {
        $stmt = $pdo->prepare('SELECT * FROM approval_requests WHERE id = ? AND plant_id = ? FOR UPDATE');
        $stmt->execute([$id, $plantId]);
        $req = $stmt->fetch();
        if (!$req) {
            $pdo->rollBack();
            jsonResponse(['success' => false, 'error' => 'Approval request not found.'], 404);
        }
        if ($req['status'] !== 'PENDING') {
            $pdo->rollBack();
            jsonResponse(['success' => false, 'error' => 'Request is already ' . $req['status']], 422);
        }

        $upd = $pdo->prepare('
            UPDATE approval_requests
            SET status = ?, reviewed_by = ?, review_notes = ?, reviewed_at = NOW()
            WHERE id = ?
        ');
        $upd->execute([$decision, (int)$user['id'], $reviewNotes, $id]);

        logAuditEvent(
            $pdo,
            $plantId,
            (int)$user['id'],
            $req['module_name'],
            'approval_requests',
            $id,
            $decision === 'APPROVED' ? 'APPROVE' : 'REJECT',
            "{$decision} {$req['request_type']} (#{$id})",
            ['status' => 'PENDING'],
            ['status' => $decision, 'review_notes' => $reviewNotes],
            $reviewNotes
        );

        $pdo->commit();
        jsonResponse(['success' => true, 'message' => "Request {$decision}."]);
    } catch (Throwable $e) {
        $pdo->rollBack();
        jsonResponse(['success' => false, 'error' => 'Failed to update approval: ' . $e->getMessage()], 500);
    }
}

jsonResponse(['success' => false, 'error' => 'Method not allowed'], 405);
