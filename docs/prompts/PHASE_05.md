# Phase 5 — Customer, Supplier, Product and Rate Management

**Status:** `Completed` (see `PROJECT_STATUS.md`)

## 1. Objective
Implement master data management for **Customers**, **Suppliers**, **Products & Aggregates**, and effective-dated **Product Pricing & Rate History**.

## 2. Requirements
- Customer CRUD: code, name, GSTIN, phone, email, billing/shipping address, credit limit (`BIGINT` paise), credit days, active flag.
- Supplier CRUD: boulder, diesel, spares, explosives, hired transport, and other vendor types.
- Products CRUD: raw materials (boulders), finished aggregates (`20mm`, `10mm`, `M-Sand`, `P-Sand`, `GSB`, `WMM`), byproducts (`Dust`), HSN codes, GST rate in basis points (`gst_rate_bps`), and default unit (`MT`, `CUM`, `CFT`).
- Product Pricing & Rate History: plant-specific standard rates and customer-specific negotiated rates with `effective_from` / `effective_to` dates (preserving historical rates without overwriting past prices).

## 3. Backend Tasks
- Implement `CustomerController`, `SupplierController`, `ProductController`, `ProductRateController` (`/v1/customers`, `/v1/suppliers`, `/v1/products`, `/v1/product-rates`, `/v1/product-rates/resolve`).
- Implement `RateResolutionService` to deterministically resolve active rate on a given date (customer+plant override > plant standard rate) in integer paise.
- Implement server-side GSTIN/phone/HSN/paise validation in `Validators/`.

## 4. Frontend Tasks
- Build MD3 searchable, paginated list + detail/form drawers for Customers, Suppliers, Products, and Rate History.
- Display monetary inputs in INR (`₹`) while converting safely without float rounding issues to integer paise payloads (`*_paise`).

## 5. Database Tasks
- Create migration `0004_create_master_data_tables.sql` (`customers`, `suppliers`, `products`, `product_rates`) with composite `company_id` indexes and unique `(company_id, code)` / `(company_id, sku)` constraints.

## 6. Security Requirements
- Enforce RBAC permissions (`master.view`, `master.manage`, `rates.manage`) and `company_id` scoping on all reads/writes.
- Prevent hard-deleting masters referenced by bookings, dispatches, or invoices (use soft deactivation `is_active = 0`).

## 7. Acceptance Criteria
- Effective-dated rate resolution returns customer-specific rate when active, falling back to plant standard rate, and preserves old rates when new rates are added.
- Credit limits and rates are stored exclusively as integer paise (`BIGINT`).

## 8. Testing Requirements
- Unit/API tests for rate resolution across overlapping/historical dates, integer paise precision, duplicate code conflicts (`409`), and cross-company isolation.
- `astro check` + `astro build` + UI master CRUD verification.

## 9. Expected Deliverables
- Migration `0004`
- Master data & rate resolution APIs
- MD3 Customers, Suppliers, Products, and Rates UI pages

## 10. Completion Checklist
- [x] Customers & Suppliers CRUD verified
- [x] Products & HSN/GST metadata verified
- [x] Effective-dated rate history & resolver tested
- [x] Zero float currency math verified
- [x] `PROJECT_STATUS.md` updated
