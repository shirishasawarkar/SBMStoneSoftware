<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Http\Request;
use App\Http\Response;
use App\Repositories\OperationsRepository;
use App\Services\WeighbridgeService;
use App\Validators\OperationsValidator;

final class WeighbridgeController
{
    public function __construct(
        private readonly OperationsRepository $ops,
        private readonly WeighbridgeService $service,
        private readonly OperationsValidator $validator
    ) {
    }

    public function index(Request $request): void
    {
        $rows = $this->ops->listWeighbridgeEntries((int) $request->context->companyId, (int) $request->context->plantId);
        Response::json($rows, 200, $request->requestId);
    }

    public function store(Request $request): void
    {
        $data = $this->validator->validateWeighbridgeCreate($request->body);
        $created = $this->service->createEntry($request->context, $data);
        Response::json($created, 201, $request->requestId);
    }

    public function complete(Request $request): void
    {
        $id = (int) $request->param('id', '0');
        $input = $this->validator->validateWeighbridgeComplete($request->body);
        $updated = $this->service->completeEntry($request->context, $id, $input);
        Response::json($updated, 200, $request->requestId);
    }

    public function void(Request $request): void
    {
        $id = (int) $request->param('id', '0');
        $reason = (string) $request->input('reason', '');
        $updated = $this->service->voidEntry($request->context, $id, $reason);
        Response::json($updated, 200, $request->requestId);
    }
}
