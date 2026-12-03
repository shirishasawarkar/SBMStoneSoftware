<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Http\Request;
use App\Http\Response;
use App\Repositories\MachineryRepository;
use App\Services\MaintenanceService;
use App\Validators\MachineryValidator;

final class FleetFuelController
{
    public function __construct(
        private readonly MachineryRepository $repo,
        private readonly MaintenanceService $service,
        private readonly MachineryValidator $validator
    ) {
    }

    public function index(Request $request): void
    {
        $ctx = $request->context;
        $page = max(1, (int) ($request->queryParam('page', '1') ?? '1'));
        $perPage = min(200, max(1, (int) ($request->queryParam('per_page', '25') ?? '25')));
        $res = $this->repo->listFuelLogs((int) $ctx->companyId, (int) $ctx->plantId, $page, $perPage);
        Response::json($res['items'], 200, $request->requestId, ['pagination' => $res['pagination']]);
    }

    public function store(Request $request): void
    {
        $ctx = $request->context;
        $data = $this->validator->validateFuelLog($request->body);
        $created = $this->service->logFuelAndTripCost((int) $ctx->companyId, (int) $ctx->plantId, $ctx->userId, $data);
        Response::json($created, 201, $request->requestId);
    }
}
