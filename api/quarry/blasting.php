<?php
declare(strict_types=1);

require_once __DIR__ . '/../middleware/auth.php';
require_once __DIR__ . '/../helpers/audit.php';
require_once __DIR__ . '/../helpers/stock.php';

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

if ($method === 'GET') {
    $user = requirePermission('production', 'view');
    $pdo  = getDB();
    $plantId = (int)$user['plant_id'];

    $fromDate = trim((string)($_GET['from_date'] ?? date('Y-m-01')));
    $toDate   = trim((string)($_GET['to_date'] ?? date('Y-m-d')));

    $stmt = $pdo->prepare('
        SELECT b.*, u.full_name AS created_by_name
        FROM quarry_blasting_logs b
        LEFT JOIN users u ON u.id = b.created_by
        WHERE b.plant_id = ? AND b.blast_date BETWEEN ? AND ?
        ORDER BY b.blast_date DESC, b.id DESC
    ');
    $stmt->execute([$plantId, $fromDate, $toDate]);
    $logs = $stmt->fetchAll();

    $totDrill = 0.0;
    $totExplosive = 0.0;
    $totDetonators = 0;
    $totBoulders = 0.0;
    foreach ($logs as $l) {
        $totDrill      += (float)$l['total_drilling_ft'];
        $totExplosive  += (float)$l['explosive_kg'];
        $totDetonators += (int)$l['detonators_used'];
        $totBoulders   += (float)$l['estimated_boulders_mt'];
    }

    jsonResponse([
        'success' => true,
        'logs'    => $logs,
        'summary' => [
            'total_drilling_ft'     => round($totDrill, 2),
            'explosive_kg'          => round($totExplosive, 2),
            'detonators_used'       => $totDetonators,
            'estimated_boulders_mt' => round($totBoulders, 3),
        ],
    ]);
}

if ($method === 'POST') {
    $user = requirePermission('production', 'create');
    $pdo  = getDB();
    $plantId = (int)$user['plant_id'];
    $userId  = (int)$user['id'];
    $data = getJsonBody();

    $blastDate    = trim((string)($data['blast_date'] ?? date('Y-m-d')));
    $quarryFace   = trim((string)($data['quarry_face'] ?? ''));
    $holes        = max(0, (int)($data['holes_drilled'] ?? 0));
    $avgDepth     = round((float)($data['avg_depth_ft'] ?? 0), 2);
    $totalDrill   = round($holes * $avgDepth, 2);
    $explosiveKg  = round((float)($data['explosive_kg'] ?? 0), 2);
    $detonators   = max(0, (int)($data['detonators_used'] ?? 0));
    $boosterKg    = round((float)($data['booster_kg'] ?? 0), 2);
    $bouldersMt   = round((float)($data['estimated_boulders_mt'] ?? 0), 3);
    $addToStock   = !empty($data['added_to_raw_stock']) ? 1 : 0;
    $rawMatId     = (int)($data['raw_material_id'] ?? 0);
    $blasterName  = trim((string)($data['blaster_name'] ?? ''));
    $contractor   = trim((string)($data['contractor_name'] ?? ''));
    $remarks      = trim((string)($data['remarks'] ?? ''));

    if ($quarryFace === '') {
        jsonResponse(['success' => false, 'error' => 'Quarry face / bench name is required.'], 400);
    }

    try {
        $pdo->beginTransaction();

        $ins = $pdo->prepare('
            INSERT INTO quarry_blasting_logs
                (plant_id, blast_date, quarry_face, holes_drilled, avg_depth_ft, total_drilling_ft,
                 explosive_kg, detonators_used, booster_kg, estimated_boulders_mt, added_to_raw_stock,
                 blaster_name, contractor_name, remarks, created_by)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ');
        $ins->execute([
            $plantId, $blastDate, $quarryFace, $holes, $avgDepth, $totalDrill,
            $explosiveKg, $detonators, $boosterKg, $bouldersMt, $addToStock,
            $blasterName ?: null, $contractor ?: null, $remarks ?: null, $userId,
        ]);
        $blastId = (int)$pdo->lastInsertId();

        if ($addToStock === 1 && $bouldersMt > 0) {
            if ($rawMatId <= 0) {
                $rmStmt = $pdo->prepare("SELECT id FROM materials WHERE plant_id = ? AND is_active = 1 AND (LOWER(name) LIKE '%boulder%' OR LOWER(category) LIKE '%raw%') ORDER BY id ASC LIMIT 1");
                $rmStmt->execute([$plantId]);
                $rawMatId = (int)($rmStmt->fetchColumn() ?: 0);
            }
            if ($rawMatId > 0) {
                appendStockLedger($pdo, $plantId, $rawMatId, 'INWARD', 'quarry_blasting_logs', $blastId, $bouldersMt, 0.0, $userId);
            }
        }

        logAuditEvent($pdo, $plantId, $userId, 'production', 'quarry_blasting_logs', $blastId, 'CREATE', "Recorded blast at {$quarryFace} ({$bouldersMt} MT)");
        $pdo->commit();
        jsonResponse(['success' => true, 'id' => $blastId, 'message' => 'Blasting log recorded.'], 201);
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        jsonResponse(['success' => false, 'error' => 'Failed to record blast: ' . $e->getMessage()], 500);
    }
}

if ($method === 'DELETE') {
    $user = requirePermission('production', 'delete');
    $pdo  = getDB();
    $plantId = (int)$user['plant_id'];
    $userId  = (int)$user['id'];
    $id = (int)($_GET['id'] ?? 0);
    if ($id <= 0) {
        jsonResponse(['success' => false, 'error' => 'ID is required.'], 400);
    }

    $stmt = $pdo->prepare('DELETE FROM quarry_blasting_logs WHERE id = ? AND plant_id = ?');
    $stmt->execute([$id, $plantId]);
    if ($stmt->rowCount() === 0) {
        jsonResponse(['success' => false, 'error' => 'Blasting log not found.'], 404);
    }
    logAuditEvent($pdo, $plantId, $userId, 'production', 'quarry_blasting_logs', $id, 'DELETE', "Deleted blasting log #{$id}");
    jsonResponse(['success' => true, 'message' => 'Blasting log deleted.']);
}

jsonResponse(['success' => false, 'error' => 'Method not allowed'], 405);
