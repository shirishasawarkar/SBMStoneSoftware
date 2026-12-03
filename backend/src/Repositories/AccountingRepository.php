<?php

declare(strict_types=1);

namespace App\Repositories;

/**
 * Persistence queries for Invoices, Credit/Debit Notes, Supplier Bills, Payments & Allocations.
 */
final class AccountingRepository extends BaseRepository
{
    /** @return list<array<string, mixed>> */
    public function listInvoices(int $companyId, int $plantId): array
    {
        $stmt = $this->pdo()->prepare(
            'SELECT i.*, c.name AS customer_name
             FROM invoices i
             INNER JOIN customers c ON c.id = i.customer_id
             WHERE i.company_id = :cid AND i.plant_id = :pid
             ORDER BY i.id DESC LIMIT 200'
        );
        $stmt->execute([':cid' => $companyId, ':pid' => $plantId]);
        return $stmt->fetchAll();
    }

    /** @return array<string, mixed>|null */
    public function findInvoice(int $id, int $companyId, int $plantId): ?array
    {
        $row = $this->findScopedById('invoices', $id, $companyId, $plantId);
        if ($row === null) {
            return null;
        }
        $stmt = $this->pdo()->prepare('SELECT * FROM invoice_items WHERE invoice_id = :iid');
        $stmt->execute([':iid' => $id]);
        $row['items'] = $stmt->fetchAll();
        return $row;
    }

    /** @return list<array<string, mixed>> */
    public function listUnbilledDispatches(int $companyId, int $plantId): array
    {
        $stmt = $this->pdo()->prepare(
            'SELECT d.*, c.name AS customer_name, p.name AS product_name
             FROM dispatches d
             INNER JOIN customers c ON c.id = d.customer_id
             INNER JOIN products p ON p.id = d.product_id
             LEFT JOIN invoice_items ii ON ii.dispatch_id = d.id
             WHERE d.company_id = :cid AND d.plant_id = :pid AND d.delivery_status <> \'CANCELLED\' AND ii.id IS NULL
             ORDER BY d.id DESC LIMIT 200'
        );
        $stmt->execute([':cid' => $companyId, ':pid' => $plantId]);
        return $stmt->fetchAll();
    }

    /** @return list<array<string, mixed>> */
    public function listCreditDebitNotes(int $companyId, int $plantId): array
    {
        $stmt = $this->pdo()->prepare(
            'SELECT cdn.*, c.name AS customer_name, i.invoice_number
             FROM credit_debit_notes cdn
             INNER JOIN customers c ON c.id = cdn.customer_id
             INNER JOIN invoices i ON i.id = cdn.invoice_id
             WHERE cdn.company_id = :cid AND cdn.plant_id = :pid
             ORDER BY cdn.id DESC LIMIT 200'
        );
        $stmt->execute([':cid' => $companyId, ':pid' => $plantId]);
        return $stmt->fetchAll();
    }

    /** @return list<array<string, mixed>> */
    public function listSupplierBills(int $companyId, int $plantId): array
    {
        $stmt = $this->pdo()->prepare(
            'SELECT sb.*, s.name AS supplier_name
             FROM supplier_bills sb
             INNER JOIN suppliers s ON s.id = sb.supplier_id
             WHERE sb.company_id = :cid AND sb.plant_id = :pid
             ORDER BY sb.id DESC LIMIT 200'
        );
        $stmt->execute([':cid' => $companyId, ':pid' => $plantId]);
        return $stmt->fetchAll();
    }

    /** @return list<array<string, mixed>> */
    public function listPayments(int $companyId, int $plantId): array
    {
        $stmt = $this->pdo()->prepare(
            'SELECT p.*,
                    CASE WHEN p.party_type = \'CUSTOMER\' THEN (SELECT name FROM customers c WHERE c.id = p.party_id)
                         ELSE (SELECT name FROM suppliers s WHERE s.id = p.party_id) END AS party_name
             FROM payments p
             WHERE p.company_id = :cid AND p.plant_id = :pid
             ORDER BY p.id DESC LIMIT 200'
        );
        $stmt->execute([':cid' => $companyId, ':pid' => $plantId]);
        return $stmt->fetchAll();
    }
}
