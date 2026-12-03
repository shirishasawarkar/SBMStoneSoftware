<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Http\Request;
use App\Http\Response;
use App\Repositories\HrRepository;
use App\Services\PayrollService;
use App\Validators\HrValidator;

final class PayrollController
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
        $period = $request->queryParam('period_month');
        $result = $this->repo->listPayroll((int) $ctx->companyId, (int) $ctx->plantId, $period, $page, $perPage);
        Response::json($result['items'], 200, $request->requestId, ['pagination' => $result['pagination']]);
    }

    public function run(Request $request): void
    {
        $ctx = $request->context;
        $data = $this->validator->validatePayrollRun($request->body);
        $res = $this->service->generatePayroll((int) $ctx->companyId, (int) $ctx->plantId, $ctx->userId, $data);
        Response::json($res, 201, $request->requestId);
    }

    public function approve(Request $request): void
    {
        $ctx = $request->context;
        $id = (int) $request->param('id', '0');
        $res = $this->service->approvePayroll($id, (int) $ctx->companyId, (int) $ctx->plantId, $ctx->userId);
        Response::json($res, 200, $request->requestId);
    }

    public function pay(Request $request): void
    {
        $ctx = $request->context;
        $id = (int) $request->param('id', '0');
        $data = $this->validator->validatePayrollPay($request->body);
        $res = $this->service->payPayroll($id, (int) $ctx->companyId, (int) $ctx->plantId, $ctx->userId, $data);
        Response::json($res, 200, $request->requestId);
    }
}
