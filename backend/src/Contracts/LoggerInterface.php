<?php

declare(strict_types=1);

namespace App\Contracts;

/**
 * Centralized application logger interface.
 */
interface LoggerInterface
{
    /** @param array<string, mixed> $context */
    public function info(string $message, array $context = []): void;

    /** @param array<string, mixed> $context */
    public function error(string $message, array $context = []): void;
}
