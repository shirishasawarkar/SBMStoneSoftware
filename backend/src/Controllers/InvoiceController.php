<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Http\Request;
use App\Http\Response;
use App\Repositories\AccountingRepository;
use App\Services\InvoiceService;
use App\Validators\AccountingValidator;

final class InvoiceController
{
    public function __construct(
        private readonly AccountingRepository $repo,
        private readonly InvoiceService $service,
        private readonly AccountingValidator $validator
    ) {
    }

    public function index(Request $request): void
    {
        $rows = $this->repo->listInvoices((int) $request->context->companyId, (int) $request->context->plantId);
        Response::json($rows, 200, $request->requestId);
    }

    public function unbilledDispatches(Request $request): void
    {
        $rows = $this->repo->listUnbilledDispatches((int) $request->context->companyId, (int) $request->context->plantId);
        Response::json($rows, 200, $request->requestId);
    }

    public function store(Request $request): void
    {
        $data = $this->validator->validateInvoiceDraft($request->body);
        $created = $this->service->createDraft($request->context, $data);
        Response::json($created, 201, $request->requestId);
    }

    public function update(Request $request): void
    {
        $id = (int) $request->param('id', '0');
        $res = $this->service->mutateOrDeleteDraftGuard($request->context, $id, false);
        Response::json($res, 200, $request->requestId);
    }

    public function destroy(Request $request): void
    {
        $id = (int) $request->param('id', '0');
        $res = $this->service->mutateOrDeleteDraftGuard($request->context, $id, true);
        Response::json($res, 200, $request->requestId);
    }

    public function finalize(Request $request): void
    {
        $id = (int) $request->param('id', '0');
        $finalized = $this->service->finalizeInvoice($request->context, $id);
        Response::json($finalized, 200, $request->requestId);
    }
}
