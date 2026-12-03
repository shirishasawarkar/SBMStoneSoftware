<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Http\Request;
use App\Http\Response;
use App\Repositories\PlantRepository;
use App\Services\AdminService;
use App\Validators\AdminValidator;

final class PlantController
{
    public function __construct(
        private readonly PlantRepository $plants,
        private readonly AdminService $service,
        private readonly AdminValidator $validator
    ) {
    }

    public function index(Request $request): void
    {
        $rows = $this->plants->listByCompany((int) $request->context->companyId);
        Response::json($rows, 200, $request->requestId);
    }

    public function store(Request $request): void
    {
        $data = $this->validator->validatePlant($request->body);
        $created = $this->service->createPlant($request->context, $data);
        Response::json($created, 201, $request->requestId);
    }

    public function update(Request $request): void
    {
        $id = (int) $request->param('id', '0');
        $data = $this->validator->validatePlant($request->body);
        $updated = $this->service->updatePlant($request->context, $id, $data);
        Response::json($updated, 200, $request->requestId);
    }
}
