# SBM Stone — Project Status Tracker

Last Updated: 2026-12-03

Status Values: `Not Started` | `In Progress` | `Completed` | `Blocked`

---

## Phase Overview

| Phase | Name | Status |
| --- | --- | --- |
| Phase 0 | Repository inspection and architecture | Completed |
| Phase 1 | Local project foundation | Completed |
| Phase 2 | Material Design 3 UI system | Completed |
| Phase 3 | Database, authentication and security | Completed |
| Phase 4 | Company, plant, users and settings | Completed |
| Phase 5 | Customer, supplier, product and rate management | Completed |
| Phase 6 | Quotations, bookings and advance receipts | Completed |
| Phase 7 | Weighbridge, dispatch and delivery | Completed |
| Phase 8 | Inventory, raw materials and production | Completed |
| Phase 9 | Invoices, receipts and financial accounting | Completed |
| Phase 10 | Employees, labour, attendance and payroll | Completed |
| Phase 11 | Machinery, maintenance, fleet and transport | Completed |
| Phase 12 | Compliance and environmental documents | Completed |
| Phase 13 | Notifications and integrations | Completed |
| Phase 14 | Reports and dashboards | Completed |
| Phase 15 | SaaS readiness | Completed |
| Phase 16 | Optional AI assistant | Completed |
| Phase 17 | Testing, security, backups and release readiness | Completed |

---

## Detailed Phase Log

### Phase 0: Repository inspection and architecture
- **Status:** Completed
- **Implemented features:**
  - Verified local Windows + XAMPP environment (`Apache 2.4.58`, `PHP 8.2.12`, `MariaDB 10.4.32`, `phpMyAdmin`, `Node.js v26.3.1`, `npm 12.0.2`, `Git 2.54.0`).
  - Inspected initial repository (`README.md` on `main` at `d3d3229`).
  - Finalized local-first Astro + PHP 8.x + MySQL/MariaDB architecture with zero cloud-proprietary lock-in, portable abstraction plans (storage, mailer/SMS, logging), relational DB schema, API standards, security standards, MD3 guidelines, 18-phase roadmap (`Phase 0`–`Phase 17`), and all 18 phase implementation prompts (`docs/prompts/PHASE_00.md`–`PHASE_17.md`).
- **Pending features:** None.
- **Files created or modified:**
  - `AGENTS.md`, `README.md`, `PROJECT_STATUS.md`
  - `docs/LOCAL_SETUP.md`, `docs/DEVELOPMENT_ROADMAP.md`
  - `docs/architecture/SYSTEM_ARCHITECTURE.md`, `docs/architecture/DATABASE_DESIGN.md`, `docs/architecture/API_STANDARDS.md`, `docs/architecture/SECURITY_STANDARDS.md`, `docs/architecture/MD3_DESIGN_SYSTEM.md`
  - `docs/prompts/PHASE_00.md` through `PHASE_17.md`
- **Tests performed:** Environment binary, PHP extension, and Apache configuration checks; workspace search audit across tracked and untracked files.
- **Test results:** Passed (`PDO`, `pdo_mysql`, `mbstring`, `openssl`, `mod_rewrite`, `AllowOverride All` confirmed).
- **Known issues:**
  - `php` and `mysql` are not on system `PATH` (invoked via `C:\xampp\php\php.exe` and `C:\xampp\mysql\bin\mysql.exe`).
  - `composer` is not installed (backend uses a built-in PSR-4 autoloader with zero external dependencies).
- **Next actions:** Complete remaining Phase 1 alignment and live XAMPP verification items.

### Phase 1: Local project foundation
- **Status:** Completed
- **Implemented features:**
  - Repository folder structure (`frontend/`, `backend/`, `database/`, `docs/`, `scripts/`, `api/`).
  - Apache root `.htaccess` security protection and front-controller routing (`backend/public/index.php` + `/SBM/api/` shim + `/sbm-stone/backend/public` prefix normalization).
  - PHP 8.2 backend skeleton: PSR-4 `Autoloader`, `.env` loader, `Config` (zero hardcoded `localhost` defaults), PDO `Connection` with transaction helper, `Request`, `Response`, `Router`, `CorsMiddleware`, `ApiException`, `ValidationException`, `HealthController` (`/v1/health`, `/v1/info`), `BaseValidator`, auth/RBAC/audit contracts, and portability contracts/local drivers (`StorageInterface`/`LocalFilesystemStorage`, `MailerInterface`/`LocalLogMailer`, `SmsProviderInterface`/`LocalLogSmsProvider`, `LoggerInterface`/`FileLogger`).
  - Database migration runner (`database/migrate.php`), seed runner (`database/seed.php`), and initial `0001_init_schema_migrations.sql` applied cleanly to `sbm_stone` MariaDB database.
  - Astro.js + TypeScript frontend project scaffold with MD3 CSS design tokens (`md3-tokens.css`), `BaseLayout.astro`, configurable API/Vite dev proxy (`frontend/src/config/api.ts`, `frontend/astro.config.mjs`), and initialization health-check page (`frontend/src/pages/index.astro`).
  - Local `backend/.env` and `frontend/.env` configured (gitignored) and PowerShell helper scripts (`scripts/start-dev.ps1`, `scripts/db-migrate.ps1`, `scripts/db-seed.ps1`, `scripts/backup-db.ps1`).
- **Pending features:** None.
- **Files created or modified:**
  - Root & Apache/Git: `.editorconfig`, `.env.example`, `.gitignore`, `.htaccess`, `AGENTS.md`, `PROJECT_STATUS.md`, `README.md`, `api/.htaccess`, `api/index.php`
  - Docs: `docs/LOCAL_SETUP.md`, `docs/DEVELOPMENT_ROADMAP.md`, `docs/architecture/*.md`, `docs/prompts/PHASE_00.md`–`PHASE_17.md`
  - Backend: `backend/.env.example`, `backend/composer.json`, `backend/config/*.php`, `backend/public/.htaccess`, `backend/public/index.php`, `backend/src/**/*`, `backend/storage/**/.gitkeep`, `backend/tests/.gitkeep`
  - Database & Scripts: `database/migrate.php`, `database/seed.php`, `database/migrations/0001_init_schema_migrations.sql`, `database/seeds/.gitkeep`, `database/backups/.gitkeep`, `scripts/*.ps1`
  - Frontend: `frontend/.env.example`, `frontend/astro.config.mjs`, `frontend/package.json`, `frontend/package-lock.json`, `frontend/tsconfig.json`, `frontend/public/favicon.svg`, `frontend/src/**/*`
- **Tests performed:**
  - `C:\xampp\php\php.exe -l` syntax lint across all 31 PHP files (`api/`, `backend/`, `database/`).
  - `C:\xampp\mysql\bin\mysql.exe` DB creation (`sbm_stone`) + `database/migrate.php` executed twice (idempotency) + `database/seed.php`.
  - Live Apache HTTP probes: `http://localhost/SBM/backend/public/v1/health`, `http://localhost/SBM/backend/public/v1/info`, `http://localhost/SBM/api/v1/health`, and `http://localhost/SBM/backend/.env` (`.htaccess` protection check).
  - `npm --prefix frontend run check` (`astro check`) and `npm --prefix frontend run build` (`astro build`).
  - Live browser verification of `http://localhost:4321/` via browser subagent (page render, API health fetch, `#recheck-btn` click, CORS & console check).
- **Test results:**
  - PHP lint: Passed (`31/31` files, 0 syntax errors).
  - Migrations & seeds: Passed (`0001_init_schema_migrations.sql` applied; second run confirmed `Database schema is already up to date`).
  - Live Apache HTTP checks: Passed (`200 OK`, `"status": "healthy"`, `"server_version": "10.4.32-MariaDB"`, `"migrations_applied": 1`; `backend/.env` blocked with `403`).
  - Frontend build: `astro check` passed (`6 files`, `0 errors`, `0 warnings`, `0 hints`); `astro build` passed (`1 page(s) built in 644ms`).
  - Browser preview (`http://localhost:4321/`): Passed (`API & Database Healthy` badge displayed, `0` console/network errors, `#recheck-btn` refreshed live JSON response).
- **Known issues:**
  - On this Windows machine, `npm install` requires `NODE_OPTIONS=--use-system-ca` to trust the TLS leaf certificate chain (`UNABLE_TO_VERIFY_LEAF_SIGNATURE` without it).
  - Optional `/sbm-stone/backend/public` Apache `Alias` is documented in `docs/LOCAL_SETUP.md` if the user wants that alias in `httpd-vhosts.conf`; out-of-the-box `http://localhost/SBM/backend/public/v1` is active and verified.
- **Next actions:** Phase 2 completed; proceed to Phase 3 (Database, authentication and security) upon approval.

### Phase 2: Material Design 3 UI system
- **Status:** Completed
- **Implemented features:**
  - Expanded `frontend/src/styles/md3-tokens.css` and `global.css` with complete light/dark MD3 color schemes (`[data-theme="light"|"dark"]`), state layers, elevations, shape scale, 8dp spacing, skip link, and `tabular-nums` utility classes.
  - Built reusable MD3 UI components (`MdButton.astro`, `MdCard.astro`, `MdChip.astro`, `MdTextField.astro`, `MdSelect.astro`, `MdDataTable.astro`, `MdModal.astro`, `MdSnackbarHost.astro`).
  - Built TypeScript interactive islands (`ThemeToggle.ts`, `DrawerToggle.ts`, `ModalDialog.ts`, `Snackbar.ts`) and centralized typed `apiClient.ts` (`credentials: 'include'`, CSRF, `X-Company-Id`, `X-Plant-Id`, `Idempotency-Key`, structured `ApiClientError`).
  - Built responsive `AppShell.astro` supporting Desktop persistent drawer (`>=1024px`), Tablet navigation rail (`600–1023px`), Mobile bottom nav + slide-over drawer (`<600px`), and Company/Plant context modal.
  - Built Dashboard Shell (`frontend/src/pages/index.astro`) wired to `/v1/health` + `/v1/meta/ui-bootstrap` (`MetaController.php`) and interactive `/ui-kit` showcase (`frontend/src/pages/ui-kit.astro`).
- **Pending features:** None.
- **Files created or modified:**
  - Backend: `backend/src/Controllers/MetaController.php`, `backend/public/index.php`
  - Frontend Styles & Lib: `frontend/src/styles/md3-tokens.css`, `frontend/src/styles/global.css`, `frontend/src/lib/apiClient.ts`, `frontend/src/lib/navigation.ts`, `frontend/src/lib/islands/{ThemeToggle,DrawerToggle,ModalDialog,Snackbar}.ts`
  - Frontend Components & Pages: `frontend/src/layouts/AppShell.astro`, `frontend/src/components/ui/{MdButton,MdCard,MdChip,MdTextField,MdSelect,MdDataTable,MdModal,MdSnackbarHost}.astro`, `frontend/src/pages/index.astro`, `frontend/src/pages/ui-kit.astro`
- **Tests performed:**
  - `C:\xampp\php\php.exe -l` on `backend/public/index.php` and `MetaController.php`; live Apache probe of `http://localhost/SBM/backend/public/v1/meta/ui-bootstrap`.
  - `npm --prefix frontend run check` (`astro check`) and `npm --prefix frontend run build` (`astro build`).
  - Live browser verification on `http://localhost:4321/` and `http://localhost:4321/ui-kit` across Mobile (`360x780`), Tablet (`768x900`), and Desktop (`1440x900`) viewports, plus Dark Mode persistence, Modal (`Escape` & Confirm), Snackbar triggers, Mobile Drawer toggle, Weight Preview calculation, and `Tab` focus rings.
- **Test results:**
  - PHP lint & live Apache `/v1/meta/ui-bootstrap`: Passed (`200 OK`, JSON payload verified).
  - `astro check`: Passed (`22 files`, `0 errors`, `0 warnings`, `0 hints`).
  - `astro build`: Passed (`2 page(s) built in 778ms`: `/index.html`, `/ui-kit/index.html`).
  - Browser verification: Passed across `360px`, `768px`, and `1440px` with zero horizontal overflow, zero clipping, `0` console errors, and all interactive states verified.
- **Known issues:** None.
- **Next actions:** Phase 3 completed; proceed to Phase 4 (Company, plant, users and settings).

### Phase 3: Database, authentication and security
- **Status:** Completed
- **Implemented features:**
  - Migration `0002_create_core_tenancy_auth_tables.sql` (`companies`, `plants`, `users`, `roles`, `permissions`, `role_permissions`, `user_company_roles`, `user_plant_access`, `login_attempts`, `audit_logs`, `idempotency_keys`).
  - Idempotent seeds `0001_seed_roles_permissions.sql` (6 system roles + 46 permissions) and `0002_seed_local_dev_bootstrap.php` (baseline company, 2 plants, initial owner `admin@sbmstone.local`).
  - `AppKernel`, `SessionManager` (`Strict` mode, `HttpOnly`, `SameSite=Lax`, `hash_equals` CSRF), `RequestContext`, `AuthMiddleware`, `CsrfMiddleware`, `CompanyPlantScopeMiddleware`, `RbacMiddleware`, `IdempotencyMiddleware`/`IdempotencyService`, `AuthService`, `AuthController` (`/v1/auth/login`, `/v1/auth/logout`, `/v1/auth/me`, `/v1/auth/csrf`, `/v1/auth/switch-context`), and `AuditService`.
  - Frontend `/login` page (`frontend/src/pages/login.astro`) and `AppShell.astro` session/context/logout integration (`frontend/src/lib/authSession.ts`).
- **Pending features:** None.
- **Files created or modified:**
  - Database: `database/migrations/0002_create_core_tenancy_auth_tables.sql`, `database/seeds/0001_seed_roles_permissions.sql`, `database/seeds/0002_seed_local_dev_bootstrap.php`, `database/migrate.php`, `database/seed.php`
  - Backend: `backend/src/Bootstrap/AppKernel.php`, `backend/public/index.php`, `backend/src/Controllers/{AuthController,MetaController}.php`, `backend/src/Security/SessionManager.php`, `backend/src/Http/{Request,RequestContext,Response,Router}.php`, `backend/src/Middleware/{Auth,Csrf,CompanyPlantScope,Rbac,Idempotency}Middleware.php`, `backend/src/Repositories/{Base,User,Rbac}Repository.php`, `backend/src/Services/{Audit,Auth,Idempotency}Service.php`, `backend/src/Validators/{Base,Auth}Validator.php`, `backend/tests/Phase3AuthSecurityTest.php`
  - Frontend: `frontend/src/pages/login.astro`, `frontend/src/lib/authSession.ts`, `frontend/src/layouts/AppShell.astro`, `frontend/src/pages/ui-kit.astro`
- **Tests performed:**
  - `database/migrate.php` and `database/seed.php` (run twice for idempotency).
  - `C:\xampp\php\php.exe backend\tests\Phase3AuthSecurityTest.php` (17 assertions covering 401 unauthenticated, 5-attempt lockout 429, login, CSRF 403, valid context switch, unauthorized company 403, logout, plant-restricted user isolation, and `audit_logs`).
  - `php -l` across all PHP files + `astro check` + `astro build`.
- **Test results:**
  - Migrations & seeds: Passed (idempotent).
  - `Phase3AuthSecurityTest.php`: Passed (17/17 assertions, 0 warnings).
  - `astro check` & `astro build`: Passed (`24 files`, `0 errors`, `0 warnings`, `0 hints`; `3 page(s)` built in `814ms`).
- **Known issues:** None.
- **Next actions:** Implement Phase 5.

### Phase 4: Company, plant, users and settings
- **Status:** Completed
- **Implemented features:**
  - Migration `0003_create_company_settings.sql` (`company_settings` scoped by `company_id` + `scope_plant_id`).
  - `AdminValidator`, `CompanyRepository`, `PlantRepository`, `UserAdminRepository`, `SettingsRepository`, `AdminService`, and `CompanyController`, `PlantController`, `UserController`, `RoleController`, `SettingsController` (`/v1/companies`, `/v1/plants`, `/v1/users`, `/v1/roles`, `/v1/permissions`, `/v1/settings`).
  - Enforced >=10 char password policy, zero `password_hash` exposure, non-super-admin company-creation block, self-privilege escalation block, and `audit_logs` `before_json`/`after_json` snapshots.
  - Shared `frontend/src/lib/erpPage.ts` helper and MD3 pages `/settings/companies`, `/settings/plants`, `/settings/users`, `/settings/roles`, `/settings/general`.
- **Pending features:** None.
- **Files created or modified:**
  - Database: `database/migrations/0003_create_company_settings.sql`
  - Backend: `backend/src/Validators/AdminValidator.php`, `backend/src/Repositories/{Company,Plant,UserAdmin,Settings}Repository.php`, `backend/src/Services/AdminService.php`, `backend/src/Controllers/{Company,Plant,User,Role,Settings}Controller.php`, `backend/src/Bootstrap/AppKernel.php`, `backend/tests/Phase4AdminTest.php`
  - Frontend: `frontend/src/lib/{erpPage,navigation}.ts`, `frontend/src/pages/settings/{companies,plants,users,roles,general}.astro`
- **Tests performed:**
  - `C:\xampp\php\php.exe database\migrate.php` and `C:\xampp\php\php.exe backend\tests\Phase4AdminTest.php` (10 assertions).
  - `npm --prefix frontend run check` and `npm --prefix frontend run build`.
- **Test results:**
  - `Phase4AdminTest.php`: Passed (10/10 assertions).
  - `astro check` & `astro build`: Passed (`30 files`, `0 errors`, `0 warnings`, `0 hints`; `8 page(s)` built in `935ms`).
- **Known issues:** None.
- **Next actions:** Implement Phase 6.

### Phase 5: Customer, supplier, product and rate management
- **Status:** Completed
- **Implemented features:**
  - Migration `0004_create_master_data_tables.sql` (`customers`, `suppliers`, `products`, `product_rates`) and baseline local seed `0003_seed_local_master_samples.php`.
  - `MasterValidator`, `MasterRepository`, `RateResolutionService` (customer override > plant standard rate by effective date), `MasterService` (with `409` duplicate conflict handling and `audit_logs`), and `CustomerController`, `SupplierController`, `ProductController`, `ProductRateController` (`/v1/customers`, `/v1/suppliers`, `/v1/products`, `/v1/product-rates`, `/v1/product-rates/resolve`).
  - MD3 UI pages `/masters/customers`, `/masters/suppliers`, `/masters/products`, `/masters/rates` (with live rate resolver widget and INR->paise conversion).
- **Pending features:** None.
- **Files created or modified:**
  - Database: `database/migrations/0004_create_master_data_tables.sql`, `database/seeds/0003_seed_local_master_samples.php`
  - Backend: `backend/src/Validators/MasterValidator.php`, `backend/src/Repositories/MasterRepository.php`, `backend/src/Services/{Master,RateResolution}Service.php`, `backend/src/Controllers/{Customer,Supplier,Product,ProductRate}Controller.php`, `backend/src/Bootstrap/AppKernel.php`, `backend/src/Controllers/MetaController.php`, `backend/tests/Phase5MasterDataTest.php`
  - Frontend: `frontend/src/lib/navigation.ts`, `frontend/src/pages/masters/{customers,suppliers,products,rates}.astro`
- **Tests performed:**
  - `C:\xampp\php\php.exe database\migrate.php`, `database\seed.php`, and `backend\tests\Phase5MasterDataTest.php` (12 assertions).
  - `npm --prefix frontend run check` and `npm --prefix frontend run build`.
- **Test results:**
  - `Phase5MasterDataTest.php`: Passed (12/12 assertions).
  - `astro check` & `astro build`: Passed (`34 files`, `0 errors`, `0 warnings`, `0 hints`; `12 page(s)` built in `1.08s`).
- **Known issues:** None.
- **Next actions:** Implement Phase 7.

### Phase 6: Quotations, bookings and advance receipts
- **Status:** Completed
- **Implemented features:**
  - Migration `0005_create_commercial_tables.sql` (`quotations`, `quotation_items`, `bookings`, `sales_orders`, `advances`).
  - `FinancialMath` (BCMath exact integer-paise line & GST calculation), `CommercialValidator`, `CommercialRepository`, `CommercialService`, and `QuotationController`, `BookingController`, `SalesOrderController`, `AdvanceController` (`/v1/quotations`, `/v1/bookings`, `/v1/sales-orders`, `/v1/advances`).
  - Enforced quotation acceptance -> booking conversion, `SELECT ... FOR UPDATE` booking cancellation guard, separate advance liability tracking, and `Idempotency-Key` deduplication/conflict detection on `POST /v1/advances`.
  - MD3 UI pages `/commercial/quotations`, `/commercial/bookings`, `/commercial/sales-orders`, `/commercial/advances`.
- **Pending features:** None.
- **Files created or modified:**
  - Database: `database/migrations/0005_create_commercial_tables.sql`
  - Backend: `backend/src/Validators/CommercialValidator.php`, `backend/src/Repositories/CommercialRepository.php`, `backend/src/Services/{FinancialMath,CommercialService}.php`, `backend/src/Controllers/{Quotation,Booking,SalesOrder,Advance}Controller.php`, `backend/src/Bootstrap/AppKernel.php`, `backend/src/Controllers/MetaController.php`, `backend/tests/Phase6CommercialTest.php`
  - Frontend: `frontend/src/lib/navigation.ts`, `frontend/src/pages/commercial/{quotations,bookings,sales-orders,advances}.astro`
- **Tests performed:**
  - `C:\xampp\php\php.exe database\migrate.php` and `backend\tests\Phase6CommercialTest.php` (11 assertions).
  - `npm --prefix frontend run check` and `npm --prefix frontend run build`.
- **Test results:**
  - `Phase6CommercialTest.php`: Passed (11/11 assertions).
  - `astro check` & `astro build`: Passed (`38 files`, `0 errors`, `0 warnings`, `0 hints`; `16 page(s)` built in `1.18s`).
- **Known issues:** None.
- **Next actions:** Implement Phase 8.

### Phase 7: Weighbridge, dispatch and delivery
- **Status:** Completed
- **Implemented features:**
  - Migration `0006_create_weighbridge_dispatch_tables.sql` (`vehicles`, `drivers`, `weighbridge_entries` with weight `CHECK`, `dispatches`).
  - `OperationsValidator`, `OperationsRepository`, `WeighbridgeService` (two-pass weighment, `net_weight_kg = gross_weight_kg - tare_weight_kg`, `tare > 0`, `gross >= tare`, voiding with reason), `DispatchService` (`SELECT ... FOR UPDATE` booking balance locking, `OVER_DISPATCH` `409`, multi-dispatch status progression, `DISPATCHED` -> `DELIVERED`, stock deduction hook ready for Phase 8).
  - `VehicleController`, `DriverController`, `WeighbridgeController`, `DispatchController`.
  - MD3 UI pages `/operations/fleet`, `/operations/weighbridge`, `/operations/dispatches`.
- **Pending features:** None.
- **Files created or modified:**
  - Database: `database/migrations/0006_create_weighbridge_dispatch_tables.sql`
  - Backend: `backend/src/Validators/OperationsValidator.php`, `backend/src/Repositories/OperationsRepository.php`, `backend/src/Services/{Weighbridge,Dispatch}Service.php`, `backend/src/Controllers/{Vehicle,Driver,Weighbridge,Dispatch}Controller.php`, `backend/src/Bootstrap/AppKernel.php`, `backend/src/Controllers/MetaController.php`, `backend/tests/Phase7WeighbridgeDispatchTest.php`
  - Frontend: `frontend/src/lib/navigation.ts`, `frontend/src/pages/operations/{fleet,weighbridge,dispatches}.astro`
- **Tests performed:**
  - `C:\xampp\php\php.exe database\migrate.php` and `backend\tests\Phase7WeighbridgeDispatchTest.php` (13 assertions).
  - `npm --prefix frontend run check` and `npm --prefix frontend run build`.
- **Test results:**
  - `Phase7WeighbridgeDispatchTest.php`: Passed (13/13 assertions).
  - `astro check` & `astro build`: Passed (`41 files`, `0 errors`, `0 warnings`, `0 hints`; `19 page(s)` built in `1.23s`).
- **Known issues:** None.
- **Next actions:** Implement Phase 9.

### Phase 8: Inventory, raw materials and production
- **Status:** Completed
- **Implemented features:**
  - Migration `0007_create_inventory_production_tables.sql` (`inventory_items`, `stock_adjustments`, `stock_transactions`, `production_records`, `production_outputs`).
  - `InventoryValidator`, `InventoryRepository`, `InventoryLedgerService` (atomic `SELECT ... FOR UPDATE`, append-only `stock_transactions`, `409 NEGATIVE_STOCK` guard unless explicitly authorized adjustment), `ProductionService` (inward purchases, shift crusher production consumption + multi-output yield %, adjustment request & approve/reject workflow).
  - Wired `DispatchService` to `InventoryLedgerService` so every outward dispatch deducts plant stock atomically inside the same DB transaction.
  - MD3 UI pages `/inventory/stock`, `/inventory/production`, `/inventory/adjustments`.
- **Pending features:** None.
- **Files created or modified:**
  - Database: `database/migrations/0007_create_inventory_production_tables.sql`
  - Backend: `backend/src/Validators/InventoryValidator.php`, `backend/src/Repositories/InventoryRepository.php`, `backend/src/Services/{InventoryLedger,Production}Service.php`, `backend/src/Controllers/{Inventory,Production,StockAdjustment}Controller.php`, `backend/src/Bootstrap/AppKernel.php`, `backend/src/Controllers/MetaController.php`, `backend/tests/{Phase7WeighbridgeDispatch,Phase8InventoryProduction}Test.php`
  - Frontend: `frontend/src/lib/navigation.ts`, `frontend/src/pages/inventory/{stock,production,adjustments}.astro`
- **Tests performed:**
  - `C:\xampp\php\php.exe database\migrate.php`, `Phase7WeighbridgeDispatchTest.php`, and `Phase8InventoryProductionTest.php`.
  - `npm --prefix frontend run check` and `npm --prefix frontend run build`.
- **Test results:**
  - `Phase7WeighbridgeDispatchTest.php` & `Phase8InventoryProductionTest.php`: Passed (all assertions, including `409 NEGATIVE_STOCK`, yield math, negative override approval, and full `stock_transactions` reconciliation).
  - `astro check` & `astro build`: Passed (`44 files`, `0 errors`, `0 warnings`, `0 hints`; `22 page(s)` built in `1.32s`).
- **Known issues:** None.
- **Next actions:** Implement Phase 9.

### Phase 9 — Invoices, receipts and financial accounting
- **Status:** Completed
- **Implemented features:**
  - Database migration `0008_create_accounting_tables.sql` (`invoices`, `invoice_items`, `credit_debit_notes`, `supplier_bills`, `payments`, `payment_allocations`).
  - Integer-paise `FinancialMath` GST CGST/SGST vs IGST split and deterministic rounding, `InvoiceService` (unbilled dispatch linking preventing double-billing, immutable `FINALIZED` invoices rejecting edit/delete with `409 INVOICE_IMMUTABLE`, financial-year sequential invoice numbering, credit/debit notes, supplier bills), `PaymentAllocationService` (`SELECT ... FOR UPDATE` preventing over-allocation across receipts and Phase 6 customer advances), and derived `OutstandingService`.
  - MD3 Finance UI pages (`/finance/invoices`, `/finance/payments`, `/finance/bills`, `/finance/outstanding`) with print/view summary and idempotent actions.
- **Pending features:** None.
- **Files created or modified:**
  - Database: `database/migrations/0008_create_accounting_tables.sql`
  - Backend: `AccountingValidator.php`, `AccountingRepository.php`, `InvoiceService.php`, `PaymentAllocationService.php`, `OutstandingService.php`, `{Invoice,CreditDebitNote,SupplierBill,Payment,Ledger}Controller.php`, `AppKernel.php`, `MetaController.php`, `backend/tests/Phase9AccountingTest.php`
  - Frontend: `frontend/src/lib/navigation.ts`, `frontend/src/pages/finance/{invoices,payments,bills,outstanding}.astro`
- **Tests performed:**
  - `C:\xampp\php\php.exe database\migrate.php`, `php -l` on Phase 9 PHP files, and `C:\xampp\php\php.exe backend\tests\Phase9AccountingTest.php`.
  - `npm --prefix frontend run check` and `npm --prefix frontend run build`.
- **Test results:**
  - `Phase9AccountingTest.php`: 10/10 PASS (exact odd-paise CGST/SGST & IGST math, 409 double-billing block, invoice finalization, 409 `INVOICE_IMMUTABLE`, credit note, advance + receipt allocation, 0-paise reconciliation).
  - `astro check` & `astro build`: Passed (`48 files`, `0 errors`, `0 warnings`, `0 hints`; `26 page(s)` built in `1.41s`).
- **Known issues:** None.
- **Next actions:** Implement Phase 10.

### Phase 10 — Employees, labour, attendance and payroll
- **Status:** Completed
- **Implemented features:**
  - Database migration `0009_create_hr_payroll_tables.sql` (`employees`, `employee_advances`, `attendance` with `UNIQUE (employee_id, attendance_date)`, `payroll` with `UNIQUE (company_id, employee_id, period_month)`).
  - Integer-paise `FinancialMath::prorateMonthly`, `PayrollService` (employee registration, advance disbursement ledger, duplicate single-attendance 409 guard + bulk upsert, exact paise daily/monthly + half-day + overtime + advance recovery payroll generation, `DRAFT -> APPROVED -> PAID` workflow locking approved/paid runs with `409 PAYROLL_LOCKED`, audit logging), and REST endpoints (`/v1/employees`, `/v1/attendance`, `/v1/payroll`).
  - MD3 HR pages (`/hr/employees`, `/hr/attendance`, `/hr/payroll`).
- **Pending features:** None.
- **Files created or modified:**
  - Database: `database/migrations/0009_create_hr_payroll_tables.sql`
  - Backend: `FinancialMath.php`, `HrValidator.php`, `HrRepository.php`, `PayrollService.php`, `{Employee,Attendance,Payroll}Controller.php`, `AppKernel.php`, `MetaController.php`, `backend/tests/Phase10HrPayrollTest.php`
  - Frontend: `frontend/src/lib/navigation.ts`, `frontend/src/pages/hr/{employees,attendance,payroll}.astro`
- **Tests performed:**
  - `C:\xampp\php\php.exe database\migrate.php`, `php -l` on Phase 10 PHP files, `C:\xampp\php\php.exe backend\tests\Phase10HrPayrollTest.php`.
  - `npm --prefix frontend run check` and `npm --prefix frontend run build`.
- **Test results:**
  - `Phase10HrPayrollTest.php`: 13/13 PASS (monthly proration, employee creation, advance issue & balance recovery on approval, 409 duplicate attendance, bulk attendance upsert, daily+OT+half-day payroll math, `409 PAYROLL_LOCKED`, `PAID` transition).
  - `astro check` & `astro build`: Passed (`51 files`, `0 errors`, `0 warnings`, `0 hints`; `29 page(s)` built in `1.46s`).
- **Known issues:** None.
- **Next actions:** Implement Phase 11.

### Phase 11 — Machinery, maintenance, fleet and transport
- **Status:** Completed
- **Implemented features:**
  - Database migration `0010_create_machinery_fleet_tables.sql` (`machinery`, `maintenance_schedules`, `maintenance_records`, `fleet_fuel_logs`).
  - `MaintenanceService` (machinery registry, monotonic hour-meter regression 422 guard with audited explicit override, hour/day interval preventive schedule `OVERDUE`/`DUE_SOON`/`OK` alert computation, spares + labour + diesel/trip cost integer-paise math via `FinancialMath`), and REST endpoints (`/v1/machinery`, `/v1/maintenance/schedules`, `/v1/maintenance/records`, `/v1/fleet/fuel-logs`).
  - MD3 Machinery & Fleet UI pages (`/machinery/register`, `/machinery/maintenance`, `/machinery/fuel`).
- **Pending features:** None.
- **Files created or modified:**
  - Database: `database/migrations/0010_create_machinery_fleet_tables.sql`
  - Backend: `MachineryValidator.php`, `MachineryRepository.php`, `MaintenanceService.php`, `{Machinery,Maintenance,FleetFuel}Controller.php`, `AppKernel.php`, `MetaController.php`, `backend/tests/Phase11MachineryFleetTest.php`
  - Frontend: `frontend/src/lib/navigation.ts`, `frontend/src/pages/machinery/{register,maintenance,fuel}.astro`
- **Tests performed:**
  - `C:\xampp\php\php.exe database\migrate.php`, `php -l`, `C:\xampp\php\php.exe backend\tests\Phase11MachineryFleetTest.php`.
  - `npm --prefix frontend run check` and `npm --prefix frontend run build`.
- **Test results:**
  - `Phase11MachineryFleetTest.php`: 8/8 PASS (monotonic meter check & audited override, preventive schedule due alert flipping to `OVERDUE`, integer-paise repair cost & fuel/trip logs).
  - `astro check` & `astro build`: Passed (`54 files`, `0 errors`, `0 warnings`, `0 hints`; `32 page(s)` built in `2.23s`).
- **Known issues:** None.
- **Next actions:** Implement Phase 12.

### Phase 12 — Compliance and environmental documents
- **Status:** Completed
- **Implemented features:**
  - Database migration `0011_create_compliance_tables.sql` (`compliance_documents`, `compliance_reminder_rules`).
  - `ComplianceExpiryEvaluator` (pure date evaluation separating `expiry_date` status `EXPIRED`/`EXPIRING_SOON`/`VALID` from `renewal_status`), `ComplianceService` using `StorageInterface` (`LocalFilesystemStorage` outside `backend/public/` with `finfo` MIME allowlist PDF/JPEG/PNG and `.htaccess` deny rule), and `/v1/compliance-documents` + `/file` + `/renewal-status` + `/rules` endpoints.
  - MD3 Compliance & Expiry UI (`/compliance/documents`).
- **Pending features:** None.
- **Files created or modified:**
  - Database: `database/migrations/0011_create_compliance_tables.sql`
  - Backend: `ComplianceExpiryEvaluator.php`, `ComplianceValidator.php`, `ComplianceRepository.php`, `ComplianceService.php`, `ComplianceController.php`, `backend/storage/uploads/.htaccess`, `AppKernel.php`, `MetaController.php`, `backend/tests/Phase12ComplianceTest.php`
  - Frontend: `frontend/src/lib/navigation.ts`, `frontend/src/pages/compliance/documents.astro`
- **Tests performed:**
  - `C:\xampp\php\php.exe database\migrate.php`, `php -l`, `C:\xampp\php\php.exe backend\tests\Phase12ComplianceTest.php`.
  - `npm --prefix frontend run check` and `npm --prefix frontend run build`.
- **Test results:**
  - `Phase12ComplianceTest.php`: 7/7 PASS (expiry vs renewal independence, invalid MIME rejection `422`, PDF streaming, cross-company download denial `404`).
  - `astro check` & `astro build`: Passed (`55 files`, `0 errors`, `0 warnings`, `0 hints`; `33 page(s)` built in `1.57s`).
- **Known issues:** None.
- **Next actions:** Implement Phase 13.

### Phase 13 — Notifications and integrations
- **Status:** Completed
- **Implemented features:**
  - Database migration `0012_create_notifications_tables.sql` (`notifications`, `notification_logs`, `notification_templates` with `UNIQUE (company_id, dedup_key)`).
  - Portable `SmtpMailer` alongside `LocalLogMailer` (`MAILER_DRIVER=log|smtp`), `LocalLogSmsProvider`, `NotificationRepository`, `ReminderRunnerService` (idempotent daily evaluation for compliance expiry and overdue finalized invoices + manual customer payment reminder), CLI job `database/jobs/run_reminders.php`, and `/v1/notifications` + `/v1/reminders/dispatch` endpoints.
  - Top-bar notification bell unread counter in `AppShell.astro` and MD3 `/notifications` console.
- **Pending features:** None.
- **Files created or modified:**
  - Database: `database/migrations/0012_create_notifications_tables.sql`, `database/jobs/run_reminders.php`
  - Backend: `SmtpMailer.php`, `NotificationRepository.php`, `ReminderRunnerService.php`, `NotificationController.php`, `backend/.env.example`, `AppKernel.php`, `MetaController.php`, `backend/tests/Phase13NotificationsTest.php`
  - Frontend: `frontend/src/lib/navigation.ts`, `frontend/src/layouts/AppShell.astro`, `frontend/src/pages/notifications/index.astro`
- **Tests performed:**
  - `C:\xampp\php\php.exe database\migrate.php`, `php -l`, `C:\xampp\php\php.exe backend\tests\Phase13NotificationsTest.php`, and `C:\xampp\php\php.exe database\jobs\run_reminders.php`.
  - `npm --prefix frontend run check` and `npm --prefix frontend run build`.
- **Test results:**
  - `Phase13NotificationsTest.php`: 7/7 PASS (daily reminder generation & same-day deduplication, inbox read state transition, swappable `MailerInterface`/`SmsProviderInterface`, CLI job exit 0).
  - `astro check` & `astro build`: Passed (`56 files`, `0 errors`, `0 warnings`, `0 hints`; `34 page(s)` built in `1.67s`).
- **Known issues:** None.
- **Next actions:** Implement Phase 14.

### Phase 14 — Reports and dashboards
- **Status:** Completed
- **Implemented features:**
  - Database migration `0013_add_reporting_indexes.sql` adding composite indexes on `dispatches`, `production_records`, `invoices`, `payments`, and `stock_transactions`.
  - `ReportRepository`, `CsvExporter` (RFC 4180 CSV with spreadsheet formula-injection neutralization), `DashboardController`, `ReportController` (`/v1/dashboards/overview`, `/v1/reports/production`, `/sales`, `/inventory`, `/financial/gst`, `/statements/{partyType}/{id}`, `/plant-comparison` respecting `user_plant_access`).
  - Live ERP KPIs wired into `/` (`index.astro`) and full MD3 Reports & Party Statement explorer (`/reports`).
- **Pending features:** None.
- **Files created or modified:**
  - Database: `database/migrations/0013_add_reporting_indexes.sql`
  - Backend: `CsvExporter.php`, `ReportRepository.php`, `DashboardController.php`, `ReportController.php`, `AppKernel.php`, `MetaController.php`, `backend/tests/Phase14ReportsTest.php`
  - Frontend: `frontend/src/lib/navigation.ts`, `frontend/src/pages/index.astro`, `frontend/src/pages/reports/index.astro`
- **Tests performed:**
  - `C:\xampp\php\php.exe database\migrate.php`, `php -l`, `C:\xampp\php\php.exe backend\tests\Phase14ReportsTest.php`.
  - `npm --prefix frontend run check` and `npm --prefix frontend run build`.
- **Test results:**
  - `Phase14ReportsTest.php`: 8/8 PASS (CSV formula neutralization, live overview KPIs, all 4 operational/GST reports 200, party statement reconciliation, strict plant-access isolation in plant comparison).
  - `astro check` & `astro build`: Passed (`57 files`, `0 errors`, `0 warnings`, `0 hints`; `35 page(s)` built in `1.64s`).
- **Known issues:** None.
- **Next actions:** Implement Phase 15.

### Phase 15 — SaaS readiness
- **Status:** Completed
- **Implemented features:**
  - Database migration `0014_create_saas_subscription_tables.sql` (`saas_plans` seeded with `STARTER`/`GROWTH`/`ENTERPRISE`, `company_subscriptions`, `subscription_events`).
  - `BillingGatewayInterface` + `LocalManualBillingGateway`, `QuotaEnforcementService` hooked into `AdminService::createPlant` & `AdminService::createCompanyUser` (`409 QUOTA_EXCEEDED`), `TenantProvisioningService` (atomic company + initial plant + owner + subscription), `AuthService` `403 TENANT_SUSPENDED` login enforcement, and `TenantAdminController` (`/v1/admin/tenants`, `/v1/admin/plans`, `/v1/tenant/subscription`).
  - MD3 Super-Admin Tenant & Quota Governance page (`/admin/tenants`).
- **Pending features:** None.
- **Files created or modified:**
  - Database: `database/migrations/0014_create_saas_subscription_tables.sql`
  - Backend: `BillingGatewayInterface.php`, `LocalManualBillingGateway.php`, `QuotaEnforcementService.php`, `TenantProvisioningService.php`, `TenantAdminController.php`, `AdminService.php`, `AuthService.php`, `AppKernel.php`, `MetaController.php`, `backend/tests/Phase15SaasReadinessTest.php`
  - Frontend: `frontend/src/lib/navigation.ts`, `frontend/src/pages/admin/tenants.astro`
- **Tests performed:**
  - `C:\xampp\php\php.exe database\migrate.php`, `php -l`, `C:\xampp\php\php.exe backend\tests\Phase15SaasReadinessTest.php`.
  - `npm --prefix frontend run check` and `npm --prefix frontend run build`.
- **Test results:**
  - `Phase15SaasReadinessTest.php`: 8/8 PASS (atomic tenant provisioning, non-super-admin 403 block, cross-company isolation 403/404, `409 QUOTA_EXCEEDED` on plan plant limit, `403 TENANT_SUSPENDED` lockout on suspension).
  - `astro check` & `astro build`: Passed (`58 files`, `0 errors`, `0 warnings`, `0 hints`; `36 page(s)` built in `1.63s`).
- **Known issues:** None.
- **Next actions:** Implement Phase 16.

### Phase 16 — Optional AI assistant
- **Status:** Completed
- **Implemented features:**
  - Database migration `0015_create_ai_query_logs.sql` (`ai_query_logs`).
  - `AiProviderInterface`, `DisabledAiProvider` (default `AI_ASSISTANT_ENABLED=false` returning `503 FEATURE_DISABLED`), `HttpAiProvider` (portable OpenAI/Ollama HTTP JSON driver), and `AssistantToolRegistry` (zero dynamic SQL, PII stripping, strict per-tool RBAC enforcement), exposed at `/v1/assistant/status` and `/v1/assistant/query`.
  - Optional MD3 Assistant page (`/assistant`) showing disabled notice or grounded read-only answers.
- **Pending features:** None.
- **Files created or modified:**
  - Database: `database/migrations/0015_create_ai_query_logs.sql`
  - Backend: `AiProviderInterface.php`, `DisabledAiProvider.php`, `HttpAiProvider.php`, `AssistantToolRegistry.php`, `AiAssistantController.php`, `backend/.env.example`, `AppKernel.php`, `MetaController.php`, `backend/tests/Phase16AssistantTest.php`
  - Frontend: `frontend/src/lib/navigation.ts`, `frontend/src/pages/assistant/index.astro`
- **Tests performed:**
  - `C:\xampp\php\php.exe database\migrate.php`, `php -l`, `C:\xampp\php\php.exe backend\tests\Phase16AssistantTest.php`.
  - `npm --prefix frontend run check` and `npm --prefix frontend run build`.
- **Test results:**
  - `Phase16AssistantTest.php`: 4/4 PASS (`503 FEATURE_DISABLED` by default, zero raw SQL / RBAC 403 block on unauthorized payroll SQLi attempt, authorized whitelisted tool query).
  - `astro check` & `astro build`: Passed (`59 files`, `0 errors`, `0 warnings`, `0 hints`; `37 page(s)` built in `1.67s`).
- **Known issues:** None.
- **Next actions:** Execute Phase 17 final regression, security, backup/restore drill, and release documentation.

### Phase 17 — Testing, security, backups and release readiness
- **Status:** Completed
- **Implemented features:**
  - Full regression verification across all 14 automated PHP test suites (`Phase3AuthSecurityTest.php` through `Phase16AssistantTest.php`).
  - `EXPLAIN` performance verification across indexed `invoices`, `stock_transactions`, and `dispatches` queries.
  - Automated MariaDB backup (`scripts/backup-db.ps1`) and restore drill into `sbm_stone_restore_test` (54/54 tables, 5 users, 46 permissions verified, temporary restore DB dropped cleanly).
  - Apache security hardening verified (`backend/.env`, `backend/storage/uploads/.htaccess`, and `.sql` migrations return `403`, `/v1/health` returns `200`, zero `.env` or `.sql` backup leaks in `git ls-files`).
  - Production deployment & cloud-migration guide published in `docs/DEPLOYMENT_MIGRATION.md`, plus final verified Astro production build (`frontend/dist/`, 37 pages).
- **Pending features:** None (Phases 0–17 complete and verified locally).
- **Files created or modified:**
  - `docs/DEPLOYMENT_MIGRATION.md`, `.gitignore`, `backend/src/Controllers/MetaController.php`, `PROJECT_STATUS.md`, `docs/DEVELOPMENT_ROADMAP.md`, `docs/prompts/PHASE_17.md`
- **Tests performed:**
  - Sequential execution of all 14 PHP suites (`Phase3AuthSecurityTest.php`–`Phase16AssistantTest.php`).
  - `EXPLAIN` audit via `mysql.exe`.
  - `scripts/backup-db.ps1` + MariaDB restore drill (`sbm_stone_restore_test`).
  - Live Apache `curl.exe` HTTP status checks & `git ls-files` secret audit.
  - Final `npm --prefix frontend run check` and `npm --prefix frontend run build`.
- **Test results:**
  - 14/14 PHP integration test suites: ALL PASSED (0 failures).
  - Backup & restore drill: 54/54 tables restored & verified cleanly.
  - Live Apache checks: `/v1/health` = `200`, protected `.env` / `uploads/.htaccess` / `.sql` = `403`.
  - `astro check` & `astro build`: Passed (`59 files`, `0 errors`, `0 warnings`, `0 hints`; `37 page(s)` built in `1.67s`).
- **Known issues:** None.
- **Next actions:** Ready for local operations on XAMPP or standard PHP + MySQL cloud rollout per `docs/DEPLOYMENT_MIGRATION.md`.

---

### Guided Business Onboarding Wizard (Super Admin First Login)
- **Status:** Completed
- **Implemented features:**
  - Database migration `0016_create_onboarding_tables.sql` adding `onboarding_progress`, `onboarding_steps`, `weighbridges`, `opening_stock`, and `opening_balances` with foreign-key tenant/plant isolation.
  - Backend `OnboardingRepository`, `OnboardingService`, and `OnboardingController` with endpoints: `GET /v1/onboarding/status`, `POST /v1/onboarding/step`, `POST /v1/onboarding/complete`, and `GET /v1/onboarding/checklist`.
  - Updated `AuthService::buildSessionPayload()` to return `onboarding_status` (`NOT_STARTED`, `IN_PROGRESS`, `COMPLETED`).
  - Built responsive Material Design 3 13-step Business Setup Wizard (`frontend/src/pages/onboarding.astro`) with progress bar, required/optional step badges, Back, Skip, Save & Continue, Save & Exit, and MySQL-persisted resume.
  - Updated `frontend/src/pages/login.astro` to route non-Platform-Super-Admin users with incomplete onboarding to `/onboarding`, while completed businesses open directly to `/`.
- **Tests performed & results:**
  - `C:\xampp\php\php.exe database\migrate.php`: Applied `0016_create_onboarding_tables.sql` cleanly.
  - `C:\xampp\php\php.exe -l` on all new/modified PHP files: 0 syntax errors.
  - `C:\xampp\php\php.exe backend\tests\onboarding_test.php`: `ALL_ONBOARDING_SERVICE_TESTS_PASSED`.
  - `npm --prefix frontend run check`: 60 files checked, 0 errors, 0 warnings, 0 hints.

---

### Phase 3.1: Business Super Admin First Login and Guided Business Onboarding
- **Status:** Completed
- **Implemented features:**
  - Database migration `0017_enhance_onboarding_business_details.sql` adding `legal_structure`, `other_legal_structure`, `gst_registration_status`, `pan_exception_reason`, `communication_address_json` to `companies`, and `business_operations_json` to `onboarding_progress`.
  - Enhanced `OnboardingService.php` with server-side GSTIN/PAN format and cross-validation, legal structure validation, PAN exception support, communication address persistence, and multi-question business operations persistence.
  - Cleaned up `frontend/src/pages/onboarding.astro` (removed unused `MdCard` import; verified 0 errors, 0 warnings, 0 hints).
- **Files created or modified:**
  - `database/migrations/0017_enhance_onboarding_business_details.sql`
  - `backend/src/Services/OnboardingService.php`
  - `frontend/src/pages/onboarding.astro`
  - `PROJECT_STATUS.md`
- **Tests performed & results:**
  - `C:\xampp\php\php.exe database\migrate.php`: Applied `0017_enhance_onboarding_business_details.sql` cleanly.
  - `C:\xampp\php\php.exe backend\tests\onboarding_test.php`: `ALL_ONBOARDING_SERVICE_TESTS_PASSED`.
  - `C:\xampp\php\php.exe backend\tests\Phase3AuthSecurityTest.php`: `ALL PHASE 3 TESTS PASSED.`
  - `npm --prefix frontend run check`: 60 files checked, 0 errors, 0 warnings, 0 hints.
  - `npm --prefix frontend run build`: 38 pages built cleanly.
