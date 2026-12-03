<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Exceptions\ApiException;
use App\Http\Request;
use App\Http\RequestContext;
use App\Repositories\RbacRepository;
use App\Security\SessionManager;

/**
 * Resolves and strictly enforces server-side company & plant tenant isolation.
 */
final class CompanyPlantScopeMiddleware
{
    public function __construct(
        private readonly SessionManager $session,
        private readonly RbacRepository $rbac
    ) {
    }

    /** @param array<string, mixed> $user */
    public function resolve(Request $request, array $user, bool $requireCompany = true, bool $requirePlant = false): RequestContext
    {
        $userId = (int) $user['id'];
        $isSuperAdmin = (int) $user['is_super_admin'] === 1;

        $headerCompany = $request->header('x-company-id');
        $companyId = $headerCompany !== null && $headerCompany !== ''
            ? (int) $headerCompany
            : $this->session->getCompanyId();

        if ($companyId === null || $companyId <= 0) {
            if ($requireCompany) {
                throw new ApiException('TENANT_ACCESS_DENIED', 'Active company context is required.', 403);
            }

            return new RequestContext(
                $userId,
                (string) $user['email'],
                (string) $user['full_name'],
                $isSuperAdmin,
                null,
                null,
                $isSuperAdmin ? 'SUPER_ADMIN' : null,
                $isSuperAdmin,
                [],
                $isSuperAdmin ? $this->rbac->getAllPermissionCodes() : []
            );
        }

        $scope = $this->rbac->resolveCompanyScope($userId, $companyId, $isSuperAdmin);
        if ($scope === null) {
            throw new ApiException('TENANT_ACCESS_DENIED', 'You do not have access to the requested company.', 403);
        }

        $tenantStatus = (string) ($scope['company']['tenant_status'] ?? 'ACTIVE');
        if (!$isSuperAdmin && in_array($tenantStatus, ['SUSPENDED', 'ARCHIVED'], true)) {
            throw new ApiException('TENANT_SUSPENDED', 'This company account is currently suspended.', 403);
        }

        $headerPlant = $request->header('x-plant-id');
        $plantId = $headerPlant !== null && $headerPlant !== ''
            ? (int) $headerPlant
            : $this->session->getPlantId();

        /** @var list<int> $allowedPlants */
        $allowedPlants = $scope['allowed_plant_ids'];
        $allPlants = (bool) $scope['all_plants'];

        if ($plantId !== null && $plantId > 0) {
            if (!$isSuperAdmin && !in_array($plantId, $allowedPlants, true)) {
                throw new ApiException('TENANT_ACCESS_DENIED', 'You do not have access to the requested plant.', 403);
            }
        } elseif ($requirePlant) {
            throw new ApiException('TENANT_ACCESS_DENIED', 'Active plant context is required.', 403);
        }

        return new RequestContext(
            $userId,
            (string) $user['email'],
            (string) $user['full_name'],
            $isSuperAdmin,
            $companyId,
            $plantId,
            (string) $scope['role_code'],
            $allPlants,
            $allowedPlants,
            $scope['permissions']
        );
    }
}
