<?php

declare(strict_types=1);

namespace App\Repositories;

/**
 * Resolves company memberships, plant access lists, and role permissions.
 */
final class RbacRepository extends BaseRepository
{
    /**
     * Returns companies accessible to the user, including permitted plants inside each company.
     *
     * @return list<array<string, mixed>>
     */
    public function getAccessibleCompanies(int $userId, bool $isSuperAdmin): array
    {
        if ($isSuperAdmin) {
            $companies = $this->pdo()->query(
                "SELECT id, code, legal_name, trade_name, base_currency, tenant_status, is_active,
                        'SUPER_ADMIN' AS role_code, 'Super Admin' AS role_name, 1 AS all_plants, 0 AS ucr_id
                 FROM companies
                 WHERE is_active = 1
                 ORDER BY id ASC"
            )->fetchAll();
        } else {
            $stmt = $this->pdo()->prepare(
                'SELECT c.id, c.code, c.legal_name, c.trade_name, c.base_currency, c.tenant_status, c.is_active,
                        r.code AS role_code, r.name AS role_name, ucr.all_plants, ucr.id AS ucr_id
                 FROM user_company_roles ucr
                 INNER JOIN companies c ON c.id = ucr.company_id
                 INNER JOIN roles r ON r.id = ucr.role_id
                 WHERE ucr.user_id = :user_id
                   AND ucr.is_active = 1
                   AND c.is_active = 1
                 ORDER BY c.id ASC'
            );
            $stmt->execute([':user_id' => $userId]);
            $companies = $stmt->fetchAll();
        }

        foreach ($companies as &$company) {
            $company['plants'] = $this->getAccessiblePlantsForCompany(
                (int) $company['id'],
                $isSuperAdmin || ((int) $company['all_plants'] === 1),
                (int) $company['ucr_id']
            );
        }

        return $companies;
    }

    /**
     * Resolves a user's membership and permissions for a specific company.
     *
     * @return array<string, mixed>|null
     */
    public function resolveCompanyScope(int $userId, int $companyId, bool $isSuperAdmin): ?array
    {
        if ($isSuperAdmin) {
            $stmt = $this->pdo()->prepare(
                'SELECT id, code, trade_name, tenant_status, is_active
                 FROM companies
                 WHERE id = :id AND is_active = 1
                 LIMIT 1'
            );
            $stmt->execute([':id' => $companyId]);
            $company = $stmt->fetch();
            if ($company === false) {
                return null;
            }

            $plants = $this->getAccessiblePlantsForCompany($companyId, true, 0);
            return [
                'company' => $company,
                'role_id' => 1,
                'role_code' => 'SUPER_ADMIN',
                'all_plants' => true,
                'allowed_plant_ids' => array_map(static fn(array $p): int => (int) $p['id'], $plants),
                'permissions' => $this->getAllPermissionCodes(),
            ];
        }

        $stmt = $this->pdo()->prepare(
            'SELECT ucr.id AS ucr_id, ucr.role_id, ucr.all_plants, r.code AS role_code,
                    c.id AS company_id, c.code, c.trade_name, c.tenant_status, c.is_active
             FROM user_company_roles ucr
             INNER JOIN companies c ON c.id = ucr.company_id
             INNER JOIN roles r ON r.id = ucr.role_id
             WHERE ucr.user_id = :user_id
               AND ucr.company_id = :company_id
               AND ucr.is_active = 1
               AND c.is_active = 1
             LIMIT 1'
        );
        $stmt->execute([':user_id' => $userId, ':company_id' => $companyId]);
        $row = $stmt->fetch();
        if ($row === false) {
            return null;
        }

        $allPlants = (int) $row['all_plants'] === 1;
        $plants = $this->getAccessiblePlantsForCompany($companyId, $allPlants, (int) $row['ucr_id']);

        return [
            'company' => [
                'id' => (int) $row['company_id'],
                'code' => $row['code'],
                'trade_name' => $row['trade_name'],
                'tenant_status' => $row['tenant_status'],
                'is_active' => (int) $row['is_active'],
            ],
            'role_id' => (int) $row['role_id'],
            'role_code' => (string) $row['role_code'],
            'all_plants' => $allPlants,
            'allowed_plant_ids' => array_map(static fn(array $p): int => (int) $p['id'], $plants),
            'permissions' => $this->getPermissionsForRole((int) $row['role_id']),
        ];
    }

    /** @return list<array<string, mixed>> */
    public function getAccessiblePlantsForCompany(int $companyId, bool $allPlants, int $ucrId): array
    {
        if ($allPlants) {
            $stmt = $this->pdo()->prepare(
                'SELECT id, company_id, code, name, state_code, weighbridge_unit
                 FROM plants
                 WHERE company_id = :company_id AND is_active = 1
                 ORDER BY id ASC'
            );
            $stmt->execute([':company_id' => $companyId]);
            return $stmt->fetchAll();
        }

        $stmt = $this->pdo()->prepare(
            'SELECT p.id, p.company_id, p.code, p.name, p.state_code, p.weighbridge_unit
             FROM user_plant_access upa
             INNER JOIN plants p ON p.id = upa.plant_id
             WHERE upa.user_company_role_id = :ucr_id
               AND p.company_id = :company_id
               AND p.is_active = 1
             ORDER BY p.id ASC'
        );
        $stmt->execute([':ucr_id' => $ucrId, ':company_id' => $companyId]);
        return $stmt->fetchAll();
    }

    /** @return list<string> */
    public function getPermissionsForRole(int $roleId): array
    {
        $stmt = $this->pdo()->prepare(
            'SELECT p.code
             FROM role_permissions rp
             INNER JOIN permissions p ON p.id = rp.permission_id
             WHERE rp.role_id = :role_id
             ORDER BY p.code ASC'
        );
        $stmt->execute([':role_id' => $roleId]);
        return array_map(static fn(mixed $val): string => (string) $val, $stmt->fetchAll(\PDO::FETCH_COLUMN));
    }

    /** @return list<string> */
    public function getAllPermissionCodes(): array
    {
        $rows = $this->pdo()->query('SELECT code FROM permissions ORDER BY code ASC')->fetchAll(\PDO::FETCH_COLUMN);
        return array_map(static fn(mixed $val): string => (string) $val, $rows);
    }
}
