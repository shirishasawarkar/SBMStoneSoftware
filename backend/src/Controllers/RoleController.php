<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Http\Request;
use App\Http\Response;
use App\Repositories\UserAdminRepository;

final class RoleController
{
    public function __construct(private readonly UserAdminRepository $users)
    {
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
}
