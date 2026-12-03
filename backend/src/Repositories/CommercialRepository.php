<?php

declare(strict_types=1);

namespace App\Repositories;

/**
 * Persistence for Quotations, Bookings, Sales Orders, and Advances.
 */
final class CommercialRepository extends BaseRepository
{
    /** @return list<array<string, mixed>> */
    public function listQuotations(int $companyId, int $plantId): array
    {
        $stmt = $this->pdo()->prepare(
            'SELECT q.*, c.name AS customer_name
             FROM quotations q
             INNER JOIN customers c ON c.id = q.customer_id
             WHERE q.company_id = :company_id AND q.plant_id = :plant_id
             ORDER BY q.id DESC LIMIT 200'
        );
        $stmt->execute([':company_id' => $companyId, ':plant_id' => $plantId]);
        $rows = $stmt->fetchAll();

        foreach ($rows as &$row) {
            $itemStmt = $this->pdo()->prepare(
                'SELECT qi.*, p.name AS product_name, p.sku
                 FROM quotation_items qi
                 INNER JOIN products p ON p.id = qi.product_id
                 WHERE qi.quotation_id = :qid'
            );
            $itemStmt->execute([':qid' => (int) $row['id']]);
            $row['items'] = $itemStmt->fetchAll();
        }
        return $rows;
    }

    /** @return array<string, mixed>|null */
    public function findQuotation(int $id, int $companyId, int $plantId): ?array
    {
        $row = $this->findScopedById('quotations', $id, $companyId, $plantId);
        if ($row === null) {
            return null;
        }
        $stmt = $this->pdo()->prepare('SELECT * FROM quotation_items WHERE quotation_id = :qid');
        $stmt->execute([':qid' => $id]);
        $row['items'] = $stmt->fetchAll();
        return $row;
    }

    /** @return list<array<string, mixed>> */
    public function listBookings(int $companyId, int $plantId): array
    {
        $stmt = $this->pdo()->prepare(
            'SELECT b.*, c.name AS customer_name, p.name AS product_name,
                    (b.booked_qty - b.cancelled_qty - b.dispatched_qty) AS remaining_qty
             FROM bookings b
             INNER JOIN customers c ON c.id = b.customer_id
             INNER JOIN products p ON p.id = b.product_id
             WHERE b.company_id = :company_id AND b.plant_id = :plant_id
             ORDER BY b.id DESC LIMIT 200'
        );
        $stmt->execute([':company_id' => $companyId, ':plant_id' => $plantId]);
        return $stmt->fetchAll();
    }

    /** @return array<string, mixed>|null */
    public function findBooking(int $id, int $companyId, int $plantId): ?array
    {
        $stmt = $this->pdo()->prepare(
            'SELECT *, (booked_qty - cancelled_qty - dispatched_qty) AS remaining_qty
             FROM bookings
             WHERE id = :id AND company_id = :company_id AND plant_id = :plant_id
             LIMIT 1'
        );
        $stmt->execute([':id' => $id, ':company_id' => $companyId, ':plant_id' => $plantId]);
        $row = $stmt->fetch();
        return $row === false ? null : $row;
    }

    /** @return list<array<string, mixed>> */
    public function listSalesOrders(int $companyId, int $plantId): array
    {
        $stmt = $this->pdo()->prepare(
            'SELECT so.*, c.name AS customer_name, p.name AS product_name, b.booking_number
             FROM sales_orders so
             INNER JOIN customers c ON c.id = so.customer_id
             INNER JOIN products p ON p.id = so.product_id
             LEFT JOIN bookings b ON b.id = so.booking_id
             WHERE so.company_id = :company_id AND so.plant_id = :plant_id
             ORDER BY so.id DESC LIMIT 200'
        );
        $stmt->execute([':company_id' => $companyId, ':plant_id' => $plantId]);
        return $stmt->fetchAll();
    }

    /** @return list<array<string, mixed>> */
    public function listAdvances(int $companyId, int $plantId): array
    {
        $stmt = $this->pdo()->prepare(
            'SELECT a.*, c.name AS customer_name, b.booking_number
             FROM advances a
             INNER JOIN customers c ON c.id = a.customer_id
             LEFT JOIN bookings b ON b.id = a.booking_id
             WHERE a.company_id = :company_id AND a.plant_id = :plant_id
             ORDER BY a.id DESC LIMIT 200'
        );
        $stmt->execute([':company_id' => $companyId, ':plant_id' => $plantId]);
        return $stmt->fetchAll();
    }

    public function nextDocNumber(string $table, string $column, string $prefix, int $companyId): string
    {
        $stmt = $this->pdo()->prepare("SELECT COUNT(*) FROM {$table} WHERE company_id = :cid");
        $stmt->execute([':cid' => $companyId]);
        $seq = (int) $stmt->fetchColumn() + 1;
        return sprintf('%s%s-%04d', $prefix, date('ym'), $seq);
    }
}
