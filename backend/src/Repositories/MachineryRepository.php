<?php

declare(strict_types=1);

namespace App\Repositories;

/**
 * Persistence queries for plant machinery, maintenance schedules/records, and fuel/trip costs.
 */
final class MachineryRepository extends BaseRepository
{
    public function listMachinery(int $companyId, int $plantId, int $page, int $perPage): array
    {
        return $this->paginateSql(
            'FROM machinery WHERE company_id = :cid AND plant_id = :pid',
            '*',
            'name ASC',
            [':cid' => $companyId, ':pid' => $plantId],
            $page,
            $perPage
        );
    }

    public function findMachinery(int $id, int $companyId, int $plantId): ?array
    {
        return $this->findScopedById('machinery', $id, $companyId, $plantId);
    }

    public function listSchedules(int $companyId, int $plantId, int $page, int $perPage): array
    {
        return $this->paginateSql(
            'FROM maintenance_schedules s JOIN machinery m ON m.id = s.machinery_id WHERE s.company_id = :cid AND s.plant_id = :pid',
            's.*, m.machine_code, m.name AS machinery_name, m.hour_meter_reading AS current_hour_meter',
            's.is_active DESC, s.next_due_date ASC, s.id DESC',
            [':cid' => $companyId, ':pid' => $plantId],
            $page,
            $perPage
        );
    }

    public function listMaintenanceRecords(int $companyId, int $plantId, int $page, int $perPage): array
    {
        return $this->paginateSql(
            'FROM maintenance_records r JOIN machinery m ON m.id = r.machinery_id WHERE r.company_id = :cid AND r.plant_id = :pid',
            'r.*, m.machine_code, m.name AS machinery_name',
            'r.service_date DESC, r.id DESC',
            [':cid' => $companyId, ':pid' => $plantId],
            $page,
            $perPage
        );
    }

    public function listFuelLogs(int $companyId, int $plantId, int $page, int $perPage): array
    {
        return $this->paginateSql(
            'FROM fleet_fuel_logs f LEFT JOIN vehicles v ON v.id = f.vehicle_id LEFT JOIN machinery m ON m.id = f.machinery_id WHERE f.company_id = :cid AND f.plant_id = :pid',
            'f.*, v.registration_no AS vehicle_reg, m.machine_code, m.name AS machinery_name',
            'f.log_date DESC, f.id DESC',
            [':cid' => $companyId, ':pid' => $plantId],
            $page,
            $perPage
        );
    }
}
