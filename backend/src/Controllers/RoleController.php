<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Database\Connection;
use App\Exceptions\ApiException;
use App\Http\Request;
use App\Http\Response;
use App\Repositories\UserAdminRepository;
use App\Services\AuditService;
use PDO;

final class RoleController
{
    public function __construct(
        private readonly UserAdminRepository $users,
        private readonly ?Connection $connection = null,
        private readonly ?AuditService $audit = null
    ) {
    }

    public function index(Request $request): void
    {
        $roles = $this->users->listRoles((int) $request->context->companyId);
        Response::json($roles, 200, $request->requestId);
    }

    public function permissions(Request $request): void
    {
        Response::json($this->users->listAllPermissions(), 200, $request->requestId);
    }

    public function updatePermissions(Request $request): void
    {
        $ctx = $request->context;
        $companyId = (int) $ctx->companyId;
        $roleId = (int) $request->param('id', '0');

        $before = $this->users->findRole($roleId, $companyId);
        if ($before === null) {
            throw new ApiException('ROLE_NOT_FOUND', 'Role not found in active company.', 404);
        }

        if ((string) $before['code'] === 'OWNER' && !$ctx->isSuperAdmin) {
            throw new ApiException('FORBIDDEN', 'Only Super Administrators can edit OWNER permissions.', 403);
        }

        $rawPerms = $request->body['permissions'] ?? null;
        if (!is_array($rawPerms)) {
            throw new ApiException('VALIDATION_ERROR', 'permissions array is required.', 422);
        }
        $codes = array_values(array_unique(array_filter(array_map('strval', $rawPerms), static fn (string $c): bool => $c !== '')));

        if ((string) $before['code'] === 'OWNER' && (!in_array('user.manage', $codes, true) || !in_array('company.manage', $codes, true))) {
            throw new ApiException('VALIDATION_ERROR', 'OWNER role must retain user.manage and company.manage.', 422);
        }

        if ($this->connection !== null) {
            $after = $this->connection->transaction(function (PDO $pdo) use ($roleId, $companyId, $codes, $before, $ctx): array {
                $this->users->syncRolePermissions($roleId, $codes);
                $updated = $this->users->findRole($roleId, $companyId) ?? [];
                $this->audit?->record($pdo, $companyId, null, $ctx->userId, 'ROLE_PERMISSIONS_UPDATE', 'role', $roleId, $before, $updated);
                return $updated;
            });
        } else {
            $this->users->syncRolePermissions($roleId, $codes);
            $after = $this->users->findRole($roleId, $companyId) ?? [];
        }

        Response::json($after, 200, $request->requestId);
    }
}
