<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Http\Request;
use App\Http\Response;
use App\Repositories\AccountingRepository;
use App\Services\InvoiceService;
use App\Validators\AccountingValidator;

final class CreditDebitNoteController
{
    public function __construct(
        private readonly AccountingRepository $repo,
        private readonly InvoiceService $service,
        private readonly AccountingValidator $validator
    ) {
    }

    public function index(Request $request): void
    {
        $rows = $this->repo->listCreditDebitNotes((int) $request->context->companyId, (int) $request->context->plantId);
        Response::json($rows, 200, $request->requestId);
    }

    public function store(Request $request): void
    {
        $data = $this->validator->validateCreditDebitNote($request->body);
        $created = $this->service->createCreditDebitNote($request->context, $data, $request->header('idempotency-key'));
        Response::json($created, 201, $request->requestId);
    }
}
