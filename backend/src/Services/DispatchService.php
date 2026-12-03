<?php

declare(strict_types=1);

namespace App\Services;

use App\Database\Connection;
use App\Exceptions\ApiException;
use App\Http\RequestContext;
use App\Repositories\MasterRepository;
use App\Repositories\OperationsRepository;
use PDO;

/**
 * Handles multi-dispatch creation with booking SELECT ... FOR UPDATE balance locking and delivery tracking.
 */
final class DispatchService
{
    /** @var callable(PDO, RequestContext, int, string, int, string): void|null */
    private $stockDeductionHook = null;

    public function __construct(
        private readonly Connection $connection,
        private readonly OperationsRepository $ops,
        private readonly MasterRepository $masters,
        private readonly AuditService $audit
    ) {
    }

    /**
     * Allows Phase 8 InventoryLedgerService to hook atomic stock deduction inside the same DB transaction.
     *
     * @param callable(PDO, RequestContext, int, string, int, string): void $hook
     */
    public function setStockDeductionHook(callable $hook): void
    {
        $this->stockDeductionHook = $hook;
    }

    /** @param array<string, mixed> $data @return array<string, mixed> */
    public function createDispatch(RequestContext $context, array $data, ?string $idempotencyKey): array
    {
        $companyId = (int) $context->companyId;
        $plantId = (int) $context->plantId;

        if ($this->masters->findCustomer((int) $data['customer_id'], $companyId) === null) {
            throw new ApiException('NOT_FOUND', 'Customer not found.', 404);
        }
        if ($this->masters->findProduct((int) $data['product_id'], $companyId) === null) {
            throw new ApiException('NOT_FOUND', 'Product not found.', 404);
        }

        return $this->connection->transaction(function (PDO $pdo) use ($context, $companyId, $plantId, $data, $idempotencyKey): array {
            if ($data['booking_id'] !== null) {
                $bkStmt = $pdo->prepare(
                    'SELECT * FROM bookings WHERE id = :id AND company_id = :cid AND plant_id = :pid FOR UPDATE'
                );
                $bkStmt->execute([':id' => $data['booking_id'], ':cid' => $companyId, ':pid' => $plantId]);
                $booking = $bkStmt->fetch();
                if ($booking === false) {
                    throw new ApiException('NOT_FOUND', 'Booking not found in active plant.', 404);
                }

                $remaining = bcsub(
                    bcsub((string) $booking['booked_qty'], (string) $booking['cancelled_qty'], 3),
                    (string) $booking['dispatched_qty'],
                    3
                );

                if (bccomp((string) $data['quantity'], $remaining, 3) > 0) {
                    throw new ApiException(
                        'OVER_DISPATCH',
                        "Dispatch quantity {$data['quantity']} exceeds remaining booking balance {$remaining}.",
                        409
                    );
                }

                $newDispatched = bcadd((string) $booking['dispatched_qty'], (string) $data['quantity'], 3);
                $newRemaining = bcsub($remaining, (string) $data['quantity'], 3);
                $newStatus = bccomp($newRemaining, '0.000', 3) === 0 ? 'COMPLETED' : 'PARTIAL';

                $pdo->prepare('UPDATE bookings SET dispatched_qty = :dq, status = :st WHERE id = :id')
                    ->execute([':dq' => $newDispatched, ':st' => $newStatus, ':id' => (int) $booking['id']]);
            }

            if ($data['sales_order_id'] !== null) {
                $pdo->prepare("UPDATE sales_orders SET status = 'DISPATCHED' WHERE id = :id AND company_id = :cid AND plant_id = :pid")
                    ->execute([':id' => $data['sales_order_id'], ':cid' => $companyId, ':pid' => $plantId]);
            }

            $seq = (int) $pdo->query("SELECT COUNT(*) FROM dispatches WHERE company_id = {$companyId}")->fetchColumn() + 1;
            $dispNo = sprintf('DSP-%s-%04d', date('ym'), $seq);
            $challanNo = sprintf('CHL-%s-%04d', date('ym'), $seq);
            $lineAmountPaise = FinancialMath::multiplyQtyRate((string) $data['quantity'], (int) $data['rate_paise']);

            $stmt = $pdo->prepare(
                'INSERT INTO dispatches
                 (company_id, plant_id, dispatch_number, dispatch_date, customer_id, booking_id, sales_order_id, weighbridge_entry_id, product_id, unit_code, quantity, rate_paise, line_amount_paise, vehicle_id, driver_id, challan_no, delivery_status, idempotency_key, created_by_user_id)
                 VALUES (:cid, :pid, :dno, :ddate, :cust, :bid, :soid, :wbid, :prod, :unit, :qty, :rate, :amt, :vid, :did, :chl, \'DISPATCHED\', :idem, :actor)'
            );
            $stmt->execute([
                ':cid' => $companyId,
                ':pid' => $plantId,
                ':dno' => $dispNo,
                ':ddate' => $data['dispatch_date'],
                ':cust' => $data['customer_id'],
                ':bid' => $data['booking_id'],
                ':soid' => $data['sales_order_id'],
                ':wbid' => $data['weighbridge_entry_id'],
                ':prod' => $data['product_id'],
                ':unit' => $data['unit_code'],
                ':qty' => $data['quantity'],
                ':rate' => $data['rate_paise'],
                ':amt' => $lineAmountPaise,
                ':vid' => $data['vehicle_id'],
                ':did' => $data['driver_id'],
                ':chl' => $challanNo,
                ':idem' => $idempotencyKey,
                ':actor' => $context->userId,
            ]);
            $dispatchId = (int) $pdo->lastInsertId();

            if ($this->stockDeductionHook !== null) {
                ($this->stockDeductionHook)(
                    $pdo,
                    $context,
                    (int) $data['product_id'],
                    (string) $data['unit_code'],
                    $dispatchId,
                    (string) $data['quantity']
                );
            }

            $created = $this->ops->findDispatch($dispatchId, $companyId, $plantId) ?? [];
            $this->audit->record($pdo, $companyId, $plantId, $context->userId, 'DISPATCH_CREATE', 'dispatch', $dispatchId, null, $created);
            return $created;
        });
    }

    /** @return array<string, mixed> */
    public function markDelivered(RequestContext $context, int $dispatchId): array
    {
        $companyId = (int) $context->companyId;
        $plantId = (int) $context->plantId;
        $before = $this->ops->findDispatch($dispatchId, $companyId, $plantId);
        if ($before === null) {
            throw new ApiException('NOT_FOUND', 'Dispatch not found.', 404);
        }

        return $this->connection->transaction(function (PDO $pdo) use ($context, $companyId, $plantId, $dispatchId, $before): array {
            $pdo->prepare("UPDATE dispatches SET delivery_status = 'DELIVERED', delivered_at = NOW() WHERE id = :id")
                ->execute([':id' => $dispatchId]);
            $after = $this->ops->findDispatch($dispatchId, $companyId, $plantId) ?? [];
            $this->audit->record($pdo, $companyId, $plantId, $context->userId, 'DISPATCH_DELIVER', 'dispatch', $dispatchId, $before, $after);
            return $after;
        });
    }
}
