<?php

declare(strict_types=1);

namespace App\Http;

/**
 * Standard JSON envelope response emitter per docs/architecture/API_STANDARDS.md.
 */
final class Response
{
    public static int $lastStatusCode = 200;

    /** @param array<string, mixed> $extraMeta */
    public static function json(
        mixed $data,
        int $statusCode = 200,
        string $requestId = '',
        array $extraMeta = []
    ): void {
        self::$lastStatusCode = $statusCode;
        if (!headers_sent()) {
            http_response_code($statusCode);
            header('Content-Type: application/json; charset=utf-8');
            header('X-Content-Type-Options: nosniff');
        }

        $meta = array_merge([
            'request_id' => $requestId,
            'timestamp' => date('c'),
        ], $extraMeta);

        echo json_encode([
            'success' => true,
            'data' => $data,
            'meta' => $meta,
        ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }

    /** @param array<string, mixed>|null $details */
    public static function error(
        string $code,
        string $message,
        int $statusCode = 400,
        ?array $details = null,
        string $requestId = ''
    ): void {
        self::$lastStatusCode = $statusCode;
        if (!headers_sent()) {
            http_response_code($statusCode);
            header('Content-Type: application/json; charset=utf-8');
            header('X-Content-Type-Options: nosniff');
        }

        $error = [
            'code' => $code,
            'message' => $message,
        ];
        if ($details !== null && $details !== []) {
            $error['details'] = $details;
        }

        echo json_encode([
            'success' => false,
            'error' => $error,
            'meta' => [
                'request_id' => $requestId,
                'timestamp' => date('c'),
            ],
        ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }
}
