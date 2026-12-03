<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Http\Request;
use App\Http\Response;
use App\Repositories\HrRepository;
use App\Services\PayrollService;
use App\Validators\HrValidator;

final class AttendanceController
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
        $date = $request->queryParam('date');
        $month = $request->queryParam('month');
        $result = $this->repo->listAttendance((int) $ctx->companyId, (int) $ctx->plantId, $date, $month, $page, $perPage);
        Response::json($result['items'], 200, $request->requestId, ['pagination' => $result['pagination']]);
    }

    public function store(Request $request): void
    {
        $ctx = $request->context;
        $data = $this->validator->validateAttendance($request->body);
        $res = $this->service->recordSingleAttendance((int) $ctx->companyId, (int) $ctx->plantId, $ctx->userId, $data);
        Response::json($res, 201, $request->requestId);
    }

    public function bulk(Request $request): void
    {
        $ctx = $request->context;
        $payload = $this->validator->validateBulkAttendance($request->body);
        $res = $this->service->bulkUpsertAttendance((int) $ctx->companyId, (int) $ctx->plantId, $ctx->userId, $payload['attendance_date'], $payload['records']);
        Response::json($res, 200, $request->requestId);
    }
}
