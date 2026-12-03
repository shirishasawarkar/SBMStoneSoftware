<?php

declare(strict_types=1);

namespace App\Contracts;

/**
 * Portable file storage abstraction (local filesystem now, object storage later).
 */
interface StorageInterface
{
    public function put(string $relativeKey, string $contents): void;

    public function get(string $relativeKey): string;

    public function exists(string $relativeKey): bool;

    public function delete(string $relativeKey): void;
}
