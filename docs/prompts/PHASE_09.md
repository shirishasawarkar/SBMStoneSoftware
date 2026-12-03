# Phase 9 — Invoices, Receipts and Financial Accounting

## 1. Objective
Implement GST-ready **Sales Invoices**, immutable finalization with **Credit/Debit Note** reversals, **Supplier Bills**, **Customer Receipts**, **Payment Allocations**, and accurate **Outstanding Balance** accounting using integer paise.

## 2. Requirements
- Create draft Invoices from one or more unbilled Dispatches (`dispatch_id` linkage preventing double-billing a dispatch).
- Finalize invoices (`POST /v1/invoices/{id}/finalize`) assigning sequential financial-year invoice numbers; once `status = 'FINALIZED'`, forbid deletion or silent edits.
- Handle corrections exclusively via `credit_debit_notes` (`CREDIT_NOTE` / `DEBIT_NOTE`) with reason & audit trail.
- Record Supplier Bills (`supplier_bills`), Customer Receipts & Supplier Payouts (`payments`), and explicit `payment_allocations` (linking either `payment_id` or Phase 6 `advance_id` to `INVOICE` or `SUPPLIER_BILL`).
- Derive Customer & Supplier Outstanding Balances dynamically from finalized invoices, credit/debit notes, receipts, advances, and allocations.

## 3. Backend Tasks
- Implement `InvoiceController`, `CreditDebitNoteController`, `SupplierBillController`, `PaymentController`, `LedgerController`.
- Implement `FinancialMath` helper (integer paise GST split CGST/SGST vs IGST, deterministic rounding in paise, zero float arithmetic).
- Implement `InvoiceService`, `PaymentAllocationService` (inside DB transaction with `SELECT ... FOR UPDATE` on invoice/bill and payment/advance to prevent over-allocation), and `OutstandingService`.

## 4. Frontend Tasks
- Build MD3 Invoice Builder (select unbilled dispatches, preview GST & paise-accurate totals, Draft vs Finalize action, printable Tax Invoice view).
- Build Credit/Debit Note modal, Supplier Bills view, Customer Receipt & Allocation workbench (settle invoices from receipts or existing customer advances), and Party Statement / Outstanding Aging views.

## 5. Database Tasks
- Create migration `0008_create_accounting_tables.sql` (`invoices`, `invoice_items`, `credit_debit_notes`, `supplier_bills`, `payments`, `payment_allocations`) with `UNIQUE (company_id, invoice_number)` and `UNIQUE (dispatch_id)` on active invoice items.

## 6. Security Requirements
- Mandatory `Idempotency-Key` on invoice finalization, credit/debit notes, payments, and allocations.
- Enforce RBAC (`invoice.create`, `invoice.finalize`, `invoice.credit_note`, `payment.record`, `payment.allocate`).
- Reject `PUT`/`PATCH`/`DELETE` on finalized invoices (`409 INVOICE_IMMUTABLE`) and record `audit_logs` on all financial state transitions.

## 7. Acceptance Criteria
- Finalized invoices cannot be modified or deleted via any API endpoint.
- Customer outstanding = `(Finalized Invoices + Debit Notes) - (Credit Notes + Allocated Receipts + Allocated Advances)` and reconciles to exact paise.
- Double-clicking payment/finalization with same `Idempotency-Key` does not create duplicate financial rows.

## 8. Testing Requirements
- Unit tests for `FinancialMath` integer paise GST & rounding edge cases.
- Integration tests for invoice immutability, credit note reversal, over-allocation rejection, advance-to-invoice settlement, and idempotency.
- `astro check` + `astro build`.

## 9. Expected Deliverables
- Migration `0008`
- Accounting, Invoicing, Allocation, and Outstanding APIs
- MD3 Finance & Billing UI pages

## 10. Completion Checklist
- [x] Integer paise math verified across all calculations
- [x] Finalized invoice immutability & Credit/Debit notes tested
- [x] Payment & advance allocations reconcile outstanding balances
- [x] Idempotency & audit logs verified
- [x] `PROJECT_STATUS.md` updated
