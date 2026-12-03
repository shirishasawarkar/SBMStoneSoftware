<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Http\Request;
use App\Http\Response;
use App\Repositories\MasterRepository;
use App\Services\MasterService;
use App\Validators\MasterValidator;

final class CustomerController
{
    public function __construct(
        private readonly MasterRepository $masters,
        private readonly MasterService $service,
        private readonly MasterValidator $validator
    ) {
    }

    public function index(Request $request): void
    {
        $res = $this->masters->listCustomers(
            (int) $request->context->companyId,
            (string) $request->queryParam('search', ''),
            (int) $request->queryParam('page', 1),
            (int) $request->queryParam('per_page', 25)
        );
        Response::json($res['items'], 200, $request->requestId, ['pagination' => $res['pagination']]);
    }

    public function store(Request $request): void
    {
        $data = $this->validator->validateCustomer($request->body);
        $created = $this->service->createCustomer($request->context, $data);
        Response::json($created, 201, $request->requestId);
    }

    public function update(Request $request): void
    {
        $id = (int) $request->param('id', '0');
        $data = $this->validator->validateCustomer($request->body);
        $updated = $this->service->updateCustomer($request->context, $id, $data);
        Response::json($updated, 200, $request->requestId);
    }
}
