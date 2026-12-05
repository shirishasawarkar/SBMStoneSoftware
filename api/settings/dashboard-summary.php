<?php
declare(strict_types=1);

require_once __DIR__ . '/../middleware/auth.php';

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'GET') {
    jsonResponse(['success' => false, 'error' => 'Method not allowed'], 405);
}

$user  = requireAuth();
$pdo   = getDB();
$bizId = (int)$user['business_id'];

$bizStmt = $pdo->prepare('
    SELECT id, legal_name, trade_name, logo_path, gstin, state_code, phone, email, financial_year, onboarding_completed
    FROM businesses WHERE id = ? LIMIT 1
');
$bizStmt->execute([$bizId]);
$business = $bizStmt->fetch() ?: null;

$plantStmt = $pdo->prepare('
    SELECT id, plant_name, address, capacity_tph, crusher_license_expiry, pollution_cto_expiry, mining_lease_expiry, diesel_opening_liters
    FROM plants WHERE business_id = ? ORDER BY id ASC LIMIT 1
');
$plantStmt->execute([$bizId]);
$plant = $plantStmt->fetch() ?: null;

$materialsCount = 0;
$machinesCount  = 0;
$alerts         = [];

if ($plant) {
    $plantId = (int)$plant['id'];

    $mCount = $pdo->prepare('SELECT COUNT(*) FROM materials WHERE plant_id = ? AND is_active = 1');
    $mCount->execute([$plantId]);
    $materialsCount = (int)$mCount->fetchColumn();

    $macCount = $pdo->prepare('SELECT COUNT(*) FROM plant_machines WHERE plant_id = ?');
    $macCount->execute([$plantId]);
    $machinesCount = (int)$macCount->fetchColumn();

    $licenseFields = [
        'Crusher License' => $plant['crusher_license_expiry'] ?? null,
        'Pollution CTO'   => $plant['pollution_cto_expiry'] ?? null,
        'Mining Lease'    => $plant['mining_lease_expiry'] ?? null,
    ];
    $today = new DateTimeImmutable('today');
    foreach ($licenseFields as $label => $dateStr) {
        if (!$dateStr) {
            continue;
        }
        $exp = DateTimeImmutable::createFromFormat('Y-m-d', $dateStr);
        if (!$exp) {
            continue;
        }
        $daysLeft = (int)$today->diff($exp)->format('%r%a');
        if ($daysLeft <= 60) {
            $alerts[] = [
                'title'     => $label,
                'expiry'    => $dateStr,
                'days_left' => $daysLeft,
                'severity'  => $daysLeft < 0 ? 'expired' : ($daysLeft <= 15 ? 'critical' : 'warning'),
            ];
        }
    }
}

$staffStmt = $pdo->prepare('SELECT COUNT(*) FROM users WHERE business_id = ? AND is_active = 1');
$staffStmt->execute([$bizId]);
$staffCount = (int)$staffStmt->fetchColumn();

$totalReceivables = 0.0;
$totalAdvancesHeld = 0.0;
$pendingChequesCount = 0;
$missedPtpCount = 0;
$customersCount = 0;
$vehiclesCount = 0;
$suppliersCount = 0;
$todayInwardMt = 0.0;
$todayDispatchedMt = 0.0;
$vehiclesInsideCount = 0;
$stockByMaterial = [];

if ($plant) {
    $plantId = (int)$plant['id'];
    try {
        $cCntStmt = $pdo->prepare('SELECT COUNT(*) FROM customers WHERE plant_id = ? AND is_active = 1');
        $cCntStmt->execute([$plantId]);
        $customersCount = (int)$cCntStmt->fetchColumn();
    } catch (Throwable $e) {
    }
    try {
        $vCntStmt = $pdo->prepare('SELECT COUNT(*) FROM vehicles WHERE plant_id = ? AND is_active = 1');
        $vCntStmt->execute([$plantId]);
        $vehiclesCount = (int)$vCntStmt->fetchColumn();

        $vehExpStmt = $pdo->prepare('
            SELECT registration_no, rc_expiry, insurance_expiry, fitness_expiry, permit_expiry
            FROM vehicles
            WHERE plant_id = ? AND is_active = 1
        ');
        $vehExpStmt->execute([$plantId]);
        $todayVeh = new DateTimeImmutable('today');
        foreach ($vehExpStmt->fetchAll() as $vRow) {
            $vDocs = [
                'RC'        => $vRow['rc_expiry'] ?? null,
                'Insurance' => $vRow['insurance_expiry'] ?? null,
                'Fitness'   => $vRow['fitness_expiry'] ?? null,
                'Permit'    => $vRow['permit_expiry'] ?? null,
            ];
            foreach ($vDocs as $docLabel => $dStr) {
                if (!$dStr) {
                    continue;
                }
                $exp = DateTimeImmutable::createFromFormat('Y-m-d', $dStr);
                if (!$exp) {
                    continue;
                }
                $daysLeft = (int)$todayVeh->diff($exp)->format('%r%a');
                if ($daysLeft <= 30) {
                    $alerts[] = [
                        'title'     => "{$vRow['registration_no']} · {$docLabel}",
                        'expiry'    => $dStr,
                        'days_left' => $daysLeft,
                        'severity'  => $daysLeft < 0 ? 'expired' : ($daysLeft <= 15 ? 'critical' : 'warning'),
                    ];
                }
            }
        }
    } catch (Throwable $e) {
    }
    try {
        $sCntStmt = $pdo->prepare('SELECT COUNT(*) FROM suppliers WHERE plant_id = ? AND is_active = 1');
        $sCntStmt->execute([$plantId]);
        $suppliersCount = (int)$sCntStmt->fetchColumn();
    } catch (Throwable $e) {
    }
    try {
        $balStmt = $pdo->prepare("
            SELECT
                c.id AS customer_id,
                COALESCE(SUM(CASE WHEN t.is_cancelled = 0 AND NOT (t.payment_mode = 'CHEQUE' AND t.cheque_status IN ('PENDING', 'BOUNCED')) THEN t.debit_amount - t.credit_amount ELSE 0 END), 0) AS net_balance
            FROM customers c
            LEFT JOIN account_transactions t ON t.customer_id = c.id AND t.plant_id = c.plant_id
            WHERE c.plant_id = ? AND c.is_active = 1
            GROUP BY c.id
        ");
        $balStmt->execute([$plantId]);
        $dueMap = [];
        foreach ($balStmt->fetchAll() as $row) {
            $net = round((float)$row['net_balance'], 2);
            $dueMap[(int)$row['customer_id']] = $net;
            if ($net > 0) {
                $totalReceivables += $net;
            } elseif ($net < 0) {
                $totalAdvancesHeld += abs($net);
            }
        }

        $chqCountStmt = $pdo->prepare("
            SELECT COUNT(*) FROM account_transactions
            WHERE plant_id = ? AND is_cancelled = 0 AND payment_mode = 'CHEQUE' AND cheque_status = 'PENDING'
        ");
        $chqCountStmt->execute([$plantId]);
        $pendingChequesCount = (int)$chqCountStmt->fetchColumn();

        $ptpStmt = $pdo->prepare("
            SELECT w.customer_id
            FROM whatsapp_reminder_logs w
            INNER JOIN (
                SELECT customer_id, MAX(id) AS max_id
                FROM whatsapp_reminder_logs
                WHERE plant_id = ?
                GROUP BY customer_id
            ) latest ON latest.max_id = w.id
            WHERE w.plant_id = ? AND w.promised_date IS NOT NULL AND w.promised_date < CURDATE()
        ");
        $ptpStmt->execute([$plantId, $plantId]);
        foreach ($ptpStmt->fetchAll() as $pRow) {
            if (($dueMap[(int)$pRow['customer_id']] ?? 0) > 0) {
                $missedPtpCount++;
            }
        }
    } catch (Throwable $e) {
    }
    try {
        $inwToday = $pdo->prepare("SELECT COALESCE(SUM(net_weight_mt), 0) FROM inward_slips WHERE plant_id = ? AND status = 'COMPLETED' AND DATE(tare_time) = CURDATE()");
        $inwToday->execute([$plantId]);
        $todayInwardMt = round((float)$inwToday->fetchColumn(), 3);

        $dcToday = $pdo->prepare("SELECT COALESCE(SUM(net_weight_mt), 0) FROM delivery_challans WHERE plant_id = ? AND status IN ('DISPATCHED', 'INVOICED') AND DATE(gross_time) = CURDATE()");
        $dcToday->execute([$plantId]);
        $todayDispatchedMt = round((float)$dcToday->fetchColumn(), 3);

        $insideInw = $pdo->prepare("SELECT COUNT(*) FROM inward_slips WHERE plant_id = ? AND status = 'PENDING_TARE'");
        $insideInw->execute([$plantId]);
        $insideDc = $pdo->prepare("SELECT COUNT(*) FROM delivery_challans WHERE plant_id = ? AND status = 'PENDING_GROSS'");
        $insideDc->execute([$plantId]);
        $vehiclesInsideCount = (int)$insideInw->fetchColumn() + (int)$insideDc->fetchColumn();

        $stkStmt = $pdo->prepare("
            SELECT m.id AS material_id, m.material_name, m.category, m.primary_unit,
                   COALESCE((SELECT sl.balance_after FROM stock_ledger sl WHERE sl.plant_id = m.plant_id AND sl.material_id = m.id ORDER BY sl.id DESC LIMIT 1), m.opening_stock) AS closing_stock
            FROM materials m
            WHERE m.plant_id = ? AND m.is_active = 1
            ORDER BY m.category ASC, m.id ASC
        ");
        $stkStmt->execute([$plantId]);
        $stockByMaterial = $stkStmt->fetchAll();
    } catch (Throwable $e) {
    }
}

jsonResponse([
    'success'               => true,
    'business'              => $business,
    'plant'                 => $plant,
    'materials_count'       => $materialsCount,
    'machines_count'        => $machinesCount,
    'staff_count'           => $staffCount,
    'customers_count'       => $customersCount,
    'vehicles_count'        => $vehiclesCount,
    'suppliers_count'       => $suppliersCount,
    'today_inward_mt'       => $todayInwardMt,
    'today_dispatched_mt'   => $todayDispatchedMt,
    'vehicles_inside_count' => $vehiclesInsideCount,
    'stock_by_material'     => $stockByMaterial,
    'license_alerts'        => $alerts,
    'total_receivables'     => round($totalReceivables, 2),
    'total_advances_held'   => round($totalAdvancesHeld, 2),
    'pending_cheques_count' => $pendingChequesCount,
    'missed_ptp_count'      => $missedPtpCount,
]);
