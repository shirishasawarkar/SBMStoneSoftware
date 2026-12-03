<?php

declare(strict_types=1);

namespace App\Repositories;

/**
 * Persistence for companies.
 */
final class CompanyRepository extends BaseRepository
{
    /** @return list<array<string, mixed>> */
    public function listForUser(int $userId, bool $isSuperAdmin): array
    {
        if ($isSuperAdmin) {
            return $this->pdo()->query(
                'SELECT id, code, legal_name, trade_name, gstin, pan, base_currency, tenant_status, is_active, created_at
                 FROM companies
                 ORDER BY id ASC'
            )->fetchAll();
        }

        $stmt = $this->pdo()->prepare(
            'SELECT c.id, c.code, c.legal_name, c.trade_name, c.gstin, c.pan, c.base_currency, c.tenant_status, c.is_active, c.created_at
             FROM companies c
             INNER JOIN user_company_roles ucr ON ucr.company_id = c.id
             WHERE ucr.user_id = :user_id AND ucr.is_active = 1
             ORDER BY c.id ASC'
        );
        $stmt->execute([':user_id' => $userId]);
        return $stmt->fetchAll();
    }

    /** @return array<string, mixed>|null */
    public function findById(int $id): ?array
    {
        $stmt = $this->pdo()->prepare('SELECT * FROM companies WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row === false ? null : $row;
    }

    /** @param array<string, mixed> $data */
    public function create(array $data): int
    {
        $stmt = $this->pdo()->prepare(
            'INSERT INTO companies (code, legal_name, trade_name, gstin, pan, base_currency, tenant_status, is_active)
             VALUES (:code, :legal_name, :trade_name, :gstin, :pan, :base_currency, :tenant_status, :is_active)'
        );
        $stmt->execute([
            ':code' => $data['code'],
            ':legal_name' => $data['legal_name'],
            ':trade_name' => $data['trade_name'],
            ':gstin' => $data['gstin'],
            ':pan' => $data['pan'],
            ':base_currency' => $data['base_currency'],
            ':tenant_status' => $data['tenant_status'] ?? 'ACTIVE',
            ':is_active' => $data['is_active'],
        ]);
        return (int) $this->pdo()->lastInsertId();
    }

    /** @param array<string, mixed> $data */
    public function update(int $id, array $data): void
    {
        $stmt = $this->pdo()->prepare(
            'UPDATE companies
             SET code = :code, legal_name = :legal_name, trade_name = :trade_name,
                 gstin = :gstin, pan = :pan, base_currency = :base_currency, is_active = :is_active
             WHERE id = :id'
        );
        $stmt->execute([
            ':id' => $id,
            ':code' => $data['code'],
            ':legal_name' => $data['legal_name'],
            ':trade_name' => $data['trade_name'],
            ':gstin' => $data['gstin'],
            ':pan' => $data['pan'],
            ':base_currency' => $data['base_currency'],
            ':is_active' => $data['is_active'],
        ]);
    }
}
