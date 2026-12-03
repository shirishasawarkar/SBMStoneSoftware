<?php

declare(strict_types=1);

namespace App\Repositories;

/**
 * Append-only read queries for inventory balances, stock ledger, adjustments, and production batches.
 */
final class InventoryRepository extends BaseRepository
{
    /** @return list<array<string, mixed>> */
    public function listInventory(int $companyId, int $plantId): array
    {
        $stmt = $this->pdo()->prepare(
            'SELECT ii.*, p.sku, p.name AS product_name, p.category
             FROM inventory_items ii
             INNER JOIN products p ON p.id = ii.product_id
             WHERE ii.company_id = :cid AND ii.plant_id = :pid
             ORDER BY p.category ASC, p.name ASC'
        );
        $stmt->execute([':cid' => $companyId, ':pid' => $plantId]);
        return $stmt->fetchAll();
    }

    /** @return list<array<string, mixed>> */
    public function listLedger(int $companyId, int $plantId, ?int $productId = null, ?string $txnType = null): array
    {
        $sql = 'SELECT st.*, p.sku, p.name AS product_name, u.full_name AS created_by_name
                FROM stock_transactions st
                INNER JOIN products p ON p.id = st.product_id
                LEFT JOIN users u ON u.id = st.created_by_user_id
                WHERE st.company_id = :cid AND st.plant_id = :pid';
        $params = [':cid' => $companyId, ':pid' => $plantId];

        if ($productId !== null) {
            $sql .= ' AND st.product_id = :prod';
            $params[':prod'] = $productId;
        }
        if ($txnType !== null && $txnType !== '') {
            $sql .= ' AND st.txn_type = :ttype';
            $params[':ttype'] = $txnType;
        }

        $sql .= ' ORDER BY st.id DESC LIMIT 250';
        $stmt = $this->pdo()->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /** @return list<array<string, mixed>> */
    public function listAdjustments(int $companyId, int $plantId): array
    {
        $stmt = $this->pdo()->prepare(
            'SELECT sa.*, p.name AS product_name, ii.unit_code, u.full_name AS requested_by_name
             FROM stock_adjustments sa
             INNER JOIN inventory_items ii ON ii.id = sa.inventory_item_id
             INNER JOIN products p ON p.id = ii.product_id
             LEFT JOIN users u ON u.id = sa.requested_by_user_id
             WHERE sa.company_id = :cid AND sa.plant_id = :pid
             ORDER BY sa.id DESC LIMIT 200'
        );
        $stmt->execute([':cid' => $companyId, ':pid' => $plantId]);
        return $stmt->fetchAll();
    }

    /** @return list<array<string, mixed>> */
    public function listProduction(int $companyId, int $plantId): array
    {
        $stmt = $this->pdo()->prepare(
            'SELECT pr.*, p.name AS input_product_name
             FROM production_records pr
             INNER JOIN products p ON p.id = pr.input_product_id
             WHERE pr.company_id = :cid AND pr.plant_id = :pid
             ORDER BY pr.id DESC LIMIT 200'
        );
        $stmt->execute([':cid' => $companyId, ':pid' => $plantId]);
        $rows = $stmt->fetchAll();

        foreach ($rows as &$row) {
            $oStmt = $this->pdo()->prepare(
                'SELECT po.*, p.name AS output_product_name
                 FROM production_outputs po
                 INNER JOIN products p ON p.id = po.output_product_id
                 WHERE po.production_record_id = :rid'
            );
            $oStmt->execute([':rid' => (int) $row['id']]);
            $row['outputs'] = $oStmt->fetchAll();
        }
        return $rows;
    }
}
