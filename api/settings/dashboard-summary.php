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
$unbilledChallansCount = 0;
$unbilledChallansValue = 0.0;
$monthInvoicedTotal = 0.0;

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

        $ubStmt = $pdo->prepare("SELECT COUNT(*), COALESCE(SUM(total_amount), 0) FROM delivery_challans WHERE plant_id = ? AND status = 'DISPATCHED' AND invoice_id IS NULL");
        $ubStmt->execute([$plantId]);
        $ubRow = $ubStmt->fetch(PDO::FETCH_NUM);
        $unbilledChallansCount = (int)($ubRow[0] ?? 0);
        $unbilledChallansValue = round((float)($ubRow[1] ?? 0), 2);

        $miStmt = $pdo->prepare("SELECT COALESCE(SUM(grand_total), 0) FROM gst_invoices WHERE plant_id = ? AND status = 'ISSUED' AND DATE_FORMAT(invoice_date, '%Y-%m') = DATE_FORMAT(CURDATE(), '%Y-%m')");
        $miStmt->execute([$plantId]);
        $monthInvoicedTotal = round((float)$miStmt->fetchColumn(), 2);

        $rpStmt = $pdo->prepare("SELECT permit_no, valid_until, approved_qty_mt, used_qty_mt FROM royalty_permits WHERE plant_id = ? AND status != 'EXPIRED'");
        $rpStmt->execute([$plantId]);
        $todayRp = new DateTimeImmutable('today');
        foreach ($rpStmt->fetchAll() as $rp) {
            $approved = (float)$rp['approved_qty_mt'];
            $remaining = max(0.0, $approved - (float)$rp['used_qty_mt']);
            $exp = DateTimeImmutable::createFromFormat('Y-m-d', $rp['valid_until']);
            $daysLeft = $exp ? (int)$todayRp->diff($exp)->format('%r%a') : 999;
            $isLowQuota = ($approved > 0 && ($remaining / $approved) < 0.10);
            if ($daysLeft <= 15 || $isLowQuota) {
                $alerts[] = [
                    'title'     => "Royalty Permit {$rp['permit_no']}" . ($isLowQuota ? ' (Low Quota)' : ''),
                    'expiry'    => $rp['valid_until'],
                    'days_left' => $daysLeft,
                    'severity'  => ($daysLeft < 0 || $remaining <= 0) ? 'expired' : 'critical',
                ];
            }
        }
    } catch (Throwable $e) {
    }
}

$liveDieselLiters   = 0.0;
$fuelAnomalyCount   = 0;
$lowSpareStockCount = 0;
$pendingApprovalsCount = 0;
$monthNetMarginPerMt = 0.0;

if ($plant) {
    $plantId = (int)$plant['id'];
    try {
        $openingDiesel = (float)($plant['diesel_opening_liters'] ?? 0);
        $dpStmt = $pdo->prepare('SELECT COALESCE(SUM(liters_added), 0) FROM diesel_purchases WHERE plant_id = ?');
        $dpStmt->execute([$plantId]);
        $diStmt = $pdo->prepare('SELECT COALESCE(SUM(liters_issued), 0) FROM diesel_issues WHERE plant_id = ?');
        $diStmt->execute([$plantId]);
        $liveDieselLiters = round($openingDiesel + (float)$dpStmt->fetchColumn() - (float)$diStmt->fetchColumn(), 2);

        $faStmt = $pdo->prepare('SELECT COUNT(*) FROM diesel_issues WHERE plant_id = ? AND is_anomaly = 1 AND issue_date >= DATE_SUB(NOW(), INTERVAL 30 DAY)');
        $faStmt->execute([$plantId]);
        $fuelAnomalyCount = (int)$faStmt->fetchColumn();

        $lsStmt = $pdo->prepare('SELECT COUNT(*) FROM spare_parts WHERE plant_id = ? AND is_active = 1 AND current_qty <= reorder_level');
        $lsStmt->execute([$plantId]);
        $lowSpareStockCount = (int)$lsStmt->fetchColumn();

        $paStmt = $pdo->prepare('SELECT COUNT(*) FROM approval_requests WHERE plant_id = ? AND status = "PENDING"');
        $paStmt->execute([$plantId]);
        $pendingApprovalsCount = (int)$paStmt->fetchColumn();

        $mDcStmt = $pdo->prepare('SELECT COALESCE(SUM(net_weight_mt), 0) AS mt, COALESCE(SUM(total_amount), 0) AS rev FROM delivery_challans WHERE plant_id = ? AND status != "CANCELLED" AND DATE_FORMAT(COALESCE(gross_time, tare_time, created_at), "%Y-%m") = DATE_FORMAT(CURDATE(), "%Y-%m")');
        $mDcStmt->execute([$plantId]);
        $mDc = $mDcStmt->fetch();
        $mMt = (float)($mDc['mt'] ?? 0);
        $mRev = (float)($mDc['rev'] ?? 0);
        if ($mMt > 0) {
            $monthNetMarginPerMt = round($mRev / $mMt, 2);
        }

        $wrStmt = $pdo->prepare('
            SELECT sp.part_name, spt.next_replacement_date, DATEDIFF(spt.next_replacement_date, CURDATE()) AS days_left
            FROM spare_part_txns spt
            INNER JOIN spare_parts sp ON sp.id = spt.part_id
            WHERE spt.plant_id = ? AND spt.txn_type = "ISSUE_OUT"
              AND spt.next_replacement_date IS NOT NULL
              AND spt.next_replacement_date <= DATE_ADD(CURDATE(), INTERVAL 15 DAY)
            ORDER BY spt.next_replacement_date ASC
            LIMIT 10
        ');
        $wrStmt->execute([$plantId]);
        foreach ($wrStmt->fetchAll() as $wr) {
            $dLeft = (int)$wr['days_left'];
            $alerts[] = [
                'title'     => 'Wear Part Due: ' . $wr['part_name'],
                'expiry'    => $wr['next_replacement_date'],
                'days_left' => $dLeft,
                'severity'  => $dLeft < 0 ? 'expired' : ($dLeft <= 5 ? 'critical' : 'warning'),
            ];
        }
    } catch (Throwable $e) {
    }
}

$todayProductionMt = 0.0;
$avgYield7dPct = 0.0;
$todayDowntimeMins = 0;
$lowStockMaterials = [];

if ($plant) {
    $plantId = (int)$plant['id'];
    try {
        $tpStmt = $pdo->prepare("SELECT COALESCE(SUM(total_output_mt), 0) FROM production_shifts WHERE plant_id = ? AND shift_date = CURDATE() AND status = 'POSTED'");
        $tpStmt->execute([$plantId]);
        $todayProductionMt = round((float)$tpStmt->fetchColumn(), 3);

        $ayStmt = $pdo->prepare("SELECT COALESCE(AVG(yield_percentage), 0) FROM production_shifts WHERE plant_id = ? AND shift_date >= DATE_SUB(CURDATE(), INTERVAL 7 DAY) AND status = 'POSTED'");
        $ayStmt->execute([$plantId]);
        $avgYield7dPct = round((float)$ayStmt->fetchColumn(), 2);

        $dtStmt = $pdo->prepare("SELECT COALESCE(SUM(duration_mins), 0) FROM machine_downtime_logs WHERE plant_id = ? AND downtime_date = CURDATE()");
        $dtStmt->execute([$plantId]);
        $todayDowntimeMins = (int)$dtStmt->fetchColumn();

        $lsStmt = $pdo->prepare("
            SELECT m.id, m.material_name AS name, m.material_name, m.primary_unit AS unit,
                   (m.opening_stock + COALESCE(SUM(sl.qty_in), 0) - COALESCE(SUM(sl.qty_out), 0)) AS closing_stock_mt
            FROM materials m
            LEFT JOIN stock_ledger sl ON sl.material_id = m.id AND sl.plant_id = m.plant_id
            WHERE m.plant_id = ? AND m.is_active = 1
            GROUP BY m.id
            HAVING closing_stock_mt < 50
            ORDER BY closing_stock_mt ASC
        ");
        $lsStmt->execute([$plantId]);
        $lowStockMaterials = $lsStmt->fetchAll();
    } catch (Throwable $e) {
    }
}

$isOwner = ((int)$user['role_id'] === 1 && ($user['role_code'] ?? 'OWNER') === 'OWNER');
$canView = static function (string $module) use ($user, $isOwner): bool {
    if ($isOwner) {
        return true;
    }
    return !empty($user['permissions'][$module]['view']);
};

$canFinance    = $canView('accounts') || $canView('invoicing');
$canWeigh      = $canView('weighbridge') || $canView('dispatch');
$canInventory  = $canView('inventory') || $canView('production');
$canDiesel     = $canView('diesel_spares');
$canCompliance = $isOwner || $canView('settings') || $canView('reports');

jsonResponse([
    'success'                 => true,
    'viewer'                  => [
        'id'          => (int)$user['id'],
        'full_name'   => $user['full_name'],
        'role_id'     => (int)$user['role_id'],
        'role_name'   => $user['role_name'],
        'role_code'   => $user['role_code'] ?? ($isOwner ? 'OWNER' : 'STAFF'),
        'is_owner'    => $isOwner,
        'permissions' => $user['permissions'] ?? [],
    ],
    'business'                => $business,
    'plant'                   => $plant,
    'materials_count'         => $canInventory ? $materialsCount : 0,
    'machines_count'          => ($isOwner || $canView('production') || $canView('settings')) ? $machinesCount : 0,
    'staff_count'             => ($isOwner || $canView('settings')) ? $staffCount : 0,
    'customers_count'         => ($isOwner || $canFinance || $canWeigh) ? $customersCount : 0,
    'vehicles_count'          => ($isOwner || $canWeigh || $canDiesel) ? $vehiclesCount : 0,
    'suppliers_count'         => ($isOwner || $canWeigh || $canInventory) ? $suppliersCount : 0,
    'today_inward_mt'         => $canWeigh ? $todayInwardMt : 0.0,
    'today_dispatched_mt'     => $canWeigh ? $todayDispatchedMt : 0.0,
    'vehicles_inside_count'   => $canWeigh ? $vehiclesInsideCount : 0,
    'stock_by_material'       => $canInventory ? $stockByMaterial : [],
    'license_alerts'          => $canCompliance ? $alerts : [],
    'total_receivables'       => $canFinance ? round($totalReceivables, 2) : 0.0,
    'total_advances_held'     => $canFinance ? round($totalAdvancesHeld, 2) : 0.0,
    'pending_cheques_count'   => $canFinance ? $pendingChequesCount : 0,
    'missed_ptp_count'        => $canFinance ? $missedPtpCount : 0,
    'unbilled_challans_count' => $canFinance ? $unbilledChallansCount : 0,
    'unbilled_challans_value' => $canFinance ? $unbilledChallansValue : 0.0,
    'month_invoiced_total'    => $canFinance ? $monthInvoicedTotal : 0.0,
    'live_diesel_liters'      => $canDiesel ? $liveDieselLiters : 0.0,
    'fuel_anomaly_count'      => $canDiesel ? $fuelAnomalyCount : 0,
    'low_spare_stock_count'   => $canDiesel ? $lowSpareStockCount : 0,
    'pending_approvals_count' => $isOwner ? $pendingApprovalsCount : 0,
    'month_net_margin_per_mt' => $isOwner ? $monthNetMarginPerMt : 0.0,
    'today_production_mt'     => $canInventory ? $todayProductionMt : 0.0,
    'avg_yield_7d_pct'        => $canInventory ? $avgYield7dPct : 0.0,
    'today_downtime_mins'     => $canInventory ? $todayDowntimeMins : 0,
    'low_stock_materials'     => $canInventory ? $lowStockMaterials : [],
]);
