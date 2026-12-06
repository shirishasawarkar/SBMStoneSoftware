<?php
declare(strict_types=1);

require_once __DIR__ . '/../middleware/auth.php';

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
    requirePermission($user, 'diesel_spares', 'can_view');

    $pStmt = $pdo->prepare('SELECT COALESCE(diesel_opening_liters, 0) FROM plants WHERE id = ?');
    $pStmt->execute([$plantId]);
    $openingLiters = (float)$pStmt->fetchColumn();

    $purStmt = $pdo->prepare('SELECT COALESCE(SUM(liters_added), 0) FROM diesel_purchases WHERE plant_id = ?');
    $purStmt->execute([$plantId]);
    $totalPurchased = (float)$purStmt->fetchColumn();

    $issStmt = $pdo->prepare('SELECT COALESCE(SUM(liters_issued), 0) FROM diesel_issues WHERE plant_id = ?');
    $issStmt->execute([$plantId]);
    $totalIssued = (float)$issStmt->fetchColumn();

    $liveBalance = round($openingLiters + $totalPurchased - $totalIssued, 2);

    // 30-day average consumption/day
    $avgStmt = $pdo->prepare('
        SELECT COALESCE(SUM(liters_issued), 0) AS total_30d,
               COALESCE(SUM(liters_issued), 0) / 30.0 AS avg_per_day
        FROM diesel_issues
        WHERE plant_id = ? AND issue_date >= DATE_SUB(NOW(), INTERVAL 30 DAY)
    ');
    $avgStmt->execute([$plantId]);
    $avgRow = $avgStmt->fetch();
    $avgPerDay = round((float)($avgRow['avg_per_day'] ?? 0), 2);
    $daysRemaining = $avgPerDay > 0 ? round($liveBalance / $avgPerDay, 1) : null;

    // Today's issued & 30-day spend
    $todayStmt = $pdo->prepare('SELECT COALESCE(SUM(liters_issued), 0) FROM diesel_issues WHERE plant_id = ? AND DATE(issue_date) = CURDATE()');
    $todayStmt->execute([$plantId]);
    $todayIssued = round((float)$todayStmt->fetchColumn(), 2);

    $spendStmt = $pdo->prepare('SELECT COALESCE(SUM(total_amount), 0) FROM diesel_purchases WHERE plant_id = ? AND purchase_date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)');
    $spendStmt->execute([$plantId]);
    $spend30d = round((float)$spendStmt->fetchColumn(), 2);

    $anomStmt = $pdo->prepare('SELECT COUNT(*) FROM diesel_issues WHERE plant_id = ? AND is_anomaly = 1 AND issue_date >= DATE_SUB(NOW(), INTERVAL 30 DAY)');
    $anomStmt->execute([$plantId]);
    $anomalyCount = (int)$anomStmt->fetchColumn();

    // Purchase history
    $purchases = $pdo->prepare('
        SELECT dp.*, s.supplier_name
        FROM diesel_purchases dp
        LEFT JOIN suppliers s ON s.id = dp.supplier_id
        WHERE dp.plant_id = ?
        ORDER BY dp.purchase_date DESC, dp.id DESC
        LIMIT 100
    ');
    $purchases->execute([$plantId]);

    // Recent issue history
    $issues = $pdo->prepare('
        SELECT di.*, v.registration_no AS vehicle_number, pm.machine_name
        FROM diesel_issues di
        LEFT JOIN vehicles v ON v.id = di.vehicle_id
        LEFT JOIN plant_machines pm ON pm.id = di.machine_id
        WHERE di.plant_id = ?
        ORDER BY di.issue_date DESC, di.id DESC
        LIMIT 100
    ');
    $issues->execute([$plantId]);

    jsonResponse([
        'success' => true,
        'summary' => [
            'opening_liters'  => $openingLiters,
            'total_purchased' => $totalPurchased,
            'total_issued'    => $totalIssued,
            'live_balance'    => $liveBalance,
            'avg_per_day'     => $avgPerDay,
            'days_remaining'  => $daysRemaining,
            'today_issued'    => $todayIssued,
            'spend_30d'       => $spend30d,
            'anomaly_count'   => $anomalyCount,
        ],
        'purchases' => $purchases->fetchAll(),
        'issues'    => $issues->fetchAll(),
    ]);
}

if ($method === 'POST') {
    requirePermission($user, 'diesel_spares', 'can_create');
    $data = getJsonInput();

    $purchaseDate   = trim((string)($data['purchase_date'] ?? date('Y-m-d')));
    $supplierId     = !empty($data['supplier_id']) ? (int)$data['supplier_id'] : null;
    $billNo         = trim((string)($data['bill_no'] ?? '')) ?: null;
    $litersAdded    = (float)($data['liters_added'] ?? 0);
    $ratePerLiter   = (float)($data['rate_per_liter'] ?? 0);
    $totalAmount    = isset($data['total_amount']) && (float)$data['total_amount'] > 0
        ? (float)$data['total_amount']
        : round($litersAdded * $ratePerLiter, 2);
    $paymentMode    = strtoupper(trim((string)($data['payment_mode'] ?? 'CREDIT')));
    $remarks        = trim((string)($data['remarks'] ?? '')) ?: null;
    $postToCashbook = !empty($data['post_to_cashbook']);

    if ($litersAdded <= 0 || $ratePerLiter <= 0) {
        jsonResponse(['success' => false, 'error' => 'Liters added and rate per liter must be greater than zero.'], 422);
    }
    if (!in_array($paymentMode, ['CREDIT', 'CASH', 'UPI', 'BANK_TRANSFER'], true)) {
        $paymentMode = 'CREDIT';
    }

    $pdo->beginTransaction();
    try {
        $ins = $pdo->prepare('
            INSERT INTO diesel_purchases
                (plant_id, purchase_date, supplier_id, bill_no, liters_added, rate_per_liter, total_amount, payment_mode, remarks, created_by)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ');
        $ins->execute([
            $plantId, $purchaseDate, $supplierId, $billNo,
            $litersAdded, $ratePerLiter, $totalAmount, $paymentMode, $remarks, (int)$user['id']
        ]);
        $purchaseId = (int)$pdo->lastInsertId();

        if ($paymentMode === 'CASH' && $postToCashbook) {
            $exp = $pdo->prepare('
                INSERT INTO daily_expenses
                    (plant_id, expense_date, category, description, amount, payment_mode, paid_to, remarks, created_by)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
            ');
            $exp->execute([
                $plantId,
                $purchaseDate,
                'DIESEL_CASH',
                'Diesel Tank Refill (' . number_format($litersAdded, 2) . ' L @ ₹' . number_format($ratePerLiter, 2) . ')',
                $totalAmount,
                'CASH',
                $billNo ? ('Bill #' . $billNo) : 'Diesel Supplier',
                $remarks,
                (int)$user['id']
            ]);
        }

        $pdo->commit();
        jsonResponse(['success' => true, 'id' => $purchaseId, 'message' => 'Diesel tank refill recorded.'], 201);
    } catch (Throwable $e) {
        $pdo->rollBack();
        jsonResponse(['success' => false, 'error' => 'Failed to save diesel purchase: ' . $e->getMessage()], 500);
    }
}

if ($method === 'DELETE') {
    requirePermission($user, 'diesel_spares', 'can_delete');
    $id = (int)($_GET['id'] ?? 0);
    if ($id <= 0) {
        jsonResponse(['success' => false, 'error' => 'Valid purchase id is required.'], 400);
    }

    $del = $pdo->prepare('DELETE FROM diesel_purchases WHERE id = ? AND plant_id = ?');
    $del->execute([$id, $plantId]);
    if ($del->rowCount() === 0) {
        jsonResponse(['success' => false, 'error' => 'Record not found.'], 404);
    }
    jsonResponse(['success' => true, 'message' => 'Diesel purchase deleted.']);
}

jsonResponse(['success' => false, 'error' => 'Method not allowed'], 405);
