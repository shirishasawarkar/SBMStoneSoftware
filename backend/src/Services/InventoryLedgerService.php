<?php

declare(strict_types=1);

namespace App\Services;

use App\Exceptions\ApiException;
use App\Http\RequestContext;
use PDO;

/**
 * Atomic, append-only stock transaction ledger enforcing negative-stock prevention.
 */
final class InventoryLedgerService
{
    /**
     * Must be invoked inside an active database transaction.
     *
     * @return array{inventory_item_id: int, balance_after_qty: string, transaction_id: int}
     */
    public function applyMovement(
        PDO $pdo,
        RequestContext $context,
        int $productId,
        string $unitCode,
        string $txnType,
        string $qtyDelta,
        string $referenceType,
        int $referenceId,
        ?string $reason = null,
        ?int $approvedByUserId = null,
        bool $allowNegativeOverride = false
    ): array {
        $companyId = (int) $context->companyId;
        $plantId = (int) $context->plantId;

        // Ensure item row exists before row lock
        $pdo->prepare(
            'INSERT IGNORE INTO inventory_items (company_id, plant_id, product_id, unit_code, current_qty, reorder_level_qty)
             VALUES (:cid, :pid, :prod, :unit, 0.000, 0.000)'
        )->execute([
            ':cid' => $companyId,
            ':pid' => $plantId,
            ':prod' => $productId,
            ':unit' => $unitCode,
        ]);

        $lockStmt = $pdo->prepare(
            'SELECT id, current_qty
             FROM inventory_items
             WHERE company_id = :cid AND plant_id = :pid AND product_id = :prod AND unit_code = :unit
             FOR UPDATE'
        );
        $lockStmt->execute([
            ':cid' => $companyId,
            ':pid' => $plantId,
            ':prod' => $productId,
            ':unit' => $unitCode,
        ]);
        $item = $lockStmt->fetch();
        if ($item === false) {
            throw new ApiException('NOT_FOUND', 'Inventory item record could not be locked.', 404);
        }

        $itemId = (int) $item['id'];
        $currentQty = (string) $item['current_qty'];
        $newBalance = bcadd($currentQty, $qtyDelta, 3);

        if (bccomp($newBalance, '0.000', 3) < 0 && !$allowNegativeOverride) {
            throw new ApiException(
                'NEGATIVE_STOCK',
                "Insufficient stock (current: {$currentQty}, requested change: {$qtyDelta}).",
                409
            );
        }

        $pdo->prepare('UPDATE inventory_items SET current_qty = :bal WHERE id = :id')
            ->execute([':bal' => $newBalance, ':id' => $itemId]);

        $txnStmt = $pdo->prepare(
            'INSERT INTO stock_transactions
             (company_id, plant_id, inventory_item_id, product_id, txn_type, qty_delta, balance_after_qty, reference_type, reference_id, reason, approved_by_user_id, created_by_user_id)
             VALUES (:cid, :pid, :ii_id, :prod, :ttype, :delta, :bal, :rtype, :rid, :reason, :app_by, :actor)'
        );
        $txnStmt->execute([
            ':cid' => $companyId,
            ':pid' => $plantId,
            ':ii_id' => $itemId,
            ':prod' => $productId,
            ':ttype' => $txnType,
            ':delta' => $qtyDelta,
            ':bal' => $newBalance,
            ':rtype' => $referenceType,
            ':rid' => $referenceId,
            ':reason' => $reason,
            ':app_by' => $approvedByUserId,
            ':actor' => $context->userId,
        ]);

        return [
            'inventory_item_id' => $itemId,
            'balance_after_qty' => $newBalance,
            'transaction_id' => (int) $pdo->lastInsertId(),
        ];
    }
}
