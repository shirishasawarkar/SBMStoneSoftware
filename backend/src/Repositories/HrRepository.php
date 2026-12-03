<?php

declare(strict_types=1);

namespace App\Repositories;

use PDO;

/**
 * Persistence queries for employees, attendance, advances, and payroll runs.
 */
final class HrRepository extends BaseRepository
{
    public function listEmployees(int $companyId, int $plantId, ?bool $activeOnly, int $page, int $perPage): array
    {
        $fromWhere = 'FROM employees WHERE company_id = :cid AND plant_id = :pid';
        $params = [':cid' => $companyId, ':pid' => $plantId];
        if ($activeOnly !== null) {
            $fromWhere .= ' AND is_active = :active';
            $params[':active'] = $activeOnly ? 1 : 0;
        }
        return $this->paginateSql($fromWhere, '*', 'full_name ASC', $params, $page, $perPage);
    }

    public function findEmployee(int $id, int $companyId, int $plantId): ?array
    {
        return $this->findScopedById('employees', $id, $companyId, $plantId);
    }

    public function findPayroll(int $id, int $companyId, int $plantId): ?array
    {
        return $this->findScopedById('payroll', $id, $companyId, $plantId);
    }

    public function createEmployee(array $data): int
    {
        $stmt = $this->pdo()->prepare(
            'INSERT INTO employees
            (company_id, plant_id, employee_code, full_name, category, designation, phone, wage_type, base_rate_paise, overtime_hourly_paise, joined_on, is_active)
            VALUES (:cid, :pid, :code, :name, :cat, :desig, :phone, :wtype, :rate, :ot_rate, :joined, :active)'
        );
        $stmt->execute([
            ':cid' => $data['company_id'],
            ':pid' => $data['plant_id'],
            ':code' => $data['employee_code'],
            ':name' => $data['full_name'],
            ':cat' => $data['category'],
            ':desig' => $data['designation'],
            ':phone' => $data['phone'],
            ':wtype' => $data['wage_type'],
            ':rate' => $data['base_rate_paise'],
            ':ot_rate' => $data['overtime_hourly_paise'],
            ':joined' => $data['joined_on'],
            ':active' => $data['is_active'],
        ]);
        return (int) $this->pdo()->lastInsertId();
    }

    public function updateEmployee(int $id, int $companyId, int $plantId, array $data): void
    {
        $stmt = $this->pdo()->prepare(
            'UPDATE employees
             SET full_name = :name, category = :cat, designation = :desig, phone = :phone,
                 wage_type = :wtype, base_rate_paise = :rate, overtime_hourly_paise = :ot_rate,
                 joined_on = :joined, is_active = :active
             WHERE id = :id AND company_id = :cid AND plant_id = :pid'
        );
        $stmt->execute([
            ':name' => $data['full_name'],
            ':cat' => $data['category'],
            ':desig' => $data['designation'],
            ':phone' => $data['phone'],
            ':wtype' => $data['wage_type'],
            ':rate' => $data['base_rate_paise'],
            ':ot_rate' => $data['overtime_hourly_paise'],
            ':joined' => $data['joined_on'],
            ':active' => $data['is_active'],
            ':id' => $id,
            ':cid' => $companyId,
            ':pid' => $plantId,
        ]);
    }

    public function listAttendance(int $companyId, int $plantId, ?string $date, ?string $month, int $page, int $perPage): array
    {
        $fromWhere = 'FROM attendance a JOIN employees e ON e.id = a.employee_id WHERE a.company_id = :cid AND a.plant_id = :pid';
        $params = [':cid' => $companyId, ':pid' => $plantId];
        if ($date !== null && $date !== '') {
            $fromWhere .= ' AND a.attendance_date = :dt';
            $params[':dt'] = $date;
        } elseif ($month !== null && $month !== '') {
            $fromWhere .= ' AND DATE_FORMAT(a.attendance_date, "%Y-%m") = :mo';
            $params[':mo'] = $month;
        }
        return $this->paginateSql(
            $fromWhere,
            'a.*, e.employee_code, e.full_name, e.category, e.wage_type',
            'a.attendance_date DESC, e.full_name ASC',
            $params,
            $page,
            $perPage
        );
    }

    /** @return list<array<string, mixed>> */
    public function getEmployeeMonthAttendance(int $companyId, int $plantId, int $employeeId, string $periodMonth): array
    {
        $stmt = $this->pdo()->prepare(
            'SELECT status, overtime_hours
             FROM attendance
             WHERE company_id = :cid AND plant_id = :pid AND employee_id = :eid
               AND DATE_FORMAT(attendance_date, "%Y-%m") = :mo'
        );
        $stmt->execute([
            ':cid' => $companyId,
            ':pid' => $plantId,
            ':eid' => $employeeId,
            ':mo' => $periodMonth,
        ]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function listPayroll(int $companyId, int $plantId, ?string $periodMonth, int $page, int $perPage): array
    {
        $fromWhere = 'FROM payroll p JOIN employees e ON e.id = p.employee_id WHERE p.company_id = :cid AND p.plant_id = :pid';
        $params = [':cid' => $companyId, ':pid' => $plantId];
        if ($periodMonth !== null && $periodMonth !== '') {
            $fromWhere .= ' AND p.period_month = :mo';
            $params[':mo'] = $periodMonth;
        }
        return $this->paginateSql(
            $fromWhere,
            'p.*, e.employee_code, e.full_name, e.category, e.advance_balance_paise',
            'p.period_month DESC, e.full_name ASC',
            $params,
            $page,
            $perPage
        );
    }
}
