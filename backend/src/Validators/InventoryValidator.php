<?php

declare(strict_types=1);

namespace App\Validators;

/**
 * Validates Inward Purchases, Crusher Production Batches, and Stock Adjustments.
 */
final class InventoryValidator extends BaseValidator
{
    /** @param array<string, mixed> $input @return array<string, mixed> */
    public function validateInward(array $input): array
    {
        $this->resetErrors();
        $productId = $this->intVal($input, 'product_id', true, 1);
        $qty = $this->decimalStr($input, 'quantity', true, true);
        $unit = $this->enumVal($input, 'unit_code', ['MT', 'CUM', 'CFT', 'KG', 'TRIP'], false) ?? 'MT';
        $refId = $this->intVal($input, 'weighbridge_entry_id', false, 1) ?? 0;
        $reason = $this->str($input, 'reason', false, 255) ?? 'Raw material inward receipt';
        $this->throwIfInvalid();

        return [
            'product_id' => (int) $productId,
            'quantity' => (string) $qty,
            'unit_code' => $unit,
            'reference_id' => $refId,
            'reason' => $reason,
        ];
    }

    /** @param array<string, mixed> $input @return array<string, mixed> */
    public function validateProduction(array $input): array
    {
        $this->resetErrors();
        $shiftDate = $this->dateStr($input, 'shift_date', true);
        $shiftCode = $this->str($input, 'shift_code', false, 24) ?? 'DAY';
        $machineryId = $this->intVal($input, 'crusher_machinery_id', false, 1);
        $inputProdId = $this->intVal($input, 'input_product_id', true, 1);
        $inputUnit = $this->enumVal($input, 'input_unit_code', ['MT', 'CUM', 'CFT', 'KG', 'TRIP'], false) ?? 'MT';
        $inputQty = $this->decimalStr($input, 'input_consumed_qty', true, true);
        $hours = $this->decimalStr($input, 'running_hours', false, false) ?? '8.00';
        $outputsRaw = $input['outputs'] ?? null;

        $outputs = [];
        if (!is_array($outputsRaw) || $outputsRaw === []) {
            $this->addError('outputs', 'At least one aggregate output line is required.');
        } else {
            foreach ($outputsRaw as $idx => $out) {
                if (!is_array($out)) {
                    $this->addError("outputs.{$idx}", 'Invalid output line.');
                    continue;
                }
                $opid = $this->intVal($out, 'output_product_id', true, 1);
                $oqty = $this->decimalStr($out, 'output_qty', true, true);
                $ounit = $this->enumVal($out, 'unit_code', ['MT', 'CUM', 'CFT', 'KG', 'TRIP'], false) ?? 'MT';
                $outputs[] = [
                    'output_product_id' => (int) $opid,
                    'output_qty' => (string) $oqty,
                    'unit_code' => $ounit,
                ];
            }
        }
        $this->throwIfInvalid();

        return [
            'shift_date' => (string) $shiftDate,
            'shift_code' => strtoupper($shiftCode),
            'crusher_machinery_id' => $machineryId,
            'input_product_id' => (int) $inputProdId,
            'input_unit_code' => $inputUnit,
            'input_consumed_qty' => (string) $inputQty,
            'running_hours' => $hours,
            'outputs' => $outputs,
        ];
    }

    /** @param array<string, mixed> $input @return array<string, mixed> */
    public function validateAdjustmentRequest(array $input): array
    {
        $this->resetErrors();
        $productId = $this->intVal($input, 'product_id', true, 1);
        $unit = $this->enumVal($input, 'unit_code', ['MT', 'CUM', 'CFT', 'KG', 'TRIP'], false) ?? 'MT';
        $qty = $this->decimalStr($input, 'adjustment_qty', true, false);
        $allowNeg = $this->boolFlag($input, 'allow_negative', false);
        $reason = $this->str($input, 'reason', true, 255, 5);

        if ($qty !== null && bccomp($qty, '0.000', 3) === 0) {
            $this->addError('adjustment_qty', 'adjustment_qty cannot be zero.');
        }
        $this->throwIfInvalid();

        return [
            'product_id' => (int) $productId,
            'unit_code' => $unit,
            'adjustment_qty' => (string) $qty,
            'allow_negative' => $allowNeg ? 1 : 0,
            'reason' => (string) $reason,
        ];
    }
}
