<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Http\Request;
use App\Http\Response;
use App\Repositories\InventoryRepository;
use App\Services\ProductionService;
use App\Validators\InventoryValidator;

final class StockAdjustmentController
{
    public function __construct(
        private readonly InventoryRepository $repo,
        private readonly ProductionService $service,
        private readonly InventoryValidator $validator
    ) {
    }

    public function index(Request $request): void
    {
        $rows = $this->repo->listAdjustments((int) $request->context->companyId, (int) $request->context->plantId);
        Response::json($rows, 200, $request->requestId);
    }

    public function store(Request $request): void
    {
        $data = $this->validator->validateAdjustmentRequest($request->body);
        $created = $this->service->requestAdjustment($request->context, $data);
        Response::json($created, 201, $request->requestId);
    }

    public function approve(Request $request): void
    {
        $id = (int) $request->param('id', '0');
        $updated = $this->service->reviewAdjustment($request->context, $id, true);
        Response::json($updated, 200, $request->requestId);
    }

    public function reject(Request $request): void
    {
        $id = (int) $request->param('id', '0');
        $updated = $this->service->reviewAdjustment($request->context, $id, false);
        Response::json($updated, 200, $request->requestId);
    }
}
