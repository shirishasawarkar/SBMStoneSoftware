<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Contracts\AiProviderInterface;
use App\Exceptions\ApiException;
use App\Http\Request;
use App\Http\Response;
use App\Services\AssistantToolRegistry;

final class AiAssistantController
{
    public function __construct(
        private readonly AiProviderInterface $provider,
        private readonly AssistantToolRegistry $registry
    ) {
    }

    public function status(Request $request): void
    {
        Response::json([
            'enabled' => $this->provider->isEnabled(),
        ], 200, $request->requestId);
    }

    public function query(Request $request): void
    {
        $question = trim((string) ($request->body['question'] ?? ''));
        if ($question === '') {
            throw new ApiException('VALIDATION_ERROR', 'question is required.', 422);
        }

        $res = $this->registry->handleQuery($request->context, $this->provider, $question);
        Response::json($res, 200, $request->requestId);
    }
}
