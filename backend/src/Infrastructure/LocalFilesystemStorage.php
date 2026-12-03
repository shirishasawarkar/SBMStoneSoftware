<?php

declare(strict_types=1);

namespace App\Infrastructure;

use App\Contracts\StorageInterface;
use RuntimeException;

/**
 * Local filesystem storage driver under backend/storage/uploads/.
 */
final class LocalFilesystemStorage implements StorageInterface
{
    private string $baseDir;

    public function __construct(string $baseDir)
    {
        $this->baseDir = rtrim($baseDir, '/\\');
    }

    public function put(string $relativeKey, string $contents): void
    {
        $path = $this->resolveSafePath($relativeKey);
        $dir = dirname($path);
        if (!is_dir($dir) && !mkdir($dir, 0775, true) && !is_dir($dir)) {
            throw new RuntimeException('Failed to create storage directory.');
        }

        if (file_put_contents($path, $contents) === false) {
            throw new RuntimeException('Failed to write stored file.');
        }
    }

    public function get(string $relativeKey): string
    {
        $path = $this->resolveSafePath($relativeKey);
        if (!is_file($path)) {
            throw new RuntimeException('Stored file not found.');
        }

        $data = file_get_contents($path);
        if ($data === false) {
            throw new RuntimeException('Failed to read stored file.');
        }

        return $data;
    }

    public function exists(string $relativeKey): bool
    {
        return is_file($this->resolveSafePath($relativeKey));
    }

    public function delete(string $relativeKey): void
    {
        $path = $this->resolveSafePath($relativeKey);
        if (is_file($path)) {
            @unlink($path);
        }
    }

    private function resolveSafePath(string $relativeKey): string
    {
        $clean = ltrim(str_replace(['\\', '..'], ['/', ''], $relativeKey), '/');
        if ($clean === '') {
            throw new RuntimeException('Invalid storage key.');
        }

        return $this->baseDir . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $clean);
    }
}
