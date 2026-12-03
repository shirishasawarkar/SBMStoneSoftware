# Phase 8 — Inventory, Raw Materials and Production

**Status:** `Completed` (see `PROJECT_STATUS.md`)

## 1. Objective
Implement plant-level **Raw Material Inventory**, **Finished Goods Inventory**, **Crusher Production Batches**, an immutable **Stock Transaction Ledger**, and an explicitly authorized **Stock Adjustment** workflow.

## 2. Requirements
- Track stock per `(company_id, plant_id, product_id, unit_code)` in `inventory_items`.
- Every inward purchase (raw boulder weighment), crusher production run (consuming raw boulder -> producing multiple aggregate sizes), dispatch deduction, or adjustment must append an immutable row to `stock_transactions` inside a DB transaction.
- Block negative stock balances (`409 NEGATIVE_STOCK`) unless executed through an explicitly authorized `stock_adjustments` approval workflow with mandatory `reason` and `approved_by_user_id`.

## 3. Backend Tasks
- Implement `InventoryController`, `ProductionController`, `StockAdjustmentController`.
- Implement `InventoryLedgerService` (atomic `SELECT ... FOR UPDATE` on `inventory_items`, updates `current_qty`, inserts `stock_transactions` row with `balance_after_qty`).
- Implement `ProductionService`: posts shift production batches, atomically consumes raw input (`PRODUCTION_CONSUME`) and credits multi-size aggregate outputs (`PRODUCTION_OUTPUT`), computing yield percentages.
- Wire Phase 7 `DispatchService` to deduct finished goods through `InventoryLedgerService` (`DISPATCH_OUT`).

## 4. Frontend Tasks
- Build MD3 Stock Summary dashboard per plant (raw materials vs finished aggregates with reorder alerts).
- Build Stock Transaction Ledger viewer (filterable by date, product, transaction type).
- Build Crusher Production Batch entry form (input boulder qty, crusher machine, running hours, multi-output aggregate grid) and Stock Adjustment request/approval screen.

## 5. Database Tasks
- Create migration `0007_create_inventory_production_tables.sql` (`inventory_items`, `stock_adjustments`, `stock_transactions`, `production_records`, `production_outputs`).

## 6. Security Requirements
- Separate `stock.adjust.request` from `stock.adjust.approve` RBAC permissions (maker-checker enforcement optional/configurable).
- Make `stock_transactions` append-only at service/repository layer (no `UPDATE`/`DELETE` endpoints or methods).
- Audit every stock adjustment approval/rejection.

## 7. Acceptance Criteria
- Attempting a dispatch or production consumption that would result in negative stock fails with `409 NEGATIVE_STOCK` and rolls back cleanly.
- Authorized stock adjustments require `reason` and `approved_by_user_id`, and log full before/after snapshots.
- Sum of `stock_transactions.qty_delta` equals `inventory_items.current_qty` for every item.

## 8. Testing Requirements
- Transactional ledger reconciliation tests (inward + production + dispatch + approved adjustment).
- Negative stock rejection tests and unauthorized adjustment approval denial (`403`).
- `astro check` + `astro build`.

## 9. Expected Deliverables
- Migration `0007`
- Inventory Ledger, Production, and Stock Adjustment APIs
- MD3 Inventory, Ledger, Production & Adjustment UI pages

## 10. Completion Checklist
- [x] Immutable `stock_transactions` ledger enforced
- [x] Negative stock blocked without authorized adjustment
- [x] Production batch consumption/output yield working
- [x] Dispatch stock deduction integrated & reconciled
- [x] `PROJECT_STATUS.md` updated
