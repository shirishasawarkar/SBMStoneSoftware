# Database Design — SBM Stone ERP

- **Engine:** MariaDB 10.4+ / MySQL 8.0+ (`InnoDB`)
- **Charset / Collation:** `utf8mb4` / `utf8mb4_unicode_ci`
- **Database Name (Local):** `sbm_stone` (`localhost:3306`, managed via phpMyAdmin + PHP CLI runners)
- **Monetary Precision:** `BIGINT` in **paise** (`*_paise`, 1 INR = 100 paise). Tax percentages stored as basis points (`INT` `*_bps`) or `DECIMAL(5,2)`. Never `FLOAT`/`DOUBLE`.
- **Weights / Quantities:** Integer kilograms (`BIGINT` `*_kg`) for weighbridge readings; `DECIMAL(14,3)` for inventory/billing units (`MT`, `CUM`, `CFT`, `TRIPS`).
- **Tenancy Rule:** Every company-owned table includes `company_id BIGINT UNSIGNED NOT NULL` (and `plant_id BIGINT UNSIGNED` where plant-scoped) with composite indexes starting on `company_id`.

---

## 1. Domain Entity Groups

### 1.1 Core Tenancy, Identity & RBAC (Phase 3–4)
| Table | Key Columns | Purpose |
| --- | --- | --- |
| `companies` | `id`, `code` (unique), `legal_name`, `trade_name`, `gstin`, `pan`, `base_currency` (`INR`), `is_active` | Top-level legal entity / tenant |
| `plants` | `id`, `company_id`, `code`, `name`, `location_address`, `state_code`, `weighbridge_unit` (`KG`), `is_active` | Individual crusher plant / quarry site |
| `company_settings` | `id`, `company_id`, `plant_id` (NULL = company-wide), `setting_key`, `setting_value_json` | Invoice prefixes, tax defaults, operational thresholds |
| `users` | `id`, `email` (unique), `phone`, `full_name`, `password_hash`, `is_super_admin`, `is_active`, `last_login_at` | User authentication record |
| `roles` | `id`, `company_id` (NULL = system role), `code`, `name`, `description` | Named roles (Owner, Plant Manager, Weighbridge Operator, Accountant, HR, Viewer) |
| `permissions` | `id`, `code` (unique, e.g. `invoice.finalize`), `module`, `description` | Granular permission catalog |
| `role_permissions` | `role_id`, `permission_id` (PK) | Role-to-permission mapping |
| `user_company_roles` | `id`, `user_id`, `company_id`, `role_id`, `all_plants` (`TINYINT(1)`), `is_active` | Assigns user role per company |
| `user_plant_access` | `user_company_role_id`, `plant_id` (PK) | Restricts user to authorized plants when `all_plants = 0` |
| `login_attempts` | `id`, `email`, `ip_address`, `attempted_at`, `succeeded` | Brute-force rate-limiting & lockout tracking |
| `audit_logs` | `id`, `company_id`, `plant_id`, `actor_user_id`, `action`, `entity_type`, `entity_id`, `before_json`, `after_json`, `ip_address`, `user_agent`, `created_at` | Append-only immutable audit log |
| `idempotency_keys` | `id`, `company_id`, `idempotency_key`, `endpoint`, `request_hash`, `response_status`, `response_body`, `created_at` | Prevents duplicate financial/stock transactions |

### 1.2 Master Data: Parties, Products & Rates (Phase 5)
| Table | Key Columns | Purpose |
| --- | --- | --- |
| `customers` | `id`, `company_id`, `code`, `name`, `gstin`, `phone`, `email`, `billing_address`, `credit_limit_paise`, `credit_days`, `is_active` | B2B/B2C crusher buyers & contractors |
| `suppliers` | `id`, `company_id`, `code`, `name`, `supplier_type` (`BOULDER`,`DIESEL`,`SPARES`,`EXPLOSIVES`,`TRANSPORT`,`OTHER`), `gstin`, `phone`, `is_active` | Raw boulder, fuel, machinery & transport vendors |
| `products` | `id`, `company_id`, `sku`, `name`, `category` (`RAW_MATERIAL`,`FINISHED_GOOD`,`BYPRODUCT`), `hsn_code`, `default_unit` (`MT`,`CFT`,`CUM`), `gst_rate_bps` | Materials produced, bought, and sold |
| `product_rates` | `id`, `company_id`, `plant_id`, `product_id`, `customer_id` (NULL = standard rate), `unit_code`, `rate_paise`, `effective_from`, `effective_to`, `is_active` | Plant-wise & customer-specific effective pricing and rate history |

### 1.3 Commercial: Quotations, Bookings, Sales Orders & Advances (Phase 6)
| Table | Key Columns | Purpose |
| --- | --- | --- |
| `quotations` | `id`, `company_id`, `plant_id`, `customer_id`, `quote_number`, `quote_date`, `valid_until`, `status` (`DRAFT`,`SENT`,`ACCEPTED`,`EXPIRED`,`REJECTED`), `total_paise` | Commercial price quotes |
| `quotation_items` | `id`, `quotation_id`, `product_id`, `quantity`, `unit_code`, `unit_rate_paise`, `gst_rate_bps`, `line_total_paise` | Quoted line items |
| `bookings` | `id`, `company_id`, `plant_id`, `customer_id`, `quotation_id`, `booking_number`, `booking_date`, `product_id`, `unit_code`, `booked_qty`, `dispatched_qty`, `cancelled_qty`, `agreed_rate_paise`, `status` (`OPEN`,`PARTIAL`,`COMPLETED`,`CANCELLED`) | Forward bookings supporting multiple dispatches (`dispatched_qty <= booked_qty - cancelled_qty`) |
| `sales_orders` | `id`, `company_id`, `plant_id`, `customer_id`, `booking_id`, `order_number`, `order_date`, `delivery_site`, `status` | Confirmed delivery orders linked optionally to bookings |
| `advances` | `id`, `company_id`, `plant_id`, `customer_id`, `booking_id`, `receipt_number`, `received_date`, `amount_paise`, `unallocated_paise`, `payment_mode`, `reference_no`, `status` | Customer advances tracked as liability separately from earned revenue |

### 1.4 Weighbridge, Fleet & Dispatch (Phase 7)
| Table | Key Columns | Purpose |
| --- | --- | --- |
| `vehicles` | `id`, `company_id`, `plant_id`, `registration_no`, `ownership_type` (`OWNED`,`HIRED`,`CUSTOMER`), `vehicle_type`, `default_tare_kg`, `capacity_kg`, `is_active` | Tippers, dumpers, and customer trucks |
| `drivers` | `id`, `company_id`, `plant_id`, `full_name`, `phone`, `license_no`, `license_expiry`, `employee_id`, `is_active` | Own and contract drivers |
| `weighbridge_entries` | `id`, `company_id`, `plant_id`, `ticket_no`, `direction` (`OUTWARD_SALE`,`INWARD_RAW`), `vehicle_id`, `vehicle_no_snapshot`, `driver_id`, `gross_weight_kg`, `tare_weight_kg`, `net_weight_kg`, `gross_at`, `tare_at`, `operator_user_id`, `status` (`TARE_ONLY`,`GROSS_ONLY`,`COMPLETED`,`VOID`) | Enforces `net_weight_kg = gross_weight_kg - tare_weight_kg` (`gross_weight_kg >= tare_weight_kg`) |
| `dispatches` | `id`, `company_id`, `plant_id`, `dispatch_number`, `dispatch_date`, `customer_id`, `booking_id`, `sales_order_id`, `weighbridge_entry_id`, `product_id`, `unit_code`, `quantity`, `rate_paise`, `line_amount_paise`, `vehicle_id`, `driver_id`, `challan_no`, `delivery_status` (`DISPATCHED`,`DELIVERED`,`CANCELLED`) | Actual dispatches; deducts finished stock & increments `bookings.dispatched_qty` atomically |

### 1.5 Inventory & Crusher Production (Phase 8)
| Table | Key Columns | Purpose |
| --- | --- | --- |
| `inventory_items` | `id`, `company_id`, `plant_id`, `product_id`, `unit_code`, `current_qty`, `reorder_level_qty`, `allow_negative_override` | Current stock snapshot per plant & material |
| `stock_adjustments` | `id`, `company_id`, `plant_id`, `inventory_item_id`, `adjustment_qty`, `reason`, `requested_by_user_id`, `approved_by_user_id`, `status` (`PENDING`,`APPROVED`,`REJECTED`) | Explicit authorization workflow for manual/negative stock adjustments |
| `stock_transactions` | `id`, `company_id`, `plant_id`, `inventory_item_id`, `product_id`, `txn_type` (`INWARD_PURCHASE`,`PRODUCTION_CONSUME`,`PRODUCTION_OUTPUT`,`DISPATCH_OUT`,`ADJUSTMENT_IN`,`ADJUSTMENT_OUT`), `qty_delta`, `balance_after_qty`, `reference_type`, `reference_id`, `reason`, `approved_by_user_id`, `created_by_user_id`, `created_at` | Immutable stock ledger; blocks negative `balance_after_qty` unless authorized adjustment |
| `production_records` | `id`, `company_id`, `plant_id`, `shift_date`, `shift_code`, `crusher_machinery_id`, `input_product_id`, `input_consumed_qty`, `running_hours`, `status` (`DRAFT`,`POSTED`) | Crusher run sheet header |
| `production_outputs` | `id`, `production_record_id`, `output_product_id`, `output_qty`, `yield_percent` | Multi-size aggregate outputs from one crushing batch |

### 1.6 Finance: Invoices, Supplier Bills, Payments & Allocations (Phase 9)
| Table | Key Columns | Purpose |
| --- | --- | --- |
| `invoices` | `id`, `company_id`, `plant_id`, `customer_id`, `invoice_number`, `invoice_date`, `due_date`, `subtotal_paise`, `tax_paise`, `round_off_paise`, `total_paise`, `allocated_paise`, `status` (`DRAFT`,`FINALIZED`,`VOID_REVERSED`), `finalized_at`, `finalized_by_user_id` | Finalized invoices cannot be deleted or silently edited |
| `invoice_items` | `id`, `invoice_id`, `dispatch_id`, `product_id`, `description`, `hsn_code`, `quantity`, `unit_code`, `unit_rate_paise`, `taxable_paise`, `cgst_paise`, `sgst_paise`, `igst_paise`, `total_paise` | Invoice line items linked to dispatches |
| `credit_debit_notes` | `id`, `company_id`, `plant_id`, `customer_id`, `invoice_id`, `note_type` (`CREDIT_NOTE`,`DEBIT_NOTE`), `note_number`, `note_date`, `reason`, `total_paise`, `status` | Formal reversals/adjustments against finalized invoices |
| `supplier_bills` | `id`, `company_id`, `plant_id`, `supplier_id`, `bill_number`, `bill_date`, `due_date`, `total_paise`, `paid_paise`, `status` (`DRAFT`,`POSTED`,`PARTIAL`,`PAID`) | Vendor bills (boulders, diesel, spares, hired trucks) |
| `payments` | `id`, `company_id`, `plant_id`, `direction` (`RECEIPT_FROM_CUSTOMER`,`PAYMENT_TO_SUPPLIER`), `party_type`, `party_id`, `payment_number`, `payment_date`, `amount_paise`, `unallocated_paise`, `payment_mode`, `reference_no`, `idempotency_key` | Customer receipts & supplier payouts |
| `payment_allocations` | `id`, `company_id`, `payment_id`, `advance_id`, `target_type` (`INVOICE`,`SUPPLIER_BILL`), `target_id`, `allocated_paise`, `allocated_at`, `created_by_user_id` | Exact settlement mapping between receipts/advances and invoices/bills |

### 1.7 HR, Attendance, Payroll, Machinery & Fleet (Phase 10–11)
| Table | Key Columns | Purpose |
| --- | --- | --- |
| `employees` | `id`, `company_id`, `plant_id`, `emp_code`, `full_name`, `role_title`, `employment_type` (`STAFF`,`LABOUR`,`CONTRACT`), `phone`, `daily_wage_paise`, `monthly_salary_paise`, `joined_on`, `is_active` | Staff & quarry/crusher labour roster |
| `attendance` | `id`, `company_id`, `plant_id`, `employee_id`, `attendance_date`, `status` (`PRESENT`,`HALF_DAY`,`ABSENT`,`LEAVE`), `overtime_hours`, `remarks` | Daily attendance (`UNIQUE (employee_id, attendance_date)`) |
| `payroll` | `id`, `company_id`, `plant_id`, `employee_id`, `period_month` (`YYYY-MM`), `days_worked`, `overtime_paise`, `gross_paise`, `deductions_paise`, `advance_recovery_paise`, `net_payable_paise`, `status` (`DRAFT`,`APPROVED`,`PAID`) | Wage & salary calculation and payment status |
| `machinery` | `id`, `company_id`, `plant_id`, `asset_code`, `name`, `category`, `make_model`, `serial_no`, `hour_meter_reading`, `status` (`OPERATIONAL`,`MAINTENANCE`,`DOWN`) | Crusher & quarry equipment registry |
| `maintenance_schedules` | `id`, `company_id`, `plant_id`, `machinery_id`, `interval_hours`, `interval_days`, `next_due_at`, `next_due_meter` | Preventive maintenance intervals |
| `maintenance_records` | `id`, `company_id`, `plant_id`, `machinery_id`, `maintenance_type` (`PREVENTIVE`,`BREAKDOWN`,`INSPECTION`), `service_date`, `meter_reading`, `cost_paise`, `vendor_supplier_id`, `notes`, `next_due_date` | Equipment service & breakdown history |
| `fleet_fuel_logs` | `id`, `company_id`, `plant_id`, `vehicle_id`, `machinery_id`, `log_date`, `liters`, `cost_paise`, `odometer_or_hours`, `supplier_id` | Diesel/fuel & operating cost tracking |

### 1.8 Compliance, Notifications & Future SaaS (Phase 12–15)
| Table | Key Columns | Purpose |
| --- | --- | --- |
| `compliance_documents` | `id`, `company_id`, `plant_id`, `doc_type` (`CTO`,`CTE`,`QUARRY_LEASE`,`EXPLOSIVES`,`WEIGHBRIDGE_STAMPING`,`POLLUTION_CHECK`,`INSURANCE`), `doc_number`, `issuing_authority`, `issue_date`, `expiry_date`, `renewal_status` (`NONE`,`APPLIED`,`UNDER_REVIEW`,`APPROVED`,`REJECTED`), `renewal_applied_at`, `renewal_reference`, `file_storage_key` | Keeps `expiry_date` strictly separate from `renewal_status` |
| `notifications` | `id`, `company_id`, `plant_id`, `user_id`, `category`, `title`, `message`, `due_at`, `read_at`, `status` | In-app notification center |
| `notification_logs` | `id`, `company_id`, `channel` (`IN_APP`,`EMAIL`,`SMS`), `recipient`, `template_code`, `payload_json`, `provider_status`, `sent_at`, `error_message` | Auditable delivery logs across abstracted providers |
| `saas_plans` / `company_subscriptions` | `id`, `plan_code`, `max_plants`, `max_users`, `company_id`, `status`, `valid_until`, `external_billing_ref` | Phase 15 SaaS-ready tenant quotas & billing hooks |

---

## 2. Migration, Seed, Export & Import Conventions

- **Migrations (`database/migrations/`):** Sequential numbered SQL files (`0001_*.sql`, `0002_*.sql`, ...) tracked in `schema_migrations` (`version`, `checksum`, `applied_at`). Standard MySQL/MariaDB SQL only—no proprietary extensions.
- **Seeds (`database/seeds/`):** Idempotent SQL seeds (`INSERT IGNORE` / `ON DUPLICATE KEY UPDATE`) for baseline permissions, default roles, and explicit local dev test fixtures.
- **Export / Import & Backups:** Supported via `mysqldump`/`mysql` CLI (`scripts/backup-db.ps1`) and phpMyAdmin (`http://localhost/phpmyadmin`).
