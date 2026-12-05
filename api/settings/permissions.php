<?php
declare(strict_types=1);

require_once __DIR__ . '/../middleware/auth.php';

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    jsonResponse(['success' => false, 'error' => 'Method not allowed'], 405);
}

$user  = requireOwner();
$pdo   = getDB();
$input = getJsonInput();

$roleId      = (int)($input['role_id'] ?? 0);
$permissions = is_array($input['permissions'] ?? null) ? $input['permissions'] : [];

if ($roleId <= 0 || count($permissions) === 0) {
    jsonResponse(['success' => false, 'error' => 'role_id and permissions array are required.'], 422);
}

if ($roleId === 1) {
    jsonResponse(['success' => false, 'error' => 'Super Admin (Owner) permissions cannot be restricted.'], 422);
}

$allowedModules = ['weighbridge', 'dispatch', 'production', 'inventory', 'invoicing', 'accounts', 'diesel_spares', 'reports', 'settings'];

try {
    $pdo->beginTransaction();

    $upsert = $pdo->prepare('
        INSERT INTO role_permissions (role_id, module_name, can_view, can_create, can_edit, can_delete, can_approve)
        VALUES (?, ?, ?, ?, ?, ?, ?)
        ON DUPLICATE KEY UPDATE
            can_view    = VALUES(can_view),
            can_create  = VALUES(can_create),
            can_edit    = VALUES(can_edit),
            can_delete  = VALUES(can_delete),
            can_approve = VALUES(can_approve)
    ');

    foreach ($permissions as $p) {
        $mod = (string)($p['module_name'] ?? '');
        if (!in_array($mod, $allowedModules, true)) {
            continue;
        }
        $upsert->execute([
            $roleId,
            $mod,
            !empty($p['can_view']) ? 1 : 0,
            !empty($p['can_create']) ? 1 : 0,
            !empty($p['can_edit']) ? 1 : 0,
            !empty($p['can_delete']) ? 1 : 0,
            !empty($p['can_approve']) ? 1 : 0,
        ]);
    }

    $pdo->commit();
    jsonResponse(['success' => true, 'message' => 'Role permissions updated successfully.']);
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    jsonResponse(['success' => false, 'error' => 'Failed to update permissions: ' . $e->getMessage()], 500);
}
