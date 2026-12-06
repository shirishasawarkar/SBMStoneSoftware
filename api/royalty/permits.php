<?php
declare(strict_types=1);

require_once __DIR__ . '/../middleware/auth.php';

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$pdo = getDB();

if ($method === 'GET') {
    $user = requirePermission('invoicing', 'view');
    $plantId = (int)$user['plant_id'];

    $stmt = $pdo->prepare("
        SELECT rp.*, m.material_name,
               GREATEST(0, rp.approved_qty_mt - rp.used_qty_mt) AS remaining_qty_mt
        FROM royalty_permits rp
        LEFT JOIN materials m ON m.id = rp.material_id
        WHERE rp.plant_id = ?
        ORDER BY rp.valid_until ASC, rp.id DESC
    ");
    $stmt->execute([$plantId]);
    $rows = $stmt->fetchAll();

    $today = date('Y-m-d');
    $permits = [];
    $activeCount = 0;
    $lowQuotaCount = 0;
    $expiringCount = 0;

    foreach ($rows as $r) {
        $approved = (float)$r['approved_qty_mt'];
        $used = (float)$r['used_qty_mt'];
        $remaining = max(0.0, round($approved - $used, 3));
        $usedPct = $approved > 0 ? round(($used / $approved) * 100, 1) : 0.0;

        $status = $r['status'];
        if ($r['valid_until'] < $today) {
            $status = 'EXPIRED';
        } elseif ($remaining <= 0) {
            $status = 'EXHAUSTED';
        } else {
            $status = 'ACTIVE';
        }

        $daysLeft = (int)((strtotime($r['valid_until']) - strtotime($today)) / 86400);
        $isLowQuota = ($status === 'ACTIVE' && $approved > 0 && ($remaining / $approved) < 0.10);
        $isExpiring = ($status === 'ACTIVE' && $daysLeft >= 0 && $daysLeft <= 15);

        if ($status === 'ACTIVE') {
            $activeCount++;
        }
        if ($isLowQuota) {
            $lowQuotaCount++;
        }
        if ($isExpiring) {
            $expiringCount++;
        }

        $permits[] = [
            'id'               => (int)$r['id'],
            'permit_no'        => $r['permit_no'],
            'issue_date'       => $r['issue_date'],
            'valid_until'      => $r['valid_until'],
            'material_id'      => $r['material_id'] ? (int)$r['material_id'] : null,
            'material_name'    => $r['material_name'] ?: 'All Materials',
            'approved_qty_mt'  => round($approved, 3),
            'used_qty_mt'      => round($used, 3),
            'remaining_qty_mt' => $remaining,
            'used_percent'     => $usedPct,
            'fee_paid'         => round((float)$r['fee_paid'], 2),
            'status'           => $status,
            'days_left'        => $daysLeft,
            'is_low_quota'     => $isLowQuota,
            'is_expiring'      => $isExpiring,
            'remarks'          => $r['remarks'],
            'created_at'       => $r['created_at'],
        ];
    }

    jsonResponse([
        'success' => true,
        'permits' => $permits,
        'summary' => [
            'total'      => count($permits),
            'active'     => $activeCount,
            'low_quota'  => $lowQuotaCount,
            'expiring'   => $expiringCount,
        ],
    ]);
}

if ($method === 'POST') {
    $user = requirePermission('invoicing', 'create');
    $plantId = (int)$user['plant_id'];
    $body = getJsonBody();

    $permitNo = strtoupper(trim((string)($body['permit_no'] ?? '')));
    $issueDate = trim((string)($body['issue_date'] ?? date('Y-m-d')));
    $validUntil = trim((string)($body['valid_until'] ?? ''));
    $materialId = !empty($body['material_id']) ? (int)$body['material_id'] : null;
    $approvedQty = (float)($body['approved_qty_mt'] ?? 0);
    $feePaid = (float)($body['fee_paid'] ?? 0);
    $remarks = trim((string)($body['remarks'] ?? ''));

    if ($permitNo === '' || $validUntil === '' || $approvedQty <= 0) {
        jsonResponse(['success' => false, 'error' => 'Permit No, Valid Until date, and Approved Qty (MT) > 0 are required.'], 422);
    }

    $chk = $pdo->prepare('SELECT id FROM royalty_permits WHERE plant_id = ? AND permit_no = ? LIMIT 1');
    $chk->execute([$plantId, $permitNo]);
    if ($chk->fetch()) {
        jsonResponse(['success' => false, 'error' => "Permit No '{$permitNo}' already exists."], 409);
    }

    $status = ($validUntil < date('Y-m-d')) ? 'EXPIRED' : 'ACTIVE';

    $ins = $pdo->prepare("
        INSERT INTO royalty_permits (
            plant_id, permit_no, issue_date, valid_until, material_id,
            approved_qty_mt, used_qty_mt, fee_paid, status, remarks, created_by
        ) VALUES (?, ?, ?, ?, ?, ?, 0, ?, ?, ?, ?)
    ");
    $ins->execute([
        $plantId,
        $permitNo,
        $issueDate,
        $validUntil,
        $materialId,
        round($approvedQty, 3),
        round($feePaid, 2),
        $status,
        $remarks !== '' ? $remarks : null,
        (int)$user['id'],
    ]);

    jsonResponse([
        'success' => true,
        'id'      => (int)$pdo->lastInsertId(),
        'message' => 'Royalty permit added.',
    ], 201);
}

if ($method === 'PUT') {
    $user = requirePermission('invoicing', 'edit');
    $plantId = (int)$user['plant_id'];
    $body = getJsonBody();
    $id = (int)($body['id'] ?? 0);

    if ($id <= 0) {
        jsonResponse(['success' => false, 'error' => 'Permit ID is required.'], 422);
    }

    $stmt = $pdo->prepare('SELECT * FROM royalty_permits WHERE id = ? AND plant_id = ? LIMIT 1');
    $stmt->execute([$id, $plantId]);
    $permit = $stmt->fetch();
    if (!$permit) {
        jsonResponse(['success' => false, 'error' => 'Permit not found.'], 404);
    }

    $validUntil = trim((string)($body['valid_until'] ?? $permit['valid_until']));
    $approvedQty = isset($body['approved_qty_mt']) ? (float)$body['approved_qty_mt'] : (float)$permit['approved_qty_mt'];
    $feePaid = isset($body['fee_paid']) ? (float)$body['fee_paid'] : (float)$permit['fee_paid'];
    $remarks = array_key_exists('remarks', $body) ? trim((string)$body['remarks']) : (string)($permit['remarks'] ?? '');

    if ($approvedQty < (float)$permit['used_qty_mt']) {
        jsonResponse(['success' => false, 'error' => 'Approved quantity cannot be less than already used quantity.'], 422);
    }

    $remaining = $approvedQty - (float)$permit['used_qty_mt'];
    $status = ($validUntil < date('Y-m-d')) ? 'EXPIRED' : ($remaining <= 0 ? 'EXHAUSTED' : 'ACTIVE');

    $upd = $pdo->prepare('
        UPDATE royalty_permits
        SET valid_until = ?, approved_qty_mt = ?, fee_paid = ?, status = ?, remarks = ?
        WHERE id = ? AND plant_id = ?
    ');
    $upd->execute([
        $validUntil,
        round($approvedQty, 3),
        round($feePaid, 2),
        $status,
        $remarks !== '' ? $remarks : null,
        $id,
        $plantId,
    ]);

    jsonResponse(['success' => true, 'message' => 'Permit updated.']);
}

if ($method === 'DELETE') {
    $user = requirePermission('invoicing', 'delete');
    $plantId = (int)$user['plant_id'];
    $body = getJsonBody();
    $id = (int)($body['id'] ?? ($_GET['id'] ?? 0));

    if ($id <= 0) {
        jsonResponse(['success' => false, 'error' => 'Permit ID is required.'], 422);
    }

    $passCnt = $pdo->prepare("SELECT COUNT(*) FROM royalty_passes WHERE permit_id = ? AND plant_id = ? AND status = 'ISSUED'");
    $passCnt->execute([$id, $plantId]);
    if ((int)$passCnt->fetchColumn() > 0) {
        jsonResponse(['success' => false, 'error' => 'Cannot delete permit with active issued transit passes.'], 422);
    }

    $del = $pdo->prepare('DELETE FROM royalty_permits WHERE id = ? AND plant_id = ?');
    $del->execute([$id, $plantId]);

    jsonResponse(['success' => true, 'message' => 'Permit deleted.']);
}

jsonResponse(['success' => false, 'error' => 'Method not allowed'], 405);
