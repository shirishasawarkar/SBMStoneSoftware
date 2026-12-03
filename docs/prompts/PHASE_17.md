# Phase 17 — Testing, Security, Backups and Release Readiness

## 1. Objective
Execute comprehensive **Functional, API, Database, Security, and Performance Testing**, validate **Backup & Restore** procedures, verify the **Local Production Build**, and finalize **Cloud Migration Readiness Documentation** for standard PHP + MySQL hosting.

## 2. Requirements
- Run full end-to-end regression suite covering all ERP workflows (Auth -> Masters -> Booking -> Advance -> Weighbridge -> Multi-Dispatch -> Production -> Stock Ledger -> Finalized Invoice -> Credit Note -> Payment Allocation -> HR/Payroll -> Machinery -> Compliance -> Reports -> SaaS Quotas).
- Execute OWASP security verification (SQLi, XSS, CSRF, IDOR, auth brute force, file upload safety, secret exposure).
- Perform MySQL/MariaDB backup (`mysqldump`), clean restore drill into a verification database, and index/query performance checks (`EXPLAIN`).
- Build production Astro bundle (`npm run build`) and produce `docs/DEPLOYMENT_MIGRATION.md`.

## 3. Backend Tasks
- Expand automated PHP test suite (`backend/tests/`) covering unit math (`FinancialMath`, `WeighbridgeService`), transactions/concurrency, and API/RBAC/IDOR security.
- Review `APP_DEBUG=false`, `SESSION_COOKIE_SECURE`, log rotation, and zero hardcoded `localhost` references across `backend/`.

## 4. Frontend Tasks
- Run `npm run check` (`astro check`) and `npm run build` (`frontend/dist/`).
- Audit responsive layout, accessibility, and zero hardcoded URLs/secrets in `frontend/dist/`.

## 5. Database Tasks
- Run `EXPLAIN` on high-volume reporting, ledger, and outstanding balance queries; add any missing composite indexes via final migration if needed.
- Execute backup (`scripts/backup-db.ps1`) and restore drill into `sbm_stone_restore_test`, verifying row counts and checksums match.

## 6. Security Requirements
- Verify `.htaccess` blocks direct access to `.env`, `.git`, `backend/src`, `backend/storage`, `database`.
- Verify zero secrets committed to Git (`git log` / working tree check).
- Confirm all finalized invoice/ledger/audit immutability invariants hold under negative tests.

## 7. Acceptance Criteria
- 100% of automated unit, API, DB, and security tests pass with zero skipped assertions.
- Backup & restore drill succeeds cleanly on MariaDB/MySQL.
- Local production build (`frontend/dist/` + Apache serving `backend/public/`) passes full smoke test.
- `docs/DEPLOYMENT_MIGRATION.md` published.

## 8. Testing Requirements
- Full PHP test suite execution log.
- Security checklist verification log (CSRF, IDOR, SQLi, XSS, upload, RBAC).
- Backup/restore verification log + `astro check` & `astro build` output.

## 9. Expected Deliverables
- Complete passing test suite in `backend/tests/`
- Verified production `frontend/dist/` build
- `docs/DEPLOYMENT_MIGRATION.md` (Linux Apache/Nginx + PHP-FPM + MySQL deployment guide)
- Finalized `PROJECT_STATUS.md` release sign-off

## 10. Completion Checklist
- [x] All functional, API, DB & security tests pass
- [x] Performance `EXPLAIN` & index review complete
- [x] Backup & restore drill verified
- [x] Local production build verified
- [x] Cloud migration documentation (`docs/DEPLOYMENT_MIGRATION.md`) complete
- [x] `PROJECT_STATUS.md` updated for release readiness
