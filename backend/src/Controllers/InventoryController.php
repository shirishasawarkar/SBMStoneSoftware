<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Http\Request;
use App\Http\Response;
use App\Repositories\InventoryRepository;
use App\Services\ProductionService;
use App\Validators\InventoryValidator;

final class InventoryController
{
    public function __construct(
        private readonly InventoryRepository $repo,
        private readonly ProductionService $service,
        private readonly InventoryValidator $validator
    ) {
    }

    public function index(Request $request): void
    {
        $rows = $this->repo->listInventory((int) $request->context->companyId, (int) $request->context->plantId);
        Response::json($rows, 200, $request->requestId);
    }

    public function ledger(Request $request): void
    {
        $pid = $request->queryParam('product_id');
        $ttype = $request->queryParam('txn_type');
        $rows = $this->repo->listLedger(
            (int) $request->context->companyId,
            (int) $request->context->plantId,
            $pid !== null && $pid !== '' ? (int) $pid : null,
            $ttype !== null ? (string) $ttype : null
        );
        Response::json($rows, 200, $request->requestId);
    }

    public function inward(Request $request): void
    {
        $data = $this->validator->validateInward($request->body);
        $res = $this->service->recordInward($request->context, $data);
        Response::json($res, 201, $request->requestId);
    }
}
