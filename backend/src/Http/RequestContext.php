<?php

declare(strict_types=1);

namespace App\Http;

/**
 * Server-verified authenticated user, RBAC, and active tenant/plant scope.
 */
final class RequestContext
{
    /**
     * @param list<int> $allowedPlantIds
     * @param list<string> $permissions
     */
    public function __construct(
        public readonly int $userId,
        public readonly string $email,
        public readonly string $fullName,
        public readonly bool $isSuperAdmin,
        public readonly ?int $companyId,
        public readonly ?int $plantId,
        public readonly ?string $roleCode,
        public readonly bool $allPlants,
        public readonly array $allowedPlantIds,
        public readonly array $permissions
    ) {
    }

    public function hasPermission(string $permission): bool
    {
        if ($this->isSuperAdmin) {
            return true;
        }

        return in_array($permission, $this->permissions, true);
    }

    public function canAccessPlant(int $plantId): bool
    {
        if ($this->isSuperAdmin || $this->allPlants) {
            return true;
        }

        return in_array($plantId, $this->allowedPlantIds, true);
    }
}
