# Phase 11 — Machinery, Maintenance, Fleet and Transport

## 1. Objective
Implement **Machinery Registry**, preventive **Maintenance Schedules**, breakdown **Repair Records**, **Fuel & Operating Costs**, and **Fleet & Transport** trip/cost tracking.

## 2. Requirements
- Register plant machinery (Jaw Crusher, Cone Crusher, VSI, Vibrating Screen, Excavators, Loaders, DG Sets) with hour-meter readings and operational status (`OPERATIONAL`, `MAINTENANCE`, `DOWN`).
- Define preventive maintenance schedules (hour-meter or calendar-day intervals) and record preventive/breakdown maintenance logs with spares/vendor cost in integer paise.
- Track diesel/fuel issues (`fleet_fuel_logs`) and owned/hired transport trip costs per vehicle/machine.

## 3. Backend Tasks
- Implement `MachineryController`, `MaintenanceController`, `FleetFuelController`.
- Implement `MaintenanceService` (updates machinery `hour_meter_reading` monotonically, computes next due date/meter, optionally links vendor repair cost to supplier bills/analytics).

## 4. Frontend Tasks
- Build MD3 Machinery health board (highlighting upcoming/overdue maintenance), Maintenance History & Schedule modal, and Fleet/Fuel log entry & cost-per-hour/km view.

## 5. Database Tasks
- Create migration `0010_create_machinery_fleet_tables.sql` (`machinery`, `maintenance_schedules`, `maintenance_records`, `fleet_fuel_logs`).

## 6. Security Requirements
- Enforce RBAC (`machinery.manage`, `maintenance.record`, `fleet.fuel.manage`) and strict plant scoping.
- Audit machinery status changes and repair cost entries.

## 7. Acceptance Criteria
- Preventive maintenance due alerts trigger accurately from either elapsed days or hour-meter thresholds.
- Hour-meter regression (`new_reading < current_reading`) is rejected unless explicitly flagged with override reason and audit log.

## 8. Testing Requirements
- API tests for machinery CRUD, schedule due calculation, meter validation, and fuel/repair cost totals in integer paise.
- `astro check` + `astro build`.

## 9. Expected Deliverables
- Migration `0010`
- Machinery, Maintenance, and Fleet Cost APIs
- MD3 Machinery & Fleet UI pages

## 10. Completion Checklist
- [x] Machinery registry & hour-meter tracking complete
- [x] Preventive & breakdown maintenance logs tested
- [x] Fuel & fleet operating cost logging verified
- [x] `PROJECT_STATUS.md` updated
