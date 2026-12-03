<?php

declare(strict_types=1);

namespace App\Validators;

/**
 * Validation for plant machinery, hour-meter updates, preventive/breakdown maintenance, and fleet fuel logs.
 */
final class MachineryValidator extends BaseValidator
{
    /** @return array<string, mixed> */
    public function validateMachinery(array $input): array
    {
        $this->resetErrors();
        $data = [
            'machine_code' => strtoupper((string) $this->str($input, 'machine_code', true, 40, 2)),
            'name' => $this->str($input, 'name', true, 150, 2),
            'category' => $this->enumVal(
                $input,
                'category',
                ['JAW_CRUSHER', 'CONE_CRUSHER', 'VSI', 'VIBRATING_SCREEN', 'EXCAVATOR', 'LOADER', 'DG_SET', 'OTHER'],
                true
            ) ?? 'OTHER',
            'make_model' => $this->str($input, 'make_model', false, 120),
            'serial_number' => $this->str($input, 'serial_number', false, 80),
            'hour_meter_reading' => $this->decimalStr($input, 'hour_meter_reading', false, false) ?? '0.00',
            'status' => $this->enumVal($input, 'status', ['OPERATIONAL', 'MAINTENANCE', 'DOWN'], false) ?? 'OPERATIONAL',
            'commissioned_on' => $this->dateStr($input, 'commissioned_on', false),
            'is_active' => $this->boolFlag($input, 'is_active', true) ? 1 : 0,
        ];
        $this->throwIfInvalid();
        return $data;
    }

    /** @return array<string, mixed> */
    public function validateMeterUpdate(array $input): array
    {
        $this->resetErrors();
        $reading = $this->decimalStr($input, 'hour_meter_reading', true, false);
        $override = $this->boolFlag($input, 'allow_meter_override', false);
        $reason = $this->str($input, 'override_reason', false, 255);
        $status = $this->enumVal($input, 'status', ['OPERATIONAL', 'MAINTENANCE', 'DOWN'], false);
        if ($override && ($reason === null || $reason === '')) {
            $this->addError('override_reason', 'Override reason is required when overriding meter reading.');
        }
        $this->throwIfInvalid();
        return [
            'hour_meter_reading' => $reading,
            'allow_meter_override' => $override,
            'override_reason' => $reason,
            'status' => $status,
        ];
    }

    /** @return array<string, mixed> */
    public function validateSchedule(array $input): array
    {
        $this->resetErrors();
        $machineryId = $this->intVal($input, 'machinery_id', true, 1);
        $taskName = $this->str($input, 'task_name', true, 150, 2);
        $intervalHours = $this->decimalStr($input, 'interval_hours', false, true);
        $intervalDays = $this->intVal($input, 'interval_days', false, 1);
        $lastHours = $this->decimalStr($input, 'last_service_hours', false, false);
        $lastDate = $this->dateStr($input, 'last_service_date', false);

        if ($intervalHours === null && $intervalDays === null) {
            $this->addError('interval_hours', 'Specify interval_hours, interval_days, or both.');
        }
        $this->throwIfInvalid();
        return [
            'machinery_id' => $machineryId,
            'task_name' => $taskName,
            'interval_hours' => $intervalHours,
            'interval_days' => $intervalDays,
            'last_service_hours' => $lastHours,
            'last_service_date' => $lastDate,
        ];
    }

    /** @return array<string, mixed> */
    public function validateMaintenanceRecord(array $input): array
    {
        $this->resetErrors();
        $machineryId = $this->intVal($input, 'machinery_id', true, 1);
        $scheduleId = $this->intVal($input, 'schedule_id', false, 1);
        $type = $this->enumVal($input, 'maintenance_type', ['PREVENTIVE', 'BREAKDOWN', 'INSPECTION'], true) ?? 'PREVENTIVE';
        $serviceDate = $this->dateStr($input, 'service_date', true) ?? date('Y-m-d');
        $meter = $this->decimalStr($input, 'hour_meter_at_service', false, false);
        $override = $this->boolFlag($input, 'allow_meter_override', false);
        $overrideReason = $this->str($input, 'override_reason', false, 255);
        if ($override && ($overrideReason === null || $overrideReason === '')) {
            $this->addError('override_reason', 'Override reason is required for meter regression.');
        }

        $desc = $this->str($input, 'description', true, 255, 2);
        $vendor = $this->str($input, 'vendor_name', false, 150);
        $partsCost = $this->intVal($input, 'parts_cost_paise', false, 0) ?? 0;
        $labourCost = $this->intVal($input, 'labour_cost_paise', false, 0) ?? 0;

        $this->throwIfInvalid();
        return [
            'machinery_id' => $machineryId,
            'schedule_id' => $scheduleId,
            'maintenance_type' => $type,
            'service_date' => $serviceDate,
            'hour_meter_at_service' => $meter,
            'allow_meter_override' => $override,
            'override_reason' => $overrideReason,
            'description' => $desc,
            'vendor_name' => $vendor,
            'parts_cost_paise' => $partsCost,
            'labour_cost_paise' => $labourCost,
        ];
    }

    /** @return array<string, mixed> */
    public function validateFuelLog(array $input): array
    {
        $this->resetErrors();
        $vehicleId = $this->intVal($input, 'vehicle_id', false, 1);
        $machineryId = $this->intVal($input, 'machinery_id', false, 1);
        if ($vehicleId === null && $machineryId === null) {
            $this->addError('vehicle_id', 'Either vehicle_id or machinery_id is required.');
        }

        $logDate = $this->dateStr($input, 'log_date', true) ?? date('Y-m-d');
        $fuelType = $this->enumVal($input, 'fuel_type', ['DIESEL', 'PETROL', 'LUBRICANT', 'OTHER'], true) ?? 'DIESEL';
        $liters = $this->decimalStr($input, 'liters', true, true) ?? '0.000';
        $rate = $this->intVal($input, 'rate_per_liter_paise', true, 0) ?? 0;
        $tripRef = $this->str($input, 'trip_reference', false, 100);
        $tripCost = $this->intVal($input, 'trip_cost_paise', false, 0) ?? 0;
        $meter = $this->decimalStr($input, 'meter_reading', false, false);
        $notes = $this->str($input, 'notes', false, 255);

        $this->throwIfInvalid();
        return [
            'vehicle_id' => $vehicleId,
            'machinery_id' => $machineryId,
            'log_date' => $logDate,
            'fuel_type' => $fuelType,
            'liters' => $liters,
            'rate_per_liter_paise' => $rate,
            'trip_reference' => $tripRef,
            'trip_cost_paise' => $tripCost,
            'meter_reading' => $meter,
            'notes' => $notes,
        ];
    }
}
