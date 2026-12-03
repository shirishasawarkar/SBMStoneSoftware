<?php

declare(strict_types=1);

namespace App\Repositories;

/**
 * Persistence for company-scoped plants.
 */
final class PlantRepository extends BaseRepository
{
    /** @return list<array<string, mixed>> */
    public function listByCompany(int $companyId): array
    {
        $stmt = $this->pdo()->prepare(
            'SELECT id, company_id, code, name, location_address, state_code, weighbridge_unit, is_active, created_at
             FROM plants
             WHERE company_id = :company_id
             ORDER BY id ASC'
        );
        $stmt->execute([':company_id' => $companyId]);
        return $stmt->fetchAll();
    }

    /** @return array<string, mixed>|null */
    public function findById(int $id, int $companyId): ?array
    {
        return $this->findScopedById('plants', $id, $companyId);
    }

    /** @param array<string, mixed> $data */
    public function create(int $companyId, array $data): int
    {
        $stmt = $this->pdo()->prepare(
            'INSERT INTO plants (company_id, code, name, location_address, state_code, weighbridge_unit, is_active)
             VALUES (:company_id, :code, :name, :location_address, :state_code, :weighbridge_unit, :is_active)'
        );
        $stmt->execute([
            ':company_id' => $companyId,
            ':code' => $data['code'],
            ':name' => $data['name'],
            ':location_address' => $data['location_address'],
            ':state_code' => $data['state_code'],
            ':weighbridge_unit' => $data['weighbridge_unit'],
            ':is_active' => $data['is_active'],
        ]);
        return (int) $this->pdo()->lastInsertId();
    }

    /** @param array<string, mixed> $data */
    public function update(int $id, int $companyId, array $data): void
    {
        $stmt = $this->pdo()->prepare(
            'UPDATE plants
             SET code = :code, name = :name, location_address = :location_address,
                 state_code = :state_code, weighbridge_unit = :weighbridge_unit, is_active = :is_active
             WHERE id = :id AND company_id = :company_id'
        );
        $stmt->execute([
            ':id' => $id,
            ':company_id' => $companyId,
            ':code' => $data['code'],
            ':name' => $data['name'],
            ':location_address' => $data['location_address'],
            ':state_code' => $data['state_code'],
            ':weighbridge_unit' => $data['weighbridge_unit'],
            ':is_active' => $data['is_active'],
        ]);
    }
}
