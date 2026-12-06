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

$module = trim((string)($_GET['module'] ?? ''));
$action = strtoupper(trim((string)($_GET['action_type'] ?? '')));
$userId = (int)($_GET['user_id'] ?? 0);
$from   = trim((string)($_GET['from'] ?? date('Y-m-d', strtotime('-30 days'))));
$to     = trim((string)($_GET['to'] ?? date('Y-m-d')));
$search = trim((string)($_GET['q'] ?? ''));
$export = trim((string)($_GET['export'] ?? ''));

$where  = ['sal.plant_id = ?', 'sal.created_at BETWEEN ? AND ?'];
$params = [$plantId, $from . ' 00:00:00', $to . ' 23:59:59'];

if ($module !== '') {
    $where[]  = 'sal.module_name = ?';
    $params[] = $module;
}
if ($action !== '') {
    $where[]  = 'sal.action_type = ?';
    $params[] = $action;
}
if ($userId > 0) {
    $where[]  = 'sal.user_id = ?';
    $params[] = $userId;
}
if ($search !== '') {
    $where[]  = '(sal.summary LIKE ? OR sal.reason LIKE ? OR sal.entity_table LIKE ?)';
    $like     = '%' . $search . '%';
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
}

$sql = '
    SELECT sal.id, sal.module_name, sal.entity_table, sal.entity_id, sal.action_type,
           sal.summary, sal.old_values, sal.new_values, sal.reason, sal.ip_address,
           sal.user_id, sal.created_at,
           u.full_name AS user_name, r.role_name
    FROM system_audit_logs sal
    INNER JOIN users u ON u.id = sal.user_id
    LEFT JOIN roles r ON r.id = u.role_id
    WHERE ' . implode(' AND ', $where) . '
    ORDER BY sal.created_at DESC, sal.id DESC
    LIMIT 300
';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();

if ($export === 'csv') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="sbm_audit_logs_' . date('Ymd_His') . '.csv"');
    $out = fopen('php://output', 'w');
    fputcsv($out, ['ID', 'Timestamp', 'User', 'Role', 'Module', 'Action', 'Table', 'Entity ID', 'Summary', 'Reason', 'IP']);
    foreach ($rows as $r) {
        fputcsv($out, [
            $r['id'], $r['created_at'], $r['user_name'], $r['role_name'],
            $r['module_name'], $r['action_type'], $r['entity_table'], $r['entity_id'],
            $r['summary'], $r['reason'], $r['ip_address']
        ]);
    }
    fclose($out);
    exit;
}

jsonResponse(['success' => true, 'logs' => $rows]);
