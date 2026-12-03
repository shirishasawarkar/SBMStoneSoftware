<?php

declare(strict_types=1);

namespace App\Config;

/**
 * Loads PHP array configuration files from backend/config/.
 */
final class Config
{
    /** @var array<string, mixed> */
    private array $items = [];

    public function __construct(string $configDir)
    {
        $files = glob(rtrim($configDir, '/\\') . DIRECTORY_SEPARATOR . '*.php');
        if ($files === false) {
            return;
        }

        foreach ($files as $file) {
            $key = basename($file, '.php');
            $loaded = require $file;
            if (is_array($loaded)) {
                $this->items[$key] = $loaded;
            }
        }
    }

    public function get(string $dotKey, mixed $default = null): mixed
    {
        $segments = explode('.', $dotKey);
        $current = $this->items;

        foreach ($segments as $segment) {
            if (!is_array($current) || !array_key_exists($segment, $current)) {
                return $default;
            }
            $current = $current[$segment];
        }

        return $current;
    }
}
