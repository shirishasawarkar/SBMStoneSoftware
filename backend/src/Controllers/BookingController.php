<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Http\Request;
use App\Http\Response;
use App\Repositories\CommercialRepository;
use App\Services\CommercialService;
use App\Validators\CommercialValidator;

final class BookingController
{
    public function __construct(
        private readonly CommercialRepository $repo,
        private readonly CommercialService $service,
        private readonly CommercialValidator $validator
    ) {
    }

    public function index(Request $request): void
    {
        $rows = $this->repo->listBookings((int) $request->context->companyId, (int) $request->context->plantId);
        Response::json($rows, 200, $request->requestId);
    }

    public function store(Request $request): void
    {
        $data = $this->validator->validateBooking($request->body);
        $created = $this->service->createBooking($request->context, $data);
        Response::json($created, 201, $request->requestId);
    }

    public function cancel(Request $request): void
    {
        $id = (int) $request->param('id', '0');
        $qty = $this->validator->validateBookingCancel($request->body);
        $updated = $this->service->cancelBookingQty($request->context, $id, $qty);
        Response::json($updated, 200, $request->requestId);
    }
}
