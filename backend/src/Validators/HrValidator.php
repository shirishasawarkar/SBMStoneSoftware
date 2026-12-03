<?php

declare(strict_types=1);

namespace App\Validators;

/**
 * Input validation for HR employees, advances, attendance, and payroll runs.
 */
final class HrValidator extends BaseValidator
{
    /** @return array<string, mixed> */
    public function validateEmployee(array $input): array
    {
        $this->resetErrors();
        $data = [
            'employee_code' => strtoupper((string) $this->str($input, 'employee_code', true, 40, 2)),
            'full_name' => $this->str($input, 'full_name', true, 150, 2),
            'category' => $this->enumVal($input, 'category', ['STAFF', 'LABOUR', 'CONTRACT'], true) ?? 'LABOUR',
            'designation' => $this->str($input, 'designation', false, 100),
            'phone' => $this->str($input, 'phone', false, 25),
            'wage_type' => $this->enumVal($input, 'wage_type', ['DAILY', 'MONTHLY'], true) ?? 'DAILY',
            'base_rate_paise' => $this->intVal($input, 'base_rate_paise', true, 0),
            'overtime_hourly_paise' => $this->intVal($input, 'overtime_hourly_paise', false, 0) ?? 0,
            'joined_on' => $this->dateStr($input, 'joined_on', false),
            'is_active' => $this->boolFlag($input, 'is_active', true) ? 1 : 0,
        ];
        $this->throwIfInvalid();
        return $data;
    }

    /** @return array<string, mixed> */
    public function validateAdvance(array $input): array
    {
        $this->resetErrors();
        $data = [
            'advance_date' => $this->dateStr($input, 'advance_date', true) ?? date('Y-m-d'),
            'amount_paise' => $this->intVal($input, 'amount_paise', true, 1),
            'notes' => $this->str($input, 'notes', false, 255),
        ];
        $this->throwIfInvalid();
        return $data;
    }

    /** @return array<string, mixed> */
    public function validateAttendance(array $input): array
    {
        $this->resetErrors();
        $data = [
            'employee_id' => $this->intVal($input, 'employee_id', true, 1),
            'attendance_date' => $this->dateStr($input, 'attendance_date', true),
            'status' => $this->enumVal($input, 'status', ['PRESENT', 'HALF_DAY', 'ABSENT', 'LEAVE'], true) ?? 'PRESENT',
            'overtime_hours' => $this->decimalStr($input, 'overtime_hours', false, false) ?? '0.00',
            'remarks' => $this->str($input, 'remarks', false, 255),
        ];
        $this->throwIfInvalid();
        return $data;
    }

    /** @return array{attendance_date: string, records: list<array<string, mixed>>} */
    public function validateBulkAttendance(array $input): array
    {
        $this->resetErrors();
        $date = $this->dateStr($input, 'attendance_date', true) ?? date('Y-m-d');
        $rawRecords = $input['records'] ?? null;
        if (!is_array($rawRecords) || $rawRecords === []) {
            $this->addError('records', 'At least one attendance record is required.');
            $this->throwIfInvalid();
        }

        $records = [];
        foreach ($rawRecords as $idx => $item) {
            if (!is_array($item)) {
                $this->addError("records.{$idx}", 'Invalid record format.');
                continue;
            }
            $empId = $this->intVal($item, 'employee_id', true, 1);
            $status = $this->enumVal($item, 'status', ['PRESENT', 'HALF_DAY', 'ABSENT', 'LEAVE'], true) ?? 'PRESENT';
            $ot = $this->decimalStr($item, 'overtime_hours', false, false) ?? '0.00';
            $remarks = $this->str($item, 'remarks', false, 255);
            if ($empId !== null) {
                $records[] = [
                    'employee_id' => $empId,
                    'status' => $status,
                    'overtime_hours' => $ot,
                    'remarks' => $remarks,
                ];
            }
        }
        $this->throwIfInvalid();
        return ['attendance_date' => $date, 'records' => $records];
    }

    /** @return array<string, mixed> */
    public function validatePayrollRun(array $input): array
    {
        $this->resetErrors();
        $period = $this->str($input, 'period_month', true, 7, 7);
        if ($period !== null && preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $period) !== 1) {
            $this->addError('period_month', 'Must match YYYY-MM format.');
        }

        $empId = $this->intVal($input, 'employee_id', true, 1);
        $otherDed = $this->intVal($input, 'other_deductions_paise', false, 0) ?? 0;
        $advRec = $this->intVal($input, 'advance_recovery_paise', false, 0) ?? 0;

        $this->throwIfInvalid();
        return [
            'period_month' => $period,
            'employee_id' => $empId,
            'other_deductions_paise' => $otherDed,
            'advance_recovery_paise' => $advRec,
        ];
    }

    /** @return array<string, mixed> */
    public function validatePayrollPay(array $input): array
    {
        $this->resetErrors();
        $data = [
            'payment_mode' => $this->enumVal($input, 'payment_mode', ['CASH', 'BANK_TRANSFER', 'UPI', 'CHEQUE'], true) ?? 'CASH',
            'payment_reference' => $this->str($input, 'payment_reference', false, 100),
        ];
        $this->throwIfInvalid();
        return $data;
    }
}
