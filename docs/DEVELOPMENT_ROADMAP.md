# Development Roadmap — SBM Stone ERP

Each phase must be implemented, verified against its acceptance criteria and tests, and recorded with evidence in `PROJECT_STATUS.md` before moving to the next phase. Detailed implementation specifications for each phase live in `docs/prompts/PHASE_00.md` through `docs/prompts/PHASE_17.md`.

---

## Phase 0 — Repository inspection and architecture (`Completed`)
- Prompt: [`docs/prompts/PHASE_00.md`](prompts/PHASE_00.md)
- Verify the local Windows + XAMPP environment, inspect existing project files, and finalize the Astro + PHP 8.x + MySQL/MariaDB architecture.

## Phase 1 — Local project foundation (`Completed`)
- Prompt: [`docs/prompts/PHASE_01.md`](prompts/PHASE_01.md)
- Establish Astro frontend, PHP backend, XAMPP/Apache configuration, MySQL PDO connection, environment-driven API communication, and portable abstraction interfaces.

## Phase 2 — Material Design 3 UI system (`Completed`)
- Prompt: [`docs/prompts/PHASE_02.md`](prompts/PHASE_02.md)
- Build reusable MD3 UI components, responsive application shell, sidebar/navigation rail/bottom bar, Company/Plant context switcher, and dashboard layout foundation.

## Phase 3 — Database, authentication and security (`Completed`)
- Prompt: [`docs/prompts/PHASE_03.md`](prompts/PHASE_03.md)
- Apply core MySQL schema migrations, PHP session/token authentication APIs, CSRF protection, RBAC & permissions, audit logging, and server-side tenant/plant isolation.

## Phase 4 — Company, plant, users and settings (`Completed`)
- Prompt: [`docs/prompts/PHASE_04.md`](prompts/PHASE_04.md)
- Company setup, multiple plants, user management, role assignments, plant access scoping, and company/plant settings.

## Phase 5 — Customer, supplier, product and rate management (`Completed`)
- Prompt: [`docs/prompts/PHASE_05.md`](prompts/PHASE_05.md)
- Customer CRUD, supplier CRUD, aggregate & raw product catalog, HSN/GST metadata, and effective-dated product pricing & rate history.

## Phase 6 — Quotations, bookings and advance receipts (`Completed`)
- Prompt: [`docs/prompts/PHASE_06.md`](prompts/PHASE_06.md)
- Commercial quotations, conversion to customer bookings, sales orders, and separate advance payment receipts.

## Phase 7 — Weighbridge, dispatch and delivery (`Completed`)
- Prompt: [`docs/prompts/PHASE_07.md`](prompts/PHASE_07.md)
- Vehicle & driver records, gross/tare/net weight validation (`net = gross - tare`), multi-dispatch against bookings with `SELECT ... FOR UPDATE` balance locking, and delivery tracking.

## Phase 8 — Inventory, raw materials and production (`Completed`)
- Prompt: [`docs/prompts/PHASE_08.md`](prompts/PHASE_08.md)
- Raw boulder inventory, finished aggregate inventory, crusher production batch records, immutable `stock_transactions` ledger, and authorized stock adjustments.

## Phase 9 — Invoices, receipts and financial accounting (`Completed`)
- Prompt: [`docs/prompts/PHASE_09.md`](prompts/PHASE_09.md)
- Finalized immutable sales invoices, reversal/credit & debit notes, supplier bills, customer receipts, payment allocations, derived outstanding balances, and financial registers.

## Phase 10 — Employees, labour, attendance and payroll (`Completed`)
- Prompt: [`docs/prompts/PHASE_10.md`](prompts/PHASE_10.md)
- Employee & labour records, daily attendance, wage structures, advance recovery, payroll runs, and salary payment tracking.

## Phase 11 — Machinery, maintenance, fleet and transport (`Completed`)
- Prompt: [`docs/prompts/PHASE_11.md`](prompts/PHASE_11.md)
- Crusher & quarry machinery register, preventive maintenance schedules, breakdown repair records, fuel & operating costs, and fleet/transport trip tracking.

## Phase 12 — Compliance and environmental documents (`Completed`)
- Prompt: [`docs/prompts/PHASE_12.md`](prompts/PHASE_12.md)
- Environmental certificates (CTO/CTE), quarry leases, explosives/weighbridge permits, separate expiry date vs renewal application tracking, and reminder schedules.

## Phase 13 — Notifications and integrations (`Completed`)
- Prompt: [`docs/prompts/PHASE_13.md`](prompts/PHASE_13.md)
- In-app notifications, abstracted email/SMS provider interfaces, customer payment reminders, compliance reminders, and immutable notification logs.

## Phase 14 — Reports and dashboards (`Completed`)
- Prompt: [`docs/prompts/PHASE_14.md`](prompts/PHASE_14.md)
- Production dashboard, sales dashboard, inventory valuation & ledger reports, financial/GST reports, customer & supplier statements, and plant-level comparisons.

## Phase 15 — SaaS readiness (`Completed`)
- Prompt: [`docs/prompts/PHASE_15.md`](prompts/PHASE_15.md)
- Multi-company tenant lifecycle, plan limits & subscription-ready architecture, strict company data isolation verification, and future billing provider hooks.

## Phase 16 — Optional AI assistant (`Completed`)
- Prompt: [`docs/prompts/PHASE_16.md`](prompts/PHASE_16.md)
- Abstracted AI provider interface, read-only business report assistance, RBAC- and tenant-scoped natural language queries with zero uncontrolled database access.

## Phase 17 — Testing, security, backups and release readiness (`Completed`)
- Prompt: [`docs/prompts/PHASE_17.md`](prompts/PHASE_17.md)
- End-to-end functional, API, DB, security, and performance testing; backup & restore drills; local production build; and standard PHP/MySQL cloud migration readiness.
