<?php

declare(strict_types=1);

namespace App\Database;

use PDO;
use Throwable;

/**
 * Manages the PDO MariaDB/MySQL connection and atomic transaction boundaries.
 */
final class Connection
{
    private ?PDO $pdo = null;

    /** @param array<string, mixed> $dbConfig */
    public function __construct(private readonly array $dbConfig)
    {
    }

    public function getPdo(): PDO
    {
        if ($this->pdo instanceof PDO) {
            return $this->pdo;
        }

        $host = (string) ($this->dbConfig['host'] ?? '127.0.0.1');
        $port = (int) ($this->dbConfig['port'] ?? 3306);
        $database = (string) ($this->dbConfig['database'] ?? 'sbm_stone');
        $charset = (string) ($this->dbConfig['charset'] ?? 'utf8mb4');
        $username = (string) ($this->dbConfig['username'] ?? 'root');
        $password = (string) ($this->dbConfig['password'] ?? '');
        $options = is_array($this->dbConfig['options'] ?? null) ? $this->dbConfig['options'] : [];

        $dsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=%s', $host, $port, $database, $charset);
        $this->pdo = new PDO($dsn, $username, $password, $options);

        return $this->pdo;
    }

    /**
     * Executes a callback inside a database transaction with automatic rollback on failure.
     *
     * @template T
     * @param callable(PDO): T $callback
     * @return T
     */
    public function transaction(callable $callback): mixed
    {
        $pdo = $this->getPdo();
        $started = !$pdo->inTransaction();

        if ($started) {
            $pdo->beginTransaction();
        }

        try {
            $result = $callback($pdo);
            if ($started && $pdo->inTransaction()) {
                $pdo->commit();
            }
            return $result;
        } catch (Throwable $e) {
            if ($started && $pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }
}
