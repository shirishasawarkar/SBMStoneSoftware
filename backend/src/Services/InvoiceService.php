<?php

declare(strict_types=1);

namespace App\Services;

use App\Database\Connection;
use App\Exceptions\ApiException;
use App\Http\RequestContext;
use App\Repositories\AccountingRepository;
use App\Repositories\MasterRepository;
use PDO;
use PDOException;

/**
 * Manages Invoice drafting, immutable finalization, Credit/Debit Notes, and Supplier Bills.
 */
final class InvoiceService
{
    public function __construct(
        private readonly Connection $connection,
        private readonly AccountingRepository $accounting,
        private readonly MasterRepository $masters,
        private readonly AuditService $audit
    ) {
    }

    /** @param array<string, mixed> $data @return array<string, mixed> */
    public function createDraft(RequestContext $context, array $data): array
    {
        $companyId = (int) $context->companyId;
        $plantId = (int) $context->plantId;
        if ($this->masters->findCustomer((int) $data['customer_id'], $companyId) === null) {
            throw new ApiException('NOT_FOUND', 'Customer not found.', 404);
        }

        try {
            return $this->connection->transaction(function (PDO $pdo) use ($context, $companyId, $plantId, $data): array {
                $placeholders = implode(',', array_fill(0, count($data['dispatch_ids']), '?'));
                $stmt = $pdo->prepare(
                    "SELECT d.*, p.name AS product_name, p.hsn_code, p.gst_rate_bps
                     FROM dispatches d
                     INNER JOIN products p ON p.id = d.product_id
                     WHERE d.company_id = ? AND d.plant_id = ? AND d.customer_id = ?
                       AND d.delivery_status <> 'CANCELLED'
                       AND d.id IN ({$placeholders})
                     FOR UPDATE"
                );
                $stmt->execute(array_merge([$companyId, $plantId, $data['customer_id']], $data['dispatch_ids']));
                $dispatches = $stmt->fetchAll();

                if (count($dispatches) !== count($data['dispatch_ids'])) {
                    throw new ApiException('VALIDATION_ERROR', 'One or more dispatches are invalid or belong to another customer/plant.', 422);
                }

                $seq = (int) $pdo->query("SELECT COUNT(*) FROM invoices WHERE company_id = {$companyId}")->fetchColumn() + 1;
                $draftNo = sprintf('DRAFT-%s-%04d', date('ym'), $seq);

                $subtotal = 0;
                $taxTotal = 0;
                $items = [];
                $isInterState = (int) $data['is_inter_state'] === 1;

                foreach ($dispatches as $d) {
                    $calc = FinancialMath::calculateLineTotals(
                        (string) $d['quantity'],
                        (int) $d['rate_paise'],
                        (int) $d['gst_rate_bps'],
                        $isInterState
                    );
                    $subtotal += $calc['taxable_paise'];
                    $taxTotal += $calc['total_tax_paise'];
                    $items[] = [
                        'dispatch_id' => (int) $d['id'],
                        'product_id' => (int) $d['product_id'],
                        'description' => (string) $d['product_name'] . ' (' . $d['challan_no'] . ')',
                        'hsn_code' => $d['hsn_code'],
                        'quantity' => (string) $d['quantity'],
                        'unit_code' => (string) $d['unit_code'],
                        'unit_rate_paise' => (int) $d['rate_paise'],
                        'gst_rate_bps' => (int) $d['gst_rate_bps'],
                        'calc' => $calc,
                    ];
                }

                $totalPaise = $subtotal + $taxTotal;
                $invStmt = $pdo->prepare(
                    'INSERT INTO invoices
                     (company_id, plant_id, customer_id, invoice_number, invoice_date, due_date, is_inter_state, subtotal_paise, tax_paise, round_off_paise, total_paise, status, created_by_user_id)
                     VALUES (:cid, :pid, :cust, :ino, :idate, :due, :inter, :sub, :tax, 0, :tot, \'DRAFT\', :actor)'
                );
                $invStmt->execute([
                    ':cid' => $companyId,
                    ':pid' => $plantId,
                    ':cust' => $data['customer_id'],
                    ':ino' => $draftNo,
                    ':idate' => $data['invoice_date'],
                    ':due' => $data['due_date'],
                    ':inter' => $data['is_inter_state'],
                    ':sub' => $subtotal,
                    ':tax' => $taxTotal,
                    ':tot' => $totalPaise,
                    ':actor' => $context->userId,
                ]);
                $invoiceId = (int) $pdo->lastInsertId();

                $itemStmt = $pdo->prepare(
                    'INSERT INTO invoice_items
                     (invoice_id, dispatch_id, product_id, description, hsn_code, quantity, unit_code, unit_rate_paise, gst_rate_bps, taxable_paise, cgst_paise, sgst_paise, igst_paise, total_paise)
                     VALUES (:iid, :did, :prod, :desc, :hsn, :qty, :unit, :rate, :gst, :taxable, :cgst, :sgst, :igst, :tot)'
                );
                foreach ($items as $it) {
                    $c = $it['calc'];
                    $itemStmt->execute([
                        ':iid' => $invoiceId,
                        ':did' => $it['dispatch_id'],
                        ':prod' => $it['product_id'],
                        ':desc' => $it['description'],
                        ':hsn' => $it['hsn_code'],
                        ':qty' => $it['quantity'],
                        ':unit' => $it['unit_code'],
                        ':rate' => $it['unit_rate_paise'],
                        ':gst' => $it['gst_rate_bps'],
                        ':taxable' => $c['taxable_paise'],
                        ':cgst' => $c['cgst_paise'],
                        ':sgst' => $c['sgst_paise'],
                        ':igst' => $c['igst_paise'],
                        ':tot' => $c['line_total_paise'],
                    ]);
                }

                $created = $this->accounting->findInvoice($invoiceId, $companyId, $plantId) ?? [];
                $this->audit->record($pdo, $companyId, $plantId, $context->userId, 'INVOICE_DRAFT_CREATE', 'invoice', $invoiceId, null, $created);
                return $created;
            });
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                throw new ApiException('CONFLICT', 'One or more selected dispatches are already billed on another invoice.', 409);
            }
            throw $e;
        }
    }

    /** @return array<string, mixed> */
    public function finalizeInvoice(RequestContext $context, int $invoiceId): array
    {
        $companyId = (int) $context->companyId;
        $plantId = (int) $context->plantId;

        return $this->connection->transaction(function (PDO $pdo) use ($context, $companyId, $plantId, $invoiceId): array {
            $stmt = $pdo->prepare('SELECT * FROM invoices WHERE id = :id AND company_id = :cid AND plant_id = :pid FOR UPDATE');
            $stmt->execute([':id' => $invoiceId, ':cid' => $companyId, ':pid' => $plantId]);
            $before = $stmt->fetch();
            if ($before === false) {
                throw new ApiException('NOT_FOUND', 'Invoice not found.', 404);
            }
            if ($before['status'] !== 'DRAFT') {
                throw new ApiException('INVOICE_IMMUTABLE', 'Only DRAFT invoices can be finalized.', 409);
            }

            $finCount = (int) $pdo->query("SELECT COUNT(*) FROM invoices WHERE company_id = {$companyId} AND status = 'FINALIZED'")->fetchColumn() + 1;
            $invNumber = sprintf('INV-%s-%04d', date('ym'), $finCount);

            $pdo->prepare(
                "UPDATE invoices
                 SET invoice_number = :ino, status = 'FINALIZED', finalized_at = NOW(), finalized_by_user_id = :actor
                 WHERE id = :id"
            )->execute([':ino' => $invNumber, ':actor' => $context->userId, ':id' => $invoiceId]);

            $after = $this->accounting->findInvoice($invoiceId, $companyId, $plantId) ?? [];
            $this->audit->record($pdo, $companyId, $plantId, $context->userId, 'INVOICE_FINALIZE', 'invoice', $invoiceId, $before, $after);
            return $after;
        });
    }

    /** @param array<string, mixed> $data @return array<string, mixed> */
    public function mutateOrDeleteDraftGuard(RequestContext $context, int $invoiceId, bool $delete): array
    {
        $companyId = (int) $context->companyId;
        $plantId = (int) $context->plantId;

        return $this->connection->transaction(function (PDO $pdo) use ($context, $companyId, $plantId, $invoiceId, $delete): array {
            $stmt = $pdo->prepare('SELECT * FROM invoices WHERE id = :id AND company_id = :cid AND plant_id = :pid FOR UPDATE');
            $stmt->execute([':id' => $invoiceId, ':cid' => $companyId, ':pid' => $plantId]);
            $before = $stmt->fetch();
            if ($before === false) {
                throw new ApiException('NOT_FOUND', 'Invoice not found.', 404);
            }
            if ($before['status'] === 'FINALIZED' || $before['status'] === 'VOID_REVERSED') {
                throw new ApiException(
                    'INVOICE_IMMUTABLE',
                    'Finalized invoices are immutable and cannot be edited or deleted. Issue a Credit/Debit Note instead.',
                    409
                );
            }

            if ($delete) {
                $pdo->prepare('DELETE FROM invoices WHERE id = :id')->execute([':id' => $invoiceId]);
                $this->audit->record($pdo, $companyId, $plantId, $context->userId, 'INVOICE_DRAFT_DELETE', 'invoice', $invoiceId, $before, null);
                return ['deleted' => true, 'id' => $invoiceId];
            }

            return $before;
        });
    }

    /** @param array<string, mixed> $data @return array<string, mixed> */
    public function createCreditDebitNote(RequestContext $context, array $data, ?string $idempotencyKey): array
    {
        $companyId = (int) $context->companyId;
        $plantId = (int) $context->plantId;

        return $this->connection->transaction(function (PDO $pdo) use ($context, $companyId, $plantId, $data, $idempotencyKey): array {
            $inv = $this->accounting->findInvoice((int) $data['invoice_id'], $companyId, $plantId);
            if ($inv === null) {
                throw new ApiException('NOT_FOUND', 'Invoice not found.', 404);
            }
            if ($inv['status'] !== 'FINALIZED') {
                throw new ApiException('CONFLICT', 'Credit/Debit notes can only be issued against FINALIZED invoices.', 409);
            }

            $seq = (int) $pdo->query("SELECT COUNT(*) FROM credit_debit_notes WHERE company_id = {$companyId}")->fetchColumn() + 1;
            $prefix = $data['note_type'] === 'CREDIT_NOTE' ? 'CN-' : 'DN-';
            $noteNo = sprintf('%s%s-%04d', $prefix, date('ym'), $seq);

            $stmt = $pdo->prepare(
                'INSERT INTO credit_debit_notes
                 (company_id, plant_id, customer_id, invoice_id, note_type, note_number, note_date, reason, total_paise, status, idempotency_key, created_by_user_id)
                 VALUES (:cid, :pid, :cust, :iid, :type, :nno, :ndate, :reason, :tot, \'POSTED\', :idem, :actor)'
            );
            $stmt->execute([
                ':cid' => $companyId,
                ':pid' => $plantId,
                ':cust' => (int) $inv['customer_id'],
                ':iid' => (int) $inv['id'],
                ':type' => $data['note_type'],
                ':nno' => $noteNo,
                ':ndate' => $data['note_date'],
                ':reason' => $data['reason'],
                ':tot' => $data['total_paise'],
                ':idem' => $idempotencyKey,
                ':actor' => $context->userId,
            ]);
            $id = (int) $pdo->lastInsertId();
            $row = $pdo->query("SELECT * FROM credit_debit_notes WHERE id = {$id}")->fetch() ?: [];
            $this->audit->record($pdo, $companyId, $plantId, $context->userId, 'CREDIT_DEBIT_NOTE_POST', 'credit_debit_note', $id, null, $row);
            return $row;
        });
    }

    /** @param array<string, mixed> $data @return array<string, mixed> */
    public function createSupplierBill(RequestContext $context, array $data): array
    {
        $companyId = (int) $context->companyId;
        $plantId = (int) $context->plantId;
        if ($this->masters->findSupplier((int) $data['supplier_id'], $companyId) === null) {
            throw new ApiException('NOT_FOUND', 'Supplier not found.', 404);
        }

        return $this->connection->transaction(function (PDO $pdo) use ($context, $companyId, $plantId, $data): array {
            $stmt = $pdo->prepare(
                'INSERT INTO supplier_bills (company_id, plant_id, supplier_id, bill_number, bill_date, due_date, total_paise, status, notes, created_by_user_id)
                 VALUES (:cid, :pid, :sup, :bno, :bdate, :due, :tot, \'POSTED\', :notes, :actor)'
            );
            $stmt->execute([
                ':cid' => $companyId,
                ':pid' => $plantId,
                ':sup' => $data['supplier_id'],
                ':bno' => $data['bill_number'],
                ':bdate' => $data['bill_date'],
                ':due' => $data['due_date'],
                ':tot' => $data['total_paise'],
                ':notes' => $data['notes'],
                ':actor' => $context->userId,
            ]);
            $id = (int) $pdo->lastInsertId();
            $row = $pdo->query("SELECT * FROM supplier_bills WHERE id = {$id}")->fetch() ?: [];
            $this->audit->record($pdo, $companyId, $plantId, $context->userId, 'SUPPLIER_BILL_CREATE', 'supplier_bill', $id, null, $row);
            return $row;
        });
    }
}
