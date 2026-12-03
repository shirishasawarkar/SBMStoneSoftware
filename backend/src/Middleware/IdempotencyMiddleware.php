<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Exceptions\ApiException;
use App\Http\Request;
use App\Http\Response;
use App\Services\IdempotencyService;

/**
 * Deduplicates financial & stock mutations using per-company Idempotency-Key records.
 */
final class IdempotencyMiddleware
{
    public function __construct(private readonly IdempotencyService $idempotency)
    {
    }

    public function handle(Request $request, callable $next, bool $requireKey = true): void
    {
        $companyId = $request->context?->companyId;
        if ($companyId === null) {
            $next($request);
            return;
        }

        $key = trim((string) ($request->header('idempotency-key') ?? ''));
        if ($key === '') {
            if ($requireKey) {
                throw new ApiException(
                    'VALIDATION_ERROR',
                    'Idempotency-Key header is required for this operation.',
                    422
                );
            }
            $next($request);
            return;
        }

        $replay = $this->idempotency->findReplay($companyId, $request);
        if ($replay !== null) {
            Response::$lastStatusCode = $replay['status'];
            if (!headers_sent()) {
                http_response_code($replay['status']);
                header('Content-Type: application/json; charset=utf-8');
                header('X-Idempotent-Replay: true');
            }
            echo $replay['body'];
            return;
        }

        ob_start();
        try {
            $next($request);
            $output = (string) ob_get_contents();
        } finally {
            ob_end_flush();
        }

        $status = Response::$lastStatusCode > 0 ? Response::$lastStatusCode : 200;
        if ($status >= 200 && $status < 300 && $output !== '') {
            $this->idempotency->store($companyId, $request, $status, $output);
        }
    }
}
