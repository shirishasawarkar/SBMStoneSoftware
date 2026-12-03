<?php

declare(strict_types=1);

namespace App\Http;

/**
 * HTTP request wrapper parsed from PHP superglobals, plus resolved RequestContext.
 */
final class Request
{
    public ?RequestContext $context = null;

    /**
     * @param array<string, string> $headers
     * @param array<string, mixed> $query
     * @param array<string, mixed> $body
     * @param array<string, string> $routeParams
     */
    public function __construct(
        public readonly string $requestId,
        public readonly string $method,
        public readonly string $path,
        public readonly array $headers,
        public readonly array $query,
        public readonly array $body,
        public array $routeParams = [],
        public readonly string $rawBody = ''
    ) {
    }

    public static function fromGlobals(string $requestId): self
    {
        $method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
        $rawUri = (string) ($_SERVER['REQUEST_URI'] ?? '/');
        $uriPath = (string) (parse_url($rawUri, PHP_URL_PATH) ?: '/');

        $path = self::normalizePath($uriPath);
        $headers = self::extractHeaders();
        $rawBody = (string) (file_get_contents('php://input') ?: '');
        $body = self::extractBody($rawBody);

        return new self($requestId, $method, $path, $headers, $_GET, $body, [], $rawBody);
    }

    public function header(string $name, ?string $default = null): ?string
    {
        $key = strtolower($name);
        return $this->headers[$key] ?? $default;
    }

    public function input(string $key, mixed $default = null): mixed
    {
        return $this->body[$key] ?? $default;
    }

    public function queryParam(string $key, mixed $default = null): mixed
    {
        return $this->query[$key] ?? $default;
    }

    public function param(string $key, ?string $default = null): ?string
    {
        return $this->routeParams[$key] ?? $default;
    }

    private static function normalizePath(string $uriPath): string
    {
        $prefixes = ['/sbm-stone/backend/public', '/sbm-stone/api', '/sbm/backend/public', '/sbm/api'];
        $scriptDir = str_replace('\\', '/', dirname((string) ($_SERVER['SCRIPT_NAME'] ?? '')));
        if ($scriptDir !== '' && $scriptDir !== '/') {
            $prefixes[] = rtrim($scriptDir, '/');
        }

        $lowerPath = strtolower($uriPath);
        foreach ($prefixes as $prefix) {
            $lowerPrefix = strtolower($prefix);
            if ($lowerPrefix !== '' && str_starts_with($lowerPath, $lowerPrefix)) {
                $uriPath = substr($uriPath, strlen($prefix));
                break;
            }
        }

        $normalized = '/' . ltrim($uriPath, '/');
        return $normalized === '/' ? '/' : rtrim($normalized, '/');
    }

    /** @return array<string, string> */
    private static function extractHeaders(): array
    {
        $headers = [];
        foreach ($_SERVER as $key => $value) {
            if (str_starts_with($key, 'HTTP_')) {
                $name = strtolower(str_replace('_', '-', substr($key, 5)));
                $headers[$name] = (string) $value;
            }
        }
        if (isset($_SERVER['CONTENT_TYPE'])) {
            $headers['content-type'] = (string) $_SERVER['CONTENT_TYPE'];
        }
        return $headers;
    }

    /** @return array<string, mixed> */
    private static function extractBody(string $raw): array
    {
        if (trim($raw) === '') {
            return $_POST;
        }

        $decoded = json_decode($raw, true);
        return is_array($decoded) ? $decoded : $_POST;
    }
}
