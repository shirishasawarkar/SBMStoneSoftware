<?php

declare(strict_types=1);

namespace App\Services;

use App\Database\Connection;
use App\Exceptions\ApiException;
use App\Http\RequestContext;
use App\Repositories\CompanyRepository;
use App\Repositories\PlantRepository;
use App\Repositories\SettingsRepository;
use App\Repositories\UserAdminRepository;
use App\Repositories\UserRepository;
use PDO;

/**
 * Business logic, RBAC safeguards, and audit trails for Companies, Plants, Users, Roles & Settings.
 */
final class AdminService
{
    public function __construct(
        private readonly Connection $connection,
        private readonly CompanyRepository $companies,
        private readonly PlantRepository $plants,
        private readonly UserRepository $users,
        private readonly UserAdminRepository $userAdmin,
        private readonly SettingsRepository $settings,
        private readonly AuditService $audit,
        private readonly ?QuotaEnforcementService $quotaService = null
    ) {
    }

    /** @param array<string, mixed> $data */
    public function createCompany(RequestContext $context, array $data): array
    {
        if (!$context->isSuperAdmin) {
            throw new ApiException('FORBIDDEN', 'Only Super Administrators can create companies.', 403);
        }

        return $this->connection->transaction(function (PDO $pdo) use ($context, $data): array {
            $id = $this->companies->create($data);
            $created = $this->companies->findById($id) ?? [];

            $this->audit->record($pdo, $id, null, $context->userId, 'COMPANY_CREATE', 'company', $id, null, $created);
            return $created;
        });
    }

    /** @param array<string, mixed> $data */
    public function updateCompany(RequestContext $context, int $companyId, array $data): array
    {
        if (!$context->isSuperAdmin && $context->companyId !== $companyId) {
            throw new ApiException('TENANT_ACCESS_DENIED', 'Cannot modify another company.', 403);
        }

        $before = $this->companies->findById($companyId);
        if ($before === null) {
            throw new ApiException('NOT_FOUND', 'Company not found.', 404);
        }

        return $this->connection->transaction(function (PDO $pdo) use ($context, $companyId, $data, $before): array {
            $this->companies->update($companyId, $data);
            $after = $this->companies->findById($companyId) ?? [];

            $this->audit->record($pdo, $companyId, null, $context->userId, 'COMPANY_UPDATE', 'company', $companyId, $before, $after);
            return $after;
        });
    }

    /** @param array<string, mixed> $data */
    public function createPlant(RequestContext $context, array $data): array
    {
        $companyId = (int) $context->companyId;
        $this->quotaService?->assertCanAddPlant($companyId);

        return $this->connection->transaction(function (PDO $pdo) use ($context, $companyId, $data): array {
            $id = $this->plants->create($companyId, $data);
            $created = $this->plants->findById($id, $companyId) ?? [];

            $this->audit->record($pdo, $companyId, $id, $context->userId, 'PLANT_CREATE', 'plant', $id, null, $created);
            return $created;
        });
    }

    /** @param array<string, mixed> $data */
    public function updatePlant(RequestContext $context, int $plantId, array $data): array
    {
        $companyId = (int) $context->companyId;
        $before = $this->plants->findById($plantId, $companyId);
        if ($before === null) {
            throw new ApiException('NOT_FOUND', 'Plant not found in active company.', 404);
        }

        return $this->connection->transaction(function (PDO $pdo) use ($context, $companyId, $plantId, $data, $before): array {
            $this->plants->update($plantId, $companyId, $data);
            $after = $this->plants->findById($plantId, $companyId) ?? [];

            $this->audit->record($pdo, $companyId, $plantId, $context->userId, 'PLANT_UPDATE', 'plant', $plantId, $before, $after);
            return $after;
        });
    }

    /** @param array<string, mixed> $data */
    public function createCompanyUser(RequestContext $context, array $data): array
    {
        $companyId = (int) $context->companyId;
        $this->quotaService?->assertCanAddUser($companyId);
        $this->assertValidRoleAndPlants($companyId, (int) $data['role_id'], $data['plant_ids']);

        $existing = $this->users->findByEmail((string) $data['email']);
        if ($existing !== null) {
            $alreadyMember = $this->userAdmin->findCompanyUser((int) $existing['id'], $companyId);
            if ($alreadyMember !== null) {
                throw new ApiException('CONFLICT', 'User is already a member of this company.', 409);
            }
        }

        return $this->connection->transaction(function (PDO $pdo) use ($context, $companyId, $data, $existing): array {
            if ($existing === null) {
                $stmtU = $pdo->prepare(
                    'INSERT INTO users (email, phone, full_name, password_hash, is_super_admin, is_active)
                     VALUES (:email, :phone, :full_name, :hash, 0, :is_active)'
                );
                $stmtU->execute([
                    ':email' => $data['email'],
                    ':phone' => $data['phone'],
                    ':full_name' => $data['full_name'],
                    ':hash' => password_hash((string) $data['password'], PASSWORD_DEFAULT),
                    ':is_active' => $data['is_active'],
                ]);
                $userId = (int) $pdo->lastInsertId();
            } else {
                $userId = (int) $existing['id'];
            }

            $stmtUcr = $pdo->prepare(
                'INSERT INTO user_company_roles (user_id, company_id, role_id, all_plants, is_active)
                 VALUES (:user_id, :company_id, :role_id, :all_plants, :is_active)'
            );
            $stmtUcr->execute([
                ':user_id' => $userId,
                ':company_id' => $companyId,
                ':role_id' => $data['role_id'],
                ':all_plants' => $data['all_plants'],
                ':is_active' => $data['is_active'],
            ]);
            $ucrId = (int) $pdo->lastInsertId();

            $this->syncPlantAccess($pdo, $ucrId, (int) $data['all_plants'] === 1, $data['plant_ids']);
            $after = $this->userAdmin->findCompanyUser($userId, $companyId) ?? [];

            $this->audit->record($pdo, $companyId, null, $context->userId, 'USER_CREATE', 'user', $userId, null, $after);
            return $after;
        });
    }

    /** @param array<string, mixed> $data */
    public function updateCompanyUser(RequestContext $context, int $targetUserId, array $data): array
    {
        $companyId = (int) $context->companyId;
        $before = $this->userAdmin->findCompanyUser($targetUserId, $companyId);
        if ($before === null) {
            throw new ApiException('NOT_FOUND', 'User not found in active company.', 404);
        }

        if ($targetUserId === $context->userId && !$context->isSuperAdmin) {
            if ((int) $data['role_id'] !== (int) $before['role_id']) {
                throw new ApiException('FORBIDDEN', 'Users cannot escalate or modify their own role.', 403);
            }
        }

        $this->assertValidRoleAndPlants($companyId, (int) $data['role_id'], $data['plant_ids']);

        return $this->connection->transaction(function (PDO $pdo) use ($context, $companyId, $targetUserId, $data, $before): array {
            $pdo->prepare('UPDATE users SET full_name = :name, phone = :phone, is_active = :active WHERE id = :id')
                ->execute([
                    ':name' => $data['full_name'],
                    ':phone' => $data['phone'],
                    ':active' => $data['is_active'],
                    ':id' => $targetUserId,
                ]);

            if (!empty($data['password'])) {
                $pdo->prepare('UPDATE users SET password_hash = :hash WHERE id = :id')
                    ->execute([
                        ':hash' => password_hash((string) $data['password'], PASSWORD_DEFAULT),
                        ':id' => $targetUserId,
                    ]);
            }

            $pdo->prepare(
                'UPDATE user_company_roles
                 SET role_id = :role_id, all_plants = :all_plants, is_active = :active
                 WHERE id = :ucr_id AND company_id = :company_id'
            )->execute([
                ':role_id' => $data['role_id'],
                ':all_plants' => $data['all_plants'],
                ':active' => $data['is_active'],
                ':ucr_id' => (int) $before['ucr_id'],
                ':company_id' => $companyId,
            ]);

            $this->syncPlantAccess($pdo, (int) $before['ucr_id'], (int) $data['all_plants'] === 1, $data['plant_ids']);
            $after = $this->userAdmin->findCompanyUser($targetUserId, $companyId) ?? [];

            $this->audit->record($pdo, $companyId, null, $context->userId, 'USER_UPDATE', 'user', $targetUserId, $before, $after);
            return $after;
        });
    }

    /** @param array<string, mixed> $settingsData */
    public function updateSettings(RequestContext $context, ?int $plantId, array $settingsData): array
    {
        $companyId = (int) $context->companyId;
        if ($plantId !== null && $this->plants->findById($plantId, $companyId) === null) {
            throw new ApiException('NOT_FOUND', 'Plant not found in active company.', 404);
        }

        $before = $this->settings->getForScope($companyId, $plantId);

        return $this->connection->transaction(function (PDO $pdo) use ($context, $companyId, $plantId, $settingsData, $before): array {
            $this->settings->upsert($companyId, $plantId, $settingsData, $context->userId);
            $after = $this->settings->getForScope($companyId, $plantId);

            $this->audit->record(
                $pdo,
                $companyId,
                $plantId,
                $context->userId,
                'SETTINGS_UPDATE',
                'company_settings',
                (string) ($plantId ?? 0),
                $before,
                $after
            );
            return $after;
        });
    }

    /** @param list<int> $plantIds */
    private function assertValidRoleAndPlants(int $companyId, int $roleId, array $plantIds): void
    {
        if (!$this->userAdmin->roleExistsForCompany($roleId, $companyId)) {
            throw new ApiException('VALIDATION_ERROR', 'Invalid role_id for company.', 422);
        }
        if (!$this->userAdmin->allPlantsBelongToCompany($plantIds, $companyId)) {
            throw new ApiException('TENANT_ACCESS_DENIED', 'One or more plant_ids do not belong to this company.', 403);
        }
    }

    /** @param list<int> $plantIds */
    private function syncPlantAccess(PDO $pdo, int $ucrId, bool $allPlants, array $plantIds): void
    {
        $pdo->prepare('DELETE FROM user_plant_access WHERE user_company_role_id = :ucr_id')
            ->execute([':ucr_id' => $ucrId]);

        if ($allPlants || $plantIds === []) {
            return;
        }

        $stmt = $pdo->prepare('INSERT INTO user_plant_access (user_company_role_id, plant_id) VALUES (:ucr_id, :plant_id)');
        foreach ($plantIds as $pid) {
            $stmt->execute([':ucr_id' => $ucrId, ':plant_id' => $pid]);
        }
    }
}
