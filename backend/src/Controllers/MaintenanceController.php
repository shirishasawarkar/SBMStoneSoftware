<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Http\Request;
use App\Http\Response;
use App\Repositories\MachineryRepository;
use App\Services\MaintenanceService;
use App\Validators\MachineryValidator;

final class MaintenanceController
{
    public function __construct(
        private readonly MachineryRepository $repo,
        private readonly MaintenanceService $service,
        private readonly MachineryValidator $validator
    ) {
    }

    public function schedules(Request $request): void
    {
        $ctx = $request->context;
        $page = max(1, (int) ($request->queryParam('page', '1') ?? '1'));
        $perPage = min(200, max(1, (int) ($request->queryParam('per_page', '25') ?? '25')));
        $res = $this->repo->listSchedules((int) $ctx->companyId, (int) $ctx->plantId, $page, $perPage);
        $items = array_map(
            fn (array $row): array => $this->service->enrichScheduleDueStatus($row, (string) ($row['current_hour_meter'] ?? '0.00')),
            $res['items']
        );
        Response::json($items, 200, $request->requestId, ['pagination' => $res['pagination']]);
    }

    public function storeSchedule(Request $request): void
    {
        $ctx = $request->context;
        $data = $this->validator->validateSchedule($request->body);
        $created = $this->service->createSchedule((int) $ctx->companyId, (int) $ctx->plantId, $ctx->userId, $data);
        Response::json($created, 201, $request->requestId);
    }

    public function records(Request $request): void
    {
        $ctx = $request->context;
        $page = max(1, (int) ($request->queryParam('page', '1') ?? '1'));
        $perPage = min(200, max(1, (int) ($request->queryParam('per_page', '25') ?? '25')));
        $res = $this->repo->listMaintenanceRecords((int) $ctx->companyId, (int) $ctx->plantId, $page, $perPage);
        Response::json($res['items'], 200, $request->requestId, ['pagination' => $res['pagination']]);
    }

    public function storeRecord(Request $request): void
    {
        $ctx = $request->context;
        $data = $this->validator->validateMaintenanceRecord($request->body);
        $created = $this->service->recordMaintenance((int) $ctx->companyId, (int) $ctx->plantId, $ctx->userId, $data);
        Response::json($created, 201, $request->requestId);
    }
}
