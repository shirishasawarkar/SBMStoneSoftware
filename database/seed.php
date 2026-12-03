<?php

declare(strict_types=1);

/**
 * CLI Seed Runner for SBM Stone (supports idempotent .sql and .php seed scripts).
 * Usage: C:\xampp\php\php.exe database\seed.php
 */

use App\Bootstrap\Autoloader;
use App\Bootstrap\EnvLoader;
use App\Config\Config;
use App\Database\Connection;

$root = dirname(__DIR__);
require_once $root . '/backend/src/Bootstrap/Autoloader.php';

Autoloader::register('App\\', $root . '/backend/src');
EnvLoader::load($root . '/backend/.env');

$config = new Config($root . '/backend/config');
$connection = new Connection($config->get('database', []));
$pdo = $connection->getPdo();

$seedFiles = glob(__DIR__ . '/seeds/*.{sql,php}', GLOB_BRACE);
if ($seedFiles === false || $seedFiles === []) {
    echo "No seed files registered.\n";
    exit(0);
}
sort($seedFiles, SORT_STRING);

foreach ($seedFiles as $file) {
    $name = basename($file);
    echo "Running seed: {$name}...\n";

    if (str_ends_with($file, '.php')) {
        $runner = require $file;
        if (is_callable($runner)) {
            $connection->transaction(static function (PDO $tx) use ($runner, $config): void {
                $runner($tx, $config);
            });
        }
        continue;
    }

    $sql = file_get_contents($file);
    if ($sql === false) {
        fwrite(STDERR, "Failed to read seed: {$name}\n");
        exit(1);
    }

    $connection->transaction(static function (PDO $tx) use ($sql): void {
        $sqlWithoutComments = preg_replace('/^\s*--.*$/m', '', $sql) ?? $sql;
        $statements = array_filter(
            array_map('trim', preg_split('/;\s*(?:\r?\n|$)/', $sqlWithoutComments) ?: []),
            static fn(string $s): bool => $s !== ''
        );
        foreach ($statements as $statement) {
            $tx->exec($statement);
        }
    });
}

echo "Seeding completed.\n";
