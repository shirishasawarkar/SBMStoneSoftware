<?php

declare(strict_types=1);

namespace App\Repositories;

/**
 * Manages company-scoped user listings, role assignments, and plant access (never exposes password_hash).
 */
final class UserAdminRepository extends BaseRepository
{
    /** @return list<array<string, mixed>> */
    public function listByCompany(int $companyId): array
    {
        $stmt = $this->pdo()->prepare(
            'SELECT u.id, u.email, u.phone, u.full_name, u.is_super_admin, u.is_active AS user_active,
                    u.last_login_at, ucr.id AS ucr_id, ucr.role_id, r.code AS role_code, r.name AS role_name,
                    ucr.all_plants, ucr.is_active AS membership_active
             FROM user_company_roles ucr
             INNER JOIN users u ON u.id = ucr.user_id
             INNER JOIN roles r ON r.id = ucr.role_id
             WHERE ucr.company_id = :company_id
             ORDER BY u.id ASC'
        );
        $stmt->execute([':company_id' => $companyId]);
        $rows = $stmt->fetchAll();

        foreach ($rows as &$row) {
            $row['plant_ids'] = $this->getAssignedPlantIds((int) $row['ucr_id']);
        }
        return $rows;
    }

    /** @return array<string, mixed>|null */
    public function findCompanyUser(int $userId, int $companyId): ?array
    {
        $stmt = $this->pdo()->prepare(
            'SELECT u.id, u.email, u.phone, u.full_name, u.is_super_admin, u.is_active,
                    ucr.id AS ucr_id, ucr.role_id, r.code AS role_code, ucr.all_plants, ucr.is_active AS membership_active
             FROM user_company_roles ucr
             INNER JOIN users u ON u.id = ucr.user_id
             INNER JOIN roles r ON r.id = ucr.role_id
             WHERE ucr.user_id = :user_id AND ucr.company_id = :company_id
             LIMIT 1'
        );
        $stmt->execute([':user_id' => $userId, ':company_id' => $companyId]);
        $row = $stmt->fetch();
        if ($row === false) {
            return null;
        }
        $row['plant_ids'] = $this->getAssignedPlantIds((int) $row['ucr_id']);
        return $row;
    }

    /** @return list<int> */
    public function getAssignedPlantIds(int $ucrId): array
    {
        $stmt = $this->pdo()->prepare('SELECT plant_id FROM user_plant_access WHERE user_company_role_id = :id');
        $stmt->execute([':id' => $ucrId]);
        return array_map(static fn(mixed $v): int => (int) $v, $stmt->fetchAll(\PDO::FETCH_COLUMN));
    }

    /** @return list<array<string, mixed>> */
    public function listRoles(int $companyId): array
    {
        $stmt = $this->pdo()->prepare(
            'SELECT r.id, r.company_id, r.code, r.name, r.description, r.is_system
             FROM roles r
             WHERE r.company_id IS NULL OR r.company_id = :company_id
             ORDER BY r.id ASC'
        );
        $stmt->execute([':company_id' => $companyId]);
        $roles = $stmt->fetchAll();

        foreach ($roles as &$role) {
            $pStmt = $this->pdo()->prepare(
                'SELECT p.code FROM role_permissions rp INNER JOIN permissions p ON p.id = rp.permission_id WHERE rp.role_id = :rid ORDER BY p.code'
            );
            $pStmt->execute([':rid' => (int) $role['id']]);
            $role['permissions'] = $pStmt->fetchAll(\PDO::FETCH_COLUMN);
        }
        return $roles;
    }

    /** @return list<array<string, mixed>> */
    public function listAllPermissions(): array
    {
        return $this->pdo()->query('SELECT id, code, module, description FROM permissions ORDER BY module, code')->fetchAll();
    }

    public function roleExistsForCompany(int $roleId, int $companyId): bool
    {
        $stmt = $this->pdo()->prepare(
            'SELECT id FROM roles WHERE id = :id AND (company_id IS NULL OR company_id = :cid) LIMIT 1'
        );
        $stmt->execute([':id' => $roleId, ':cid' => $companyId]);
        return $stmt->fetchColumn() !== false;
    }

    /** @param list<int> $plantIds */
    public function allPlantsBelongToCompany(array $plantIds, int $companyId): bool
    {
        if ($plantIds === []) {
            return true;
        }
        $placeholders = implode(',', array_fill(0, count($plantIds), '?'));
        $stmt = $this->pdo()->prepare(
            "SELECT COUNT(*) FROM plants WHERE company_id = ? AND id IN ({$placeholders})"
        );
        $stmt->execute(array_merge([$companyId], $plantIds));
        return (int) $stmt->fetchColumn() === count($plantIds);
    }

    /** @return array<string, mixed>|null */
    public function findRole(int $roleId, int $companyId): ?array
    {
        $roles = $this->listRoles($companyId);
        foreach ($roles as $r) {
            if ((int) $r['id'] === $roleId) {
                return $r;
            }
        }
        return null;
    }

    /** @param list<string> $codes */
    public function syncRolePermissions(int $roleId, array $codes): void
    {
        $pdo = $this->pdo();
        $pdo->prepare('DELETE FROM role_permissions WHERE role_id = :rid')->execute([':rid' => $roleId]);
        if ($codes === []) {
            return;
        }
        $placeholders = implode(',', array_fill(0, count($codes), '?'));
        $pStmt = $pdo->prepare("SELECT id FROM permissions WHERE code IN ({$placeholders})");
        $pStmt->execute(array_values($codes));
        $permIds = $pStmt->fetchAll(\PDO::FETCH_COLUMN);

        $ins = $pdo->prepare('INSERT IGNORE INTO role_permissions (role_id, permission_id) VALUES (:rid, :pid)');
        foreach ($permIds as $pid) {
            $ins->execute([':rid' => $roleId, ':pid' => (int) $pid]);
        }
    }
}
