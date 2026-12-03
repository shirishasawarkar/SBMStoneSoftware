<?php

declare(strict_types=1);

namespace App\Contracts;

/**
 * Portable LLM completion abstraction (disabled offline driver or HTTP OpenAI/Ollama driver).
 */
interface AiProviderInterface
{
    /** @param array<string, mixed> $sanitizedFacts */
    public function summarize(string $systemPrompt, string $userQuestion, array $sanitizedFacts): string;

    public function isEnabled(): bool;
}
