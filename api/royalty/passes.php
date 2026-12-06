<?php
declare(strict_types=1);

require_once __DIR__ . '/../middleware/auth.php';

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$pdo = getDB();

if ($method === 'GET') {
    $user = requirePermission('invoicing', 'view');
    $plantId = (int)$user['plant_id'];

    $permitId = (int)($_GET['permit_id'] ?? 0);
    $status = strtoupper(trim((string)($_GET['status'] ?? '')));
    $fromDate = trim((string)($_GET['from'] ?? ''));
    $toDate = trim((string)($_GET['to'] ?? ''));
    $search = trim((string)($_GET['search'] ?? ''));

    $where = ['rpa.plant_id = ?'];
    $params = [$plantId];

    if ($permitId > 0) {
        $where[] = 'rpa.permit_id = ?';
        $params[] = $permitId;
    }
    if (in_array($status, ['ISSUED', 'CANCELLED'], true)) {
        $where[] = 'rpa.status = ?';
        $params[] = $status;
    }
    if ($fromDate !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $fromDate)) {
        $where[] = 'DATE(rpa.pass_date) >= ?';
        $params[] = $fromDate;
    }
    if ($toDate !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $toDate)) {
        $where[] = 'DATE(rpa.pass_date) <= ?';
        $params[] = $toDate;
    }
    if ($search !== '') {
        $where[] = '(rpa.pass_no LIKE ? OR rpa.vehicle_number LIKE ? OR c.customer_name LIKE ?)';
        $like = '%' . $search . '%';
        $params[] = $like;
        $params[] = $like;
        $params[] = $like;
    }

    $sql = '
        SELECT rpa.*, rp.permit_no, dc.dc_no, c.customer_name
        FROM royalty_passes rpa
        INNER JOIN royalty_permits rp ON rp.id = rpa.permit_id
        LEFT JOIN delivery_challans dc ON dc.id = rpa.dc_id
        LEFT JOIN customers c ON c.id = rpa.customer_id
        WHERE ' . implode(' AND ', $where) . '
        ORDER BY rpa.pass_date DESC, rpa.id DESC
        LIMIT 250
    ';
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $passes = $stmt->fetchAll();

    $unlinkedChallans = [];
    if (!empty($_GET['include_unlinked'])) {
        $dcStmt = $pdo->prepare("
            SELECT dc.id, dc.dc_no, dc.vehicle_number, dc.customer_id, c.customer_name,
                   dc.net_weight_mt, COALESCE(dc.gross_time, dc.tare_time) AS dispatch_time,
                   cs.site_name
            FROM delivery_challans dc
            INNER JOIN customers c ON c.id = dc.customer_id
            LEFT JOIN customer_sites cs ON cs.id = dc.site_id
            WHERE dc.plant_id = ?
              AND dc.status IN ('DISPATCHED', 'INVOICED')
              AND (dc.royalty_pass_no IS NULL OR dc.royalty_pass_no = '')
            ORDER BY dc.id DESC
            LIMIT 100
        ");
        $dcStmt->execute([$plantId]);
        $unlinkedChallans = $dcStmt->fetchAll();
    }

    jsonResponse([
        'success'           => true,
        'passes'            => $passes,
        'unlinked_challans' => $unlinkedChallans,
    ]);
}

if ($method === 'POST') {
    $user = requirePermission('invoicing', 'create');
    $plantId = (int)$user['plant_id'];
    $body = getJsonBody();

    $permitId = (int)($body['permit_id'] ?? 0);
    $dcId = !empty($body['dc_id']) ? (int)$body['dc_id'] : null;
    $passNo = strtoupper(trim((string)($body['pass_no'] ?? '')));
    $passDate = trim((string)($body['pass_date'] ?? date('Y-m-d H:i:s')));
    $vehicleNumber = strtoupper(trim((string)($body['vehicle_number'] ?? '')));
    $customerId = !empty($body['customer_id']) ? (int)$body['customer_id'] : null;
    $qtyMt = (float)($body['qty_mt'] ?? 0);
    $royaltyAmount = (float)($body['royalty_amount'] ?? 0);
    $destination = trim((string)($body['destination'] ?? ''));

    if ($permitId <= 0 || $passNo === '' || $vehicleNumber === '' || $qtyMt <= 0) {
        jsonResponse(['success' => false, 'error' => 'Permit, Pass No, Vehicle Number, and Qty (MT) > 0 are required.'], 422);
    }

    if (strlen($passDate) === 10) {
        $passDate .= ' ' . date('H:i:s');
    } elseif (str_contains($passDate, 'T')) {
        $passDate = str_replace('T', ' ', $passDate);
        if (strlen($passDate) === 16) {
            $passDate .= ':00';
        }
    }

    try {
        $pdo->beginTransaction();

        $pStmt = $pdo->prepare('SELECT * FROM royalty_permits WHERE id = ? AND plant_id = ? LIMIT 1 FOR UPDATE');
        $pStmt->execute([$permitId, $plantId]);
        $permit = $pStmt->fetch();

        if (!$permit) {
            throw new RuntimeException('Selected royalty permit not found.');
        }
        if ($permit['valid_until'] < date('Y-m-d')) {
            throw new RuntimeException("Permit '{$permit['permit_no']}' has expired on {$permit['valid_until']}.");
        }

        $remaining = (float)$permit['approved_qty_mt'] - (float)$permit['used_qty_mt'];
        if ($qtyMt > $remaining + 0.0001) {
            throw new RuntimeException("Insufficient permit quota. Remaining: " . number_format($remaining, 3) . " MT.");
        }

        $dupStmt = $pdo->prepare('SELECT id FROM royalty_passes WHERE plant_id = ? AND pass_no = ? LIMIT 1');
        $dupStmt->execute([$plantId, $passNo]);
        if ($dupStmt->fetch()) {
            throw new RuntimeException("Transit Pass No '{$passNo}' already exists.");
        }

        $ins = $pdo->prepare("
            INSERT INTO royalty_passes (
                plant_id, permit_id, dc_id, pass_no, pass_date, vehicle_number,
                customer_id, qty_mt, royalty_amount, destination, status, created_by
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'ISSUED', ?)
        ");
        $ins->execute([
            $plantId,
            $permitId,
            $dcId,
            $passNo,
            $passDate,
            $vehicleNumber,
            $customerId,
            round($qtyMt, 3),
            round($royaltyAmount, 2),
            $destination !== '' ? $destination : null,
            (int)$user['id'],
        ]);
        $passId = (int)$pdo->lastInsertId();

        $newUsed = round((float)$permit['used_qty_mt'] + $qtyMt, 3);
        $newStatus = ($newUsed >= (float)$permit['approved_qty_mt']) ? 'EXHAUSTED' : 'ACTIVE';
        $updPermit = $pdo->prepare('UPDATE royalty_permits SET used_qty_mt = ?, status = ? WHERE id = ?');
        $updPermit->execute([$newUsed, $newStatus, $permitId]);

        if ($dcId !== null) {
            $updDc = $pdo->prepare('UPDATE delivery_challans SET royalty_pass_no = ? WHERE id = ? AND plant_id = ?');
            $updDc->execute([$passNo, $dcId, $plantId]);
        }

        $pdo->commit();

        jsonResponse([
            'success' => true,
            'id'      => $passId,
            'pass_no' => $passNo,
            'message' => "Transit Pass {$passNo} issued.",
        ], 201);
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        jsonResponse(['success' => false, 'error' => $e->getMessage()], 422);
    }
}

if ($method === 'DELETE') {
    $user = requirePermission('invoicing', 'delete');
    $plantId = (int)$user['plant_id'];
    $body = getJsonBody();
    $id = (int)($body['id'] ?? ($_GET['id'] ?? 0));

    if ($id <= 0) {
        jsonResponse(['success' => false, 'error' => 'Pass ID is required.'], 422);
    }

    try {
        $pdo->beginTransaction();

        $stmt = $pdo->prepare('SELECT * FROM royalty_passes WHERE id = ? AND plant_id = ? LIMIT 1 FOR UPDATE');
        $stmt->execute([$id, $plantId]);
        $pass = $stmt->fetch();

        if (!$pass) {
            throw new RuntimeException('Transit pass not found.');
        }
        if ($pass['status'] === 'CANCELLED') {
            throw new RuntimeException('Transit pass is already cancelled.');
        }

        $updPass = $pdo->prepare("UPDATE royalty_passes SET status = 'CANCELLED' WHERE id = ?");
        $updPass->execute([$id]);

        $pStmt = $pdo->prepare('SELECT * FROM royalty_permits WHERE id = ? LIMIT 1 FOR UPDATE');
        $pStmt->execute([(int)$pass['permit_id']]);
        $permit = $pStmt->fetch();
        if ($permit) {
            $newUsed = max(0.0, round((float)$permit['used_qty_mt'] - (float)$pass['qty_mt'], 3));
            $newStatus = ($permit['valid_until'] < date('Y-m-d')) ? 'EXPIRED' : ($newUsed >= (float)$permit['approved_qty_mt'] ? 'EXHAUSTED' : 'ACTIVE');
            $pdo->prepare('UPDATE royalty_permits SET used_qty_mt = ?, status = ? WHERE id = ?')
                ->execute([$newUsed, $newStatus, (int)$permit['id']]);
        }

        if (!empty($pass['dc_id'])) {
            $pdo->prepare('UPDATE delivery_challans SET royalty_pass_no = NULL WHERE id = ? AND plant_id = ? AND royalty_pass_no = ?')
                ->execute([(int)$pass['dc_id'], $plantId, $pass['pass_no']]);
        }

        $pdo->commit();

        jsonResponse(['success' => true, 'message' => 'Transit pass cancelled and quota restored.']);
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        jsonResponse(['success' => false, 'error' => $e->getMessage()], 422);
    }
}

jsonResponse(['success' => false, 'error' => 'Method not allowed'], 405);
