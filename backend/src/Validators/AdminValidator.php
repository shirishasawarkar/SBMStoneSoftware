<?php

declare(strict_types=1);

namespace App\Validators;

/**
 * Validates company, plant, user, role assignment, and settings inputs.
 */
final class AdminValidator extends BaseValidator
{
    /**
     * @param array<string, mixed> $input
     * @return array<string, mixed>
     */
    public function validateCompany(array $input): array
    {
        $this->resetErrors();
        $code = $this->str($input, 'code', true, 32, 2);
        $legalName = $this->str($input, 'legal_name', true, 191, 2);
        $tradeName = $this->str($input, 'trade_name', true, 191, 2);
        $gstin = $this->str($input, 'gstin', false, 20);
        $pan = $this->str($input, 'pan', false, 16);
        $currency = $this->str($input, 'base_currency', false, 3, 3) ?? 'INR';
        $isActive = $this->boolFlag($input, 'is_active', true);
        $this->throwIfInvalid();

        return [
            'code' => strtoupper((string) $code),
            'legal_name' => (string) $legalName,
            'trade_name' => (string) $tradeName,
            'gstin' => $gstin !== null ? strtoupper($gstin) : null,
            'pan' => $pan !== null ? strtoupper($pan) : null,
            'base_currency' => strtoupper($currency),
            'is_active' => $isActive ? 1 : 0,
        ];
    }

    /**
     * @param array<string, mixed> $input
     * @return array<string, mixed>
     */
    public function validatePlant(array $input): array
    {
        $this->resetErrors();
        $code = $this->str($input, 'code', true, 32, 2);
        $name = $this->str($input, 'name', true, 191, 2);
        $address = $this->str($input, 'location_address', false, 255);
        $stateCode = $this->str($input, 'state_code', false, 10);
        $unit = $this->enumVal($input, 'weighbridge_unit', ['KG', 'MT'], false) ?? 'KG';
        $isActive = $this->boolFlag($input, 'is_active', true);
        $this->throwIfInvalid();

        return [
            'code' => strtoupper((string) $code),
            'name' => (string) $name,
            'location_address' => $address,
            'state_code' => $stateCode,
            'weighbridge_unit' => $unit,
            'is_active' => $isActive ? 1 : 0,
        ];
    }

    /**
     * @param array<string, mixed> $input
     * @return array<string, mixed>
     */
    public function validateUserCreate(array $input): array
    {
        $this->resetErrors();
        $email = $this->email($input, 'email', true);
        $fullName = $this->str($input, 'full_name', true, 191, 2);
        $phone = $this->str($input, 'phone', false, 24);
        $password = $this->str($input, 'password', true, 128, 10);
        $roleId = $this->intVal($input, 'role_id', true, 1);
        $allPlants = $this->boolFlag($input, 'all_plants', false);
        $plantIds = $this->validatePlantIdArray($input['plant_ids'] ?? [], $allPlants);
        $isActive = $this->boolFlag($input, 'is_active', true);
        $this->throwIfInvalid();

        return [
            'email' => (string) $email,
            'full_name' => (string) $fullName,
            'phone' => $phone,
            'password' => (string) $password,
            'role_id' => (int) $roleId,
            'all_plants' => $allPlants ? 1 : 0,
            'plant_ids' => $plantIds,
            'is_active' => $isActive ? 1 : 0,
        ];
    }

    /**
     * @param array<string, mixed> $input
     * @return array<string, mixed>
     */
    public function validateUserUpdate(array $input): array
    {
        $this->resetErrors();
        $fullName = $this->str($input, 'full_name', true, 191, 2);
        $phone = $this->str($input, 'phone', false, 24);
        $password = $this->str($input, 'password', false, 128, 10);
        $roleId = $this->intVal($input, 'role_id', true, 1);
        $allPlants = $this->boolFlag($input, 'all_plants', false);
        $plantIds = $this->validatePlantIdArray($input['plant_ids'] ?? [], $allPlants);
        $isActive = $this->boolFlag($input, 'is_active', true);
        $this->throwIfInvalid();

        return [
            'full_name' => (string) $fullName,
            'phone' => $phone,
            'password' => $password,
            'role_id' => (int) $roleId,
            'all_plants' => $allPlants ? 1 : 0,
            'plant_ids' => $plantIds,
            'is_active' => $isActive ? 1 : 0,
        ];
    }

    /**
     * @param array<string, mixed> $input
     * @return array{plant_id: ?int, settings: array<string, mixed>}
     */
    public function validateSettings(array $input): array
    {
        $this->resetErrors();
        $plantId = $this->intVal($input, 'plant_id', false, 1);
        $settings = $input['settings'] ?? null;
        if (!is_array($settings) || $settings === []) {
            $this->addError('settings', 'Must be a non-empty key/value object.');
        }
        $this->throwIfInvalid();

        $clean = [];
        if (is_array($settings)) {
            foreach ($settings as $key => $val) {
                $k = trim((string) $key);
                if ($k === '' || strlen($k) > 96) {
                    $this->addError('settings', 'Setting keys must be 1–96 characters.');
                } else {
                    $clean[$k] = $val;
                }
            }
        }
        $this->throwIfInvalid();

        return [
            'plant_id' => $plantId,
            'settings' => $clean,
        ];
    }

    /**
     * @param mixed $raw
     * @return list<int>
     */
    private function validatePlantIdArray(mixed $raw, bool $allPlants): array
    {
        if ($allPlants) {
            return [];
        }
        if (!is_array($raw) || $raw === []) {
            $this->addError('plant_ids', 'Select at least one plant when all_plants is disabled.');
            return [];
        }

        $ids = [];
        foreach ($raw as $item) {
            if (filter_var($item, FILTER_VALIDATE_INT) === false || (int) $item <= 0) {
                $this->addError('plant_ids', 'Plant IDs must be positive integers.');
                return [];
            }
            $ids[] = (int) $item;
        }
        return array_values(array_unique($ids));
    }
}
