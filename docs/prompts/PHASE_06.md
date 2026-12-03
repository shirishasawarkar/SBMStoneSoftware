# Phase 6 — Quotations, Bookings and Advance Receipts

**Status:** `Completed` (see `PROJECT_STATUS.md`)

## 1. Objective
Implement commercial **Quotations**, forward **Customer Bookings**, **Sales Orders**, and **Customer Advance Receipts** kept strictly separate from earned revenue.

## 2. Requirements
- Create and manage multi-line Quotations (`DRAFT` -> `SENT` -> `ACCEPTED`/`REJECTED`/`EXPIRED`) with validity dates and rate snapshot in integer paise.
- Convert accepted Quotations or create direct Customer Bookings with `booked_qty`, `dispatched_qty`, `cancelled_qty`, and `agreed_rate_paise`.
- Support Sales Orders linked optionally to Bookings.
- Record Customer Advance Receipts (`advances`) as customer liability with `amount_paise` and `unallocated_paise`, never counting advances as earned invoice revenue until allocated in Phase 9.

## 3. Backend Tasks
- Implement `QuotationController`, `BookingController`, `SalesOrderController`, `AdvanceController`.
- Implement `QuotationService`, `BookingService` (prevent cancelling below `dispatched_qty`; calculate remaining balance = `booked_qty - cancelled_qty - dispatched_qty`), `SalesOrderService`, `AdvanceService` (requires `Idempotency-Key` + DB transaction + audit log).

## 4. Frontend Tasks
- Build MD3 pages for Quotations (multi-line builder), Bookings (progress bar showing Booked vs Dispatched vs Remaining balance), Sales Orders, and Advance Receipts.

## 5. Database Tasks
- Create migration `0005_create_commercial_tables.sql` (`quotations`, `quotation_items`, `bookings`, `sales_orders`, `advances`) with foreign keys to `companies`, `plants`, `customers`, `products`, and `idempotency_keys` support.

## 6. Security Requirements
- Enforce `Idempotency-Key` uniqueness per company on advance creation to prevent duplicate receipts.
- Enforce RBAC (`quotation.manage`, `booking.manage`, `booking.cancel`, `advance.create`) and plant/company isolation.
- Audit every booking cancellation and advance receipt.

## 7. Acceptance Criteria
- Advances appear in customer advance liability balances and do not inflate earned sales revenue.
- Bookings accurately compute remaining dispatchable quantity and reject cancellations exceeding `(booked_qty - dispatched_qty)`.
- Duplicate advance POST with same `Idempotency-Key` returns original response without creating a second advance.

## 8. Testing Requirements
- API/DB tests for quotation-to-booking conversion, booking cancel validation, advance idempotency replay, and cross-plant isolation.
- `astro check` + `astro build`.

## 9. Expected Deliverables
- Migration `0005`
- Commercial APIs & Validators/Services/Repositories
- MD3 Quotations, Bookings, Sales Orders, and Advances pages

## 10. Completion Checklist
- [x] Quotations lifecycle working
- [x] Bookings & remaining balance invariants tested
- [x] Sales orders linked cleanly
- [x] Advances separated from revenue & idempotent
- [x] `PROJECT_STATUS.md` updated
