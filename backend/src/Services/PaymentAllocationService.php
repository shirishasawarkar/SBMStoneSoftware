<?php

declare(strict_types=1);

namespace App\Services;

use App\Database\Connection;
use App\Exceptions\ApiException;
use App\Http\RequestContext;
use App\Repositories\MasterRepository;
use PDO;

/**
 * Handles customer receipts, supplier payouts, and transactional payment/advance allocations.
 */
final class PaymentAllocationService
{
    public function __construct(
        private readonly Connection $connection,
        private readonly MasterRepository $masters,
        private readonly AuditService $audit
    ) {
    }

    /** @param array<string, mixed> $data @return array<string, mixed> */
    public function recordPayment(RequestContext $context, array $data, ?string $idempotencyKey): array
    {
        $companyId = (int) $context->companyId;
        $plantId = (int) $context->plantId;

        if ($data['party_type'] === 'CUSTOMER' && $this->masters->findCustomer((int) $data['party_id'], $companyId) === null) {
            throw new ApiException('NOT_FOUND', 'Customer not found.', 404);
        }
        if ($data['party_type'] === 'SUPPLIER' && $this->masters->findSupplier((int) $data['party_id'], $companyId) === null) {
            throw new ApiException('NOT_FOUND', 'Supplier not found.', 404);
        }

        return $this->connection->transaction(function (PDO $pdo) use ($context, $companyId, $plantId, $data, $idempotencyKey): array {
            $seq = (int) $pdo->query("SELECT COUNT(*) FROM payments WHERE company_id = {$companyId}")->fetchColumn() + 1;
            $prefix = $data['direction'] === 'RECEIPT_FROM_CUSTOMER' ? 'RCPT-' : 'PAY-';
            $payNo = sprintf('%s%s-%04d', $prefix, date('ym'), $seq);

            $stmt = $pdo->prepare(
                'INSERT INTO payments
                 (company_id, plant_id, direction, party_type, party_id, payment_number, payment_date, amount_paise, unallocated_paise, payment_mode, reference_no, idempotency_key, created_by_user_id)
                 VALUES (:cid, :pid, :dir, :ptype, :party, :pno, :pdate, :amt, :unalloc, :mode, :ref, :idem, :actor)'
            );
            $stmt->execute([
                ':cid' => $companyId,
                ':pid' => $plantId,
                ':dir' => $data['direction'],
                ':ptype' => $data['party_type'],
                ':party' => $data['party_id'],
                ':pno' => $payNo,
                ':pdate' => $data['payment_date'],
                ':amt' => $data['amount_paise'],
                ':unalloc' => $data['amount_paise'],
                ':mode' => $data['payment_mode'],
                ':ref' => $data['reference_no'],
                ':idem' => $idempotencyKey,
                ':actor' => $context->userId,
            ]);
            $id = (int) $pdo->lastInsertId();
            $row = $pdo->query("SELECT * FROM payments WHERE id = {$id}")->fetch() ?: [];
            $this->audit->record($pdo, $companyId, $plantId, $context->userId, 'PAYMENT_RECORD', 'payment', $id, null, $row);
            return $row;
        });
    }

    /** @param array<string, mixed> $data @return array<string, mixed> */
    public function allocate(RequestContext $context, array $data): array
    {
        $companyId = (int) $context->companyId;
        $plantId = (int) $context->plantId;
        $allocPaise = (int) $data['allocated_paise'];

        return $this->connection->transaction(function (PDO $pdo) use ($context, $companyId, $plantId, $data, $allocPaise): array {
            $sourcePartyId = 0;

            if ($data['payment_id'] !== null) {
                $pStmt = $pdo->prepare('SELECT * FROM payments WHERE id = :id AND company_id = :cid FOR UPDATE');
                $pStmt->execute([':id' => $data['payment_id'], ':cid' => $companyId]);
                $payment = $pStmt->fetch();
                if ($payment === false) {
                    throw new ApiException('NOT_FOUND', 'Payment not found.', 404);
                }
                if ((int) $payment['unallocated_paise'] < $allocPaise) {
                    throw new ApiException('CONFLICT', 'Allocation exceeds payment unallocated balance.', 409);
                }
                $expectedPartyType = $data['target_type'] === 'INVOICE' ? 'CUSTOMER' : 'SUPPLIER';
                if ($payment['party_type'] !== $expectedPartyType) {
                    throw new ApiException('VALIDATION_ERROR', 'Payment party type does not match target document.', 422);
                }
                $sourcePartyId = (int) $payment['party_id'];

                $pdo->prepare('UPDATE payments SET unallocated_paise = unallocated_paise - :amt WHERE id = :id')
                    ->execute([':amt' => $allocPaise, ':id' => (int) $payment['id']]);
            } else {
                $aStmt = $pdo->prepare('SELECT * FROM advances WHERE id = :id AND company_id = :cid FOR UPDATE');
                $aStmt->execute([':id' => $data['advance_id'], ':cid' => $companyId]);
                $advance = $aStmt->fetch();
                if ($advance === false) {
                    throw new ApiException('NOT_FOUND', 'Advance receipt not found.', 404);
                }
                if ((int) $advance['unallocated_paise'] < $allocPaise) {
                    throw new ApiException('CONFLICT', 'Allocation exceeds advance unallocated balance.', 409);
                }
                $sourcePartyId = (int) $advance['customer_id'];
                $newUnalloc = (int) $advance['unallocated_paise'] - $allocPaise;
                $newAdvStatus = $newUnalloc === 0 ? 'ALLOCATED' : 'PARTIAL';

                $pdo->prepare('UPDATE advances SET unallocated_paise = :unalloc, status = :st WHERE id = :id')
                    ->execute([':unalloc' => $newUnalloc, ':st' => $newAdvStatus, ':id' => (int) $advance['id']]);
            }

            if ($data['target_type'] === 'INVOICE') {
                $iStmt = $pdo->prepare('SELECT * FROM invoices WHERE id = :id AND company_id = :cid FOR UPDATE');
                $iStmt->execute([':id' => $data['target_id'], ':cid' => $companyId]);
                $inv = $iStmt->fetch();
                if ($inv === false) {
                    throw new ApiException('NOT_FOUND', 'Target invoice not found.', 404);
                }
                if ($inv['status'] !== 'FINALIZED') {
                    throw new ApiException('CONFLICT', 'Payments can only be allocated to FINALIZED invoices.', 409);
                }
                if ((int) $inv['customer_id'] !== $sourcePartyId) {
                    throw new ApiException('VALIDATION_ERROR', 'Customer mismatch between receipt/advance and invoice.', 422);
                }

                $netAdjStmt = $pdo->prepare(
                    "SELECT COALESCE(SUM(CASE WHEN note_type = 'DEBIT_NOTE' THEN total_paise ELSE -total_paise END), 0)
                     FROM credit_debit_notes WHERE invoice_id = :iid"
                );
                $netAdjStmt->execute([':iid' => (int) $inv['id']]);
                $netNotes = (int) $netAdjStmt->fetchColumn();

                $remainingInv = ((int) $inv['total_paise'] + $netNotes) - (int) $inv['allocated_paise'];
                if ($allocPaise > $remainingInv) {
                    throw new ApiException('CONFLICT', "Allocation ({$allocPaise}) exceeds invoice receivable balance ({$remainingInv}).", 409);
                }

                $pdo->prepare('UPDATE invoices SET allocated_paise = allocated_paise + :amt WHERE id = :id')
                    ->execute([':amt' => $allocPaise, ':id' => (int) $inv['id']]);
            } else {
                $bStmt = $pdo->prepare('SELECT * FROM supplier_bills WHERE id = :id AND company_id = :cid FOR UPDATE');
                $bStmt->execute([':id' => $data['target_id'], ':cid' => $companyId]);
                $bill = $bStmt->fetch();
                if ($bill === false) {
                    throw new ApiException('NOT_FOUND', 'Target supplier bill not found.', 404);
                }
                if ((int) $bill['supplier_id'] !== $sourcePartyId) {
                    throw new ApiException('VALIDATION_ERROR', 'Supplier mismatch between payout and bill.', 422);
                }
                $remainingBill = (int) $bill['total_paise'] - (int) $bill['paid_paise'];
                if ($allocPaise > $remainingBill) {
                    throw new ApiException('CONFLICT', "Allocation ({$allocPaise}) exceeds bill balance ({$remainingBill}).", 409);
                }

                $newPaid = (int) $bill['paid_paise'] + $allocPaise;
                $newBillStatus = $newPaid === (int) $bill['total_paise'] ? 'PAID' : 'PARTIAL';
                $pdo->prepare('UPDATE supplier_bills SET paid_paise = :paid, status = :st WHERE id = :id')
                    ->execute([':paid' => $newPaid, ':st' => $newBillStatus, ':id' => (int) $bill['id']]);
            }

            $paStmt = $pdo->prepare(
                'INSERT INTO payment_allocations (company_id, payment_id, advance_id, target_type, target_id, allocated_paise, created_by_user_id)
                 VALUES (:cid, :pid, :aid, :ttype, :tid, :amt, :actor)'
            );
            $paStmt->execute([
                ':cid' => $companyId,
                ':pid' => $data['payment_id'],
                ':aid' => $data['advance_id'],
                ':ttype' => $data['target_type'],
                ':tid' => $data['target_id'],
                ':amt' => $allocPaise,
                ':actor' => $context->userId,
            ]);
            $allocId = (int) $pdo->lastInsertId();
            $row = $pdo->query("SELECT * FROM payment_allocations WHERE id = {$allocId}")->fetch() ?: [];

            $this->audit->record($pdo, $companyId, $plantId, $context->userId, 'PAYMENT_ALLOCATE', 'payment_allocation', $allocId, null, $row);
            return $row;
        });
    }
}
