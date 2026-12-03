# Phase 0 — Repository Inspection and Architecture

**Status:** `Completed` (see `PROJECT_STATUS.md`)

## 1. Objective
Verify the local Windows + XAMPP development environment, inspect existing repository files, and finalize the local-first **Astro.js + TypeScript + Material Design 3 + PHP 8.x + MySQL/MariaDB** architecture for SBM Stone without any proprietary cloud lock-in.

## 2. Requirements
- Inspect installed local tools (`Node.js`, `npm`, `PHP`, `Apache`, `MySQL/MariaDB`, `phpMyAdmin`, `Git`, `XAMPP`) without assuming paths or versions.
- Inspect existing files in `C:\xampp\htdocs\SBM` before modifying or deleting anything.
- Document local-first architecture, multi-company/multi-plant relational schema, REST API standards, security standards, MD3 guidelines, portability abstractions, and an 18-phase roadmap (`Phase 0`–`Phase 17`).

## 3. Backend Tasks
- Define modular PHP 8.x architecture: `Middleware` -> `Controllers` -> `Validators` -> `Services` -> `Repositories` (`PDO` with prepared statements).
- Define zero-external-dependency PSR-4 autoloading and environment-based config loading (`EnvLoader`, `Config`).
- Specify portability contracts (`StorageInterface`, `MailerInterface`, `SmsProviderInterface`, `LoggerInterface`) for future cloud migration.

## 4. Frontend Tasks
- Define Astro.js + TypeScript architecture using static pages and selective interactive islands.
- Define Material Design 3 design tokens, typography, tabular numerals, responsive navigation breakpoints, and accessibility requirements (`MD3_DESIGN_SYSTEM.md`).
- Specify environment-driven API configuration (`PUBLIC_API_BASE_URL` or Vite dev proxy) with no hardcoded `localhost` URLs in application logic.

## 5. Database Tasks
- Design relational MySQL/MariaDB (`InnoDB`, `utf8mb4_unicode_ci`) schema across all 33 ERP business domains (`DATABASE_DESIGN.md`).
- Define integer paise (`BIGINT` `*_paise`) precision, `company_id`/`plant_id` scoping, foreign keys, composite indexes, and migration/seed conventions.

## 6. Security Requirements
- Specify `password_hash()`, `HttpOnly`/`SameSite=Lax` sessions, CSRF tokens, RBAC permissions, server-side tenant isolation, `ATTR_EMULATE_PREPARES => false`, upload path isolation, and `audit_logs`.

## 7. Acceptance Criteria
- Local environment versions and Apache `DocumentRoot` verified via tool output.
- All core governance and architecture documents (`AGENTS.md`, `README.md`, `PROJECT_STATUS.md`, `docs/LOCAL_SETUP.md`, `docs/DEVELOPMENT_ROADMAP.md`, `docs/architecture/*.md`, `docs/prompts/PHASE_00.md`–`PHASE_17.md`) created and aligned.

## 8. Testing Requirements
- Verify binary versions (`php -v`, `httpd -v`, `mysql --version`, `node -v`, `npm -v`, `git --version`), loaded PHP extensions, and Apache `mod_rewrite` / `AllowOverride` settings.
- Audit all repository files to confirm zero proprietary cloud-only dependencies.

## 9. Expected Deliverables
- `AGENTS.md`, `README.md`, `PROJECT_STATUS.md`
- `docs/LOCAL_SETUP.md`, `docs/DEVELOPMENT_ROADMAP.md`
- `docs/architecture/{SYSTEM_ARCHITECTURE,DATABASE_DESIGN,API_STANDARDS,SECURITY_STANDARDS,MD3_DESIGN_SYSTEM}.md`
- `docs/prompts/PHASE_00.md` through `PHASE_17.md`

## 10. Completion Checklist
- [x] Local Windows + XAMPP environment verified
- [x] Existing repository files inspected
- [x] Architecture, DB, API, Security, and MD3 docs finalized
- [x] All 18 phase implementation prompts written
- [x] `PROJECT_STATUS.md` updated with evidence
