<?php

declare(strict_types=1);

/**
 * CLI Migration Runner for SBM Stone (MariaDB/MySQL via PDO).
 * Usage: C:\xampp\php\php.exe database\migrate.php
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

$pdo->exec(
    'CREATE TABLE IF NOT EXISTS schema_migrations (
        id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        version VARCHAR(191) NOT NULL UNIQUE,
        checksum CHAR(64) NOT NULL,
        applied_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
);

$migrationFiles = glob(__DIR__ . '/migrations/*.sql');
if ($migrationFiles === false || $migrationFiles === []) {
    echo "No migration files found.\n";
    exit(0);
}
sort($migrationFiles, SORT_STRING);

$appliedStmt = $pdo->query('SELECT version, checksum FROM schema_migrations');
$applied = [];
foreach ($appliedStmt->fetchAll() as $row) {
    $applied[$row['version']] = $row['checksum'];
}

$executedCount = 0;
foreach ($migrationFiles as $file) {
    $version = basename($file);
    $sql = file_get_contents($file);
    if ($sql === false) {
        fwrite(STDERR, "Failed to read migration: {$version}\n");
        exit(1);
    }

    $checksum = hash('sha256', $sql);
    if (isset($applied[$version])) {
        if ($applied[$version] !== $checksum) {
            fwrite(STDERR, "Checksum mismatch for already-applied migration {$version}. Aborting.\n");
            exit(1);
        }
        continue;
    }

    echo "Applying migration: {$version}...\n";
    $sqlWithoutComments = preg_replace('/^\s*--.*$/m', '', $sql) ?? $sql;
    $statements = array_filter(
        array_map('trim', preg_split('/;\s*(?:\r?\n|$)/', $sqlWithoutComments) ?: []),
        static fn(string $s): bool => $s !== ''
    );

    foreach ($statements as $statement) {
        $pdo->exec($statement);
    }

    $insert = $pdo->prepare('INSERT INTO schema_migrations (version, checksum) VALUES (:version, :checksum)');
    $insert->execute([
        ':version' => $version,
        ':checksum' => $checksum,
    ]);
    $executedCount++;
}

echo $executedCount === 0
    ? "Database schema is already up to date.\n"
    : "Applied {$executedCount} migration(s) successfully.\n";
