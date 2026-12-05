<?php
declare(strict_types=1);

require_once __DIR__ . '/../accounts/_helpers.php';

$method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
$pdo = getDB();

if ($method === 'GET') {
    $user = requirePermission('masters', 'view');
    $plantId = resolvePlantId($pdo, $user);

    $isLookup = !empty($_GET['lookup']);
    $customerId = (int) ($_GET['customer_id'] ?? 0);
    $siteId = isset($_GET['site_id']) && $_GET['site_id'] !== '' ? (int) $_GET['site_id'] : null;
    $materialId = (int) ($_GET['material_id'] ?? 0);

    // Lookup mode for Dispatch / Weighbridge: site-specific rate -> customer default fallback
    if ($isLookup) {
        if ($customerId <= 0 || $materialId <= 0) {
            jsonResponse(['success' => false, 'error' => 'customer_id and material_id are required for lookup.'], 422);
        }

        $rateCard = null;
        $scope = 'NONE';

        if ($siteId !== null && $siteId > 0) {
            $sStmt = $pdo->prepare('
                SELECT rc.*, m.material_name, m.hsn_code, m.gst_rate
                FROM rate_cards rc
                INNER JOIN materials m ON m.id = rc.material_id
                WHERE rc.plant_id = ? AND rc.customer_id = ? AND rc.site_id = ? AND rc.material_id = ?
                  AND rc.is_active = 1 AND rc.effective_from <= CURDATE()
                ORDER BY rc.effective_from DESC, rc.id DESC
                LIMIT 1
            ');
            $sStmt->execute([$plantId, $customerId, $siteId, $materialId]);
            $rateCard = $sStmt->fetch() ?: null;
            if ($rateCard) {
                $scope = 'SITE';
            }
        }

        if ($rateCard === null) {
            $dStmt = $pdo->prepare('
                SELECT rc.*, m.material_name, m.hsn_code, m.gst_rate
                FROM rate_cards rc
                INNER JOIN materials m ON m.id = rc.material_id
                WHERE rc.plant_id = ? AND rc.customer_id = ? AND rc.site_id IS NULL AND rc.material_id = ?
                  AND rc.is_active = 1 AND rc.effective_from <= CURDATE()
                ORDER BY rc.effective_from DESC, rc.id DESC
                LIMIT 1
            ');
            $dStmt->execute([$plantId, $customerId, $materialId]);
            $rateCard = $dStmt->fetch() ?: null;
            if ($rateCard) {
                $scope = 'CUSTOMER_DEFAULT';
            }
        }

        $totalRate = $rateCard
            ? round((float) $rateCard['material_rate'] + (float) $rateCard['transport_rate'] + (float) $rateCard['royalty_rate'], 2)
            : 0.0;

        jsonResponse([
            'success'    => true,
            'scope'      => $scope,
            'rate_card'  => $rateCard,
            'total_rate' => $totalRate,
        ]);
    }

    // List mode
    $sql = '
        SELECT rc.*, c.customer_name, cs.site_name, m.material_name, m.primary_unit AS material_default_unit,
               (rc.material_rate + rc.transport_rate + rc.royalty_rate) AS total_rate
        FROM rate_cards rc
        INNER JOIN customers c ON c.id = rc.customer_id
        LEFT JOIN customer_sites cs ON cs.id = rc.site_id
        INNER JOIN materials m ON m.id = rc.material_id
        WHERE rc.plant_id = ? AND rc.is_active = 1
    ';
    $params = [$plantId];
    if ($customerId > 0) {
        $sql .= ' AND rc.customer_id = ?';
        $params[] = $customerId;
    }
    if (array_key_exists('site_id', $_GET)) {
        if ($siteId === null || $siteId === 0) {
            $sql .= ' AND rc.site_id IS NULL';
        } else {
            $sql .= ' AND rc.site_id = ?';
            $params[] = $siteId;
        }
    }
    if ($materialId > 0) {
        $sql .= ' AND rc.material_id = ?';
        $params[] = $materialId;
    }
    $sql .= ' ORDER BY m.id ASC, rc.id DESC';

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    jsonResponse(['success' => true, 'rate_cards' => $stmt->fetchAll()]);
}

if ($method === 'POST') {
    $user = requirePermission('masters', 'create');
    $plantId = resolvePlantId($pdo, $user);
    $input = getJsonInput();

    $customerId = (int) ($input['customer_id'] ?? 0);
    $siteId = isset($input['site_id']) && $input['site_id'] !== '' && (int) $input['site_id'] > 0 ? (int) $input['site_id'] : null;
    $effectiveFrom = trim((string) ($input['effective_from'] ?? date('Y-m-d'))) ?: date('Y-m-d');
    $rows = is_array($input['rates'] ?? null) ? $input['rates'] : [];

    if ($customerId <= 0 || $rows === []) {
        jsonResponse(['success' => false, 'error' => 'customer_id and rates array are required.'], 422);
    }

    $chk = $pdo->prepare('SELECT id FROM customers WHERE id = ? AND plant_id = ? LIMIT 1');
    $chk->execute([$customerId, $plantId]);
    if (!$chk->fetch()) {
        jsonResponse(['success' => false, 'error' => 'Customer not found.'], 404);
    }

    $allowedUnits = ['MT', 'CFT', 'BRASS'];

    try {
        $pdo->beginTransaction();

        foreach ($rows as $row) {
            $materialId = (int) ($row['material_id'] ?? 0);
            $matRate = round((float) ($row['material_rate'] ?? 0), 2);
            $transRate = round((float) ($row['transport_rate'] ?? 0), 2);
            $royaltyRate = round((float) ($row['royalty_rate'] ?? 0), 2);
            $unit = strtoupper(trim((string) ($row['billing_unit'] ?? 'MT')));
            if (!in_array($unit, $allowedUnits, true)) {
                $unit = 'MT';
            }
            if ($materialId <= 0 || ($matRate <= 0 && $transRate <= 0 && $royaltyRate <= 0)) {
                continue;
            }

            // Deactivate prior active card for same customer + site + material
            if ($siteId === null) {
                $pdo->prepare('
                    UPDATE rate_cards SET is_active = 0
                    WHERE plant_id = ? AND customer_id = ? AND site_id IS NULL AND material_id = ? AND is_active = 1
                ')->execute([$plantId, $customerId, $materialId]);
            } else {
                $pdo->prepare('
                    UPDATE rate_cards SET is_active = 0
                    WHERE plant_id = ? AND customer_id = ? AND site_id = ? AND material_id = ? AND is_active = 1
                ')->execute([$plantId, $customerId, $siteId, $materialId]);
            }

            $ins = $pdo->prepare('
                INSERT INTO rate_cards
                    (plant_id, customer_id, site_id, material_id, billing_unit, material_rate, transport_rate, royalty_rate, effective_from, is_active)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 1)
            ');
            $ins->execute([$plantId, $customerId, $siteId, $materialId, $unit, $matRate, $transRate, $royaltyRate, $effectiveFrom]);
        }

        $pdo->commit();
        jsonResponse(['success' => true, 'message' => 'Rate card matrix saved.'], 201);
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        jsonResponse(['success' => false, 'error' => 'Failed to save rate cards: ' . $e->getMessage()], 500);
    }
}

if ($method === 'DELETE') {
    $user = requirePermission('masters', 'delete');
    $plantId = resolvePlantId($pdo, $user);
    $input = getJsonInput();
    $id = (int) ($input['id'] ?? $_GET['id'] ?? 0);
    if ($id <= 0) {
        jsonResponse(['success' => false, 'error' => 'Rate card id is required.'], 422);
    }
    $pdo->prepare('UPDATE rate_cards SET is_active = 0 WHERE id = ? AND plant_id = ?')->execute([$id, $plantId]);
    jsonResponse(['success' => true, 'message' => 'Rate card deactivated.']);
}

jsonResponse(['success' => false, 'error' => 'Method not allowed'], 405);
