<?php
declare(strict_types=1);

require_once __DIR__ . '/../middleware/auth.php';

$user    = requireAuth();
$pdo     = getDB();
$plantId = (int)($user['plant_id'] ?? 0);

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
    jsonResponse(['success' => false, 'error' => 'Method not allowed'], 405);
}
requirePermission($user, 'reports', 'can_view');

if ($plantId <= 0) {
    $stmt = $pdo->prepare('SELECT id FROM plants WHERE business_id = ? ORDER BY id ASC LIMIT 1');
    $stmt->execute([(int)$user['business_id']]);
    $plantId = (int)($stmt->fetchColumn() ?: 0);
}
if ($plantId <= 0) {
    jsonResponse(['success' => false, 'error' => 'No plant configured for user.'], 400);
}

$from = trim((string)($_GET['from'] ?? date('Y-m-01')));
$to   = trim((string)($_GET['to'] ?? date('Y-m-d')));
$fromDt = $from . ' 00:00:00';
$toDt   = $to . ' 23:59:59';

// 1. Revenue & Dispatched Tonnage
$dcStmt = $pdo->prepare('
    SELECT COALESCE(SUM(net_weight_mt), 0) AS total_mt,
           COALESCE(SUM(subtotal), 0) AS subtotal,
           COALESCE(SUM(gst_amount), 0) AS gst_amount,
           COALESCE(SUM(total_amount), 0) AS total_amount
    FROM delivery_challans
    WHERE plant_id = ? AND status != "CANCELLED" AND COALESCE(gross_time, tare_time) BETWEEN ? AND ?
');
$dcStmt->execute([$plantId, $fromDt, $toDt]);
$dcRow = $dcStmt->fetch();

$totalMt       = round((float)($dcRow['total_mt'] ?? 0), 3);
$totalSubtotal = round((float)($dcRow['subtotal'] ?? 0), 2);
$totalGst      = round((float)($dcRow['gst_amount'] ?? 0), 2);
$totalRevenue  = round((float)($dcRow['total_amount'] ?? 0), 2);

// 2. Cost Breakdown
// 2a. Diesel Cost (purchases in period)
$dieselStmt = $pdo->prepare('
    SELECT COALESCE(SUM(total_amount), 0)
    FROM diesel_purchases
    WHERE plant_id = ? AND purchase_date BETWEEN ? AND ?
');
$dieselStmt->execute([$plantId, $from, $to]);
$dieselCost = round((float)$dieselStmt->fetchColumn(), 2);

// 2b. Spare Parts & Wear Maintenance (ISSUE_OUT in period)
$sparesStmt = $pdo->prepare('
    SELECT COALESCE(SUM(total_cost), 0)
    FROM spare_part_txns
    WHERE plant_id = ? AND txn_type = "ISSUE_OUT" AND txn_date BETWEEN ? AND ?
');
$sparesStmt->execute([$plantId, $from, $to]);
$sparesCost = round((float)$sparesStmt->fetchColumn(), 2);

// 2c. Hired Freight
$freightStmt = $pdo->prepare('
    SELECT COALESCE(SUM(net_payable), 0)
    FROM freight_settlements
    WHERE plant_id = ? AND trip_date BETWEEN ? AND ?
');
$freightStmt->execute([$plantId, $from, $to]);
$freightCost = round((float)$freightStmt->fetchColumn(), 2);

// 2d. Payroll & Bhatta (overlapping months)
$fromMonth = substr($from, 0, 7);
$toMonth   = substr($to, 0, 7);
$payStmt = $pdo->prepare('
    SELECT COALESCE(SUM(total_gross), 0)
    FROM payroll_runs
    WHERE plant_id = ? AND payroll_month BETWEEN ? AND ?
');
$payStmt->execute([$plantId, $fromMonth, $toMonth]);
$payrollCost = round((float)$payStmt->fetchColumn(), 2);

// 2e. Mining Royalty Fees
$royaltyCost = 0.0;
try {
    $royStmt = $pdo->prepare('
        SELECT COALESCE(SUM(royalty_amount), 0)
        FROM royalty_passes
        WHERE plant_id = ? AND DATE(issued_at) BETWEEN ? AND ?
    ');
    $royStmt->execute([$plantId, $from, $to]);
    $royaltyCost = round((float)$royStmt->fetchColumn(), 2);
} catch (Throwable $e) {
    $royaltyCost = 0.0;
}

// 2f. Daily Site Petty Cash (excluding double-counted diesel/freight/labour advances)
$pettyStmt = $pdo->prepare('
    SELECT COALESCE(SUM(amount), 0)
    FROM daily_expenses
    WHERE plant_id = ? AND expense_date BETWEEN ? AND ?
      AND category NOT IN ("DIESEL_CASH", "FREIGHT_CASH", "LABOUR_ADVANCE")
');
$pettyStmt->execute([$plantId, $from, $to]);
$pettyCashCost = round((float)$pettyStmt->fetchColumn(), 2);

// 2g. Monthly Fixed/Utility Overheads
$ovhStmt = $pdo->prepare('
    SELECT COALESCE(SUM(amount), 0)
    FROM monthly_overhead_costs
    WHERE plant_id = ? AND cost_month BETWEEN ? AND ?
');
$ovhStmt->execute([$plantId, $fromMonth, $toMonth]);
$overheadCost = round((float)$ovhStmt->fetchColumn(), 2);

$totalOperatingCost = round(
    $dieselCost + $sparesCost + $freightCost + $payrollCost + $royaltyCost + $pettyCashCost + $overheadCost,
    2
);

$avgRealizationPerMt = $totalMt > 0 ? round($totalRevenue / $totalMt, 2) : 0.0;
$totalCostPerMt      = $totalMt > 0 ? round($totalOperatingCost / $totalMt, 2) : 0.0;
$netMarginPerMt      = round($avgRealizationPerMt - $totalCostPerMt, 2);
$netProfit           = round($totalRevenue - $totalOperatingCost, 2);
$profitMarginPct     = $totalRevenue > 0 ? round(($netProfit / $totalRevenue) * 100, 2) : 0.0;

// 3. Daily Trend
$trendStmt = $pdo->prepare('
    SELECT DATE(COALESCE(gross_time, tare_time)) AS dt,
           COALESCE(SUM(net_weight_mt), 0) AS mt,
           COALESCE(SUM(total_amount), 0) AS revenue
    FROM delivery_challans
    WHERE plant_id = ? AND status != "CANCELLED" AND COALESCE(gross_time, tare_time) BETWEEN ? AND ?
    GROUP BY DATE(COALESCE(gross_time, tare_time))
    ORDER BY dt ASC
');
$trendStmt->execute([$plantId, $fromDt, $toDt]);
$dailyTrend = $trendStmt->fetchAll();

// 4. Material-wise Sales & Realization
$matStmt = $pdo->prepare('
    SELECT m.material_name,
           COALESCE(SUM(dc.net_weight_mt), 0) AS dispatched_mt,
           COALESCE(SUM(dc.total_amount), 0) AS total_value
    FROM delivery_challans dc
    INNER JOIN materials m ON m.id = dc.material_id
    WHERE dc.plant_id = ? AND dc.status != "CANCELLED" AND COALESCE(dc.gross_time, dc.tare_time) BETWEEN ? AND ?
    GROUP BY dc.material_id, m.material_name
    ORDER BY total_value DESC
');
$matStmt->execute([$plantId, $fromDt, $toDt]);
$materialPerf = [];
foreach ($matStmt->fetchAll() as $m) {
    $mt  = (float)$m['dispatched_mt'];
    $val = (float)$m['total_value'];
    $materialPerf[] = [
        'material_name' => $m['material_name'],
        'dispatched_mt' => round($mt, 3),
        'share_pct'     => $totalMt > 0 ? round(($mt / $totalMt) * 100, 1) : 0.0,
        'avg_rate_mt'   => $mt > 0 ? round($val / $mt, 2) : 0.0,
        'total_value'   => round($val, 2),
    ];
}

// 5. Top 10 Customers
$custStmt = $pdo->prepare('
    SELECT c.id, c.customer_name, c.photo_path,
           COALESCE(SUM(dc.net_weight_mt), 0) AS dispatched_mt,
           COALESCE(SUM(dc.total_amount), 0) AS total_billed
    FROM delivery_challans dc
    INNER JOIN customers c ON c.id = dc.customer_id
    WHERE dc.plant_id = ? AND dc.status != "CANCELLED" AND COALESCE(dc.gross_time, dc.tare_time) BETWEEN ? AND ?
    GROUP BY c.id, c.customer_name, c.photo_path
    ORDER BY total_billed DESC
    LIMIT 10
');
$custStmt->execute([$plantId, $fromDt, $toDt]);
$topCustomers = $custStmt->fetchAll();

// 6. Inward vs Dispatched Tonnage Variance (+ optional production_shifts)
$inStmt = $pdo->prepare('
    SELECT COALESCE(SUM(net_weight_mt), 0)
    FROM inward_slips
    WHERE plant_id = ? AND status != "CANCELLED" AND COALESCE(tare_time, gross_time) BETWEEN ? AND ?
');
$inStmt->execute([$plantId, $fromDt, $toDt]);
$inwardMt = round((float)$inStmt->fetchColumn(), 3);

$productionMt = null;
$chk = $pdo->query("SHOW TABLES LIKE 'production_shifts'");
if ($chk && $chk->rowCount() > 0) {
    try {
        $psStmt = $pdo->prepare('SELECT COALESCE(SUM(total_output_mt), 0) FROM production_shifts WHERE plant_id = ? AND shift_date BETWEEN ? AND ?');
        $psStmt->execute([$plantId, $from, $to]);
        $productionMt = round((float)$psStmt->fetchColumn(), 3);
    } catch (Throwable $e) {
        $productionMt = null;
    }
}

$costBreakdown = [
    ['key' => 'diesel',   'label' => 'Diesel & Fuel',         'amount' => $dieselCost,    'per_mt' => $totalMt > 0 ? round($dieselCost / $totalMt, 2) : 0],
    ['key' => 'spares',   'label' => 'Spares & Wear Parts',   'amount' => $sparesCost,    'per_mt' => $totalMt > 0 ? round($sparesCost / $totalMt, 2) : 0],
    ['key' => 'freight',  'label' => 'Hired Freight',         'amount' => $freightCost,   'per_mt' => $totalMt > 0 ? round($freightCost / $totalMt, 2) : 0],
    ['key' => 'payroll',  'label' => 'Staff Payroll & Bhatta','amount' => $payrollCost,   'per_mt' => $totalMt > 0 ? round($payrollCost / $totalMt, 2) : 0],
    ['key' => 'royalty',  'label' => 'Mining Royalty',        'amount' => $royaltyCost,   'per_mt' => $totalMt > 0 ? round($royaltyCost / $totalMt, 2) : 0],
    ['key' => 'overhead', 'label' => 'EB Power & Overheads',  'amount' => $overheadCost,  'per_mt' => $totalMt > 0 ? round($overheadCost / $totalMt, 2) : 0],
    ['key' => 'petty',    'label' => 'Site Petty Cash',       'amount' => $pettyCashCost, 'per_mt' => $totalMt > 0 ? round($pettyCashCost / $totalMt, 2) : 0],
];

jsonResponse([
    'success' => true,
    'period'  => ['from' => $from, 'to' => $to],
    'kpis'    => [
        'total_mt'               => $totalMt,
        'inward_mt'              => $inwardMt,
        'production_mt'          => $productionMt,
        'tonnage_variance_mt'    => round($inwardMt - $totalMt, 3),
        'subtotal'               => $totalSubtotal,
        'gst_amount'             => $totalGst,
        'total_revenue'          => $totalRevenue,
        'total_operating_cost'   => $totalOperatingCost,
        'avg_realization_per_mt' => $avgRealizationPerMt,
        'total_cost_per_mt'      => $totalCostPerMt,
        'net_margin_per_mt'      => $netMarginPerMt,
        'net_profit'             => $netProfit,
        'profit_margin_pct'      => $profitMarginPct,
    ],
    'cost_breakdown'       => $costBreakdown,
    'daily_trend'          => $dailyTrend,
    'material_performance' => $materialPerf,
    'top_customers'        => $topCustomers,
]);
