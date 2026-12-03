<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Http\Request;
use App\Http\Response;
use App\Repositories\CommercialRepository;
use App\Services\CommercialService;
use App\Validators\CommercialValidator;

final class QuotationController
{
    public function __construct(
        private readonly CommercialRepository $repo,
        private readonly CommercialService $service,
        private readonly CommercialValidator $validator
    ) {
    }

    public function index(Request $request): void
    {
        $rows = $this->repo->listQuotations((int) $request->context->companyId, (int) $request->context->plantId);
        Response::json($rows, 200, $request->requestId);
    }

    public function store(Request $request): void
    {
        $data = $this->validator->validateQuotation($request->body);
        $created = $this->service->createQuotation($request->context, $data);
        Response::json($created, 201, $request->requestId);
    }

    public function updateStatus(Request $request): void
    {
        $id = (int) $request->param('id', '0');
        $status = strtoupper(trim((string) $request->input('status', '')));
        $updated = $this->service->updateQuotationStatus($request->context, $id, $status);
        Response::json($updated, 200, $request->requestId);
    }

    public function convertToBooking(Request $request): void
    {
        $id = (int) $request->param('id', '0');
        $bookings = $this->service->convertQuotationToBookings($request->context, $id);
        Response::json($bookings, 201, $request->requestId);
    }
}
