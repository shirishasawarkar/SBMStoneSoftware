<?php

declare(strict_types=1);

namespace App\Services;

use App\Database\Connection;
use App\Exceptions\ApiException;
use App\Http\RequestContext;
use App\Repositories\MasterRepository;
use PDO;

/**
 * Orchestrates inward stock receipts, crusher production batches, and authorized adjustments.
 */
final class ProductionService
{
    public function __construct(
        private readonly Connection $connection,
        private readonly InventoryLedgerService $ledger,
        private readonly MasterRepository $masters,
        private readonly AuditService $audit
    ) {
    }

    /** @param array<string, mixed> $data @return array<string, mixed> */
    public function recordInward(RequestContext $context, array $data): array
    {
        $companyId = (int) $context->companyId;
        if ($this->masters->findProduct((int) $data['product_id'], $companyId) === null) {
            throw new ApiException('NOT_FOUND', 'Product not found.', 404);
        }

        return $this->connection->transaction(function (PDO $pdo) use ($context, $companyId, $data): array {
            $res = $this->ledger->applyMovement(
                $pdo,
                $context,
                (int) $data['product_id'],
                (string) $data['unit_code'],
                'INWARD_PURCHASE',
                (string) $data['quantity'],
                'inward_receipt',
                (int) $data['reference_id'],
                (string) $data['reason']
            );
            $this->audit->record(
                $pdo,
                $companyId,
                $context->plantId,
                $context->userId,
                'STOCK_INWARD',
                'stock_transaction',
                $res['transaction_id'],
                null,
                $res
            );
            return $res;
        });
    }

    /** @param array<string, mixed> $data @return array<string, mixed> */
    public function postProduction(RequestContext $context, array $data): array
    {
        $companyId = (int) $context->companyId;
        $plantId = (int) $context->plantId;

        if ($this->masters->findProduct((int) $data['input_product_id'], $companyId) === null) {
            throw new ApiException('NOT_FOUND', 'Input raw product not found.', 404);
        }
        foreach ($data['outputs'] as $out) {
            if ($this->masters->findProduct((int) $out['output_product_id'], $companyId) === null) {
                throw new ApiException('NOT_FOUND', 'Output aggregate product not found.', 404);
            }
        }

        return $this->connection->transaction(function (PDO $pdo) use ($context, $companyId, $plantId, $data): array {
            $seq = (int) $pdo->query("SELECT COUNT(*) FROM production_records WHERE company_id = {$companyId}")->fetchColumn() + 1;
            $batchNo = sprintf('PRD-%s-%04d', date('ym'), $seq);

            $stmt = $pdo->prepare(
                'INSERT INTO production_records
                 (company_id, plant_id, batch_number, shift_date, shift_code, crusher_machinery_id, input_product_id, input_unit_code, input_consumed_qty, running_hours, status, created_by_user_id)
                 VALUES (:cid, :pid, :bno, :sdate, :scode, :mid, :iprod, :iunit, :iqty, :hrs, \'POSTED\', :actor)'
            );
            $stmt->execute([
                ':cid' => $companyId,
                ':pid' => $plantId,
                ':bno' => $batchNo,
                ':sdate' => $data['shift_date'],
                ':scode' => $data['shift_code'],
                ':mid' => $data['crusher_machinery_id'],
                ':iprod' => $data['input_product_id'],
                ':iunit' => $data['input_unit_code'],
                ':iqty' => $data['input_consumed_qty'],
                ':hrs' => $data['running_hours'],
                ':actor' => $context->userId,
            ]);
            $prodRecId = (int) $pdo->lastInsertId();

            // Consume raw boulder input
            $this->ledger->applyMovement(
                $pdo,
                $context,
                (int) $data['input_product_id'],
                (string) $data['input_unit_code'],
                'PRODUCTION_CONSUME',
                bcmul((string) $data['input_consumed_qty'], '-1', 3),
                'production_record',
                $prodRecId,
                "Crusher batch {$batchNo} consumption"
            );

            // Credit multi-size aggregate outputs
            $outStmt = $pdo->prepare(
                'INSERT INTO production_outputs (production_record_id, output_product_id, unit_code, output_qty, yield_percent)
                 VALUES (:rid, :oprod, :unit, :qty, :yield)'
            );
            foreach ($data['outputs'] as $out) {
                $yield = bcdiv(bcmul((string) $out['output_qty'], '100', 4), (string) $data['input_consumed_qty'], 2);
                $outStmt->execute([
                    ':rid' => $prodRecId,
                    ':oprod' => $out['output_product_id'],
                    ':unit' => $out['unit_code'],
                    ':qty' => $out['output_qty'],
                    ':yield' => $yield,
                ]);

                $this->ledger->applyMovement(
                    $pdo,
                    $context,
                    (int) $out['output_product_id'],
                    (string) $out['unit_code'],
                    'PRODUCTION_OUTPUT',
                    (string) $out['output_qty'],
                    'production_record',
                    $prodRecId,
                    "Crusher batch {$batchNo} output"
                );
            }

            $record = $pdo->query("SELECT * FROM production_records WHERE id = {$prodRecId}")->fetch() ?: [];
            $record['outputs'] = $pdo->query("SELECT * FROM production_outputs WHERE production_record_id = {$prodRecId}")->fetchAll();

            $this->audit->record($pdo, $companyId, $plantId, $context->userId, 'PRODUCTION_POST', 'production_record', $prodRecId, null, $record);
            return $record;
        });
    }

    /** @param array<string, mixed> $data @return array<string, mixed> */
    public function requestAdjustment(RequestContext $context, array $data): array
    {
        $companyId = (int) $context->companyId;
        $plantId = (int) $context->plantId;
        if ($this->masters->findProduct((int) $data['product_id'], $companyId) === null) {
            throw new ApiException('NOT_FOUND', 'Product not found.', 404);
        }

        return $this->connection->transaction(function (PDO $pdo) use ($context, $companyId, $plantId, $data): array {
            $pdo->prepare(
                'INSERT IGNORE INTO inventory_items (company_id, plant_id, product_id, unit_code, current_qty, reorder_level_qty)
                 VALUES (:cid, :pid, :prod, :unit, 0.000, 0.000)'
            )->execute([
                ':cid' => $companyId,
                ':pid' => $plantId,
                ':prod' => $data['product_id'],
                ':unit' => $data['unit_code'],
            ]);

            $iiStmt = $pdo->prepare(
                'SELECT id FROM inventory_items WHERE company_id = :cid AND plant_id = :pid AND product_id = :prod AND unit_code = :unit LIMIT 1'
            );
            $iiStmt->execute([
                ':cid' => $companyId,
                ':pid' => $plantId,
                ':prod' => $data['product_id'],
                ':unit' => $data['unit_code'],
            ]);
            $itemId = (int) $iiStmt->fetchColumn();

            $stmt = $pdo->prepare(
                'INSERT INTO stock_adjustments
                 (company_id, plant_id, inventory_item_id, adjustment_qty, allow_negative, reason, requested_by_user_id, status)
                 VALUES (:cid, :pid, :ii, :qty, :neg, :reason, :req_by, \'PENDING\')'
            );
            $stmt->execute([
                ':cid' => $companyId,
                ':pid' => $plantId,
                ':ii' => $itemId,
                ':qty' => $data['adjustment_qty'],
                ':neg' => $data['allow_negative'],
                ':reason' => $data['reason'],
                ':req_by' => $context->userId,
            ]);
            $adjId = (int) $pdo->lastInsertId();
            $row = $pdo->query("SELECT * FROM stock_adjustments WHERE id = {$adjId}")->fetch() ?: [];
            $this->audit->record($pdo, $companyId, $plantId, $context->userId, 'STOCK_ADJUST_REQUEST', 'stock_adjustment', $adjId, null, $row);
            return $row;
        });
    }

    /** @return array<string, mixed> */
    public function reviewAdjustment(RequestContext $context, int $adjustmentId, bool $approve): array
    {
        $companyId = (int) $context->companyId;
        $plantId = (int) $context->plantId;

        return $this->connection->transaction(function (PDO $pdo) use ($context, $companyId, $plantId, $adjustmentId, $approve): array {
            $stmt = $pdo->prepare(
                'SELECT sa.*, ii.product_id, ii.unit_code
                 FROM stock_adjustments sa
                 INNER JOIN inventory_items ii ON ii.id = sa.inventory_item_id
                 WHERE sa.id = :id AND sa.company_id = :cid AND sa.plant_id = :pid
                 FOR UPDATE'
            );
            $stmt->execute([':id' => $adjustmentId, ':cid' => $companyId, ':pid' => $plantId]);
            $before = $stmt->fetch();
            if ($before === false) {
                throw new ApiException('NOT_FOUND', 'Stock adjustment request not found.', 404);
            }
            if ($before['status'] !== 'PENDING') {
                throw new ApiException('CONFLICT', 'Stock adjustment has already been reviewed.', 409);
            }

            if ($approve) {
                $qty = (string) $before['adjustment_qty'];
                $txnType = bccomp($qty, '0.000', 3) >= 0 ? 'ADJUSTMENT_IN' : 'ADJUSTMENT_OUT';
                $this->ledger->applyMovement(
                    $pdo,
                    $context,
                    (int) $before['product_id'],
                    (string) $before['unit_code'],
                    $txnType,
                    $qty,
                    'stock_adjustment',
                    $adjustmentId,
                    (string) $before['reason'],
                    $context->userId,
                    (int) $before['allow_negative'] === 1
                );
            }

            $newStatus = $approve ? 'APPROVED' : 'REJECTED';
            $pdo->prepare(
                'UPDATE stock_adjustments SET status = :st, approved_by_user_id = :app, reviewed_at = NOW() WHERE id = :id'
            )->execute([':st' => $newStatus, ':app' => $context->userId, ':id' => $adjustmentId]);

            $after = $pdo->query("SELECT * FROM stock_adjustments WHERE id = {$adjustmentId}")->fetch() ?: [];
            $this->audit->record(
                $pdo,
                $companyId,
                $plantId,
                $context->userId,
                $approve ? 'STOCK_ADJUST_APPROVE' : 'STOCK_ADJUST_REJECT',
                'stock_adjustment',
                $adjustmentId,
                $before,
                $after
            );
            return $after;
        });
    }
}
