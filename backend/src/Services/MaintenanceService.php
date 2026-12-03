<?php

declare(strict_types=1);

namespace App\Services;

use App\Database\Connection;
use App\Exceptions\ApiException;
use App\Repositories\MachineryRepository;
use DateInterval;
use DateTimeImmutable;
use PDO;

/**
 * Manages machinery registry, monotonic hour-meter checks, maintenance schedules, and fuel/trip costs.
 */
final class MaintenanceService
{
    public function __construct(
        private readonly Connection $connection,
        private readonly MachineryRepository $repo,
        private readonly AuditService $audit
    ) {
    }

    public function createMachinery(int $companyId, int $plantId, int $actorUserId, array $data): array
    {
        $pdo = $this->connection->getPdo();
        $dup = $pdo->prepare('SELECT id FROM machinery WHERE company_id = :cid AND machine_code = :code LIMIT 1');
        $dup->execute([':cid' => $companyId, ':code' => $data['machine_code']]);
        if ($dup->fetch()) {
            throw new ApiException('DUPLICATE_MACHINE_CODE', 'Machine code already exists in this company.', 409);
        }

        $stmt = $pdo->prepare(
            'INSERT INTO machinery
             (company_id, plant_id, machine_code, name, category, make_model, serial_number, hour_meter_reading, status, commissioned_on, is_active)
             VALUES (:cid, :pid, :code, :name, :cat, :mm, :sn, :hm, :st, :comm, :active)'
        );
        $stmt->execute([
            ':cid' => $companyId,
            ':pid' => $plantId,
            ':code' => $data['machine_code'],
            ':name' => $data['name'],
            ':cat' => $data['category'],
            ':mm' => $data['make_model'],
            ':sn' => $data['serial_number'],
            ':hm' => $data['hour_meter_reading'],
            ':st' => $data['status'],
            ':comm' => $data['commissioned_on'],
            ':active' => $data['is_active'],
        ]);
        $id = (int) $pdo->lastInsertId();
        $created = $this->repo->findMachinery($id, $companyId, $plantId) ?? ['id' => $id];
        $this->audit->record($pdo, $companyId, $plantId, $actorUserId, 'machinery.create', 'machinery', $id, null, $created);
        return $created;
    }

    public function updateHourMeter(int $machineryId, int $companyId, int $plantId, int $actorUserId, array $data): array
    {
        return $this->connection->transaction(function (PDO $pdo) use ($machineryId, $companyId, $plantId, $actorUserId, $data): array {
            $stmt = $pdo->prepare('SELECT * FROM machinery WHERE id = :id AND company_id = :cid AND plant_id = :pid FOR UPDATE');
            $stmt->execute([':id' => $machineryId, ':cid' => $companyId, ':pid' => $plantId]);
            $machine = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$machine) {
                throw new ApiException('MACHINERY_NOT_FOUND', 'Machinery not found in active plant.', 404);
            }

            $newReading = (string) $data['hour_meter_reading'];
            $curReading = (string) $machine['hour_meter_reading'];
            if (bccomp($newReading, $curReading, 2) < 0 && !$data['allow_meter_override']) {
                throw new ApiException(
                    'HOUR_METER_REGRESSION',
                    "New hour meter ({$newReading}) cannot be lower than current reading ({$curReading}) without explicit override.",
                    422
                );
            }

            $newStatus = $data['status'] ?? (string) $machine['status'];
            $pdo->prepare('UPDATE machinery SET hour_meter_reading = :hm, status = :st WHERE id = :id')
                ->execute([':hm' => $newReading, ':st' => $newStatus, ':id' => $machineryId]);

            $after = $this->repo->findMachinery($machineryId, $companyId, $plantId) ?? [];
            $this->audit->record(
                $pdo,
                $companyId,
                $plantId,
                $actorUserId,
                $data['allow_meter_override'] ? 'machinery.meter_override' : 'machinery.meter_update',
                'machinery',
                $machineryId,
                $machine,
                array_merge($after, ['override_reason' => $data['override_reason']])
            );
            return $after;
        });
    }

    public function createSchedule(int $companyId, int $plantId, int $actorUserId, array $data): array
    {
        $pdo = $this->connection->getPdo();
        $machine = $this->repo->findMachinery((int) $data['machinery_id'], $companyId, $plantId);
        if (!$machine) {
            throw new ApiException('MACHINERY_NOT_FOUND', 'Machinery not found in active plant.', 404);
        }

        $lastHours = $data['last_service_hours'] ?? (string) $machine['hour_meter_reading'];
        $lastDate = $data['last_service_date'] ?? date('Y-m-d');
        $nextHours = $data['interval_hours'] !== null ? bcadd($lastHours, (string) $data['interval_hours'], 2) : null;
        $nextDate = $data['interval_days'] !== null
            ? (new DateTimeImmutable($lastDate))->add(new DateInterval('P' . (int) $data['interval_days'] . 'D'))->format('Y-m-d')
            : null;

        $stmt = $pdo->prepare(
            'INSERT INTO maintenance_schedules
             (company_id, plant_id, machinery_id, task_name, interval_hours, interval_days, last_service_hours, last_service_date, next_due_hours, next_due_date)
             VALUES (:cid, :pid, :mid, :task, :ih, :id, :lh, :ld, :nh, :nd)'
        );
        $stmt->execute([
            ':cid' => $companyId,
            ':pid' => $plantId,
            ':mid' => $data['machinery_id'],
            ':task' => $data['task_name'],
            ':ih' => $data['interval_hours'],
            ':id' => $data['interval_days'],
            ':lh' => $lastHours,
            ':ld' => $lastDate,
            ':nh' => $nextHours,
            ':nd' => $nextDate,
        ]);
        $id = (int) $pdo->lastInsertId();
        $row = $pdo->query("SELECT * FROM maintenance_schedules WHERE id = {$id}")->fetch(PDO::FETCH_ASSOC);
        $this->audit->record($pdo, $companyId, $plantId, $actorUserId, 'maintenance_schedule.create', 'maintenance_schedule', $id, null, $row);
        return $this->enrichScheduleDueStatus($row ?: ['id' => $id], (string) $machine['hour_meter_reading']);
    }

    /**
     * Computes dynamic OVERDUE / DUE_SOON / OK alert badge from elapsed days or hour-meter thresholds.
     */
    public function enrichScheduleDueStatus(array $sched, string $currentHourMeter, ?string $referenceDate = null): array
    {
        $today = $referenceDate ?? date('Y-m-d');
        $dueStatus = 'OK';

        $dueHours = $sched['next_due_hours'] ?? null;
        $dueDate = $sched['next_due_date'] ?? null;

        if ($dueHours !== null && bccomp($currentHourMeter, (string) $dueHours, 2) >= 0) {
            $dueStatus = 'OVERDUE';
        } elseif ($dueDate !== null && $today >= (string) $dueDate) {
            $dueStatus = 'OVERDUE';
        } else {
            if ($dueHours !== null && bccomp(bcadd($currentHourMeter, '50.00', 2), (string) $dueHours, 2) >= 0) {
                $dueStatus = 'DUE_SOON';
            }
            if ($dueDate !== null) {
                $soonDate = (new DateTimeImmutable($today))->add(new DateInterval('P7D'))->format('Y-m-d');
                if ($soonDate >= (string) $dueDate) {
                    $dueStatus = 'DUE_SOON';
                }
            }
        }

        $sched['due_status'] = $dueStatus;
        return $sched;
    }

    public function recordMaintenance(int $companyId, int $plantId, int $actorUserId, array $data): array
    {
        return $this->connection->transaction(function (PDO $pdo) use ($companyId, $plantId, $actorUserId, $data): array {
            $mStmt = $pdo->prepare('SELECT * FROM machinery WHERE id = :id AND company_id = :cid AND plant_id = :pid FOR UPDATE');
            $mStmt->execute([':id' => $data['machinery_id'], ':cid' => $companyId, ':pid' => $plantId]);
            $machine = $mStmt->fetch(PDO::FETCH_ASSOC);
            if (!$machine) {
                throw new ApiException('MACHINERY_NOT_FOUND', 'Machinery not found in active plant.', 404);
            }

            $serviceMeter = $data['hour_meter_at_service'] ?? (string) $machine['hour_meter_reading'];
            if (bccomp($serviceMeter, (string) $machine['hour_meter_reading'], 2) < 0 && !$data['allow_meter_override']) {
                throw new ApiException('HOUR_METER_REGRESSION', 'Service hour meter cannot be less than current machinery hour meter without override.', 422);
            }

            $partsPaise = (int) $data['parts_cost_paise'];
            $labourPaise = (int) $data['labour_cost_paise'];
            $totalPaise = $partsPaise + $labourPaise;

            $ins = $pdo->prepare(
                'INSERT INTO maintenance_records
                 (company_id, plant_id, machinery_id, schedule_id, maintenance_type, service_date, hour_meter_at_service, description, vendor_name, parts_cost_paise, labour_cost_paise, total_cost_paise, created_by)
                 VALUES (:cid, :pid, :mid, :sid, :type, :sdate, :hm, :desc, :vendor, :parts, :labour, :total, :uid)'
            );
            $ins->execute([
                ':cid' => $companyId,
                ':pid' => $plantId,
                ':mid' => $data['machinery_id'],
                ':sid' => $data['schedule_id'],
                ':type' => $data['maintenance_type'],
                ':sdate' => $data['service_date'],
                ':hm' => $serviceMeter,
                ':desc' => $data['description'],
                ':vendor' => $data['vendor_name'],
                ':parts' => $partsPaise,
                ':labour' => $labourPaise,
                ':total' => $totalPaise,
                ':uid' => $actorUserId,
            ]);
            $recId = (int) $pdo->lastInsertId();

            // Advance machinery hour meter if higher (or overridden)
            if (bccomp($serviceMeter, (string) $machine['hour_meter_reading'], 2) !== 0) {
                $pdo->prepare('UPDATE machinery SET hour_meter_reading = :hm WHERE id = :id')
                    ->execute([':hm' => $serviceMeter, ':id' => $machine['id']]);
            }

            // Roll forward linked preventive maintenance schedule
            if ($data['schedule_id'] !== null) {
                $sStmt = $pdo->prepare('SELECT * FROM maintenance_schedules WHERE id = :id AND company_id = :cid AND machinery_id = :mid FOR UPDATE');
                $sStmt->execute([':id' => $data['schedule_id'], ':cid' => $companyId, ':mid' => $machine['id']]);
                $sched = $sStmt->fetch(PDO::FETCH_ASSOC);
                if ($sched) {
                    $nextH = $sched['interval_hours'] !== null ? bcadd($serviceMeter, (string) $sched['interval_hours'], 2) : null;
                    $nextD = $sched['interval_days'] !== null
                        ? (new DateTimeImmutable((string) $data['service_date']))->add(new DateInterval('P' . (int) $sched['interval_days'] . 'D'))->format('Y-m-d')
                        : null;
                    $pdo->prepare(
                        'UPDATE maintenance_schedules SET last_service_hours = :lh, last_service_date = :ld, next_due_hours = :nh, next_due_date = :nd WHERE id = :id'
                    )->execute([':lh' => $serviceMeter, ':ld' => $data['service_date'], ':nh' => $nextH, ':nd' => $nextD, ':id' => $sched['id']]);
                }
            }

            $created = $pdo->query("SELECT * FROM maintenance_records WHERE id = {$recId}")->fetch(PDO::FETCH_ASSOC) ?: ['id' => $recId];
            $this->audit->record($pdo, $companyId, $plantId, $actorUserId, 'maintenance.record', 'maintenance_record', $recId, null, $created);
            return $created;
        });
    }

    public function logFuelAndTripCost(int $companyId, int $plantId, int $actorUserId, array $data): array
    {
        $pdo = $this->connection->getPdo();
        if ($data['vehicle_id'] !== null) {
            $vStmt = $pdo->prepare('SELECT id FROM vehicles WHERE id = :id AND company_id = :cid LIMIT 1');
            $vStmt->execute([':id' => $data['vehicle_id'], ':cid' => $companyId]);
            if (!$vStmt->fetch()) {
                throw new ApiException('VEHICLE_NOT_FOUND', 'Vehicle not found in company.', 404);
            }
        }
        if ($data['machinery_id'] !== null && !$this->repo->findMachinery((int) $data['machinery_id'], $companyId, $plantId)) {
            throw new ApiException('MACHINERY_NOT_FOUND', 'Machinery not found in active plant.', 404);
        }

        $fuelCostPaise = FinancialMath::multiplyQtyRate((string) $data['liters'], (int) $data['rate_per_liter_paise']);
        $tripCostPaise = (int) $data['trip_cost_paise'];
        $totalCostPaise = $fuelCostPaise + $tripCostPaise;

        $stmt = $pdo->prepare(
            'INSERT INTO fleet_fuel_logs
             (company_id, plant_id, vehicle_id, machinery_id, log_date, fuel_type, liters, rate_per_liter_paise, fuel_cost_paise, trip_reference, trip_cost_paise, total_cost_paise, meter_reading, notes, created_by)
             VALUES (:cid, :pid, :vid, :mid, :dt, :ft, :lit, :rate, :fcost, :tref, :tcost, :tot, :mr, :notes, :uid)'
        );
        $stmt->execute([
            ':cid' => $companyId,
            ':pid' => $plantId,
            ':vid' => $data['vehicle_id'],
            ':mid' => $data['machinery_id'],
            ':dt' => $data['log_date'],
            ':ft' => $data['fuel_type'],
            ':lit' => $data['liters'],
            ':rate' => $data['rate_per_liter_paise'],
            ':fcost' => $fuelCostPaise,
            ':tref' => $data['trip_reference'],
            ':tcost' => $tripCostPaise,
            ':tot' => $totalCostPaise,
            ':mr' => $data['meter_reading'],
            ':notes' => $data['notes'],
            ':uid' => $actorUserId,
        ]);
        $id = (int) $pdo->lastInsertId();
        $row = $pdo->query("SELECT * FROM fleet_fuel_logs WHERE id = {$id}")->fetch(PDO::FETCH_ASSOC) ?: ['id' => $id];
        $this->audit->record($pdo, $companyId, $plantId, $actorUserId, 'fleet.fuel_log', 'fleet_fuel_log', $id, null, $row);
        return $row;
    }
}
