<?php

declare(strict_types=1);

namespace App\Services;

use App\Database\Connection;

/**
 * Derives Customer and Supplier outstanding balances dynamically from ledger documents (never stored manually).
 */
final class OutstandingService
{
    public function __construct(private readonly Connection $connection)
    {
    }

    /** @return array{customers: list<array<string, mixed>>, suppliers: list<array<string, mixed>>} */
    public function getSummary(int $companyId): array
    {
        $pdo = $this->connection->getPdo();

        $custStmt = $pdo->prepare(
            "SELECT
                c.id AS customer_id,
                c.code,
                c.name,
                COALESCE(inv.finalized_paise, 0) AS finalized_invoices_paise,
                COALESCE(cdn.debit_paise, 0) AS debit_notes_paise,
                COALESCE(cdn.credit_paise, 0) AS credit_notes_paise,
                COALESCE(inv.allocated_paise, 0) AS allocated_settlements_paise,
                COALESCE(pay.unallocated_receipts_paise, 0) AS unallocated_receipts_paise,
                COALESCE(adv.unallocated_advances_paise, 0) AS advance_liability_paise,
                (COALESCE(inv.finalized_paise, 0) + COALESCE(cdn.debit_paise, 0) - COALESCE(cdn.credit_paise, 0) - COALESCE(inv.allocated_paise, 0)) AS invoice_receivable_paise
             FROM customers c
             LEFT JOIN (
                SELECT customer_id, SUM(total_paise) AS finalized_paise, SUM(allocated_paise) AS allocated_paise
                FROM invoices WHERE company_id = :c1 AND status = 'FINALIZED'
                GROUP BY customer_id
             ) inv ON inv.customer_id = c.id
             LEFT JOIN (
                SELECT customer_id,
                       SUM(CASE WHEN note_type = 'DEBIT_NOTE' THEN total_paise ELSE 0 END) AS debit_paise,
                       SUM(CASE WHEN note_type = 'CREDIT_NOTE' THEN total_paise ELSE 0 END) AS credit_paise
                FROM credit_debit_notes WHERE company_id = :c2
                GROUP BY customer_id
             ) cdn ON cdn.customer_id = c.id
             LEFT JOIN (
                SELECT party_id AS customer_id, SUM(unallocated_paise) AS unallocated_receipts_paise
                FROM payments WHERE company_id = :c3 AND direction = 'RECEIPT_FROM_CUSTOMER'
                GROUP BY party_id
             ) pay ON pay.customer_id = c.id
             LEFT JOIN (
                SELECT customer_id, SUM(unallocated_paise) AS unallocated_advances_paise
                FROM advances WHERE company_id = :c4
                GROUP BY customer_id
             ) adv ON adv.customer_id = c.id
             WHERE c.company_id = :c5
             ORDER BY c.name ASC"
        );
        $custStmt->execute([
            ':c1' => $companyId,
            ':c2' => $companyId,
            ':c3' => $companyId,
            ':c4' => $companyId,
            ':c5' => $companyId,
        ]);

        $supStmt = $pdo->prepare(
            "SELECT
                s.id AS supplier_id,
                s.code,
                s.name,
                COALESCE(sb.billed_paise, 0) AS billed_paise,
                COALESCE(sb.paid_paise, 0) AS paid_paise,
                (COALESCE(sb.billed_paise, 0) - COALESCE(sb.paid_paise, 0)) AS payable_paise
             FROM suppliers s
             LEFT JOIN (
                SELECT supplier_id, SUM(total_paise) AS billed_paise, SUM(paid_paise) AS paid_paise
                FROM supplier_bills WHERE company_id = :s1 AND status <> 'DRAFT'
                GROUP BY supplier_id
             ) sb ON sb.supplier_id = s.id
             WHERE s.company_id = :s2
             ORDER BY s.name ASC"
        );
        $supStmt->execute([':s1' => $companyId, ':s2' => $companyId]);

        return [
            'customers' => $custStmt->fetchAll(),
            'suppliers' => $supStmt->fetchAll(),
        ];
    }
}
