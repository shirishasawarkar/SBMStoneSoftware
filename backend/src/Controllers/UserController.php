<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Http\Request;
use App\Http\Response;
use App\Repositories\UserAdminRepository;
use App\Services\AdminService;
use App\Validators\AdminValidator;

final class UserController
{
    public function __construct(
        private readonly UserAdminRepository $users,
        private readonly AdminService $service,
        private readonly AdminValidator $validator
    ) {
    }

    public function index(Request $request): void
    {
        $rows = $this->users->listByCompany((int) $request->context->companyId);
        Response::json($rows, 200, $request->requestId);
    }

    public function store(Request $request): void
    {
        $data = $this->validator->validateUserCreate($request->body);
        $created = $this->service->createCompanyUser($request->context, $data);
        Response::json($created, 201, $request->requestId);
    }

    public function update(Request $request): void
    {
        $id = (int) $request->param('id', '0');
        $data = $this->validator->validateUserUpdate($request->body);
        $updated = $this->service->updateCompanyUser($request->context, $id, $data);
        Response::json($updated, 200, $request->requestId);
    }
}
