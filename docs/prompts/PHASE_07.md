# Phase 7 — Weighbridge, Dispatch and Delivery

**Status:** `Completed` (see `PROJECT_STATUS.md`)

## 1. Objective
Implement **Vehicle & Driver** management, **Weighbridge** gross/tare/net weight workflows, **Multi-Dispatch** against bookings with transactional balance locking, and **Delivery Tracking**.

## 2. Requirements
- Maintain Vehicles (`OWNED`, `HIRED`, `CUSTOMER`, default tare kg) and Drivers (license & expiry tracking).
- Record Weighbridge Entries supporting two-pass workflows (`TARE_ONLY` -> `COMPLETED`, or `GROSS_ONLY` -> `COMPLETED`) for both `OUTWARD_SALE` and `INWARD_RAW`.
- Server-side weighbridge invariant: `net_weight_kg = gross_weight_kg - tare_weight_kg`, requiring `tare_weight_kg > 0` and `gross_weight_kg >= tare_weight_kg`.
- Support multiple Dispatches against a single Booking while preventing cumulative dispatched quantity from exceeding `(booked_qty - cancelled_qty)` using `SELECT ... FOR UPDATE`.

## 3. Backend Tasks
- Implement `VehicleController`, `DriverController`, `WeighbridgeController`, `DispatchController`.
- Implement `WeighbridgeService` (computes `net_weight_kg` server-side; audits manual weight overrides or voids).
- Implement `DispatchService`: inside `Connection::transaction()`, lock booking row (`SELECT ... FOR UPDATE`), verify `dispatched_qty + new_qty <= booked_qty - cancelled_qty`, verify/deduct stock (hooked cleanly to Phase 8 inventory ledger or initial stock guard), and generate challan/dispatch number.

## 4. Frontend Tasks
- Build high-contrast, touch-friendly MD3 Weighbridge Console (vehicle quick-select, tare/gross pass entry, live tabular-nums `kg` & `MT` display, printable challan view).
- Build Dispatch & Delivery tracking board (`DISPATCHED` -> `DELIVERED`) showing remaining booking balance in real time.

## 5. Database Tasks
- Create migration `0006_create_weighbridge_dispatch_tables.sql` (`vehicles`, `drivers`, `weighbridge_entries`, `dispatches`) with `CHECK (gross_weight_kg IS NULL OR tare_weight_kg IS NULL OR gross_weight_kg >= tare_weight_kg)`.

## 6. Security Requirements
- Require `Idempotency-Key` on dispatch creation.
- Enforce RBAC (`weighbridge.operate`, `weighbridge.void`, `dispatch.create`, `dispatch.deliver`) and strict plant scoping.
- Record `audit_logs` for weighbridge voids/overrides and dispatch cancellations.

## 7. Acceptance Criteria
- Server rejects `gross_weight_kg < tare_weight_kg` or `tare_weight_kg <= 0` with `422`.
- Concurrent dispatch requests against the same booking cannot push `dispatched_qty` over `(booked_qty - cancelled_qty)` (`409 OVER_DISPATCH`).
- Multiple dispatches against one booking update `bookings.status` (`OPEN` -> `PARTIAL` -> `COMPLETED`).

## 8. Testing Requirements
- Concurrency/transaction test verifying over-dispatch prevention (`SELECT ... FOR UPDATE`).
- Weighbridge math & edge-case tests (`gross < tare`, zero tare, voiding).
- `astro check` + `astro build`.

## 9. Expected Deliverables
- Migration `0006`
- Weighbridge, Fleet Master, and Dispatch APIs
- MD3 Weighbridge Console & Dispatch Delivery UI

## 10. Completion Checklist
- [x] Vehicles & Drivers CRUD complete
- [x] Weighbridge two-pass & `net = gross - tare` enforced
- [x] Multi-dispatch booking balance locking verified
- [x] Delivery status & challan tracking working
- [x] `PROJECT_STATUS.md` updated
