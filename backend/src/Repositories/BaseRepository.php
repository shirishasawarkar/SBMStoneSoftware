<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Database\Connection;
use PDO;

/**
 * Base repository providing shared PDO access and tenant-scoped query helpers.
 */
abstract class BaseRepository
{
    public function __construct(protected readonly Connection $connection)
    {
    }

    protected function pdo(): PDO
    {
        return $this->connection->getPdo();
    }

    /**
     * Fetches a single row scoped strictly to company_id (and optional plant_id).
     *
     * @return array<string, mixed>|null
     */
    protected function findScopedById(
        string $table,
        int $id,
        int $companyId,
        ?int $plantId = null
    ): ?array {
        $sql = "SELECT * FROM {$table} WHERE id = :id AND company_id = :company_id";
        $params = [':id' => $id, ':company_id' => $companyId];

        if ($plantId !== null) {
            $sql .= ' AND plant_id = :plant_id';
            $params[':plant_id'] = $plantId;
        }

        $sql .= ' LIMIT 1';
        $stmt = $this->pdo()->prepare($sql);
        $stmt->execute($params);
        $row = $stmt->fetch();

        return $row === false ? null : $row;
    }

    /**
     * Executes a paginated SELECT query with safe allowlisted ordering.
     *
     * @param array<string, mixed> $params
     * @return array{items: list<array<string, mixed>>, pagination: array{page: int, per_page: int, total_items: int, total_pages: int}}
     */
    protected function paginateSql(
        string $baseFromAndWhere,
        string $selectColumns,
        string $orderBySql,
        array $params,
        int $page = 1,
        int $perPage = 25
    ): array {
        $page = max(1, $page);
        $perPage = min(100, max(1, $perPage));
        $offset = ($page - 1) * $perPage;

        $countStmt = $this->pdo()->prepare("SELECT COUNT(*) {$baseFromAndWhere}");
        $countStmt->execute($params);
        $totalItems = (int) $countStmt->fetchColumn();
        $totalPages = max(1, (int) ceil($totalItems / $perPage));

        $dataSql = "SELECT {$selectColumns} {$baseFromAndWhere} ORDER BY {$orderBySql} LIMIT {$perPage} OFFSET {$offset}";
        $dataStmt = $this->pdo()->prepare($dataSql);
        $dataStmt->execute($params);
        $items = $dataStmt->fetchAll();

        return [
            'items' => $items,
            'pagination' => [
                'page' => $page,
                'per_page' => $perPage,
                'total_items' => $totalItems,
                'total_pages' => $totalPages,
            ],
        ];
    }
}
