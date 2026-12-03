<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Exceptions\ApiException;
use App\Http\RequestContext;

/**
 * Enforces RBAC permission and Super Admin checks against resolved RequestContext.
 */
final class RbacMiddleware
{
    public function requirePermission(RequestContext $context, string $requiredPermission): void
    {
        if (!$context->hasPermission($requiredPermission)) {
            throw new ApiException('FORBIDDEN', 'You do not have permission to perform this action.', 403, [
                'required_permission' => $requiredPermission,
            ]);
        }
    }

    public function requireSuperAdmin(RequestContext $context): void
    {
        if (!$context->isSuperAdmin) {
            throw new ApiException('FORBIDDEN', 'Super Administrator privileges are required.', 403);
        }
    }
}
