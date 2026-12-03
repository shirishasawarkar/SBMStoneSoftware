# Phase 10 — Employees, Labour, Attendance and Payroll

## 1. Objective
Implement **Employee & Quarry Labour** master records, daily **Attendance** tracking, **Wage Structures**, **Advance Recovery**, and monthly/periodic **Payroll** & salary payment tracking.

## 2. Requirements
- Manage employees across `STAFF`, `LABOUR`, and `CONTRACT` categories with daily wage or monthly salary rates stored in integer paise.
- Record daily attendance (`PRESENT`, `HALF_DAY`, `ABSENT`, `LEAVE`, `overtime_hours`) per plant with bulk-marking support.
- Generate payroll runs per period (`YYYY-MM`) calculating days worked, overtime pay, deductions, employee advance recovery, and `net_payable_paise` in integer paise.
- Track payroll approval and salary disbursement status (`DRAFT` -> `APPROVED` -> `PAID`).

## 3. Backend Tasks
- Implement `EmployeeController`, `AttendanceController`, `PayrollController`.
- Implement `PayrollService` (calculates exact integer paise wages from attendance records inside DB transaction, prevents duplicate finalized payroll for `(employee_id, period_month)`).

## 4. Frontend Tasks
- Build MD3 Employee directory, fast daily Attendance Register matrix, and Payroll Run / Payslip summary screen.

## 5. Database Tasks
- Create migration `0009_create_hr_payroll_tables.sql` (`employees`, `attendance`, `payroll`) with `UNIQUE (employee_id, attendance_date)` and `UNIQUE (company_id, employee_id, period_month)`.

## 6. Security Requirements
- Restrict salary and payroll endpoints to HR/Owner RBAC permissions (`hr.view`, `attendance.mark`, `payroll.generate`, `payroll.approve`, `payroll.pay`).
- Audit payroll generation, approvals, and salary payments.

## 7. Acceptance Criteria
- Duplicate attendance for the same employee and date is rejected or cleanly upserted via explicit bulk endpoint.
- Approved/Paid payroll records cannot be silently altered without reversal/re-run audit.
- All wage and overtime calculations use integer paise.

## 8. Testing Requirements
- API/unit tests for daily-wage vs salaried payroll math, half-day/overtime calculation, and HR permission isolation.
- `astro check` + `astro build`.

## 9. Expected Deliverables
- Migration `0009`
- HR, Attendance, and Payroll APIs
- MD3 HR & Payroll UI pages

## 10. Completion Checklist
- [x] Employee & labour master complete
- [x] Daily attendance bulk marking verified
- [x] Integer-paise payroll run & approval tested
- [x] HR RBAC & audit logging verified
- [x] `PROJECT_STATUS.md` updated
