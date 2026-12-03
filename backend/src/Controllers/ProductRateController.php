<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Exceptions\ApiException;
use App\Http\Request;
use App\Http\Response;
use App\Repositories\MasterRepository;
use App\Services\MasterService;
use App\Services\RateResolutionService;
use App\Validators\MasterValidator;

final class ProductRateController
{
    public function __construct(
        private readonly MasterRepository $masters,
        private readonly MasterService $service,
        private readonly RateResolutionService $resolver,
        private readonly MasterValidator $validator
    ) {
    }

    public function index(Request $request): void
    {
        $plantId = $request->queryParam('plant_id');
        $productId = $request->queryParam('product_id');

        $rows = $this->masters->listRates(
            (int) $request->context->companyId,
            $plantId !== null && $plantId !== '' ? (int) $plantId : null,
            $productId !== null && $productId !== '' ? (int) $productId : null
        );
        Response::json($rows, 200, $request->requestId);
    }

    public function store(Request $request): void
    {
        $body = $request->body;
        if (empty($body['plant_id']) && $request->context->plantId !== null) {
            $body['plant_id'] = $request->context->plantId;
        }
        $data = $this->validator->validateProductRate($body);
        $created = $this->service->createRate($request->context, $data);
        Response::json($created, 201, $request->requestId);
    }

    public function resolve(Request $request): void
    {
        $productId = (int) $request->queryParam('product_id', 0);
        $plantId = (int) ($request->queryParam('plant_id') ?: ($request->context->plantId ?? 0));
        $customerIdRaw = $request->queryParam('customer_id');
        $customerId = $customerIdRaw !== null && $customerIdRaw !== '' ? (int) $customerIdRaw : null;
        $unitCode = $request->queryParam('unit_code');
        $onDate = (string) ($request->queryParam('on_date') ?: date('Y-m-d'));

        if ($productId <= 0 || $plantId <= 0) {
            throw new ApiException('VALIDATION_ERROR', 'product_id and plant_id are required.', 422);
        }
        if (!$request->context->canAccessPlant($plantId)) {
            throw new ApiException('TENANT_ACCESS_DENIED', 'Plant access denied.', 403);
        }

        $resolved = $this->resolver->resolve(
            (int) $request->context->companyId,
            $plantId,
            $productId,
            $customerId,
            $unitCode !== null ? (string) $unitCode : null,
            $onDate
        );
        Response::json($resolved, 200, $request->requestId);
    }
}
