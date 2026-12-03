<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Http\Request;
use App\Http\Response;
use App\Repositories\CommercialRepository;
use App\Services\CommercialService;
use App\Validators\CommercialValidator;

final class SalesOrderController
{
    public function __construct(
        private readonly CommercialRepository $repo,
        private readonly CommercialService $service,
        private readonly CommercialValidator $validator
    ) {
    }

    public function index(Request $request): void
    {
        $rows = $this->repo->listSalesOrders((int) $request->context->companyId, (int) $request->context->plantId);
        Response::json($rows, 200, $request->requestId);
    }

    public function store(Request $request): void
    {
        $data = $this->validator->validateSalesOrder($request->body);
        $created = $this->service->createSalesOrder($request->context, $data);
        Response::json($created, 201, $request->requestId);
    }
}
