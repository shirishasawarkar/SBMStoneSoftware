<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Http\Request;
use App\Http\Response;
use App\Repositories\CompanyRepository;
use App\Services\AdminService;
use App\Validators\AdminValidator;

final class CompanyController
{
    public function __construct(
        private readonly CompanyRepository $companies,
        private readonly AdminService $service,
        private readonly AdminValidator $validator
    ) {
    }

    public function index(Request $request): void
    {
        $ctx = $request->context;
        $rows = $this->companies->listForUser($ctx->userId, $ctx->isSuperAdmin);
        Response::json($rows, 200, $request->requestId);
    }

    public function store(Request $request): void
    {
        $data = $this->validator->validateCompany($request->body);
        $created = $this->service->createCompany($request->context, $data);
        Response::json($created, 201, $request->requestId);
    }

    public function update(Request $request): void
    {
        $id = (int) $request->param('id', '0');
        $data = $this->validator->validateCompany($request->body);
        $updated = $this->service->updateCompany($request->context, $id, $data);
        Response::json($updated, 200, $request->requestId);
    }
}
