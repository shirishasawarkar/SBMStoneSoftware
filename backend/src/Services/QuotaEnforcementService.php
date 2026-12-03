<?php

declare(strict_types=1);

namespace App\Services;

use App\Database\Connection;
use App\Exceptions\ApiException;
use PDO;

/**
 * Enforces SaaS subscription quotas (`max_plants`, `max_users`) before plant/user creation.
 */
final class QuotaEnforcementService
{
    public function __construct(private readonly Connection $connection)
    {
    }

    public function getCompanyQuotaSummary(int $companyId): array
    {
        $pdo = $this->connection->getPdo();
        $stmt = $pdo->prepare(
            'SELECT cs.status AS subscription_status, cs.starts_at, cs.ends_at, cs.billing_gateway, cs.external_ref,
                    sp.id AS plan_id, sp.code AS plan_code, sp.name AS plan_name, sp.monthly_price_paise,
                    sp.max_plants, sp.max_users, sp.storage_quota_mb
             FROM company_subscriptions cs
             JOIN saas_plans sp ON sp.id = cs.plan_id
             WHERE cs.company_id = :cid LIMIT 1'
        );
        $stmt->execute([':cid' => $companyId]);
        $sub = $stmt->fetch(PDO::FETCH_ASSOC);

        $plantsUsed = (int) $pdo->query("SELECT COUNT(*) FROM plants WHERE company_id = {$companyId} AND is_active = 1")->fetchColumn();
        $usersUsed = (int) $pdo->query("SELECT COUNT(*) FROM user_company_roles WHERE company_id = {$companyId} AND is_active = 1")->fetchColumn();

        return [
            'company_id' => $companyId,
            'plan_code' => $sub ? (string) $sub['plan_code'] : 'UNLIMITED_LOCAL',
            'plan_name' => $sub ? (string) $sub['plan_name'] : 'Local Uncapped',
            'subscription_status' => $sub ? (string) $sub['subscription_status'] : 'ACTIVE',
            'max_plants' => $sub ? (int) $sub['max_plants'] : null,
            'max_users' => $sub ? (int) $sub['max_users'] : null,
            'storage_quota_mb' => $sub ? (int) $sub['storage_quota_mb'] : null,
            'plants_used' => $plantsUsed,
            'users_used' => $usersUsed,
        ];
    }

    public function assertCanAddPlant(int $companyId): void
    {
        $summary = $this->getCompanyQuotaSummary($companyId);
        if ($summary['max_plants'] !== null && $summary['plants_used'] >= $summary['max_plants']) {
            throw new ApiException(
                'QUOTA_EXCEEDED',
                "Plan quota reached: maximum {$summary['max_plants']} active plant(s) allowed on {$summary['plan_code']}.",
                409
            );
        }
    }

    public function assertCanAddUser(int $companyId): void
    {
        $summary = $this->getCompanyQuotaSummary($companyId);
        if ($summary['max_users'] !== null && $summary['users_used'] >= $summary['max_users']) {
            throw new ApiException(
                'QUOTA_EXCEEDED',
                "Plan quota reached: maximum {$summary['max_users']} active user(s) allowed on {$summary['plan_code']}.",
                409
            );
        }
    }
}
