<?php

declare(strict_types=1);

namespace App\Repositories;

use PDO;

/**
 * Persistence queries for compliance certificates and expiry reminder rules.
 */
final class ComplianceRepository extends BaseRepository
{
    public function listDocuments(int $companyId, int $plantId, int $page, int $perPage): array
    {
        return $this->paginateSql(
            'FROM compliance_documents WHERE company_id = :cid AND plant_id = :pid',
            '*',
            'expiry_date ASC, id DESC',
            [':cid' => $companyId, ':pid' => $plantId],
            $page,
            $perPage
        );
    }

    public function findDocument(int $id, int $companyId, int $plantId): ?array
    {
        return $this->findScopedById('compliance_documents', $id, $companyId, $plantId);
    }

    public function findDocumentCompanyWide(int $id, int $companyId): ?array
    {
        return $this->findScopedById('compliance_documents', $id, $companyId, null);
    }

    /** @return list<array<string, mixed>> */
    public function listRules(int $companyId): array
    {
        $stmt = $this->pdo()->prepare(
            'SELECT * FROM compliance_reminder_rules WHERE company_id = :cid ORDER BY document_type ASC, lead_days DESC'
        );
        $stmt->execute([':cid' => $companyId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function maxLeadDays(int $companyId): int
    {
        $stmt = $this->pdo()->prepare(
            'SELECT COALESCE(MAX(lead_days), 30) FROM compliance_reminder_rules WHERE company_id = :cid AND is_active = 1'
        );
        $stmt->execute([':cid' => $companyId]);
        return max(7, (int) $stmt->fetchColumn());
    }
}
