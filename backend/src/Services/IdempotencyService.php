<?php

declare(strict_types=1);

namespace App\Services;

use App\Database\Connection;
use App\Exceptions\ApiException;
use App\Http\Request;

/**
 * Enforces per-company Idempotency-Key deduplication for financial & stock mutations.
 */
final class IdempotencyService
{
    public function __construct(private readonly Connection $connection)
    {
    }

    /**
     * Checks whether a request with this Idempotency-Key was already executed.
     *
     * @return array{status: int, body: string}|null
     */
    public function findReplay(int $companyId, Request $request): ?array
    {
        $key = trim((string) ($request->header('idempotency-key') ?? ''));
        if ($key === '') {
            return null;
        }

        $endpoint = $request->method . ':' . $request->path;
        $hash = hash('sha256', $request->rawBody !== '' ? $request->rawBody : json_encode($request->body));

        $stmt = $this->connection->getPdo()->prepare(
            'SELECT request_hash, response_status, response_body
             FROM idempotency_keys
             WHERE company_id = :company_id AND endpoint = :endpoint AND idempotency_key = :key
             LIMIT 1'
        );
        $stmt->execute([
            ':company_id' => $companyId,
            ':endpoint' => $endpoint,
            ':key' => $key,
        ]);
        $row = $stmt->fetch();
        if ($row === false) {
            return null;
        }

        if (!hash_equals((string) $row['request_hash'], $hash)) {
            throw new ApiException(
                'DUPLICATE_IDEMPOTENCY_KEY',
                'Idempotency-Key was already used with a different request payload.',
                409
            );
        }

        return [
            'status' => (int) $row['response_status'],
            'body' => (string) $row['response_body'],
        ];
    }

    public function store(int $companyId, Request $request, int $statusCode, string $responseBody): void
    {
        $key = trim((string) ($request->header('idempotency-key') ?? ''));
        if ($key === '') {
            return;
        }

        $endpoint = $request->method . ':' . $request->path;
        $hash = hash('sha256', $request->rawBody !== '' ? $request->rawBody : json_encode($request->body));

        $stmt = $this->connection->getPdo()->prepare(
            'INSERT IGNORE INTO idempotency_keys
             (company_id, idempotency_key, endpoint, request_hash, response_status, response_body)
             VALUES (:company_id, :key, :endpoint, :hash, :status, :body)'
        );
        $stmt->execute([
            ':company_id' => $companyId,
            ':key' => $key,
            ':endpoint' => $endpoint,
            ':hash' => $hash,
            ':status' => $statusCode,
            ':body' => $responseBody,
        ]);
    }
}
