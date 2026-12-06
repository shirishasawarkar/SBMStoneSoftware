<?php
declare(strict_types=1);

require_once __DIR__ . '/../middleware/auth.php';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
    jsonResponse(['success' => false, 'error' => 'Method not allowed'], 405);
}

$user = requireOwner();
$pdo  = getDB();

$plantId = (int)($user['plant_id'] ?? 0);
if ($plantId <= 0) {
    $pStmt = $pdo->prepare('SELECT id FROM plants WHERE business_id = ? ORDER BY id ASC LIMIT 1');
    $pStmt->execute([(int)$user['business_id']]);
    $plantId = (int)($pStmt->fetchColumn() ?: 0);
}
if ($plantId <= 0) {
    jsonResponse(['success' => true, 'activities' => []]);
}

$limit  = max(10, min(100, (int)($_GET['limit'] ?? 40)));
$module = strtolower(trim((string)($_GET['module'] ?? '')));

$events = [];

// 1. System Audit Logs
if ($module === '' || $module === 'audit') {
    try {
        $stmt = $pdo->prepare('
            SELECT sal.id, sal.module_name, sal.action_type, sal.summary, sal.reason, sal.created_at,
                   u.full_name AS actor_name
            FROM system_audit_logs sal
            LEFT JOIN users u ON u.id = sal.user_id
            WHERE sal.plant_id = ?
            ORDER BY sal.created_at DESC, sal.id DESC
            LIMIT 30
        ');
        $stmt->execute([$plantId]);
        foreach ($stmt->fetchAll() as $r) {
            $events[] = [
                'id'         => 'sal_' . $r['id'],
                'category'   => strtoupper((string)$r['module_name']),
                'action'     => (string)$r['action_type'],
                'title'      => (string)$r['summary'],
                'detail'     => $r['reason'] ? ('Reason: ' . $r['reason']) : '',
                'actor'      => $r['actor_name'] ?: 'System',
                'created_at' => (string)$r['created_at'],
                'href'       => '/analytics/audit-logs',
                'tone'       => in_array($r['action_type'], ['DELETE', 'CANCEL', 'REJECT'], true) ? 'red' : ($r['action_type'] === 'OVERRIDE' ? 'amber' : 'blue'),
            ];
        }
    } catch (Throwable $e) {
    }
}

// 2. Delivery Challans (Dispatches)
if ($module === '' || $module === 'weighbridge' || $module === 'dispatch') {
    try {
        $stmt = $pdo->prepare('
            SELECT d.id, d.dc_no, d.vehicle_number, d.net_weight_mt, d.total_amount, d.sale_type, d.status,
                   COALESCE(d.gross_time, d.tare_time, d.created_at) AS event_time,
                   c.customer_name, m.material_name, u.full_name AS actor_name
            FROM delivery_challans d
            INNER JOIN customers c ON c.id = d.customer_id
            INNER JOIN materials m ON m.id = d.material_id
            LEFT JOIN users u ON u.id = d.created_by
            WHERE d.plant_id = ?
            ORDER BY d.id DESC
            LIMIT 25
        ');
        $stmt->execute([$plantId]);
        foreach ($stmt->fetchAll() as $r) {
            $net = $r['net_weight_mt'] !== null ? number_format((float)$r['net_weight_mt'], 3) . ' MT' : 'Pending Gross';
            $amt = (float)$r['total_amount'] > 0 ? (' · ₹' . number_format((float)$r['total_amount'], 2)) : '';
            $events[] = [
                'id'         => 'dc_' . $r['id'],
                'category'   => 'DISPATCH',
                'action'     => (string)$r['status'],
                'title'      => "{$r['dc_no']} · {$r['customer_name']} ({$r['material_name']})",
                'detail'     => "Vehicle {$r['vehicle_number']} · {$net} · {$r['sale_type']}{$amt}",
                'actor'      => $r['actor_name'] ?: 'Operator',
                'created_at' => (string)$r['event_time'],
                'href'       => '/operations/weighbridge',
                'tone'       => $r['status'] === 'CANCELLED' ? 'red' : ($r['status'] === 'DISPATCHED' ? 'emerald' : 'amber'),
            ];
        }
    } catch (Throwable $e) {
    }
}

// 3. Raw Material Inward Slips
if ($module === '' || $module === 'weighbridge' || $module === 'inward') {
    try {
        $stmt = $pdo->prepare('
            SELECT i.id, i.slip_no, i.vehicle_number, i.net_weight_mt, i.status,
                   COALESCE(i.tare_time, i.gross_time, i.created_at) AS event_time,
                   s.supplier_name, m.material_name, u.full_name AS actor_name
            FROM inward_slips i
            INNER JOIN suppliers s ON s.id = i.supplier_id
            INNER JOIN materials m ON m.id = i.material_id
            LEFT JOIN users u ON u.id = i.created_by
            WHERE i.plant_id = ?
            ORDER BY i.id DESC
            LIMIT 20
        ');
        $stmt->execute([$plantId]);
        foreach ($stmt->fetchAll() as $r) {
            $net = $r['net_weight_mt'] !== null ? number_format((float)$r['net_weight_mt'], 3) . ' MT' : 'Pending Tare';
            $events[] = [
                'id'         => 'inw_' . $r['id'],
                'category'   => 'INWARD',
                'action'     => (string)$r['status'],
                'title'      => "{$r['slip_no']} · {$r['supplier_name']} ({$r['material_name']})",
                'detail'     => "Vehicle {$r['vehicle_number']} · {$net}",
                'actor'      => $r['actor_name'] ?: 'Operator',
                'created_at' => (string)$r['event_time'],
                'href'       => '/operations/weighbridge',
                'tone'       => $r['status'] === 'CANCELLED' ? 'red' : ($r['status'] === 'COMPLETED' ? 'blue' : 'amber'),
            ];
        }
    } catch (Throwable $e) {
    }
}

// 4. Account Transactions (Payments, Advances, Bills)
if ($module === '' || $module === 'accounts') {
    try {
        $stmt = $pdo->prepare('
            SELECT t.id, t.txn_type, t.voucher_no, t.debit_amount, t.credit_amount, t.payment_mode,
                   t.cheque_status, t.is_cancelled, t.created_at,
                   c.customer_name, u.full_name AS actor_name
            FROM account_transactions t
            INNER JOIN customers c ON c.id = t.customer_id
            LEFT JOIN users u ON u.id = t.created_by
            WHERE t.plant_id = ?
            ORDER BY t.id DESC
            LIMIT 25
        ');
        $stmt->execute([$plantId]);
        foreach ($stmt->fetchAll() as $r) {
            $amt = max((float)$r['debit_amount'], (float)$r['credit_amount']);
            $statusNote = (int)$r['is_cancelled'] === 1 ? ' (CANCELLED)' : ($r['payment_mode'] === 'CHEQUE' ? " ({$r['cheque_status']})" : '');
            $events[] = [
                'id'         => 'acct_' . $r['id'],
                'category'   => 'ACCOUNTS',
                'action'     => (string)$r['txn_type'],
                'title'      => "{$r['voucher_no']} · {$r['customer_name']}{$statusNote}",
                'detail'     => "₹" . number_format($amt, 2) . " via {$r['payment_mode']}",
                'actor'      => $r['actor_name'] ?: 'Accountant',
                'created_at' => (string)$r['created_at'],
                'href'       => '/accounts/dues',
                'tone'       => (int)$r['is_cancelled'] === 1 ? 'red' : ((float)$r['credit_amount'] > 0 ? 'emerald' : 'blue'),
            ];
        }
    } catch (Throwable $e) {
    }
}

// 5. Daily Site Expenses
if ($module === '' || $module === 'cashbook') {
    try {
        $stmt = $pdo->prepare('
            SELECT e.id, e.category, e.paid_to, e.amount, e.payment_mode, e.created_at, u.full_name AS actor_name
            FROM daily_expenses e
            LEFT JOIN users u ON u.id = e.created_by
            WHERE e.plant_id = ?
            ORDER BY e.id DESC
            LIMIT 15
        ');
        $stmt->execute([$plantId]);
        foreach ($stmt->fetchAll() as $r) {
            $events[] = [
                'id'         => 'exp_' . $r['id'],
                'category'   => 'CASHBOOK',
                'action'     => (string)$r['category'],
                'title'      => "Expense: {$r['paid_to']}",
                'detail'     => '₹' . number_format((float)$r['amount'], 2) . " ({$r['payment_mode']})",
                'actor'      => $r['actor_name'] ?: 'Staff',
                'created_at' => (string)$r['created_at'],
                'href'       => '/accounts/cashbook',
                'tone'       => 'amber',
            ];
        }
    } catch (Throwable $e) {
    }
}

// 6. Weighbridge Audit Logs (Overrides / Manual weights / Cancellations)
if ($module === '' || $module === 'weighbridge') {
    try {
        $stmt = $pdo->prepare('
            SELECT w.id, w.entity_type, w.action, w.reason, w.created_at, u.full_name AS actor_name
            FROM weighbridge_audit_logs w
            LEFT JOIN users u ON u.id = w.performed_by
            WHERE w.plant_id = ?
            ORDER BY w.id DESC
            LIMIT 15
        ');
        $stmt->execute([$plantId]);
        foreach ($stmt->fetchAll() as $r) {
            $events[] = [
                'id'         => 'wba_' . $r['id'],
                'category'   => 'WB AUDIT',
                'action'     => (string)$r['action'],
                'title'      => "{$r['entity_type']} · {$r['action']}",
                'detail'     => (string)($r['reason'] ?? 'Weighbridge audit event'),
                'actor'      => $r['actor_name'] ?: 'Operator',
                'created_at' => (string)$r['created_at'],
                'href'       => '/operations/weighbridge',
                'tone'       => 'red',
            ];
        }
    } catch (Throwable $e) {
    }
}

usort($events, static function (array $a, array $b): int {
    return strcmp($b['created_at'], $a['created_at']);
});

$events = array_slice($events, 0, $limit);

jsonResponse([
    'success'    => true,
    'activities' => $events,
    'total'      => count($events),
]);
