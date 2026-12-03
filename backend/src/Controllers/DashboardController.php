<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Http\Request;
use App\Http\Response;
use App\Repositories\ReportRepository;

final class DashboardController
{
    public function __construct(private readonly ReportRepository $repo)
    {
    }

    public function overview(Request $request): void
    {
        $ctx = $request->context;
        $from = $request->queryParam('from');
        $to = $request->queryParam('to');
        $data = $this->repo->getOverview(
            (int) $ctx->companyId,
            (int) $ctx->plantId,
            is_string($from) ? $from : null,
            is_string($to) ? $to : null
        );
        Response::json($data, 200, $request->requestId);
    }
}
