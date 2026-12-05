<?php

declare(strict_types=1);

namespace App\Services;

use App\Database\Connection;
use App\Exceptions\ApiException;
use App\Http\RequestContext;
use App\Repositories\RbacRepository;
use App\Repositories\UserRepository;
use App\Security\SessionManager;

/**
 * Handles authentication, brute-force throttling, session context, and audit events.
 */
final class AuthService
{
    private const MAX_FAILED_ATTEMPTS = 5;
    private const LOCKOUT_WINDOW_MINUTES = 15;

    public function __construct(
        private readonly Connection $connection,
        private readonly UserRepository $users,
        private readonly RbacRepository $rbac,
        private readonly SessionManager $session,
        private readonly AuditService $audit
    ) {
    }

    /** @return array<string, mixed> */
    public function login(string $identifier, string $password, string $ipAddress): array
    {
        $recentFailures = $this->users->countRecentFailedAttempts(
            $identifier,
            $ipAddress,
            self::LOCKOUT_WINDOW_MINUTES
        );
        if ($recentFailures >= self::MAX_FAILED_ATTEMPTS) {
            throw new ApiException(
                'RATE_LIMITED',
                'Too many failed login attempts. Please wait 15 minutes and try again.',
                429
            );
        }

        $user = $this->users->findByIdentifier($identifier);
        $validPassword = $user !== null && password_verify($password, (string) $user['password_hash']);

        if ($user === null || !$validPassword || (int) $user['is_active'] !== 1) {
            $this->users->recordLoginAttempt($identifier, $ipAddress, false);
            $this->audit->record(
                $this->connection->getPdo(),
                null,
                null,
                $user !== null ? (int) $user['id'] : null,
                'AUTH_LOGIN_FAILED',
                'user',
                $user !== null ? (int) $user['id'] : $identifier,
                null,
                ['identifier' => $identifier]
            );

            throw new ApiException('UNAUTHENTICATED', 'Invalid email/mobile or password.', 401);
        }

        $userId = (int) $user['id'];
        $isSuperAdmin = (int) $user['is_super_admin'] === 1;
        $companies = $this->rbac->getAccessibleCompanies($userId, $isSuperAdmin);

        if (!$isSuperAdmin) {
            $allCount = count($companies);
            $companies = array_values(array_filter(
                $companies,
                static fn(array $c): bool => !in_array((string) ($c['tenant_status'] ?? 'ACTIVE'), ['SUSPENDED', 'ARCHIVED'], true)
            ));
            if ($allCount > 0 && $companies === []) {
                throw new ApiException('TENANT_SUSPENDED', 'This company account is currently suspended.', 403);
            }
        }

        $defaultCompanyId = isset($companies[0]['id']) ? (int) $companies[0]['id'] : null;
        $defaultPlantId = isset($companies[0]['plants'][0]['id']) ? (int) $companies[0]['plants'][0]['id'] : null;

        $this->users->recordLoginAttempt($identifier, $ipAddress, true);
        $this->users->updateLastLogin($userId);
        $this->session->setAuthenticatedUser($userId, $defaultCompanyId, $defaultPlantId);

        $this->audit->record(
            $this->connection->getPdo(),
            $defaultCompanyId,
            $defaultPlantId,
            $userId,
            'AUTH_LOGIN_SUCCESS',
            'user',
            $userId,
            null,
            ['identifier' => $identifier]
        );

        return $this->buildSessionPayload($userId);
    }

    /**
     * Self-service workspace registration for a new crusher business owner.
     *
     * @param array{business_name: string, full_name: string, mobile: string, email: ?string, password: string} $data
     * @return array<string, mixed>
     */
    public function register(array $data, string $ipAddress): array
    {
        $pdo = $this->connection->getPdo();
        $mobile = $data['mobile'];
        $email = $data['email'] ?? ('owner_' . $mobile . '@local.sbmstone');

        $dupStmt = $pdo->prepare('SELECT id FROM users WHERE phone = :phone OR email = :email LIMIT 1');
        $dupStmt->execute([':phone' => $mobile, ':email' => $email]);
        if ($dupStmt->fetch() !== false) {
            throw new ApiException('DUPLICATE_ACCOUNT', 'A user with this mobile number or email already exists.', 409);
        }

        $userId = $this->connection->transaction(function (\PDO $tx) use ($data, $mobile, $email, $ipAddress): int {
            $slug = strtoupper(preg_replace('/[^A-Z0-9]+/i', '', substr($data['business_name'], 0, 8)) ?: 'SBM');
            $companyCode = $slug . '-' . strtoupper(bin2hex(random_bytes(3)));

            $tx->prepare(
                'INSERT INTO companies (code, legal_name, trade_name, tenant_status, is_active)
                 VALUES (:code, :legal, :trade, :status, 1)'
            )->execute([
                ':code' => $companyCode,
                ':legal' => $data['business_name'],
                ':trade' => $data['business_name'],
                ':status' => 'TRIAL',
            ]);
            $companyId = (int) $tx->lastInsertId();

            $tx->prepare(
                'INSERT INTO users (email, phone, full_name, password_hash, is_super_admin, is_active)
                 VALUES (:email, :phone, :name, :hash, 0, 1)'
            )->execute([
                ':email' => $email,
                ':phone' => $mobile,
                ':name' => $data['full_name'],
                ':hash' => password_hash($data['password'], PASSWORD_DEFAULT),
            ]);
            $newUserId = (int) $tx->lastInsertId();

            $ownerRoleId = (int) ($tx->query("SELECT id FROM roles WHERE code = 'OWNER' LIMIT 1")->fetchColumn() ?: 1);
            $tx->prepare(
                'INSERT INTO user_company_roles (user_id, company_id, role_id, all_plants, is_active)
                 VALUES (:uid, :cid, :rid, 1, 1)'
            )->execute([
                ':uid' => $newUserId,
                ':cid' => $companyId,
                ':rid' => $ownerRoleId,
            ]);

            $planId = $tx->query('SELECT id FROM saas_plans WHERE is_active = 1 ORDER BY monthly_price_paise ASC, id ASC LIMIT 1')->fetchColumn();
            if ($planId !== false) {
                $tx->prepare(
                    "INSERT INTO company_subscriptions (company_id, plan_id, status, starts_at, billing_gateway)
                     VALUES (:cid, :pid, 'TRIAL', CURDATE(), 'LOCAL_MANUAL')"
                )->execute([':cid' => $companyId, ':pid' => (int) $planId]);
            }

            $tx->prepare(
                "INSERT INTO onboarding_progress
                    (company_id, plant_id, status, current_step, completed_steps_json, skipped_steps_json, started_by_user_id, started_at)
                 VALUES
                    (:cid, NULL, 'IN_PROGRESS', 'welcome', '[]', '[]', :uid, NOW())"
            )->execute([':cid' => $companyId, ':uid' => $newUserId]);

            $tx->prepare(
                'INSERT INTO company_settings (company_id, plant_id, scope_plant_id, setting_key, setting_value_json, updated_by_user_id)
                 VALUES (:cid, NULL, 0, :skey, :sval, :uid)
                 ON DUPLICATE KEY UPDATE setting_value_json = VALUES(setting_value_json), updated_by_user_id = VALUES(updated_by_user_id)'
            )->execute([
                ':cid' => $companyId,
                ':skey' => 'business_profile',
                ':sval' => json_encode([
                    'phone' => $mobile,
                    'email' => $data['email'],
                    'financial_year' => '2026-27',
                ], JSON_UNESCAPED_UNICODE),
                ':uid' => $newUserId,
            ]);

            $this->audit->record(
                $tx,
                $companyId,
                null,
                $newUserId,
                'AUTH_REGISTER',
                'company',
                $companyId,
                null,
                ['business_name' => $data['business_name'], 'mobile' => $mobile, 'ip' => $ipAddress]
            );

            return $newUserId;
        });

        $companies = $this->rbac->getAccessibleCompanies($userId, false);
        $companyId = isset($companies[0]['id']) ? (int) $companies[0]['id'] : null;
        $this->session->setAuthenticatedUser($userId, $companyId, null);

        return $this->buildSessionPayload($userId);
    }

    public function logout(?RequestContext $context): void
    {
        if ($context !== null) {
            $this->audit->record(
                $this->connection->getPdo(),
                $context->companyId,
                $context->plantId,
                $context->userId,
                'AUTH_LOGOUT',
                'user',
                $context->userId
            );
        }

        $this->session->destroy();
    }

    /** @return array<string, mixed> */
    public function switchContext(RequestContext $context, int $companyId, ?int $plantId): array
    {
        $scope = $this->rbac->resolveCompanyScope($context->userId, $companyId, $context->isSuperAdmin);
        if ($scope === null) {
            throw new ApiException('TENANT_ACCESS_DENIED', 'Access denied for requested company.', 403);
        }

        $tenantStatus = (string) ($scope['company']['tenant_status'] ?? 'ACTIVE');
        if (!$context->isSuperAdmin && in_array($tenantStatus, ['SUSPENDED', 'ARCHIVED'], true)) {
            throw new ApiException('TENANT_SUSPENDED', 'Requested company account is suspended.', 403);
        }

        /** @var list<int> $allowedPlants */
        $allowedPlants = $scope['allowed_plant_ids'];
        $resolvedPlantId = $plantId;
        if ($resolvedPlantId !== null) {
            if (!$context->isSuperAdmin && !in_array($resolvedPlantId, $allowedPlants, true)) {
                throw new ApiException('TENANT_ACCESS_DENIED', 'Access denied for requested plant.', 403);
            }
        } elseif ($allowedPlants !== []) {
            $resolvedPlantId = $allowedPlants[0];
        }

        $this->session->setContext($companyId, $resolvedPlantId);
        $this->audit->record(
            $this->connection->getPdo(),
            $companyId,
            $resolvedPlantId,
            $context->userId,
            'AUTH_CONTEXT_SWITCH',
            'company',
            $companyId,
            ['company_id' => $context->companyId, 'plant_id' => $context->plantId],
            ['company_id' => $companyId, 'plant_id' => $resolvedPlantId]
        );

        return $this->buildSessionPayload($context->userId);
    }

    /** @return array<string, mixed> */
    public function buildSessionPayload(int $userId): array
    {
        $user = $this->users->findById($userId);
        if ($user === null) {
            throw new ApiException('UNAUTHENTICATED', 'User account not found.', 401);
        }

        $isSuperAdmin = (int) $user['is_super_admin'] === 1;
        $companies = $this->rbac->getAccessibleCompanies($userId, $isSuperAdmin);

        $activeCompanyId = $this->session->getCompanyId();
        if ($activeCompanyId === null && isset($companies[0]['id'])) {
            $activeCompanyId = (int) $companies[0]['id'];
        }

        $activePlantId = $this->session->getPlantId();
        $permissions = [];
        $roleCode = $isSuperAdmin ? 'SUPER_ADMIN' : null;

        if ($activeCompanyId !== null) {
            $scope = $this->rbac->resolveCompanyScope($userId, $activeCompanyId, $isSuperAdmin);
            if ($scope !== null) {
                $permissions = $scope['permissions'];
                $roleCode = (string) $scope['role_code'];
                if ($activePlantId === null && $scope['allowed_plant_ids'] !== []) {
                    $activePlantId = $scope['allowed_plant_ids'][0];
                }
            }
        }

        return [
            'user' => [
                'id' => (int) $user['id'],
                'email' => $user['email'],
                'full_name' => $user['full_name'],
                'phone' => $user['phone'],
                'is_super_admin' => $isSuperAdmin,
            ],
            'active_context' => [
                'company_id' => $activeCompanyId,
                'plant_id' => $activePlantId,
                'role_code' => $roleCode,
            ],
            'companies' => $companies,
            'permissions' => $permissions,
            'onboarding_status' => $this->resolveOnboardingStatus($activeCompanyId),
            'csrf_token' => $this->session->getCsrfToken(),
        ];
    }

    private function resolveOnboardingStatus(?int $companyId): string
    {
        if ($companyId === null || $companyId <= 0) {
            return 'NOT_STARTED';
        }
        $stmt = $this->connection->getPdo()->prepare(
            'SELECT status FROM onboarding_progress WHERE company_id = :company_id LIMIT 1'
        );
        $stmt->execute(['company_id' => $companyId]);
        $status = $stmt->fetchColumn();

        return is_string($status) && $status !== '' ? $status : 'NOT_STARTED';
    }
}
