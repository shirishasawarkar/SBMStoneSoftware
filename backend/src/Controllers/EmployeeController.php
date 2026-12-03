<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Http\Request;
use App\Http\Response;
use App\Repositories\HrRepository;
use App\Services\PayrollService;
use App\Validators\HrValidator;

final class EmployeeController
{
    public function __construct(
        private readonly HrRepository $repo,
        private readonly PayrollService $service,
        private readonly HrValidator $validator
    ) {
    }

    public function index(Request $request): void
    {
        $ctx = $request->context;
        $page = max(1, (int) ($request->queryParam('page', '1') ?? '1'));
        $perPage = min(200, max(1, (int) ($request->queryParam('per_page', '25') ?? '25')));
        $activeRaw = $request->queryParam('active');
        $activeOnly = $activeRaw === null ? null : ($activeRaw === '1' || $activeRaw === 'true');
        $result = $this->repo->listEmployees((int) $ctx->companyId, (int) $ctx->plantId, $activeOnly, $page, $perPage);
        Response::json($result['items'], 200, $request->requestId, ['pagination' => $result['pagination']]);
    }

    public function store(Request $request): void
    {
        $ctx = $request->context;
        $data = $this->validator->validateEmployee($request->body);
        $created = $this->service->createEmployee((int) $ctx->companyId, (int) $ctx->plantId, $ctx->userId, $data);
        Response::json($created, 201, $request->requestId);
    }

    public function update(Request $request): void
    {
        $ctx = $request->context;
        $id = (int) $request->param('id', '0');
        $data = $this->validator->validateEmployee($request->body);
        $updated = $this->service->updateEmployee($id, (int) $ctx->companyId, (int) $ctx->plantId, $ctx->userId, $data);
        Response::json($updated, 200, $request->requestId);
    }

    public function advance(Request $request): void
    {
        $ctx = $request->context;
        $id = (int) $request->param('id', '0');
        $data = $this->validator->validateAdvance($request->body);
        $res = $this->service->issueAdvance($id, (int) $ctx->companyId, (int) $ctx->plantId, $ctx->userId, $data);
        Response::json($res, 201, $request->requestId);
    }
}
