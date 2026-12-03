<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Http\Request;
use App\Http\Response;
use App\Repositories\MasterRepository;
use App\Services\MasterService;
use App\Validators\MasterValidator;

final class ProductController
{
    public function __construct(
        private readonly MasterRepository $masters,
        private readonly MasterService $service,
        private readonly MasterValidator $validator
    ) {
    }

    public function index(Request $request): void
    {
        $res = $this->masters->listProducts(
            (int) $request->context->companyId,
            (string) $request->queryParam('search', ''),
            (int) $request->queryParam('page', 1),
            (int) $request->queryParam('per_page', 25)
        );
        Response::json($res['items'], 200, $request->requestId, ['pagination' => $res['pagination']]);
    }

    public function store(Request $request): void
    {
        $data = $this->validator->validateProduct($request->body);
        $created = $this->service->createProduct($request->context, $data);
        Response::json($created, 201, $request->requestId);
    }

    public function update(Request $request): void
    {
        $id = (int) $request->param('id', '0');
        $data = $this->validator->validateProduct($request->body);
        $updated = $this->service->updateProduct($request->context, $id, $data);
        Response::json($updated, 200, $request->requestId);
    }
}
