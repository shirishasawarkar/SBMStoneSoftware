<?php

declare(strict_types=1);

namespace App\Http;

/**
 * Applies strict local/configured CORS headers for Astro <-> PHP communication.
 */
final class CorsMiddleware
{
    /** @param array<string, mixed> $corsConfig */
    public function __construct(private readonly array $corsConfig)
    {
    }

    /**
     * Returns true when an OPTIONS preflight request has been terminated.
     */
    public function handle(Request $request): bool
    {
        $origin = $request->header('origin');
        $allowedOrigins = $this->corsConfig['allowed_origins'] ?? [];

        if ($origin !== null && in_array($origin, $allowedOrigins, true)) {
            header('Access-Control-Allow-Origin: ' . $origin);
            header('Vary: Origin');
            if (($this->corsConfig['allow_credentials'] ?? true) === true) {
                header('Access-Control-Allow-Credentials: true');
            }
            header('Access-Control-Allow-Methods: ' . implode(', ', $this->corsConfig['allowed_methods'] ?? ['GET', 'POST', 'OPTIONS']));
            header('Access-Control-Allow-Headers: ' . implode(', ', $this->corsConfig['allowed_headers'] ?? ['Content-Type']));
            header('Access-Control-Max-Age: ' . (int) ($this->corsConfig['max_age'] ?? 600));
        }

        if ($request->method === 'OPTIONS') {
            http_response_code(204);
            return true;
        }

        return false;
    }
}
