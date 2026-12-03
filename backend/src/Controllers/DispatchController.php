<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Http\Request;
use App\Http\Response;
use App\Repositories\OperationsRepository;
use App\Services\DispatchService;
use App\Validators\OperationsValidator;

final class DispatchController
{
    public function __construct(
        private readonly OperationsRepository $ops,
        private readonly DispatchService $service,
        private readonly OperationsValidator $validator
    ) {
    }

    public function index(Request $request): void
    {
        $rows = $this->ops->listDispatches((int) $request->context->companyId, (int) $request->context->plantId);
        Response::json($rows, 200, $request->requestId);
    }

    public function store(Request $request): void
    {
        $data = $this->validator->validateDispatch($request->body);
        $created = $this->service->createDispatch($request->context, $data, $request->header('idempotency-key'));
        Response::json($created, 201, $request->requestId);
    }

    public function deliver(Request $request): void
    {
        $id = (int) $request->param('id', '0');
        $updated = $this->service->markDelivered($request->context, $id);
        Response::json($updated, 200, $request->requestId);
    }
}
