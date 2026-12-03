<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Http\Request;
use App\Http\Response;
use App\Repositories\CommercialRepository;
use App\Services\CommercialService;
use App\Validators\CommercialValidator;

final class AdvanceController
{
    public function __construct(
        private readonly CommercialRepository $repo,
        private readonly CommercialService $service,
        private readonly CommercialValidator $validator
    ) {
    }

    public function index(Request $request): void
    {
        $rows = $this->repo->listAdvances((int) $request->context->companyId, (int) $request->context->plantId);
        Response::json($rows, 200, $request->requestId);
    }

    public function store(Request $request): void
    {
        $data = $this->validator->validateAdvance($request->body);
        $created = $this->service->createAdvance($request->context, $data, $request->header('idempotency-key'));
        Response::json($created, 201, $request->requestId);
    }
}
