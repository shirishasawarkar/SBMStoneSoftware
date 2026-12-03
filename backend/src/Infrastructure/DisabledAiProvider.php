<?php

declare(strict_types=1);

namespace App\Infrastructure;

use App\Contracts\AiProviderInterface;
use App\Exceptions\ApiException;

/**
 * Default offline driver when AI_ASSISTANT_ENABLED=false.
 */
final class DisabledAiProvider implements AiProviderInterface
{
    public function isEnabled(): bool
    {
        return false;
    }

    public function summarize(string $systemPrompt, string $userQuestion, array $sanitizedFacts): string
    {
        throw new ApiException('FEATURE_DISABLED', 'Optional AI Assistant is disabled on this local instance.', 503);
    }
}
