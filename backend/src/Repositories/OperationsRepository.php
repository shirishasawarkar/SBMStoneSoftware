<?php

declare(strict_types=1);

namespace App\Repositories;

/**
 * Persistence for Vehicles, Drivers, Weighbridge Entries, and Dispatches.
 */
final class OperationsRepository extends BaseRepository
{
    /** @return list<array<string, mixed>> */
    public function listVehicles(int $companyId, int $plantId): array
    {
        $stmt = $this->pdo()->prepare(
            'SELECT * FROM vehicles WHERE company_id = :cid AND plant_id = :pid ORDER BY id DESC LIMIT 200'
        );
        $stmt->execute([':cid' => $companyId, ':pid' => $plantId]);
        return $stmt->fetchAll();
    }

    /** @return list<array<string, mixed>> */
    public function listDrivers(int $companyId, int $plantId): array
    {
        $stmt = $this->pdo()->prepare(
            'SELECT * FROM drivers WHERE company_id = :cid AND plant_id = :pid ORDER BY id DESC LIMIT 200'
        );
        $stmt->execute([':cid' => $companyId, ':pid' => $plantId]);
        return $stmt->fetchAll();
    }

    /** @return list<array<string, mixed>> */
    public function listWeighbridgeEntries(int $companyId, int $plantId): array
    {
        $stmt = $this->pdo()->prepare(
            'SELECT w.*, d.full_name AS driver_name
             FROM weighbridge_entries w
             LEFT JOIN drivers d ON d.id = w.driver_id
             WHERE w.company_id = :cid AND w.plant_id = :pid
             ORDER BY w.id DESC LIMIT 200'
        );
        $stmt->execute([':cid' => $companyId, ':pid' => $plantId]);
        return $stmt->fetchAll();
    }

    /** @return array<string, mixed>|null */
    public function findWeighbridgeEntry(int $id, int $companyId, int $plantId): ?array
    {
        return $this->findScopedById('weighbridge_entries', $id, $companyId, $plantId);
    }

    /** @return list<array<string, mixed>> */
    public function listDispatches(int $companyId, int $plantId): array
    {
        $stmt = $this->pdo()->prepare(
            'SELECT dp.*, c.name AS customer_name, p.name AS product_name,
                    b.booking_number, v.registration_no, w.ticket_no
             FROM dispatches dp
             INNER JOIN customers c ON c.id = dp.customer_id
             INNER JOIN products p ON p.id = dp.product_id
             LEFT JOIN bookings b ON b.id = dp.booking_id
             LEFT JOIN vehicles v ON v.id = dp.vehicle_id
             LEFT JOIN weighbridge_entries w ON w.id = dp.weighbridge_entry_id
             WHERE dp.company_id = :cid AND dp.plant_id = :pid
             ORDER BY dp.id DESC LIMIT 200'
        );
        $stmt->execute([':cid' => $companyId, ':pid' => $plantId]);
        return $stmt->fetchAll();
    }

    /** @return array<string, mixed>|null */
    public function findDispatch(int $id, int $companyId, int $plantId): ?array
    {
        return $this->findScopedById('dispatches', $id, $companyId, $plantId);
    }
}
