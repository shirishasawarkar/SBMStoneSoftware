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
    public function login(string $email, string $password, string $ipAddress): array
    {
        $recentFailures = $this->users->countRecentFailedAttempts(
            $email,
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

        $user = $this->users->findByEmail($email);
        $validPassword = $user !== null && password_verify($password, (string) $user['password_hash']);

        if ($user === null || !$validPassword || (int) $user['is_active'] !== 1) {
            $this->users->recordLoginAttempt($email, $ipAddress, false);
            $this->audit->record(
                $this->connection->getPdo(),
                null,
                null,
                $user !== null ? (int) $user['id'] : null,
                'AUTH_LOGIN_FAILED',
                'user',
                $user !== null ? (int) $user['id'] : $email,
                null,
                ['email' => $email]
            );

            throw new ApiException('UNAUTHENTICATED', 'Invalid email or password.', 401);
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

        $this->users->recordLoginAttempt($email, $ipAddress, true);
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
            ['email' => $email]
        );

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
            'csrf_token' => $this->session->getCsrfToken(),
        ];
    }
}
