# Phase 14 — Reports and Dashboards

## 1. Objective
Implement operational and financial **Dashboards & Reports**: Production Dashboard, Sales Dashboard, Inventory Reports, Financial/GST Reports, Customer & Supplier Statements, and Multi-Plant Comparisons.

## 2. Requirements
- Replace the Phase 2 dashboard shell placeholders with live, tenant-scoped SQL aggregations.
- Support date-range, plant, product, and party filters plus CSV export.
- Provide:
  - **Production Dashboard:** Raw boulder consumed vs aggregate output tonnage & yield % by crusher/plant.
  - **Sales Dashboard:** Dispatches, billed revenue, realizations, and pending booking balances.
  - **Inventory Reports:** Current stock valuation/quantities & `stock_transactions` movement summary.
  - **Financial & GST Reports:** GST sales register (CGST/SGST/IGST), customer/supplier aging buckets, and derived party statements.
  - **Plant-Level Comparisons:** Side-by-side output, sales, maintenance cost, and diesel consumption per plant.

## 3. Backend Tasks
- Implement `DashboardController` and `ReportController` (`/v1/dashboards/overview`, `/v1/reports/production`, `/v1/reports/sales`, `/v1/reports/inventory`, `/v1/reports/financial/gst`, `/v1/reports/statements/{partyType}/{id}`, `/v1/reports/plant-comparison`).
- Implement `ReportRepository` using indexed read-only PDO queries (returning integer paise and formatted decimal quantities) + streaming CSV exporter with CSV formula-injection neutralization.

## 4. Frontend Tasks
- Build MD3 KPI summary cards, responsive comparison tables, printable Party Statements, and CSV download actions across `/dashboard` and `/reports/*`.

## 5. Database Tasks
- Create migration `0013_add_reporting_indexes.sql` adding composite reporting indexes on `dispatches`, `production_records`, `invoices`, `payments`, and `stock_transactions`.

## 6. Security Requirements
- Enforce RBAC (`reports.operational.view`, `reports.financial.view`) and restrict plant-scoped users to only their permitted `plant_id`s in plant comparison reports.
- Sanitize CSV cells starting with `=`, `+`, `-`, `@` to prevent spreadsheet formula injection.

## 7. Acceptance Criteria
- Dashboard KPIs and party statements reconcile 100% against underlying `invoices`, `credit_debit_notes`, `payments`, `advances`, and `stock_transactions` tables.
- Plant-restricted users cannot see other plants' numbers in multi-plant comparisons.

## 8. Testing Requirements
- Reconciliation tests comparing report totals against seeded ledger/financial fixtures.
- CSV export & permission/plant-isolation tests.
- `astro check` + `astro build`.

## 9. Expected Deliverables
- Migration `0013`
- Dashboard, Reporting & CSV Export APIs
- MD3 Dashboards, Statements & Report UI pages

## 10. Completion Checklist
- [x] Production, Sales, Inventory, and Financial dashboards live
- [x] Customer & Supplier statements reconciled to exact paise
- [x] Plant comparison respects plant-access RBAC
- [x] CSV export sanitized and verified
- [x] `PROJECT_STATUS.md` updated
