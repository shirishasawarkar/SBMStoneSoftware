<?php
declare(strict_types=1);

require_once __DIR__ . '/../middleware/auth.php';

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'GET') {
    jsonResponse(['success' => false, 'error' => 'Method not allowed'], 405);
}

$user = requirePermission('settings', 'view');
$pdo  = getDB();

$roles = $pdo->query('SELECT id, role_name, description, is_system_role FROM roles ORDER BY id ASC')->fetchAll();
$perms = $pdo->query('
    SELECT role_id, module_name, can_view, can_create, can_edit, can_delete, can_approve
    FROM role_permissions
    ORDER BY role_id ASC, id ASC
')->fetchAll();

$permMap = [];
foreach ($perms as $p) {
    $rid = (int)$p['role_id'];
    $permMap[$rid][] = [
        'module_name' => $p['module_name'],
        'can_view'    => (bool)$p['can_view'],
        'can_create'  => (bool)$p['can_create'],
        'can_edit'    => (bool)$p['can_edit'],
        'can_delete'  => (bool)$p['can_delete'],
        'can_approve' => (bool)$p['can_approve'],
    ];
}

foreach ($roles as &$r) {
    $rid = (int)$r['id'];
    $r['id']             = $rid;
    $r['is_system_role'] = (bool)$r['is_system_role'];
    $r['permissions']    = $permMap[$rid] ?? [];
}

jsonResponse([
    'success' => true,
    'roles'   => $roles,
]);
