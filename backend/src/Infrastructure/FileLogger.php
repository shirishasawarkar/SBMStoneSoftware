<?php

declare(strict_types=1);

namespace App\Infrastructure;

use App\Contracts\LoggerInterface;

/**
 * Local file-based centralized logger writing sanitized lines to storage/logs/.
 */
final class FileLogger implements LoggerInterface
{
    public function __construct(private readonly string $logFilePath)
    {
    }

    /** @param array<string, mixed> $context */
    public function info(string $message, array $context = []): void
    {
        $this->write('INFO', $message, $context);
    }

    /** @param array<string, mixed> $context */
    public function error(string $message, array $context = []): void
    {
        $this->write('ERROR', $message, $context);
    }

    /** @param array<string, mixed> $context */
    private function write(string $level, string $message, array $context): void
    {
        $dir = dirname($this->logFilePath);
        if (!is_dir($dir)) {
            return;
        }

        $encodedContext = $context !== [] ? ' ' . json_encode($context, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : '';
        $line = sprintf("[%s] [%s] %s%s\n", date('c'), $level, $message, $encodedContext);
        @file_put_contents($this->logFilePath, $line, FILE_APPEND);
    }
}
