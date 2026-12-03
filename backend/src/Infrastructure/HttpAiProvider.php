<?php

declare(strict_types=1);

namespace App\Infrastructure;

use App\Contracts\AiProviderInterface;
use App\Contracts\LoggerInterface;
use App\Exceptions\ApiException;

/**
 * Portable HTTP chat-completion client (compatible with local Ollama / OpenAI-compatible APIs via .env).
 */
final class HttpAiProvider implements AiProviderInterface
{
    public function __construct(
        private readonly string $endpoint,
        private readonly string $apiKey,
        private readonly string $model,
        private readonly LoggerInterface $logger
    ) {
    }

    public function isEnabled(): bool
    {
        return $this->endpoint !== '';
    }

    public function summarize(string $systemPrompt, string $userQuestion, array $sanitizedFacts): string
    {
        if ($this->endpoint === '') {
            throw new ApiException('FEATURE_DISABLED', 'AI_ASSISTANT_ENDPOINT is not configured.', 503);
        }

        $payload = json_encode([
            'model' => $this->model,
            'messages' => [
                ['role' => 'system', 'content' => $systemPrompt],
                ['role' => 'user', 'content' => $userQuestion . "\n\nGrounded ERP Facts JSON:\n" . json_encode($sanitizedFacts, JSON_UNESCAPED_SLASHES)],
            ],
            'temperature' => 0.1,
        ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

        $headers = [
            'Content-Type: application/json',
        ];
        if ($this->apiKey !== '') {
            $headers[] = 'Authorization: Bearer ' . $this->apiKey;
        }

        $ctx = stream_context_create([
            'http' => [
                'method' => 'POST',
                'header' => implode("\r\n", $headers),
                'content' => (string) $payload,
                'timeout' => 15,
                'ignore_errors' => true,
            ],
        ]);

        $raw = @file_get_contents($this->endpoint, false, $ctx);
        if ($raw === false) {
            $this->logger->error('HttpAiProvider request failed', ['endpoint' => $this->endpoint]);
            throw new ApiException('AI_PROVIDER_UNREACHABLE', 'Configured AI provider endpoint is unreachable.', 502);
        }

        $decoded = json_decode($raw, true);
        if (is_array($decoded) && isset($decoded['choices'][0]['message']['content'])) {
            return (string) $decoded['choices'][0]['message']['content'];
        }
        if (is_array($decoded) && isset($decoded['message']['content'])) {
            return (string) $decoded['message']['content'];
        }

        throw new ApiException('AI_PROVIDER_ERROR', 'Unexpected response format from AI provider.', 502);
    }
}
