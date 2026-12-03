<?php

declare(strict_types=1);

namespace App\Bootstrap;

/**
 * Lightweight PSR-4 autoloader so the backend runs cleanly on XAMPP without Composer.
 */
final class Autoloader
{
    public static function register(string $prefix, string $baseDir): void
    {
        $normalizedPrefix = trim($prefix, '\\') . '\\';
        $normalizedBaseDir = rtrim($baseDir, '/\\') . DIRECTORY_SEPARATOR;

        spl_autoload_register(static function (string $class) use ($normalizedPrefix, $normalizedBaseDir): void {
            if (!str_starts_with($class, $normalizedPrefix)) {
                return;
            }

            $relativeClass = substr($class, strlen($normalizedPrefix));
            $file = $normalizedBaseDir . str_replace('\\', DIRECTORY_SEPARATOR, $relativeClass) . '.php';

            if (is_file($file)) {
                require_once $file;
            }
        });
    }
}
