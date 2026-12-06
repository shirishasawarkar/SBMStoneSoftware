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
    $bridgedRoleId   = $_SESSION['bridged_role_id'] ?? null;
    $bridgedName     = $_SESSION['bridged_name'] ?? null;
    $bridgedEmail    = $_SESSION['bridged_email'] ?? null;
    $bridgedRoleCode = $_SESSION['bridged_role_code'] ?? null;

    if (!empty($_COOKIE['sbm_stone_session'])) {
        $stoneSid = (string) $_COOKIE['sbm_stone_session'];
        if (preg_match('/^[a-zA-Z0-9,-]{16,128}$/', $stoneSid) === 1) {
            $savePath = rtrim((string) (session_save_path() ?: sys_get_temp_dir()), '/\\');
            $sessFile = $savePath . DIRECTORY_SEPARATOR . 'sess_' . $stoneSid;
            if (is_file($sessFile) && is_readable($sessFile)) {
                $rawSess = (string) @file_get_contents($sessFile);
                if (preg_match('/(?:^|[;|])user_id\|i:(\d+);/', $rawSess, $m) === 1 && (int) $m[1] > 0) {
                    $stoneUserId = (int) $m[1];
                    if (empty($_SESSION['user_id']) || (int)($_SESSION['stone_user_id'] ?? 0) !== $stoneUserId) {
                        $_SESSION['stone_user_id'] = $stoneUserId;
                        $pdoBridge = getDB();
                        try {
                            $stUser = $pdoBridge->prepare('
                                SELECT u.full_name, u.email, r.code AS role_code
                                FROM sbm_stone.users u
                                LEFT JOIN sbm_stone.user_company_roles ucr ON ucr.user_id = u.id
                                LEFT JOIN sbm_stone.roles r ON r.id = ucr.role_id
                                WHERE u.id = ?
                                ORDER BY ucr.id ASC
                                LIMIT 1
                            ');
                            $stUser->execute([$stoneUserId]);
                            $sRow = $stUser->fetch();
                            if ($sRow) {
                                $bridgedName = $sRow['full_name'] ?: null;
                                $bridgedEmail = $sRow['email'] ?: null;
                                $bridgedRoleCode = strtoupper((string) ($sRow['role_code'] ?? 'OWNER'));
                                $roleMap = [
                                    'OWNER'                => 1,
                                    'PLANT_MANAGER'        => 2,
                                    'WEIGHBRIDGE_OPERATOR' => 3,
                                    'ACCOUNTANT'           => 4,
                                    'HR_ADMIN'             => 5,
                                    'VIEWER'               => 5,
                                ];
                                $bridgedRoleId = $roleMap[$bridgedRoleCode] ?? 1;

                                $_SESSION['bridged_role_id']   = $bridgedRoleId;
                                $_SESSION['bridged_role_code'] = $bridgedRoleCode;
                                $_SESSION['bridged_name']      = $bridgedName;
                                $_SESSION['bridged_email']     = $bridgedEmail;

                                $uMatch = $pdoBridge->prepare('SELECT id FROM users WHERE is_active = 1 AND role_id = ? ORDER BY id ASC LIMIT 1');
                                $uMatch->execute([$bridgedRoleId]);
                                $matchedId = $uMatch->fetchColumn();
                                if ($matchedId) {
                                    $_SESSION['user_id'] = (int) $matchedId;
                                }
                            }
                        } catch (Throwable $e) {
                        }

                        if (empty($_SESSION['user_id'])) {
                            $uRow = $pdoBridge->query('SELECT id FROM users WHERE is_active = 1 ORDER BY role_id ASC, id ASC LIMIT 1')->fetch();
                            if ($uRow) {
                                $_SESSION['user_id'] = (int) $uRow['id'];
                            }
                        }
                    }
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

    if ($bridgedRoleId !== null) {
        $user['role_id'] = $bridgedRoleId;
        if ($bridgedName) {
            $user['full_name'] = $bridgedName;
        }
        if ($bridgedEmail) {
            $user['email'] = $bridgedEmail;
        }
        $rStmt = $pdo->prepare('SELECT role_name FROM roles WHERE id = ? LIMIT 1');
        $rStmt->execute([$bridgedRoleId]);
        $rName = $rStmt->fetchColumn();
        if ($rName) {
            $user['role_name'] = $rName;
        }
        if ($bridgedRoleCode === 'VIEWER') {
            $user['role_name'] = 'Read-Only Viewer';
        } elseif ($bridgedRoleCode === 'HR_ADMIN') {
            $user['role_name'] = 'HR & Compliance';
        }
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
        if (empty($row['module_name'])) {
            continue;
        }
        $isViewer = ($bridgedRoleCode === 'VIEWER');
        $permissions[$row['module_name']] = [
            'view'    => (bool)$row['can_view'],
            'create'  => $isViewer ? false : (bool)$row['can_create'],
            'edit'    => $isViewer ? false : (bool)$row['can_edit'],
            'delete'  => $isViewer ? false : (bool)$row['can_delete'],
            'approve' => $isViewer ? false : (bool)$row['can_approve'],
        ];
    }

    $user['permissions'] = $permissions;
    $user['role_code']   = $bridgedRoleCode ?? ((int)$user['role_id'] === 1 ? 'OWNER' : 'STAFF');
    return $user;
}

/**
 * Require a specific module & action permission.
 * Supports both legacy requirePermission('module', 'view') and newer
 * requirePermission($user, 'module', 'can_view') call styles.
 */
function requirePermission(string|array $moduleOrUser, string $actionOrModule, ?string $maybeAction = null): array
{
    if (is_array($moduleOrUser)) {
        $user = $moduleOrUser;
        $module = $actionOrModule;
        $action = $maybeAction ?? 'view';
    } else {
        $user = requireAuth();
        $module = $moduleOrUser;
        $action = $actionOrModule;
    }

    if (str_starts_with($action, 'can_')) {
        $action = substr($action, 4);
    }

    if ((int)($user['role_id'] ?? 0) === 1 && ($user['role_code'] ?? 'OWNER') === 'OWNER') {
        return $user; // Super Admin (Owner)
    }

    if ($module === 'masters' && $action === 'view') {
        foreach (['weighbridge', 'dispatch', 'production', 'inventory', 'invoicing', 'accounts', 'diesel_spares', 'settings'] as $opMod) {
            if (!empty($user['permissions'][$opMod]['view'])) {
                return $user;
            }
        }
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
    if ((int)$user['role_id'] !== 1 || ($user['role_code'] ?? 'OWNER') !== 'OWNER') {
        jsonResponse([
            'success' => false,
            'error'   => 'Forbidden: Only Super Admin (Owner) can perform this action.',
        ], 403);
    }
    return $user;
}
