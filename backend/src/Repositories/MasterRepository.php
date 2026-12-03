<?php

declare(strict_types=1);

namespace App\Repositories;

/**
 * Tenant-scoped PDO persistence for Customers, Suppliers, Products, and ProductRates.
 */
final class MasterRepository extends BaseRepository
{
    /** @return array{items: list<array<string, mixed>>, pagination: array<string, int>} */
    public function listCustomers(int $companyId, string $search = '', int $page = 1, int $perPage = 25): array
    {
        return $this->searchEntity('customers', ['code', 'name', 'phone', 'gstin'], $companyId, $search, $page, $perPage);
    }

    /** @return array{items: list<array<string, mixed>>, pagination: array<string, int>} */
    public function listSuppliers(int $companyId, string $search = '', int $page = 1, int $perPage = 25): array
    {
        return $this->searchEntity('suppliers', ['code', 'name', 'phone', 'supplier_type'], $companyId, $search, $page, $perPage);
    }

    /** @return array{items: list<array<string, mixed>>, pagination: array<string, int>} */
    public function listProducts(int $companyId, string $search = '', int $page = 1, int $perPage = 25): array
    {
        return $this->searchEntity('products', ['sku', 'name', 'category', 'hsn_code'], $companyId, $search, $page, $perPage);
    }

    /** @return array<string, mixed>|null */
    public function findCustomer(int $id, int $companyId): ?array
    {
        return $this->findScopedById('customers', $id, $companyId);
    }

    /** @return array<string, mixed>|null */
    public function findSupplier(int $id, int $companyId): ?array
    {
        return $this->findScopedById('suppliers', $id, $companyId);
    }

    /** @return array<string, mixed>|null */
    public function findProduct(int $id, int $companyId): ?array
    {
        return $this->findScopedById('products', $id, $companyId);
    }

    /** @param array<string, mixed> $data */
    public function createCustomer(int $companyId, array $data): int
    {
        $stmt = $this->pdo()->prepare(
            'INSERT INTO customers (company_id, code, name, gstin, phone, email, billing_address, shipping_address, credit_limit_paise, credit_days, is_active)
             VALUES (:company_id, :code, :name, :gstin, :phone, :email, :billing, :shipping, :limit_paise, :days, :active)'
        );
        $stmt->execute([
            ':company_id' => $companyId,
            ':code' => $data['code'],
            ':name' => $data['name'],
            ':gstin' => $data['gstin'],
            ':phone' => $data['phone'],
            ':email' => $data['email'],
            ':billing' => $data['billing_address'],
            ':shipping' => $data['shipping_address'],
            ':limit_paise' => $data['credit_limit_paise'],
            ':days' => $data['credit_days'],
            ':active' => $data['is_active'],
        ]);
        return (int) $this->pdo()->lastInsertId();
    }

    /** @param array<string, mixed> $data */
    public function updateCustomer(int $id, int $companyId, array $data): void
    {
        $stmt = $this->pdo()->prepare(
            'UPDATE customers
             SET code = :code, name = :name, gstin = :gstin, phone = :phone, email = :email,
                 billing_address = :billing, shipping_address = :shipping,
                 credit_limit_paise = :limit_paise, credit_days = :days, is_active = :active
             WHERE id = :id AND company_id = :company_id'
        );
        $stmt->execute([
            ':id' => $id,
            ':company_id' => $companyId,
            ':code' => $data['code'],
            ':name' => $data['name'],
            ':gstin' => $data['gstin'],
            ':phone' => $data['phone'],
            ':email' => $data['email'],
            ':billing' => $data['billing_address'],
            ':shipping' => $data['shipping_address'],
            ':limit_paise' => $data['credit_limit_paise'],
            ':days' => $data['credit_days'],
            ':active' => $data['is_active'],
        ]);
    }

    /** @param array<string, mixed> $data */
    public function createSupplier(int $companyId, array $data): int
    {
        $stmt = $this->pdo()->prepare(
            'INSERT INTO suppliers (company_id, code, name, supplier_type, gstin, phone, email, address, is_active)
             VALUES (:company_id, :code, :name, :type, :gstin, :phone, :email, :address, :active)'
        );
        $stmt->execute([
            ':company_id' => $companyId,
            ':code' => $data['code'],
            ':name' => $data['name'],
            ':type' => $data['supplier_type'],
            ':gstin' => $data['gstin'],
            ':phone' => $data['phone'],
            ':email' => $data['email'],
            ':address' => $data['address'],
            ':active' => $data['is_active'],
        ]);
        return (int) $this->pdo()->lastInsertId();
    }

    /** @param array<string, mixed> $data */
    public function updateSupplier(int $id, int $companyId, array $data): void
    {
        $stmt = $this->pdo()->prepare(
            'UPDATE suppliers
             SET code = :code, name = :name, supplier_type = :type, gstin = :gstin,
                 phone = :phone, email = :email, address = :address, is_active = :active
             WHERE id = :id AND company_id = :company_id'
        );
        $stmt->execute([
            ':id' => $id,
            ':company_id' => $companyId,
            ':code' => $data['code'],
            ':name' => $data['name'],
            ':type' => $data['supplier_type'],
            ':gstin' => $data['gstin'],
            ':phone' => $data['phone'],
            ':email' => $data['email'],
            ':address' => $data['address'],
            ':active' => $data['is_active'],
        ]);
    }

    /** @param array<string, mixed> $data */
    public function createProduct(int $companyId, array $data): int
    {
        $stmt = $this->pdo()->prepare(
            'INSERT INTO products (company_id, sku, name, category, hsn_code, default_unit, gst_rate_bps, is_active)
             VALUES (:company_id, :sku, :name, :category, :hsn, :unit, :gst_bps, :active)'
        );
        $stmt->execute([
            ':company_id' => $companyId,
            ':sku' => $data['sku'],
            ':name' => $data['name'],
            ':category' => $data['category'],
            ':hsn' => $data['hsn_code'],
            ':unit' => $data['default_unit'],
            ':gst_bps' => $data['gst_rate_bps'],
            ':active' => $data['is_active'],
        ]);
        return (int) $this->pdo()->lastInsertId();
    }

    /** @param array<string, mixed> $data */
    public function updateProduct(int $id, int $companyId, array $data): void
    {
        $stmt = $this->pdo()->prepare(
            'UPDATE products
             SET sku = :sku, name = :name, category = :category, hsn_code = :hsn,
                 default_unit = :unit, gst_rate_bps = :gst_bps, is_active = :active
             WHERE id = :id AND company_id = :company_id'
        );
        $stmt->execute([
            ':id' => $id,
            ':company_id' => $companyId,
            ':sku' => $data['sku'],
            ':name' => $data['name'],
            ':category' => $data['category'],
            ':hsn' => $data['hsn_code'],
            ':unit' => $data['default_unit'],
            ':gst_bps' => $data['gst_rate_bps'],
            ':active' => $data['is_active'],
        ]);
    }

    /** @return list<array<string, mixed>> */
    public function listRates(int $companyId, ?int $plantId = null, ?int $productId = null): array
    {
        $sql = 'SELECT pr.*, p.name AS product_name, p.sku, pl.name AS plant_name, c.name AS customer_name
                FROM product_rates pr
                INNER JOIN products p ON p.id = pr.product_id
                INNER JOIN plants pl ON pl.id = pr.plant_id
                LEFT JOIN customers c ON c.id = pr.customer_id
                WHERE pr.company_id = :company_id';
        $params = [':company_id' => $companyId];

        if ($plantId !== null) {
            $sql .= ' AND pr.plant_id = :plant_id';
            $params[':plant_id'] = $plantId;
        }
        if ($productId !== null) {
            $sql .= ' AND pr.product_id = :product_id';
            $params[':product_id'] = $productId;
        }

        $sql .= ' ORDER BY pr.effective_from DESC, pr.id DESC LIMIT 200';
        $stmt = $this->pdo()->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /** @param array<string, mixed> $data */
    public function createRate(int $companyId, int $actorUserId, array $data): int
    {
        $stmt = $this->pdo()->prepare(
            'INSERT INTO product_rates (company_id, plant_id, product_id, customer_id, unit_code, rate_paise, effective_from, effective_to, is_active, created_by_user_id)
             VALUES (:company_id, :plant_id, :product_id, :customer_id, :unit_code, :rate_paise, :eff_from, :eff_to, :active, :actor)'
        );
        $stmt->execute([
            ':company_id' => $companyId,
            ':plant_id' => $data['plant_id'],
            ':product_id' => $data['product_id'],
            ':customer_id' => $data['customer_id'],
            ':unit_code' => $data['unit_code'],
            ':rate_paise' => $data['rate_paise'],
            ':eff_from' => $data['effective_from'],
            ':eff_to' => $data['effective_to'],
            ':active' => $data['is_active'],
            ':actor' => $actorUserId,
        ]);
        return (int) $this->pdo()->lastInsertId();
    }

    /** @return array<string, mixed>|null */
    public function findEffectiveRate(
        int $companyId,
        int $plantId,
        int $productId,
        ?int $customerId,
        string $unitCode,
        string $onDate
    ): ?array {
        $stmt = $this->pdo()->prepare(
            'SELECT *
             FROM product_rates
             WHERE company_id = :company_id
               AND plant_id = :plant_id
               AND product_id = :product_id
               AND unit_code = :unit_code
               AND is_active = 1
               AND effective_from <= :on_date_from
               AND (effective_to IS NULL OR effective_to >= :on_date_to)
               AND (customer_id = :customer_id OR customer_id IS NULL)
             ORDER BY (customer_id IS NOT NULL) DESC, effective_from DESC, id DESC
             LIMIT 1'
        );
        $stmt->execute([
            ':company_id' => $companyId,
            ':plant_id' => $plantId,
            ':product_id' => $productId,
            ':unit_code' => $unitCode,
            ':on_date_from' => $onDate,
            ':on_date_to' => $onDate,
            ':customer_id' => $customerId ?? 0,
        ]);
        $row = $stmt->fetch();
        return $row === false ? null : $row;
    }

    /**
     * @param list<string> $searchColumns
     * @return array{items: list<array<string, mixed>>, pagination: array<string, int>}
     */
    private function searchEntity(
        string $table,
        array $searchColumns,
        int $companyId,
        string $search,
        int $page,
        int $perPage
    ): array {
        $where = "FROM {$table} WHERE company_id = :company_id";
        $params = [':company_id' => $companyId];

        $trimmed = trim($search);
        if ($trimmed !== '') {
            $likes = [];
            foreach ($searchColumns as $idx => $col) {
                $paramKey = ":q{$idx}";
                $likes[] = "{$col} LIKE {$paramKey}";
                $params[$paramKey] = '%' . $trimmed . '%';
            }
            $where .= ' AND (' . implode(' OR ', $likes) . ')';
        }

        return $this->paginateSql($where, '*', 'id DESC', $params, $page, $perPage);
    }
}
