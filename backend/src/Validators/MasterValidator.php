<?php

declare(strict_types=1);

namespace App\Validators;

/**
 * Validates Customer, Supplier, Product, and ProductRate inputs.
 */
final class MasterValidator extends BaseValidator
{
    /** @param array<string, mixed> $input @return array<string, mixed> */
    public function validateCustomer(array $input): array
    {
        $this->resetErrors();
        $code = $this->str($input, 'code', true, 32, 2);
        $name = $this->str($input, 'name', true, 191, 2);
        $gstin = $this->str($input, 'gstin', false, 20);
        $phone = $this->str($input, 'phone', false, 24);
        $email = $this->email($input, 'email', false);
        $billing = $this->str($input, 'billing_address', false, 255);
        $shipping = $this->str($input, 'shipping_address', false, 255);
        $creditLimit = $this->intVal($input, 'credit_limit_paise', false, 0) ?? 0;
        $creditDays = $this->intVal($input, 'credit_days', false, 0, 365) ?? 0;
        $isActive = $this->boolFlag($input, 'is_active', true);

        if ($gstin !== null && preg_match('/^[0-9A-Z]{15}$/', strtoupper($gstin)) !== 1) {
            $this->addError('gstin', 'GSTIN must be 15 alphanumeric characters.');
        }
        $this->throwIfInvalid();

        return [
            'code' => strtoupper((string) $code),
            'name' => (string) $name,
            'gstin' => $gstin !== null ? strtoupper($gstin) : null,
            'phone' => $phone,
            'email' => $email,
            'billing_address' => $billing,
            'shipping_address' => $shipping,
            'credit_limit_paise' => $creditLimit,
            'credit_days' => $creditDays,
            'is_active' => $isActive ? 1 : 0,
        ];
    }

    /** @param array<string, mixed> $input @return array<string, mixed> */
    public function validateSupplier(array $input): array
    {
        $this->resetErrors();
        $code = $this->str($input, 'code', true, 32, 2);
        $name = $this->str($input, 'name', true, 191, 2);
        $type = $this->enumVal($input, 'supplier_type', ['BOULDER', 'DIESEL', 'SPARES', 'EXPLOSIVES', 'TRANSPORT', 'OTHER'], false) ?? 'OTHER';
        $gstin = $this->str($input, 'gstin', false, 20);
        $phone = $this->str($input, 'phone', false, 24);
        $email = $this->email($input, 'email', false);
        $address = $this->str($input, 'address', false, 255);
        $isActive = $this->boolFlag($input, 'is_active', true);

        if ($gstin !== null && preg_match('/^[0-9A-Z]{15}$/', strtoupper($gstin)) !== 1) {
            $this->addError('gstin', 'GSTIN must be 15 alphanumeric characters.');
        }
        $this->throwIfInvalid();

        return [
            'code' => strtoupper((string) $code),
            'name' => (string) $name,
            'supplier_type' => $type,
            'gstin' => $gstin !== null ? strtoupper($gstin) : null,
            'phone' => $phone,
            'email' => $email,
            'address' => $address,
            'is_active' => $isActive ? 1 : 0,
        ];
    }

    /** @param array<string, mixed> $input @return array<string, mixed> */
    public function validateProduct(array $input): array
    {
        $this->resetErrors();
        $sku = $this->str($input, 'sku', true, 32, 2);
        $name = $this->str($input, 'name', true, 191, 2);
        $category = $this->enumVal($input, 'category', ['RAW_MATERIAL', 'FINISHED_GOOD', 'BYPRODUCT'], true);
        $hsn = $this->str($input, 'hsn_code', false, 16);
        $unit = $this->enumVal($input, 'default_unit', ['MT', 'CUM', 'CFT', 'KG', 'TRIP'], false) ?? 'MT';
        $gstBps = $this->intVal($input, 'gst_rate_bps', false, 0, 2800) ?? 500;
        $isActive = $this->boolFlag($input, 'is_active', true);
        $this->throwIfInvalid();

        return [
            'sku' => strtoupper((string) $sku),
            'name' => (string) $name,
            'category' => (string) $category,
            'hsn_code' => $hsn,
            'default_unit' => $unit,
            'gst_rate_bps' => $gstBps,
            'is_active' => $isActive ? 1 : 0,
        ];
    }

    /** @param array<string, mixed> $input @return array<string, mixed> */
    public function validateProductRate(array $input): array
    {
        $this->resetErrors();
        $plantId = $this->intVal($input, 'plant_id', true, 1);
        $productId = $this->intVal($input, 'product_id', true, 1);
        $customerId = $this->intVal($input, 'customer_id', false, 1);
        $unitCode = $this->enumVal($input, 'unit_code', ['MT', 'CUM', 'CFT', 'KG', 'TRIP'], false) ?? 'MT';
        $ratePaise = $this->intVal($input, 'rate_paise', true, 1);
        $effectiveFrom = $this->dateStr($input, 'effective_from', true);
        $effectiveTo = $this->dateStr($input, 'effective_to', false);
        $isActive = $this->boolFlag($input, 'is_active', true);

        if ($effectiveFrom !== null && $effectiveTo !== null && $effectiveTo < $effectiveFrom) {
            $this->addError('effective_to', 'effective_to must be >= effective_from.');
        }
        $this->throwIfInvalid();

        return [
            'plant_id' => (int) $plantId,
            'product_id' => (int) $productId,
            'customer_id' => $customerId,
            'unit_code' => $unitCode,
            'rate_paise' => (int) $ratePaise,
            'effective_from' => (string) $effectiveFrom,
            'effective_to' => $effectiveTo,
            'is_active' => $isActive ? 1 : 0,
        ];
    }
}
