<?php

declare(strict_types=1);

namespace App\Services;

use App\Database\Connection;
use App\Exceptions\ApiException;
use App\Repositories\HrRepository;
use PDO;

/**
 * HR, attendance bulk marking, advance ledger, and exact integer-paise payroll processing.
 */
final class PayrollService
{
    public function __construct(
        private readonly Connection $connection,
        private readonly HrRepository $hrRepo,
        private readonly AuditService $audit
    ) {
    }

    public function createEmployee(int $companyId, int $plantId, int $actorUserId, array $data): array
    {
        $pdo = $this->connection->getPdo();
        $dup = $pdo->prepare('SELECT id FROM employees WHERE company_id = :cid AND employee_code = :code LIMIT 1');
        $dup->execute([':cid' => $companyId, ':code' => $data['employee_code']]);
        if ($dup->fetch()) {
            throw new ApiException('DUPLICATE_EMPLOYEE_CODE', 'Employee code already exists in this company.', 409);
        }

        $payload = array_merge($data, ['company_id' => $companyId, 'plant_id' => $plantId]);
        $id = $this->hrRepo->createEmployee($payload);
        $emp = $this->hrRepo->findEmployee($id, $companyId, $plantId);
        $this->audit->record($pdo, $companyId, $plantId, $actorUserId, 'employee.create', 'employee', $id, null, $emp);
        return $emp ?? ['id' => $id];
    }

    public function updateEmployee(int $id, int $companyId, int $plantId, int $actorUserId, array $data): array
    {
        $existing = $this->hrRepo->findEmployee($id, $companyId, $plantId);
        if (!$existing) {
            throw new ApiException('EMPLOYEE_NOT_FOUND', 'Employee not found in active plant.', 404);
        }
        $this->hrRepo->updateEmployee($id, $companyId, $plantId, $data);
        $updated = $this->hrRepo->findEmployee($id, $companyId, $plantId);
        $this->audit->record($this->connection->getPdo(), $companyId, $plantId, $actorUserId, 'employee.update', 'employee', $id, $existing, $updated);
        return $updated ?? [];
    }

    public function issueAdvance(int $employeeId, int $companyId, int $plantId, int $actorUserId, array $data): array
    {
        return $this->connection->transaction(function (PDO $pdo) use ($employeeId, $companyId, $plantId, $actorUserId, $data): array {
            $empStmt = $pdo->prepare('SELECT * FROM employees WHERE id = :id AND company_id = :cid AND plant_id = :pid FOR UPDATE');
            $empStmt->execute([':id' => $employeeId, ':cid' => $companyId, ':pid' => $plantId]);
            $emp = $empStmt->fetch(PDO::FETCH_ASSOC);
            if (!$emp) {
                throw new ApiException('EMPLOYEE_NOT_FOUND', 'Employee not found in active plant.', 404);
            }

            $ins = $pdo->prepare(
                'INSERT INTO employee_advances (company_id, plant_id, employee_id, advance_date, amount_paise, notes, created_by)
                 VALUES (:cid, :pid, :eid, :dt, :amt, :notes, :uid)'
            );
            $ins->execute([
                ':cid' => $companyId,
                ':pid' => $plantId,
                ':eid' => $employeeId,
                ':dt' => $data['advance_date'],
                ':amt' => $data['amount_paise'],
                ':notes' => $data['notes'],
                ':uid' => $actorUserId,
            ]);

            $newBalance = (int) $emp['advance_balance_paise'] + (int) $data['amount_paise'];
            $pdo->prepare('UPDATE employees SET advance_balance_paise = :bal WHERE id = :id')
                ->execute([':bal' => $newBalance, ':id' => $employeeId]);

            $this->audit->record(
                $pdo,
                $companyId,
                $plantId,
                $actorUserId,
                'employee.advance',
                'employee',
                $employeeId,
                ['advance_balance_paise' => $emp['advance_balance_paise']],
                ['advance_balance_paise' => $newBalance, 'amount_paise' => $data['amount_paise']]
            );
            return ['employee_id' => $employeeId, 'advance_balance_paise' => $newBalance, 'amount_paise' => (int) $data['amount_paise']];
        });
    }

    public function recordSingleAttendance(int $companyId, int $plantId, int $actorUserId, array $data): array
    {
        $pdo = $this->connection->getPdo();
        $emp = $this->hrRepo->findEmployee((int) $data['employee_id'], $companyId, $plantId);
        if (!$emp) {
            throw new ApiException('EMPLOYEE_NOT_FOUND', 'Employee not found in active plant.', 404);
        }

        $dup = $pdo->prepare('SELECT id FROM attendance WHERE employee_id = :eid AND attendance_date = :dt LIMIT 1');
        $dup->execute([':eid' => $data['employee_id'], ':dt' => $data['attendance_date']]);
        if ($dup->fetch()) {
            throw new ApiException('DUPLICATE_ATTENDANCE', 'Attendance already marked for this employee and date. Use bulk attendance endpoint to update.', 409);
        }

        $stmt = $pdo->prepare(
            'INSERT INTO attendance (company_id, plant_id, employee_id, attendance_date, status, overtime_hours, remarks, marked_by)
             VALUES (:cid, :pid, :eid, :dt, :st, :ot, :rem, :uid)'
        );
        $stmt->execute([
            ':cid' => $companyId,
            ':pid' => $plantId,
            ':eid' => $data['employee_id'],
            ':dt' => $data['attendance_date'],
            ':st' => $data['status'],
            ':ot' => $data['overtime_hours'],
            ':rem' => $data['remarks'],
            ':uid' => $actorUserId,
        ]);
        $id = (int) $pdo->lastInsertId();
        return ['id' => $id, 'employee_id' => (int) $data['employee_id'], 'attendance_date' => $data['attendance_date'], 'status' => $data['status']];
    }

    public function bulkUpsertAttendance(int $companyId, int $plantId, int $actorUserId, string $date, array $records): array
    {
        return $this->connection->transaction(function (PDO $pdo) use ($companyId, $plantId, $actorUserId, $date, $records): array {
            $checkEmp = $pdo->prepare('SELECT id FROM employees WHERE id = :id AND company_id = :cid AND plant_id = :pid LIMIT 1');
            $upsert = $pdo->prepare(
                'INSERT INTO attendance (company_id, plant_id, employee_id, attendance_date, status, overtime_hours, remarks, marked_by)
                 VALUES (:cid, :pid, :eid, :dt, :st, :ot, :rem, :uid)
                 ON DUPLICATE KEY UPDATE
                    status = VALUES(status),
                    overtime_hours = VALUES(overtime_hours),
                    remarks = VALUES(remarks),
                    marked_by = VALUES(marked_by)'
            );

            $count = 0;
            foreach ($records as $rec) {
                $checkEmp->execute([':id' => $rec['employee_id'], ':cid' => $companyId, ':pid' => $plantId]);
                if (!$checkEmp->fetch()) {
                    throw new ApiException('EMPLOYEE_NOT_FOUND', "Employee {$rec['employee_id']} not found in active plant.", 404);
                }
                $upsert->execute([
                    ':cid' => $companyId,
                    ':pid' => $plantId,
                    ':eid' => $rec['employee_id'],
                    ':dt' => $date,
                    ':st' => $rec['status'],
                    ':ot' => $rec['overtime_hours'],
                    ':rem' => $rec['remarks'],
                    ':uid' => $actorUserId,
                ]);
                $count++;
            }

            $this->audit->record($pdo, $companyId, $plantId, $actorUserId, 'attendance.bulk_upsert', 'attendance', $date, null, ['count' => $count, 'date' => $date]);
            return ['attendance_date' => $date, 'processed_count' => $count];
        });
    }

    public function generatePayroll(int $companyId, int $plantId, int $actorUserId, array $input): array
    {
        return $this->connection->transaction(function (PDO $pdo) use ($companyId, $plantId, $actorUserId, $input): array {
            $empId = (int) $input['employee_id'];
            $periodMonth = (string) $input['period_month'];

            $empStmt = $pdo->prepare('SELECT * FROM employees WHERE id = :id AND company_id = :cid AND plant_id = :pid FOR UPDATE');
            $empStmt->execute([':id' => $empId, ':cid' => $companyId, ':pid' => $plantId]);
            $emp = $empStmt->fetch(PDO::FETCH_ASSOC);
            if (!$emp) {
                throw new ApiException('EMPLOYEE_NOT_FOUND', 'Employee not found in active plant.', 404);
            }

            $existingStmt = $pdo->prepare(
                'SELECT * FROM payroll WHERE company_id = :cid AND employee_id = :eid AND period_month = :mo FOR UPDATE'
            );
            $existingStmt->execute([':cid' => $companyId, ':eid' => $empId, ':mo' => $periodMonth]);
            $existing = $existingStmt->fetch(PDO::FETCH_ASSOC);
            if ($existing && $existing['status'] !== 'DRAFT') {
                throw new ApiException('PAYROLL_LOCKED', "Payroll for {$periodMonth} is already {$existing['status']} and cannot be altered.", 409);
            }

            $attRows = $this->hrRepo->getEmployeeMonthAttendance($companyId, $plantId, $empId, $periodMonth);
            $workedUnits = '0.00';
            $overtimeHours = '0.00';
            foreach ($attRows as $row) {
                $status = (string) $row['status'];
                if ($status === 'PRESENT') {
                    $workedUnits = bcadd($workedUnits, '1.00', 2);
                } elseif ($status === 'HALF_DAY') {
                    $workedUnits = bcadd($workedUnits, '0.50', 2);
                } elseif ($status === 'LEAVE' && $emp['wage_type'] === 'MONTHLY') {
                    $workedUnits = bcadd($workedUnits, '1.00', 2);
                }
                $overtimeHours = bcadd($overtimeHours, (string) $row['overtime_hours'], 2);
            }

            $baseRatePaise = (int) $emp['base_rate_paise'];
            if ($emp['wage_type'] === 'MONTHLY') {
                $daysInMonth = (int) date('t', strtotime($periodMonth . '-01'));
                $grossWagePaise = FinancialMath::prorateMonthly($baseRatePaise, $workedUnits, $daysInMonth);
            } else {
                $grossWagePaise = FinancialMath::multiplyQtyRate($workedUnits, $baseRatePaise);
            }

            $overtimePayPaise = FinancialMath::multiplyQtyRate($overtimeHours, (int) $emp['overtime_hourly_paise']);
            $otherDedPaise = (int) $input['other_deductions_paise'];
            $advRecoveryPaise = (int) $input['advance_recovery_paise'];

            if ($advRecoveryPaise > (int) $emp['advance_balance_paise']) {
                throw new ApiException('ADVANCE_RECOVERY_EXCEEDS_BALANCE', 'Advance recovery cannot exceed employee current advance balance.', 422);
            }

            $totalEarnings = $grossWagePaise + $overtimePayPaise;
            $totalDeductions = $otherDedPaise + $advRecoveryPaise;
            if ($totalDeductions > $totalEarnings) {
                throw new ApiException('DEDUCTIONS_EXCEED_EARNINGS', 'Total deductions and advance recovery cannot exceed gross earnings.', 422);
            }

            $netPayablePaise = $totalEarnings - $totalDeductions;

            if ($existing) {
                $upd = $pdo->prepare(
                    'UPDATE payroll
                     SET wage_type = :wtype, base_rate_paise = :rate, days_worked_units = :units, overtime_hours = :ot,
                         gross_wage_paise = :gross, overtime_pay_paise = :ot_pay, other_deductions_paise = :ded,
                         advance_recovery_paise = :adv_rec, net_payable_paise = :net, created_by = :uid
                     WHERE id = :id'
                );
                $upd->execute([
                    ':wtype' => $emp['wage_type'],
                    ':rate' => $baseRatePaise,
                    ':units' => $workedUnits,
                    ':ot' => $overtimeHours,
                    ':gross' => $grossWagePaise,
                    ':ot_pay' => $overtimePayPaise,
                    ':ded' => $otherDedPaise,
                    ':adv_rec' => $advRecoveryPaise,
                    ':net' => $netPayablePaise,
                    ':uid' => $actorUserId,
                    ':id' => $existing['id'],
                ]);
                $payrollId = (int) $existing['id'];
            } else {
                $ins = $pdo->prepare(
                    'INSERT INTO payroll
                     (company_id, plant_id, employee_id, period_month, wage_type, base_rate_paise, days_worked_units,
                      overtime_hours, gross_wage_paise, overtime_pay_paise, other_deductions_paise, advance_recovery_paise,
                      net_payable_paise, status, created_by)
                     VALUES (:cid, :pid, :eid, :mo, :wtype, :rate, :units, :ot, :gross, :ot_pay, :ded, :adv_rec, :net, "DRAFT", :uid)'
                );
                $ins->execute([
                    ':cid' => $companyId,
                    ':pid' => $plantId,
                    ':eid' => $empId,
                    ':mo' => $periodMonth,
                    ':wtype' => $emp['wage_type'],
                    ':rate' => $baseRatePaise,
                    ':units' => $workedUnits,
                    ':ot' => $overtimeHours,
                    ':gross' => $grossWagePaise,
                    ':ot_pay' => $overtimePayPaise,
                    ':ded' => $otherDedPaise,
                    ':adv_rec' => $advRecoveryPaise,
                    ':net' => $netPayablePaise,
                    ':uid' => $actorUserId,
                ]);
                $payrollId = (int) $pdo->lastInsertId();
            }

            $row = $this->hrRepo->findPayroll($payrollId, $companyId, $plantId);
            $this->audit->record($pdo, $companyId, $plantId, $actorUserId, 'payroll.generate', 'payroll', $payrollId, $existing ?: null, $row);
            return $row ?? [];
        });
    }

    public function approvePayroll(int $payrollId, int $companyId, int $plantId, int $actorUserId): array
    {
        return $this->connection->transaction(function (PDO $pdo) use ($payrollId, $companyId, $plantId, $actorUserId): array {
            $stmt = $pdo->prepare('SELECT * FROM payroll WHERE id = :id AND company_id = :cid AND plant_id = :pid FOR UPDATE');
            $stmt->execute([':id' => $payrollId, ':cid' => $companyId, ':pid' => $plantId]);
            $payroll = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$payroll) {
                throw new ApiException('PAYROLL_NOT_FOUND', 'Payroll record not found.', 404);
            }
            if ($payroll['status'] !== 'DRAFT') {
                throw new ApiException('INVALID_PAYROLL_STATE', 'Only DRAFT payroll can be approved.', 409);
            }

            $advRec = (int) $payroll['advance_recovery_paise'];
            if ($advRec > 0) {
                $empStmt = $pdo->prepare('SELECT * FROM employees WHERE id = :id AND company_id = :cid FOR UPDATE');
                $empStmt->execute([':id' => $payroll['employee_id'], ':cid' => $companyId]);
                $emp = $empStmt->fetch(PDO::FETCH_ASSOC);
                if (!$emp || (int) $emp['advance_balance_paise'] < $advRec) {
                    throw new ApiException('ADVANCE_RECOVERY_EXCEEDS_BALANCE', 'Employee advance balance is insufficient for recovery.', 422);
                }
                $pdo->prepare('UPDATE employees SET advance_balance_paise = advance_balance_paise - :rec WHERE id = :id')
                    ->execute([':rec' => $advRec, ':id' => $payroll['employee_id']]);
            }

            $pdo->prepare('UPDATE payroll SET status = "APPROVED", approved_by = :uid, approved_at = NOW() WHERE id = :id')
                ->execute([':uid' => $actorUserId, ':id' => $payrollId]);

            $after = $this->hrRepo->findPayroll($payrollId, $companyId, $plantId);
            $this->audit->record($pdo, $companyId, $plantId, $actorUserId, 'payroll.approve', 'payroll', $payrollId, $payroll, $after);
            return $after ?? [];
        });
    }

    public function payPayroll(int $payrollId, int $companyId, int $plantId, int $actorUserId, array $data): array
    {
        return $this->connection->transaction(function (PDO $pdo) use ($payrollId, $companyId, $plantId, $actorUserId, $data): array {
            $stmt = $pdo->prepare('SELECT * FROM payroll WHERE id = :id AND company_id = :cid AND plant_id = :pid FOR UPDATE');
            $stmt->execute([':id' => $payrollId, ':cid' => $companyId, ':pid' => $plantId]);
            $payroll = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$payroll) {
                throw new ApiException('PAYROLL_NOT_FOUND', 'Payroll record not found.', 404);
            }
            if ($payroll['status'] !== 'APPROVED') {
                throw new ApiException('INVALID_PAYROLL_STATE', 'Only APPROVED payroll can be marked as PAID.', 409);
            }

            $pdo->prepare(
                'UPDATE payroll SET status = "PAID", paid_by = :uid, paid_at = NOW(), payment_mode = :mode, payment_reference = :ref WHERE id = :id'
            )->execute([
                ':uid' => $actorUserId,
                ':mode' => $data['payment_mode'],
                ':ref' => $data['payment_reference'],
                ':id' => $payrollId,
            ]);

            $after = $this->hrRepo->findPayroll($payrollId, $companyId, $plantId);
            $this->audit->record($pdo, $companyId, $plantId, $actorUserId, 'payroll.pay', 'payroll', $payrollId, $payroll, $after);
            return $after ?? [];
        });
    }
}
