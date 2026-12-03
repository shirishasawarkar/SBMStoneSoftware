<?php

declare(strict_types=1);

namespace App\Validators;

/**
 * Validates Vehicles, Drivers, Weighbridge weights, and Dispatches.
 */
final class OperationsValidator extends BaseValidator
{
    /** @param array<string, mixed> $input @return array<string, mixed> */
    public function validateVehicle(array $input): array
    {
        $this->resetErrors();
        $reg = $this->str($input, 'registration_no', true, 32, 3);
        $ownership = $this->enumVal($input, 'ownership_type', ['OWNED', 'HIRED', 'CUSTOMER'], false) ?? 'CUSTOMER';
        $vtype = $this->str($input, 'vehicle_type', false, 64);
        $tare = $this->intVal($input, 'default_tare_kg', false, 0) ?? 0;
        $cap = $this->intVal($input, 'capacity_kg', false, 0) ?? 0;
        $active = $this->boolFlag($input, 'is_active', true);
        $this->throwIfInvalid();

        return [
            'registration_no' => strtoupper((string) $reg),
            'ownership_type' => $ownership,
            'vehicle_type' => $vtype,
            'default_tare_kg' => $tare,
            'capacity_kg' => $cap,
            'is_active' => $active ? 1 : 0,
        ];
    }

    /** @param array<string, mixed> $input @return array<string, mixed> */
    public function validateDriver(array $input): array
    {
        $this->resetErrors();
        $name = $this->str($input, 'full_name', true, 191, 2);
        $phone = $this->str($input, 'phone', false, 24);
        $licNo = $this->str($input, 'license_no', false, 64);
        $licExp = $this->dateStr($input, 'license_expiry', false);
        $active = $this->boolFlag($input, 'is_active', true);
        $this->throwIfInvalid();

        return [
            'full_name' => (string) $name,
            'phone' => $phone,
            'license_no' => $licNo,
            'license_expiry' => $licExp,
            'is_active' => $active ? 1 : 0,
        ];
    }

    /** @param array<string, mixed> $input @return array<string, mixed> */
    public function validateWeighbridgeCreate(array $input): array
    {
        $this->resetErrors();
        $direction = $this->enumVal($input, 'direction', ['OUTWARD_SALE', 'INWARD_RAW'], false) ?? 'OUTWARD_SALE';
        $vehicleId = $this->intVal($input, 'vehicle_id', false, 1);
        $vehicleNo = $this->str($input, 'vehicle_no_snapshot', true, 32, 3);
        $driverId = $this->intVal($input, 'driver_id', false, 1);
        $gross = $this->intVal($input, 'gross_weight_kg', false, 1);
        $tare = $this->intVal($input, 'tare_weight_kg', false, 1);

        if ($gross === null && $tare === null) {
            $this->addError('tare_weight_kg', 'Provide at least tare_weight_kg or gross_weight_kg.');
        }
        if ($gross !== null && $tare !== null && $gross < $tare) {
            $this->addError('gross_weight_kg', 'gross_weight_kg must be >= tare_weight_kg.');
        }
        $this->throwIfInvalid();

        return [
            'direction' => $direction,
            'vehicle_id' => $vehicleId,
            'vehicle_no_snapshot' => strtoupper((string) $vehicleNo),
            'driver_id' => $driverId,
            'gross_weight_kg' => $gross,
            'tare_weight_kg' => $tare,
        ];
    }

    /** @param array<string, mixed> $input @return array{gross_weight_kg: ?int, tare_weight_kg: ?int} */
    public function validateWeighbridgeComplete(array $input): array
    {
        $this->resetErrors();
        $gross = $this->intVal($input, 'gross_weight_kg', false, 1);
        $tare = $this->intVal($input, 'tare_weight_kg', false, 1);
        if ($gross === null && $tare === null) {
            $this->addError('gross_weight_kg', 'Provide gross_weight_kg or tare_weight_kg to complete weighment.');
        }
        $this->throwIfInvalid();

        return ['gross_weight_kg' => $gross, 'tare_weight_kg' => $tare];
    }

    /** @param array<string, mixed> $input @return array<string, mixed> */
    public function validateDispatch(array $input): array
    {
        $this->resetErrors();
        $customerId = $this->intVal($input, 'customer_id', true, 1);
        $productId = $this->intVal($input, 'product_id', true, 1);
        $bookingId = $this->intVal($input, 'booking_id', false, 1);
        $salesOrderId = $this->intVal($input, 'sales_order_id', false, 1);
        $wbId = $this->intVal($input, 'weighbridge_entry_id', false, 1);
        $vehicleId = $this->intVal($input, 'vehicle_id', false, 1);
        $driverId = $this->intVal($input, 'driver_id', false, 1);
        $date = $this->dateStr($input, 'dispatch_date', true);
        $qty = $this->decimalStr($input, 'quantity', true, true);
        $unit = $this->enumVal($input, 'unit_code', ['MT', 'CUM', 'CFT', 'KG', 'TRIP'], false) ?? 'MT';
        $rate = $this->intVal($input, 'rate_paise', true, 1);
        $this->throwIfInvalid();

        return [
            'customer_id' => (int) $customerId,
            'product_id' => (int) $productId,
            'booking_id' => $bookingId,
            'sales_order_id' => $salesOrderId,
            'weighbridge_entry_id' => $wbId,
            'vehicle_id' => $vehicleId,
            'driver_id' => $driverId,
            'dispatch_date' => (string) $date,
            'quantity' => (string) $qty,
            'unit_code' => $unit,
            'rate_paise' => (int) $rate,
        ];
    }
}
