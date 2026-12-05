<?php

declare(strict_types=1);

namespace App\Repositories;

use PDO;

/**
 * Persistence for onboarding_progress, onboarding_steps, weighbridges, opening_stock, and opening_balances.
 */
final class OnboardingRepository
{
    public const STEPS = [
        ['key' => 'welcome', 'order' => 1, 'required' => true],
        ['key' => 'business_type', 'order' => 2, 'required' => true],
        ['key' => 'company_details', 'order' => 3, 'required' => true],
        ['key' => 'plant_details', 'order' => 4, 'required' => true],
        ['key' => 'products_rates', 'order' => 5, 'required' => false],
        ['key' => 'customers', 'order' => 6, 'required' => false],
        ['key' => 'suppliers', 'order' => 7, 'required' => false],
        ['key' => 'employees_users', 'order' => 8, 'required' => false],
        ['key' => 'vehicles_weighbridge', 'order' => 9, 'required' => false],
        ['key' => 'opening_stock_balances', 'order' => 10, 'required' => false],
        ['key' => 'financial_preferences', 'order' => 11, 'required' => false],
        ['key' => 'compliance_documents', 'order' => 12, 'required' => false],
        ['key' => 'review', 'order' => 13, 'required' => true],
    ];

    public function __construct(private readonly PDO $pdo)
    {
    }

    /** @return array<string, mixed>|null */
    public function getProgress(int $companyId): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT * FROM onboarding_progress WHERE company_id = :company_id LIMIT 1'
        );
        $stmt->execute(['company_id' => $companyId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row !== false ? $row : null;
    }

    /** @return array<string, mixed> */
    public function ensureProgress(int $companyId, int $userId, ?int $plantId): array
    {
        $existing = $this->getProgress($companyId);
        if ($existing !== null) {
            return $existing;
        }

        $stmt = $this->pdo->prepare(
            'INSERT INTO onboarding_progress
                (company_id, plant_id, status, current_step, completed_steps_json, skipped_steps_json, started_by_user_id, started_at)
             VALUES
                (:company_id, :plant_id, :status, :current_step, :completed_json, :skipped_json, :started_by, NOW())'
        );
        $stmt->execute([
            'company_id' => $companyId,
            'plant_id' => $plantId,
            'status' => 'IN_PROGRESS',
            'current_step' => 'welcome',
            'completed_json' => json_encode([]),
            'skipped_json' => json_encode([]),
            'started_by' => $userId,
        ]);

        $stepStmt = $this->pdo->prepare(
            'INSERT IGNORE INTO onboarding_steps (company_id, step_key, step_order, status, is_required)
             VALUES (:company_id, :step_key, :step_order, :status, :is_required)'
        );
        foreach (self::STEPS as $step) {
            $stepStmt->execute([
                'company_id' => $companyId,
                'step_key' => $step['key'],
                'step_order' => $step['order'],
                'status' => 'PENDING',
                'is_required' => $step['required'] ? 1 : 0,
            ]);
        }

        return $this->getProgress($companyId) ?? [];
    }

    /** @return list<array<string, mixed>> */
    public function getSteps(int $companyId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT step_key, step_order, status, is_required, payload_json, completed_at
             FROM onboarding_steps
             WHERE company_id = :company_id
             ORDER BY step_order ASC'
        );
        $stmt->execute(['company_id' => $companyId]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /** @param array<string, mixed> $payload */
    public function upsertStep(int $companyId, string $stepKey, string $status, array $payload, int $userId): void
    {
        $order = 99;
        $isRequired = 0;
        foreach (self::STEPS as $step) {
            if ($step['key'] === $stepKey) {
                $order = $step['order'];
                $isRequired = $step['required'] ? 1 : 0;
                break;
            }
        }

        $stmt = $this->pdo->prepare(
            'INSERT INTO onboarding_steps
                (company_id, step_key, step_order, status, is_required, payload_json, completed_by_user_id, completed_at)
             VALUES
                (:company_id, :step_key, :step_order, :status, :is_required, :payload_json, :user_id, NOW())
             ON DUPLICATE KEY UPDATE
                status = VALUES(status),
                payload_json = VALUES(payload_json),
                completed_by_user_id = VALUES(completed_by_user_id),
                completed_at = NOW()'
        );
        $stmt->execute([
            'company_id' => $companyId,
            'step_key' => $stepKey,
            'step_order' => $order,
            'status' => $status,
            'is_required' => $isRequired,
            'payload_json' => json_encode($payload, JSON_UNESCAPED_UNICODE),
            'user_id' => $userId,
        ]);
    }

    /** @param array<string, mixed> $fields */
    public function updateProgress(int $companyId, array $fields): void
    {
        $sets = [];
        $params = ['company_id' => $companyId];
        foreach ($fields as $col => $val) {
            $sets[] = "`{$col}` = :{$col}";
            $params[$col] = $val;
        }
        if ($sets === []) {
            return;
        }
        $sql = 'UPDATE onboarding_progress SET ' . implode(', ', $sets) . ' WHERE company_id = :company_id';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
    }

    /** @return list<array<string, mixed>> */
    public function getChecklist(int $companyId): array
    {
        $counts = [
            'products' => $this->countTable('products', $companyId),
            'customers' => $this->countTable('customers', $companyId),
            'suppliers' => $this->countTable('suppliers', $companyId),
            'employees' => $this->countTable('employees', $companyId),
            'vehicles' => $this->countTable('vehicles', $companyId),
            'weighbridges' => $this->countTable('weighbridges', $companyId),
            'opening_stock' => $this->countTable('opening_stock', $companyId),
            'compliance_documents' => $this->countTable('compliance_documents', $companyId),
        ];

        return [
            ['key' => 'products_rates', 'label' => 'Add crusher products & selling rates', 'completed' => $counts['products'] > 0, 'count' => $counts['products'], 'href' => '/masters/products'],
            ['key' => 'customers', 'label' => 'Register customers', 'completed' => $counts['customers'] > 0, 'count' => $counts['customers'], 'href' => '/masters/customers'],
            ['key' => 'suppliers', 'label' => 'Register suppliers', 'completed' => $counts['suppliers'] > 0, 'count' => $counts['suppliers'], 'href' => '/masters/suppliers'],
            ['key' => 'employees_users', 'label' => 'Add employees & staff users', 'completed' => $counts['employees'] > 0, 'count' => $counts['employees'], 'href' => '/hr/employees'],
            ['key' => 'vehicles_weighbridge', 'label' => 'Configure vehicles & weighbridge', 'completed' => ($counts['vehicles'] > 0 || $counts['weighbridges'] > 0), 'count' => $counts['vehicles'] + $counts['weighbridges'], 'href' => '/machinery/fleet'],
            ['key' => 'opening_stock_balances', 'label' => 'Enter opening stock & balances', 'completed' => $counts['opening_stock'] > 0, 'count' => $counts['opening_stock'], 'href' => '/inventory/stock'],
            ['key' => 'compliance_documents', 'label' => 'Upload compliance & pollution certificates', 'completed' => $counts['compliance_documents'] > 0, 'count' => $counts['compliance_documents'], 'href' => '/compliance'],
        ];
    }

    private function countTable(string $table, int $companyId): int
    {
        $stmt = $this->pdo->prepare("SELECT COUNT(*) FROM `{$table}` WHERE company_id = :company_id");
        $stmt->execute(['company_id' => $companyId]);

        return (int) $stmt->fetchColumn();
    }
}
