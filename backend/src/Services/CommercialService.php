<?php

declare(strict_types=1);

namespace App\Services;

use App\Database\Connection;
use App\Exceptions\ApiException;
use App\Http\RequestContext;
use App\Repositories\CommercialRepository;
use App\Repositories\MasterRepository;
use PDO;

/**
 * Business logic for Quotations, Bookings, Sales Orders, and separate Customer Advance Liabilities.
 */
final class CommercialService
{
    public function __construct(
        private readonly Connection $connection,
        private readonly CommercialRepository $commercial,
        private readonly MasterRepository $masters,
        private readonly AuditService $audit
    ) {
    }

    /** @param array<string, mixed> $data @return array<string, mixed> */
    public function createQuotation(RequestContext $context, array $data): array
    {
        $companyId = (int) $context->companyId;
        $plantId = (int) $context->plantId;

        if ($this->masters->findCustomer((int) $data['customer_id'], $companyId) === null) {
            throw new ApiException('NOT_FOUND', 'Customer not found in active company.', 404);
        }

        foreach ($data['items'] as $item) {
            if ($this->masters->findProduct((int) $item['product_id'], $companyId) === null) {
                throw new ApiException('NOT_FOUND', 'Product not found in active company.', 404);
            }
        }

        return $this->connection->transaction(function (PDO $pdo) use ($context, $companyId, $plantId, $data): array {
            $quoteNo = $this->commercial->nextDocNumber('quotations', 'quote_number', 'QT-', $companyId);
            $totalPaise = 0;
            $computedItems = [];

            foreach ($data['items'] as $item) {
                $calc = FinancialMath::calculateLineTotals(
                    (string) $item['quantity'],
                    (int) $item['unit_rate_paise'],
                    (int) $item['gst_rate_bps']
                );
                $totalPaise += $calc['line_total_paise'];
                $computedItems[] = array_merge($item, ['line_total_paise' => $calc['line_total_paise']]);
            }

            $stmt = $pdo->prepare(
                'INSERT INTO quotations (company_id, plant_id, customer_id, quote_number, quote_date, valid_until, status, total_paise, notes, created_by_user_id)
                 VALUES (:cid, :pid, :cust, :qno, :qdate, :valid, \'DRAFT\', :total, :notes, :actor)'
            );
            $stmt->execute([
                ':cid' => $companyId,
                ':pid' => $plantId,
                ':cust' => $data['customer_id'],
                ':qno' => $quoteNo,
                ':qdate' => $data['quote_date'],
                ':valid' => $data['valid_until'],
                ':total' => $totalPaise,
                ':notes' => $data['notes'],
                ':actor' => $context->userId,
            ]);
            $quoteId = (int) $pdo->lastInsertId();

            $itemStmt = $pdo->prepare(
                'INSERT INTO quotation_items (quotation_id, product_id, quantity, unit_code, unit_rate_paise, gst_rate_bps, line_total_paise)
                 VALUES (:qid, :prod, :qty, :unit, :rate, :gst, :total)'
            );
            foreach ($computedItems as $ci) {
                $itemStmt->execute([
                    ':qid' => $quoteId,
                    ':prod' => $ci['product_id'],
                    ':qty' => $ci['quantity'],
                    ':unit' => $ci['unit_code'],
                    ':rate' => $ci['unit_rate_paise'],
                    ':gst' => $ci['gst_rate_bps'],
                    ':total' => $ci['line_total_paise'],
                ]);
            }

            $created = $this->commercial->findQuotation($quoteId, $companyId, $plantId) ?? [];
            $this->audit->record($pdo, $companyId, $plantId, $context->userId, 'QUOTATION_CREATE', 'quotation', $quoteId, null, $created);
            return $created;
        });
    }

    /** @return array<string, mixed> */
    public function updateQuotationStatus(RequestContext $context, int $quoteId, string $status): array
    {
        $allowed = ['SENT', 'ACCEPTED', 'REJECTED', 'EXPIRED'];
        if (!in_array($status, $allowed, true)) {
            throw new ApiException('VALIDATION_ERROR', 'Invalid quotation status transition.', 422);
        }

        $companyId = (int) $context->companyId;
        $plantId = (int) $context->plantId;
        $before = $this->commercial->findQuotation($quoteId, $companyId, $plantId);
        if ($before === null) {
            throw new ApiException('NOT_FOUND', 'Quotation not found.', 404);
        }

        return $this->connection->transaction(function (PDO $pdo) use ($context, $companyId, $plantId, $quoteId, $status, $before): array {
            $pdo->prepare('UPDATE quotations SET status = :status WHERE id = :id AND company_id = :cid')
                ->execute([':status' => $status, ':id' => $quoteId, ':cid' => $companyId]);
            $after = $this->commercial->findQuotation($quoteId, $companyId, $plantId) ?? [];
            $this->audit->record($pdo, $companyId, $plantId, $context->userId, 'QUOTATION_STATUS', 'quotation', $quoteId, $before, $after);
            return $after;
        });
    }

    /** @return list<array<string, mixed>> */
    public function convertQuotationToBookings(RequestContext $context, int $quoteId): array
    {
        $companyId = (int) $context->companyId;
        $plantId = (int) $context->plantId;
        $quote = $this->commercial->findQuotation($quoteId, $companyId, $plantId);
        if ($quote === null) {
            throw new ApiException('NOT_FOUND', 'Quotation not found.', 404);
        }
        if ($quote['status'] !== 'ACCEPTED') {
            throw new ApiException('CONFLICT', 'Only ACCEPTED quotations can be converted to bookings.', 409);
        }

        $created = [];
        foreach ($quote['items'] as $item) {
            $created[] = $this->createBooking($context, [
                'customer_id' => (int) $quote['customer_id'],
                'product_id' => (int) $item['product_id'],
                'booking_date' => date('Y-m-d'),
                'booked_qty' => (string) $item['quantity'],
                'unit_code' => (string) $item['unit_code'],
                'agreed_rate_paise' => (int) $item['unit_rate_paise'],
                'quotation_id' => $quoteId,
                'notes' => 'Converted from ' . $quote['quote_number'],
            ]);
        }

        return $created;
    }

    /** @param array<string, mixed> $data @return array<string, mixed> */
    public function createBooking(RequestContext $context, array $data): array
    {
        $companyId = (int) $context->companyId;
        $plantId = (int) $context->plantId;

        if ($this->masters->findCustomer((int) $data['customer_id'], $companyId) === null) {
            throw new ApiException('NOT_FOUND', 'Customer not found.', 404);
        }
        if ($this->masters->findProduct((int) $data['product_id'], $companyId) === null) {
            throw new ApiException('NOT_FOUND', 'Product not found.', 404);
        }

        return $this->connection->transaction(function (PDO $pdo) use ($context, $companyId, $plantId, $data): array {
            $bkNo = $this->commercial->nextDocNumber('bookings', 'booking_number', 'BK-', $companyId);
            $stmt = $pdo->prepare(
                'INSERT INTO bookings (company_id, plant_id, customer_id, quotation_id, booking_number, booking_date, product_id, unit_code, booked_qty, agreed_rate_paise, status, notes, created_by_user_id)
                 VALUES (:cid, :pid, :cust, :qid, :bno, :bdate, :prod, :unit, :qty, :rate, \'OPEN\', :notes, :actor)'
            );
            $stmt->execute([
                ':cid' => $companyId,
                ':pid' => $plantId,
                ':cust' => $data['customer_id'],
                ':qid' => $data['quotation_id'],
                ':bno' => $bkNo,
                ':bdate' => $data['booking_date'],
                ':prod' => $data['product_id'],
                ':unit' => $data['unit_code'],
                ':qty' => $data['booked_qty'],
                ':rate' => $data['agreed_rate_paise'],
                ':notes' => $data['notes'],
                ':actor' => $context->userId,
            ]);
            $id = (int) $pdo->lastInsertId();
            $created = $this->commercial->findBooking($id, $companyId, $plantId) ?? [];
            $this->audit->record($pdo, $companyId, $plantId, $context->userId, 'BOOKING_CREATE', 'booking', $id, null, $created);
            return $created;
        });
    }

    /** @return array<string, mixed> */
    public function cancelBookingQty(RequestContext $context, int $bookingId, string $cancelQty): array
    {
        $companyId = (int) $context->companyId;
        $plantId = (int) $context->plantId;

        return $this->connection->transaction(function (PDO $pdo) use ($context, $companyId, $plantId, $bookingId, $cancelQty): array {
            $stmt = $pdo->prepare(
                'SELECT * FROM bookings WHERE id = :id AND company_id = :cid AND plant_id = :pid FOR UPDATE'
            );
            $stmt->execute([':id' => $bookingId, ':cid' => $companyId, ':pid' => $plantId]);
            $before = $stmt->fetch();
            if ($before === false) {
                throw new ApiException('NOT_FOUND', 'Booking not found in active plant.', 404);
            }

            $remaining = bcsub(bcsub((string) $before['booked_qty'], (string) $before['dispatched_qty'], 3), (string) $before['cancelled_qty'], 3);
            if (bccomp($cancelQty, $remaining, 3) > 0) {
                throw new ApiException(
                    'CONFLICT',
                    "Cannot cancel {$cancelQty}; remaining un-dispatched booking quantity is {$remaining}.",
                    409
                );
            }

            $newCancelled = bcadd((string) $before['cancelled_qty'], $cancelQty, 3);
            $newRemaining = bcsub($remaining, $cancelQty, 3);
            $newStatus = $before['status'];
            if (bccomp($newRemaining, '0.000', 3) === 0) {
                $newStatus = bccomp((string) $before['dispatched_qty'], '0.000', 3) > 0 ? 'COMPLETED' : 'CANCELLED';
            }

            $pdo->prepare('UPDATE bookings SET cancelled_qty = :cq, status = :st WHERE id = :id')
                ->execute([':cq' => $newCancelled, ':st' => $newStatus, ':id' => $bookingId]);

            $after = $this->commercial->findBooking($bookingId, $companyId, $plantId) ?? [];
            $this->audit->record($pdo, $companyId, $plantId, $context->userId, 'BOOKING_CANCEL', 'booking', $bookingId, $before, $after);
            return $after;
        });
    }

    /** @param array<string, mixed> $data @return array<string, mixed> */
    public function createSalesOrder(RequestContext $context, array $data): array
    {
        $companyId = (int) $context->companyId;
        $plantId = (int) $context->plantId;

        if ($this->masters->findCustomer((int) $data['customer_id'], $companyId) === null) {
            throw new ApiException('NOT_FOUND', 'Customer not found.', 404);
        }
        if ($data['booking_id'] !== null && $this->commercial->findBooking((int) $data['booking_id'], $companyId, $plantId) === null) {
            throw new ApiException('NOT_FOUND', 'Booking not found in active plant.', 404);
        }

        return $this->connection->transaction(function (PDO $pdo) use ($context, $companyId, $plantId, $data): array {
            $orderNo = $this->commercial->nextDocNumber('sales_orders', 'order_number', 'SO-', $companyId);
            $stmt = $pdo->prepare(
                'INSERT INTO sales_orders (company_id, plant_id, customer_id, booking_id, order_number, order_date, product_id, ordered_qty, unit_code, delivery_site, status, created_by_user_id)
                 VALUES (:cid, :pid, :cust, :bid, :ono, :odate, :prod, :qty, :unit, :site, \'OPEN\', :actor)'
            );
            $stmt->execute([
                ':cid' => $companyId,
                ':pid' => $plantId,
                ':cust' => $data['customer_id'],
                ':bid' => $data['booking_id'],
                ':ono' => $orderNo,
                ':odate' => $data['order_date'],
                ':prod' => $data['product_id'],
                ':qty' => $data['ordered_qty'],
                ':unit' => $data['unit_code'],
                ':site' => $data['delivery_site'],
                ':actor' => $context->userId,
            ]);
            $id = (int) $pdo->lastInsertId();
            $row = $pdo->query("SELECT * FROM sales_orders WHERE id = {$id}")->fetch() ?: [];
            $this->audit->record($pdo, $companyId, $plantId, $context->userId, 'SALES_ORDER_CREATE', 'sales_order', $id, null, $row);
            return $row;
        });
    }

    /** @param array<string, mixed> $data @return array<string, mixed> */
    public function createAdvance(RequestContext $context, array $data, ?string $idempotencyKey): array
    {
        $companyId = (int) $context->companyId;
        $plantId = (int) $context->plantId;

        if ($this->masters->findCustomer((int) $data['customer_id'], $companyId) === null) {
            throw new ApiException('NOT_FOUND', 'Customer not found.', 404);
        }
        if ($data['booking_id'] !== null && $this->commercial->findBooking((int) $data['booking_id'], $companyId, $plantId) === null) {
            throw new ApiException('NOT_FOUND', 'Booking not found in active plant.', 404);
        }

        return $this->connection->transaction(function (PDO $pdo) use ($context, $companyId, $plantId, $data, $idempotencyKey): array {
            $rcptNo = $this->commercial->nextDocNumber('advances', 'receipt_number', 'ADV-', $companyId);
            $stmt = $pdo->prepare(
                'INSERT INTO advances (company_id, plant_id, customer_id, booking_id, receipt_number, received_date, amount_paise, unallocated_paise, payment_mode, reference_no, status, idempotency_key, created_by_user_id)
                 VALUES (:cid, :pid, :cust, :bid, :rno, :rdate, :amt, :amt_unalloc, :mode, :ref, \'UNALLOCATED\', :idem, :actor)'
            );
            $stmt->execute([
                ':cid' => $companyId,
                ':pid' => $plantId,
                ':cust' => $data['customer_id'],
                ':bid' => $data['booking_id'],
                ':rno' => $rcptNo,
                ':rdate' => $data['received_date'],
                ':amt' => $data['amount_paise'],
                ':amt_unalloc' => $data['amount_paise'],
                ':mode' => $data['payment_mode'],
                ':ref' => $data['reference_no'],
                ':idem' => $idempotencyKey,
                ':actor' => $context->userId,
            ]);
            $id = (int) $pdo->lastInsertId();
            $row = $pdo->query("SELECT * FROM advances WHERE id = {$id}")->fetch() ?: [];
            $this->audit->record($pdo, $companyId, $plantId, $context->userId, 'ADVANCE_CREATE', 'advance', $id, null, $row);
            return $row;
        });
    }
}
