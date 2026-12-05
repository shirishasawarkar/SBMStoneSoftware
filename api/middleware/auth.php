<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/cors.php';
require_once __DIR__ . '/../config/db.php';

/**
 * Require an authenticated user session.
 * Returns the authenticated user row + role_name + permissions map.
 */
function requireAuth(): array
{
    if (empty($_SESSION['user_id']) && !empty($_COOKIE['sbm_stone_session'])) {
        $stoneSid = (string) $_COOKIE['sbm_stone_session'];
        if (preg_match('/^[a-zA-Z0-9,-]{16,128}$/', $stoneSid) === 1) {
            session_write_close();
            session_name('sbm_stone_session');
            session_id($stoneSid);
            session_start();
            $stoneUid = $_SESSION['user_id'] ?? null;
            session_write_close();

            // Restore default session and bind active crusher owner if sbm_stone session was valid
            session_name('PHPSESSID');
            session_start();
            if (!empty($stoneUid)) {
                $pdoBridge = getDB();
                $uRow = $pdoBridge->query('SELECT id FROM users WHERE is_active = 1 ORDER BY role_id ASC, id ASC LIMIT 1')->fetch();
                if ($uRow) {
                    $_SESSION['user_id'] = (int) $uRow['id'];
                }
            }
        }
    }

    if (empty($_SESSION['user_id'])) {
        jsonResponse(['success' => false, 'error' => 'Unauthorized. Please log in.'], 401);
    }

    $pdo = getDB();
    $stmt = $pdo->prepare('
        SELECT u.id, u.business_id, u.plant_id, u.role_id, u.full_name, u.mobile, u.email, u.is_active,
               r.role_name, b.onboarding_step, b.onboarding_completed, b.legal_name, b.trade_name
        FROM users u
        INNER JOIN roles r ON r.id = u.role_id
        INNER JOIN businesses b ON b.id = u.business_id
        WHERE u.id = ? AND u.is_active = 1
        LIMIT 1
    ');
    $stmt->execute([(int)$_SESSION['user_id']]);
    $user = $stmt->fetch();

    if (!$user) {
        session_destroy();
        jsonResponse(['success' => false, 'error' => 'Session expired or user inactive.'], 401);
    }

    // Load role permissions
    $permStmt = $pdo->prepare('
        SELECT module_name, can_view, can_create, can_edit, can_delete, can_approve
        FROM role_permissions
        WHERE role_id = ?
    ');
    $permStmt->execute([(int)$user['role_id']]);
    $permissions = [];
    foreach ($permStmt->fetchAll() as $row) {
        $permissions[$row['module_name']] = [
            'view'    => (bool)$row['can_view'],
            'create'  => (bool)$row['can_create'],
            'edit'    => (bool)$row['can_edit'],
            'delete'  => (bool)$row['can_delete'],
            'approve' => (bool)$row['can_approve'],
        ];
    }

    $user['permissions'] = $permissions;
    return $user;
}

/**
 * Require a specific module & action permission.
 * $action must be one of: 'view', 'create', 'edit', 'delete', 'approve'
 */
function requirePermission(string $module, string $action): array
{
    $user = requireAuth();

    if ((int)$user['role_id'] === 1) {
        return $user; // Super Admin (Owner)
    }

    $allowed = $user['permissions'][$module][$action] ?? false;
    if (!$allowed) {
        jsonResponse([
            'success' => false,
            'error'   => "Forbidden: You do not have '{$action}' permission for '{$module}'.",
        ], 403);
    }

    return $user;
}

/**
 * Require Super Admin (Owner) role.
 */
function requireOwner(): array
{
    $user = requireAuth();
    if ((int)$user['role_id'] !== 1) {
        jsonResponse([
            'success' => false,
            'error'   => 'Forbidden: Only Super Admin (Owner) can perform this action.',
        ], 403);
    }
    return $user;
}
