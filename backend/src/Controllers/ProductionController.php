<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Http\Request;
use App\Http\Response;
use App\Repositories\InventoryRepository;
use App\Services\ProductionService;
use App\Validators\InventoryValidator;

final class ProductionController
{
    public function __construct(
        private readonly InventoryRepository $repo,
        private readonly ProductionService $service,
        private readonly InventoryValidator $validator
    ) {
    }

    public function index(Request $request): void
    {
        $rows = $this->repo->listProduction((int) $request->context->companyId, (int) $request->context->plantId);
        Response::json($rows, 200, $request->requestId);
    }

    public function store(Request $request): void
    {
        $data = $this->validator->validateProduction($request->body);
        $created = $this->service->postProduction($request->context, $data);
        Response::json($created, 201, $request->requestId);
    }
}
