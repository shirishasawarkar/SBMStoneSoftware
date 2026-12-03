<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Http\Request;
use App\Http\Response;
use App\Repositories\AccountingRepository;
use App\Services\PaymentAllocationService;
use App\Validators\AccountingValidator;

final class PaymentController
{
    public function __construct(
        private readonly AccountingRepository $repo,
        private readonly PaymentAllocationService $service,
        private readonly AccountingValidator $validator
    ) {
    }

    public function index(Request $request): void
    {
        $rows = $this->repo->listPayments((int) $request->context->companyId, (int) $request->context->plantId);
        Response::json($rows, 200, $request->requestId);
    }

    public function store(Request $request): void
    {
        $data = $this->validator->validatePayment($request->body);
        $created = $this->service->recordPayment($request->context, $data, $request->header('idempotency-key'));
        Response::json($created, 201, $request->requestId);
    }

    public function allocate(Request $request): void
    {
        $data = $this->validator->validateAllocation($request->body);
        $allocated = $this->service->allocate($request->context, $data);
        Response::json($allocated, 201, $request->requestId);
    }
}
