<?php

declare(strict_types=1);

namespace App\Services;

use App\Contracts\BillingGatewayInterface;
use App\Database\Connection;
use App\Exceptions\ApiException;
use PDO;

/**
 * Multi-tenant SaaS provisioning, subscription upgrades, and tenant lifecycle suspension/activation.
 */
final class TenantProvisioningService
{
    public function __construct(
        private readonly Connection $connection,
        private readonly BillingGatewayInterface $billing,
        private readonly AuditService $audit
    ) {
    }

    /** @return list<array<string, mixed>> */
    public function listPlans(): array
    {
        return $this->connection->getPdo()
            ->query('SELECT * FROM saas_plans WHERE is_active = 1 ORDER BY monthly_price_paise ASC')
            ->fetchAll(PDO::FETCH_ASSOC);
    }

    /** @return list<array<string, mixed>> */
    public function listTenants(): array
    {
        $sql = 'SELECT c.id, c.code, c.legal_name, c.trade_name, c.tenant_status, c.is_active, c.created_at,
                       sp.code AS plan_code, sp.name AS plan_name, sp.max_plants, sp.max_users,
                       cs.status AS subscription_status, cs.starts_at, cs.ends_at,
                       (SELECT COUNT(*) FROM plants p WHERE p.company_id = c.id AND p.is_active = 1) AS plants_used,
                       (SELECT COUNT(*) FROM user_company_roles ucr WHERE ucr.company_id = c.id AND ucr.is_active = 1) AS users_used
                FROM companies c
                LEFT JOIN company_subscriptions cs ON cs.company_id = c.id
                LEFT JOIN saas_plans sp ON sp.id = cs.plan_id
                ORDER BY c.id DESC';
        return $this->connection->getPdo()->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    }

    public function provisionTenant(int $actorUserId, array $input): array
    {
        $pdo = $this->connection->getPdo();
        $code = strtoupper(trim((string) ($input['company_code'] ?? '')));
        $legalName = trim((string) ($input['legal_name'] ?? ''));
        $tradeName = trim((string) ($input['trade_name'] ?? $legalName));
        $plantCode = strtoupper(trim((string) ($input['plant_code'] ?? 'PLT-01')));
        $plantName = trim((string) ($input['plant_name'] ?? 'Main Crusher Plant'));
        $ownerEmail = strtolower(trim((string) ($input['owner_email'] ?? '')));
        $ownerName = trim((string) ($input['owner_name'] ?? 'Tenant Owner'));
        $ownerPassword = (string) ($input['owner_password'] ?? '');
        $planId = (int) ($input['plan_id'] ?? 1);
        $tenantStatus = strtoupper((string) ($input['tenant_status'] ?? 'TRIAL'));

        if ($code === '' || $legalName === '' || !filter_var($ownerEmail, FILTER_VALIDATE_EMAIL) || strlen($ownerPassword) < 8) {
            throw new ApiException('VALIDATION_ERROR', 'company_code, legal_name, valid owner_email, and 8+ char owner_password are required.', 422);
        }
        if (!in_array($tenantStatus, ['TRIAL', 'ACTIVE', 'SUSPENDED', 'ARCHIVED'], true)) {
            $tenantStatus = 'TRIAL';
        }

        $planStmt = $pdo->prepare('SELECT * FROM saas_plans WHERE id = :id AND is_active = 1 LIMIT 1');
        $planStmt->execute([':id' => $planId]);
        $plan = $planStmt->fetch(PDO::FETCH_ASSOC);
        if (!$plan) {
            throw new ApiException('PLAN_NOT_FOUND', 'Selected SaaS plan does not exist.', 404);
        }

        $dupComp = $pdo->prepare('SELECT id FROM companies WHERE code = :c LIMIT 1');
        $dupComp->execute([':c' => $code]);
        if ($dupComp->fetch()) {
            throw new ApiException('DUPLICATE_COMPANY_CODE', 'Company code already exists.', 409);
        }

        return $this->connection->transaction(function (PDO $pdo) use (
            $actorUserId,
            $code,
            $legalName,
            $tradeName,
            $plantCode,
            $plantName,
            $ownerEmail,
            $ownerName,
            $ownerPassword,
            $plan,
            $tenantStatus
        ): array {
            $pdo->prepare(
                'INSERT INTO companies (code, legal_name, trade_name, tenant_status, is_active) VALUES (:c, :ln, :tn, :ts, 1)'
            )->execute([':c' => $code, ':ln' => $legalName, ':tn' => $tradeName, ':ts' => $tenantStatus]);
            $companyId = (int) $pdo->lastInsertId();

            $pdo->prepare(
                'INSERT INTO plants (company_id, code, name, is_active) VALUES (:cid, :pc, :pn, 1)'
            )->execute([':cid' => $companyId, ':pc' => $plantCode, ':pn' => $plantName]);
            $plantId = (int) $pdo->lastInsertId();

            $uStmt = $pdo->prepare('SELECT id FROM users WHERE email = :e LIMIT 1');
            $uStmt->execute([':e' => $ownerEmail]);
            $existingUser = $uStmt->fetch(PDO::FETCH_ASSOC);
            if ($existingUser) {
                $ownerId = (int) $existingUser['id'];
            } else {
                $pdo->prepare(
                    'INSERT INTO users (email, full_name, password_hash, is_super_admin, is_active) VALUES (:e, :fn, :ph, 0, 1)'
                )->execute([
                    ':e' => $ownerEmail,
                    ':fn' => $ownerName,
                    ':ph' => password_hash($ownerPassword, PASSWORD_DEFAULT),
                ]);
                $ownerId = (int) $pdo->lastInsertId();
            }

            $pdo->prepare(
                'INSERT INTO user_company_roles (user_id, company_id, role_id, all_plants, is_active) VALUES (:uid, :cid, 1, 1, 1)'
            )->execute([':uid' => $ownerId, ':cid' => $companyId]);

            $subStatus = $tenantStatus === 'ACTIVE' ? 'ACTIVE' : ($tenantStatus === 'SUSPENDED' ? 'SUSPENDED' : 'TRIAL');
            $charge = $this->billing->recordSubscriptionCharge($companyId, (int) $plan['monthly_price_paise'], (string) $plan['code']);

            $pdo->prepare(
                'INSERT INTO company_subscriptions (company_id, plan_id, status, starts_at, billing_gateway, external_ref)
                 VALUES (:cid, :pid, :st, CURDATE(), :gw, :ref)'
            )->execute([
                ':cid' => $companyId,
                ':pid' => $plan['id'],
                ':st' => $subStatus,
                ':gw' => $charge['gateway'],
                ':ref' => $charge['external_ref'],
            ]);

            $pdo->prepare(
                'INSERT INTO subscription_events (company_id, plan_id, event_type, amount_paise, gateway_ref, notes, created_by)
                 VALUES (:cid, :pid, "TENANT_PROVISIONED", :amt, :ref, :notes, :uid)'
            )->execute([
                ':cid' => $companyId,
                ':pid' => $plan['id'],
                ':amt' => $plan['monthly_price_paise'],
                ':ref' => $charge['external_ref'],
                ':notes' => "Provisioned tenant on {$plan['code']}",
                ':uid' => $actorUserId,
            ]);

            $this->audit->record($pdo, $companyId, $plantId, $actorUserId, 'tenant.provision', 'company', $companyId, null, [
                'code' => $code,
                'plan_code' => $plan['code'],
                'owner_user_id' => $ownerId,
            ]);

            return [
                'company_id' => $companyId,
                'plant_id' => $plantId,
                'owner_user_id' => $ownerId,
                'plan_code' => (string) $plan['code'],
                'tenant_status' => $tenantStatus,
            ];
        });
    }

    public function updateTenantStatus(int $actorUserId, int $companyId, string $status): array
    {
        $status = strtoupper(trim($status));
        if (!in_array($status, ['TRIAL', 'ACTIVE', 'SUSPENDED', 'ARCHIVED'], true)) {
            throw new ApiException('VALIDATION_ERROR', 'tenant_status must be TRIAL, ACTIVE, SUSPENDED, or ARCHIVED.', 422);
        }

        return $this->connection->transaction(function (PDO $pdo) use ($actorUserId, $companyId, $status): array {
            $cStmt = $pdo->prepare('SELECT id, tenant_status FROM companies WHERE id = :id FOR UPDATE');
            $cStmt->execute([':id' => $companyId]);
            $comp = $cStmt->fetch(PDO::FETCH_ASSOC);
            if (!$comp) {
                throw new ApiException('COMPANY_NOT_FOUND', 'Company not found.', 404);
            }

            $pdo->prepare('UPDATE companies SET tenant_status = :ts WHERE id = :id')->execute([':ts' => $status, ':id' => $companyId]);
            $subStatus = $status === 'ACTIVE' ? 'ACTIVE' : ($status === 'SUSPENDED' ? 'SUSPENDED' : ($status === 'ARCHIVED' ? 'CANCELLED' : 'TRIAL'));
            $pdo->prepare('UPDATE company_subscriptions SET status = :ss WHERE company_id = :cid')->execute([':ss' => $subStatus, ':cid' => $companyId]);

            $pdo->prepare(
                'INSERT INTO subscription_events (company_id, event_type, notes, created_by) VALUES (:cid, "STATUS_CHANGE", :notes, :uid)'
            )->execute([':cid' => $companyId, ':notes' => "Changed tenant_status to {$status}", ':uid' => $actorUserId]);

            $this->audit->record($pdo, $companyId, null, $actorUserId, 'tenant.status_change', 'company', $companyId, $comp, ['tenant_status' => $status]);
            return ['company_id' => $companyId, 'tenant_status' => $status, 'subscription_status' => $subStatus];
        });
    }

    public function changePlan(int $actorUserId, int $companyId, int $planId, ?string $ref = null): array
    {
        return $this->connection->transaction(function (PDO $pdo) use ($actorUserId, $companyId, $planId, $ref): array {
            $pStmt = $pdo->prepare('SELECT * FROM saas_plans WHERE id = :id AND is_active = 1 LIMIT 1');
            $pStmt->execute([':id' => $planId]);
            $plan = $pStmt->fetch(PDO::FETCH_ASSOC);
            if (!$plan) {
                throw new ApiException('PLAN_NOT_FOUND', 'Plan not found.', 404);
            }

            $charge = $this->billing->recordSubscriptionCharge($companyId, (int) $plan['monthly_price_paise'], (string) $plan['code'], $ref);

            $pdo->prepare(
                'INSERT INTO company_subscriptions (company_id, plan_id, status, starts_at, billing_gateway, external_ref)
                 VALUES (:cid, :pid, "ACTIVE", CURDATE(), :gw, :ref)
                 ON DUPLICATE KEY UPDATE plan_id = VALUES(plan_id), status = "ACTIVE", billing_gateway = VALUES(billing_gateway), external_ref = VALUES(external_ref)'
            )->execute([
                ':cid' => $companyId,
                ':pid' => $planId,
                ':gw' => $charge['gateway'],
                ':ref' => $charge['external_ref'],
            ]);

            $pdo->prepare(
                'INSERT INTO subscription_events (company_id, plan_id, event_type, amount_paise, gateway_ref, notes, created_by)
                 VALUES (:cid, :pid, "PLAN_CHANGED", :amt, :ref, :notes, :uid)'
            )->execute([
                ':cid' => $companyId,
                ':pid' => $planId,
                ':amt' => $plan['monthly_price_paise'],
                ':ref' => $charge['external_ref'],
                ':notes' => "Assigned plan {$plan['code']}",
                ':uid' => $actorUserId,
            ]);

            $this->audit->record($pdo, $companyId, null, $actorUserId, 'tenant.plan_change', 'company', $companyId, null, ['plan_id' => $planId, 'plan_code' => $plan['code']]);
            return ['company_id' => $companyId, 'plan_code' => (string) $plan['code'], 'external_ref' => $charge['external_ref']];
        });
    }
}
