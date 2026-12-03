<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Http\Request;
use App\Http\Response;
use App\Services\OutstandingService;

final class LedgerController
{
    public function __construct(private readonly OutstandingService $outstanding)
    {
    }

    public function outstanding(Request $request): void
    {
        $summary = $this->outstanding->getSummary((int) $request->context->companyId);
        Response::json($summary, 200, $request->requestId);
    }
}
