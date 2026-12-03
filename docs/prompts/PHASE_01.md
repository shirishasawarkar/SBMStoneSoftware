# Phase 1 — Local Project Foundation

**Status:** `Completed` (see `PROJECT_STATUS.md`)

## 1. Objective
Establish the runnable local project foundation on Windows + XAMPP: Astro.js + TypeScript frontend (`http://localhost:4321`), PHP 8.2 REST backend (`http://localhost/sbm-stone/backend/public/` or `http://localhost/SBM/backend/public/`), MySQL/MariaDB PDO connectivity (`localhost:3306`), migration/seed CLI runners, and portability abstractions.

## 2. Requirements
- Separate `frontend/`, `backend/`, `database/`, `docs/`, and `scripts/` cleanly.
- Configure Apache `.htaccess` rules and document `/sbm-stone/backend/public/` Alias setup.
- Ensure Astro communicates with PHP via configurable `PUBLIC_API_BASE_URL` or Astro dev proxy without hardcoded `localhost` URLs in application logic.
- Provide `GET /v1/health` and `GET /v1/info` endpoints returning standard JSON envelopes.

## 3. Backend Tasks
- Implement PSR-4 `Autoloader`, `EnvLoader`, `Config`, PDO `Connection` (with `transaction()`), `Request`, `Response`, `Router`, `CorsMiddleware`, `ApiException`, `ValidationException`, and `HealthController`.
- Add `Validators/` base validator helper, `Contracts/` (`StorageInterface`, `MailerInterface`, `SmsProviderInterface`, `LoggerInterface`), and local filesystem/log implementations (`LocalFilesystemStorage`, `FileLogger`).
- Ensure `Request::normalizePath()` supports `/sbm-stone/backend/public`, `/SBM/backend/public`, and `/SBM/api`.

## 4. Frontend Tasks
- Initialize Astro + TypeScript project (`package.json`, `tsconfig.json`, `astro.config.mjs`).
- Configure `PUBLIC_API_BASE_URL` (with optional Vite/Astro `server.proxy` for `/api` -> `DEV_API_PROXY_TARGET` so zero `localhost` strings are hardcoded in `src/`).
- Create MD3 base token stylesheet (`md3-tokens.css`), `BaseLayout.astro`, and initialization health-check page (`src/pages/index.astro`).

## 5. Database Tasks
- Implement `database/migrate.php` (creates/checks `schema_migrations` with SHA-256 checksum verification) and `database/seed.php`.
- Add `database/migrations/0001_init_schema_migrations.sql`.
- Provide PowerShell scripts (`db-migrate.ps1`, `db-seed.ps1`, `backup-db.ps1`).

## 6. Security Requirements
- Protect non-public directories via root `.htaccess` when hosted inside XAMPP `htdocs`.
- Keep `.env` files out of Git (`.gitignore`) and out of `frontend/` server secrets.
- Disable `PDO::ATTR_EMULATE_PREPARES` and hide stack traces when `APP_DEBUG=false`.

## 7. Acceptance Criteria
- Apache serves `/v1/health` returning `200 OK` with live MariaDB version and `migrations_applied` count.
- `migrate.php` applies `0001_init_schema_migrations.sql` idempotently.
- Astro dev server (`http://localhost:4321`) renders the health page and displays `API & Database Healthy` from the PHP backend.
- `astro check` and `astro build` pass with zero errors.

## 8. Testing Requirements
- `php -l` syntax check across all PHP files.
- Live `curl` / browser test of `/v1/health`, `/v1/info`, and unknown-route `404` JSON envelope via Apache.
- `npm run check` and `npm run build` in `frontend/`.
- Re-run `database/migrate.php` twice to verify idempotency.

## 9. Expected Deliverables
- Working `backend/` PHP REST core + portability contracts
- Working `frontend/` Astro + TypeScript + MD3 foundation
- Working `database/migrate.php`, `database/seed.php`, and `scripts/*.ps1`
- Verified `.env.example` templates and updated `PROJECT_STATUS.md`

## 10. Completion Checklist
- [x] Phase 1 code alignments (`api.ts` proxy/env-only config, `Validators/`, `Contracts/`, `/sbm-stone/backend/public` path support) complete
- [x] Apache & MySQL running in XAMPP; `sbm_stone` DB created
- [x] `backend/.env` and `frontend/.env` configured locally
- [x] `database/migrate.php` executed and idempotency verified
- [x] Live `http://localhost:4321` <-> PHP `/v1/health` verified
- [x] `PROJECT_STATUS.md` updated and Phase 1 marked `Completed`
