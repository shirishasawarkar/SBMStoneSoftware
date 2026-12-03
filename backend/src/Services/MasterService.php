<?php

declare(strict_types=1);

namespace App\Services;

use App\Database\Connection;
use App\Exceptions\ApiException;
use App\Http\RequestContext;
use App\Repositories\MasterRepository;
use App\Repositories\PlantRepository;
use PDO;
use PDOException;

/**
 * Business rules, uniqueness conflict handling, and audit logging for Master Data & Rates.
 */
final class MasterService
{
    public function __construct(
        private readonly Connection $connection,
        private readonly MasterRepository $masters,
        private readonly PlantRepository $plants,
        private readonly AuditService $audit
    ) {
    }

    /** @param array<string, mixed> $data @return array<string, mixed> */
    public function createCustomer(RequestContext $context, array $data): array
    {
        $companyId = (int) $context->companyId;
        return $this->runUniqueMutation(function (PDO $pdo) use ($context, $companyId, $data): array {
            $id = $this->masters->createCustomer($companyId, $data);
            $created = $this->masters->findCustomer($id, $companyId) ?? [];
            $this->audit->record($pdo, $companyId, null, $context->userId, 'CUSTOMER_CREATE', 'customer', $id, null, $created);
            return $created;
        }, 'Customer code already exists in this company.');
    }

    /** @param array<string, mixed> $data @return array<string, mixed> */
    public function updateCustomer(RequestContext $context, int $id, array $data): array
    {
        $companyId = (int) $context->companyId;
        $before = $this->masters->findCustomer($id, $companyId);
        if ($before === null) {
            throw new ApiException('NOT_FOUND', 'Customer not found.', 404);
        }

        return $this->runUniqueMutation(function (PDO $pdo) use ($context, $companyId, $id, $data, $before): array {
            $this->masters->updateCustomer($id, $companyId, $data);
            $after = $this->masters->findCustomer($id, $companyId) ?? [];
            $this->audit->record($pdo, $companyId, null, $context->userId, 'CUSTOMER_UPDATE', 'customer', $id, $before, $after);
            return $after;
        }, 'Customer code already exists in this company.');
    }

    /** @param array<string, mixed> $data @return array<string, mixed> */
    public function createSupplier(RequestContext $context, array $data): array
    {
        $companyId = (int) $context->companyId;
        return $this->runUniqueMutation(function (PDO $pdo) use ($context, $companyId, $data): array {
            $id = $this->masters->createSupplier($companyId, $data);
            $created = $this->masters->findSupplier($id, $companyId) ?? [];
            $this->audit->record($pdo, $companyId, null, $context->userId, 'SUPPLIER_CREATE', 'supplier', $id, null, $created);
            return $created;
        }, 'Supplier code already exists in this company.');
    }

    /** @param array<string, mixed> $data @return array<string, mixed> */
    public function updateSupplier(RequestContext $context, int $id, array $data): array
    {
        $companyId = (int) $context->companyId;
        $before = $this->masters->findSupplier($id, $companyId);
        if ($before === null) {
            throw new ApiException('NOT_FOUND', 'Supplier not found.', 404);
        }

        return $this->runUniqueMutation(function (PDO $pdo) use ($context, $companyId, $id, $data, $before): array {
            $this->masters->updateSupplier($id, $companyId, $data);
            $after = $this->masters->findSupplier($id, $companyId) ?? [];
            $this->audit->record($pdo, $companyId, null, $context->userId, 'SUPPLIER_UPDATE', 'supplier', $id, $before, $after);
            return $after;
        }, 'Supplier code already exists in this company.');
    }

    /** @param array<string, mixed> $data @return array<string, mixed> */
    public function createProduct(RequestContext $context, array $data): array
    {
        $companyId = (int) $context->companyId;
        return $this->runUniqueMutation(function (PDO $pdo) use ($context, $companyId, $data): array {
            $id = $this->masters->createProduct($companyId, $data);
            $created = $this->masters->findProduct($id, $companyId) ?? [];
            $this->audit->record($pdo, $companyId, null, $context->userId, 'PRODUCT_CREATE', 'product', $id, null, $created);
            return $created;
        }, 'Product SKU already exists in this company.');
    }

    /** @param array<string, mixed> $data @return array<string, mixed> */
    public function updateProduct(RequestContext $context, int $id, array $data): array
    {
        $companyId = (int) $context->companyId;
        $before = $this->masters->findProduct($id, $companyId);
        if ($before === null) {
            throw new ApiException('NOT_FOUND', 'Product not found.', 404);
        }

        return $this->runUniqueMutation(function (PDO $pdo) use ($context, $companyId, $id, $data, $before): array {
            $this->masters->updateProduct($id, $companyId, $data);
            $after = $this->masters->findProduct($id, $companyId) ?? [];
            $this->audit->record($pdo, $companyId, null, $context->userId, 'PRODUCT_UPDATE', 'product', $id, $before, $after);
            return $after;
        }, 'Product SKU already exists in this company.');
    }

    /** @param array<string, mixed> $data @return array<string, mixed> */
    public function createRate(RequestContext $context, array $data): array
    {
        $companyId = (int) $context->companyId;
        $plantId = (int) $data['plant_id'];

        if (!$context->canAccessPlant($plantId) || $this->plants->findById($plantId, $companyId) === null) {
            throw new ApiException('TENANT_ACCESS_DENIED', 'Plant not found or not permitted.', 403);
        }
        if ($this->masters->findProduct((int) $data['product_id'], $companyId) === null) {
            throw new ApiException('NOT_FOUND', 'Product not found in active company.', 404);
        }
        if ($data['customer_id'] !== null && $this->masters->findCustomer((int) $data['customer_id'], $companyId) === null) {
            throw new ApiException('NOT_FOUND', 'Customer not found in active company.', 404);
        }

        return $this->connection->transaction(function (PDO $pdo) use ($context, $companyId, $plantId, $data): array {
            $id = $this->masters->createRate($companyId, $context->userId, $data);
            $stmt = $pdo->prepare('SELECT * FROM product_rates WHERE id = :id');
            $stmt->execute([':id' => $id]);
            $created = $stmt->fetch() ?: [];

            $this->audit->record($pdo, $companyId, $plantId, $context->userId, 'PRODUCT_RATE_CREATE', 'product_rate', $id, null, $created);
            return $created;
        });
    }

    /** @param callable(PDO): array<string, mixed> $callback @return array<string, mixed> */
    private function runUniqueMutation(callable $callback, string $conflictMessage): array
    {
        try {
            return $this->connection->transaction($callback);
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                throw new ApiException('CONFLICT', $conflictMessage, 409);
            }
            throw $e;
        }
    }
}
