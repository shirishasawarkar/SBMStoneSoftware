# AGENTS.md — Engineering Rules for SBM Stone

This file defines mandatory architectural, security, business-logic, and workflow rules for all developers and AI agents working on **SBM Stone** (Stone Crusher Management ERP).

---

## 1. Approved Technology Stack (Local-First)

SBM Stone is a **LOCAL-FIRST** ERP built for Windows + XAMPP, structured for future standard PHP + MySQL cloud hosting migration without vendor lock-in.

- **Frontend:** Astro.js + TypeScript + Google Material Design 3 (`frontend/`), served at `http://localhost:4321` during development. Responsive across desktop, tablet, and mobile viewports using Astro pages and selective interactive islands only where required.
- **Backend:** PHP 8.x REST API (`backend/`), served by XAMPP Apache (`http://localhost/SBM/backend/public/` out of the box, or `http://localhost/sbm-stone/backend/public/` via Apache Alias; `/SBM/api/` compatibility shim also available). Zero external composer dependencies required locally; PSR-4 autoloading under `App\`.
- **Database:** MariaDB 10.4+ / MySQL (`database/`), running on `localhost:3306`, administered locally via phpMyAdmin (`http://localhost/phpmyadmin`) and PHP CLI migration/seed scripts.
- **Portability & Cloud-Migration Constraints:** Do **not** introduce proprietary cloud-locked runtimes or services (such as serverless edge workers, proprietary SQLite-at-edge databases, or vendor-locked object/queue services) in the local-first codebase. Build portable PHP 8.x, standard MySQL/MariaDB SQL, environment-based configuration, and abstracted storage/mailer/notification interfaces.

---

## 2. Verified Local Environment Paths (Windows / XAMPP)

- Workspace root: `C:\xampp\htdocs\SBM` (Apache `DocumentRoot` is `C:\xampp\htdocs`)
- PHP CLI: `C:\xampp\php\php.exe` (PHP 8.2.12 — note: `php` is not on system `PATH`)
- MariaDB CLI: `C:\xampp\mysql\bin\mysql.exe` (MariaDB 10.4.32)
- Apache binary: `C:\xampp\apache\bin\httpd.exe` (Apache 2.4.58)
- Node.js / npm: `node` / `npm` (Node v26.3.1 / npm 12.0.2)

Always use `C:\xampp\php\php.exe` if `php` is not globally on `PATH`.

---

## 3. Non-Negotiable Business & Data Integrity Rules

1. **Money Precision:** Store and calculate all monetary values in **integer paise** (`BIGINT`, e.g., ₹100.50 = `10050`) or exact fixed-precision decimals (`DECIMAL(15,2)`) only where explicitly required for display/tax rates. **Never** use IEEE 754 `float` / `double` for financial arithmetic.
2. **Weighbridge Math:** `net_weight_kg = gross_weight_kg - tare_weight_kg`. Validate `gross_weight_kg >= tare_weight_kg` and `tare_weight_kg > 0` on the server.
3. **Inventory Ledger & Negative Stock:** Every stock movement must append an immutable row to `stock_transactions` inside a DB transaction. Do **not** allow negative stock balances unless performed through an explicitly authorized `ADJUSTMENT` workflow with `reason` and `approved_by`.
4. **Prevent Duplicate Financial Transactions:** Enforce idempotency keys (`idempotency_key` unique per company) and database transactions (`BEGIN ... COMMIT / ROLLBACK`) on payments, receipts, invoice finalizations, and allocations.
5. **Bookings & Multi-Dispatch Limits:** One booking can have multiple dispatches. Server-side transactional locking (`SELECT ... FOR UPDATE`) must prevent cumulative dispatched quantity from exceeding `(booked_quantity - cancelled_quantity)`.
6. **Customer Advances vs. Revenue:** Keep customer advances in dedicated liability/advance records (`advances`) separate from earned revenue (`invoices`), settling via explicit `payment_allocations`.
7. **Immutable Finalized Invoices:** Once an invoice is finalized (`status = 'FINALIZED'`), it **must never** be deleted or silently edited. Corrections must use reversal / Credit Note / Debit Note workflows with full audit trails.
8. **Customer Outstanding Calculation:** Outstanding balance must accurately derive from finalized invoices, credit/debit notes, receipts, and payment allocations—never an untracked manual balance field.
9. **Compliance & Expiry Tracking:** Keep document expiry dates (`expiry_date`) strictly separate from renewal application status (`renewal_status`, `renewal_applied_at`) so overdue documents remain visible even when renewal is in progress.
10. **Multi-Company & Multi-Plant Isolation:** Every company-owned table must carry `company_id` (and `plant_id` where plant-scoped). Enforce tenant/plant authorization on the server side for every query and mutation.
11. **Audit Trails:** Record immutable entries in `audit_logs` (`actor_user_id`, `company_id`, `plant_id`, `action`, `entity_type`, `entity_id`, `before_json`, `after_json`, `ip_address`, `created_at`) for all financial, inventory adjustment, compliance, and security/admin operations.

---

## 4. Security, Portability & Code Quality Standards

- Use **PDO with prepared statements** and `ATTR_EMULATE_PREPARES => false` for every SQL query. Never interpolate user input into SQL.
- Hash passwords with `password_hash(..., PASSWORD_DEFAULT)` and verify with `password_verify()`.
- Enforce secure session cookie flags (`HttpOnly`, `SameSite=Lax`, `Strict` mode) and CSRF protection for cookie-authenticated state-changing requests.
- Never hardcode `localhost` URLs in application business/UI logic—use environment variables (`PUBLIC_API_BASE_URL`, `APP_URL`, `CORS_ALLOWED_ORIGINS`) and configurable Vite/Astro proxies where appropriate.
- Never place database credentials, API secrets, or `.env` files inside `frontend/` or commit them to Git.
- Separate concerns cleanly: `Controllers` (HTTP transport) -> `Validators` (input validation) -> `Services` (business rules & transactions) -> `Repositories` (PDO SQL), plus `Middleware` (auth, CSRF, RBAC, tenant scoping). Never put business logic in Astro `.astro` pages or SQL in controllers.
- Abstract file storage (`StorageInterface`), email/SMS delivery (`MailerInterface`, `SmsProviderInterface`), and logging (`LoggerInterface`) behind interfaces with local-first implementations.
- Never fake completed functionality, stubbed responses presented as real data, or mark phases/tests complete without running verification.

---

## 5. Development Discipline

- Follow the phased roadmap in `docs/DEVELOPMENT_ROADMAP.md` and the phase prompts in `docs/prompts/PHASE_00.md` through `PHASE_17.md`.
- Update `PROJECT_STATUS.md` after every phase with exact files modified, tests executed, results, and pending items.
- Use status values strictly: `Not Started`, `In Progress`, `Completed`, `Blocked`.
- Do not proceed to a new phase without completing and verifying the current phase's acceptance criteria.
