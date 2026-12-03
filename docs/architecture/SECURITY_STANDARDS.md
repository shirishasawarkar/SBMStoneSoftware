# Security Standards — SBM Stone ERP

## 1. Authentication & Session Management

- **Password Hashing:** `password_hash($password, PASSWORD_DEFAULT)` and `password_verify()`. Minimum password length: 10 characters for administrative/ERP accounts.
- **Session Cookies (or Secure Rotating Tokens):**
  - `session.use_strict_mode = 1`
  - `session.cookie_httponly = 1`
  - `session.cookie_samesite = Lax`
  - `session.cookie_secure = 1` when served over HTTPS (`SESSION_COOKIE_SECURE=false` for local HTTP development, `true` in HTTPS production).
  - Regenerate session ID (`session_regenerate_id(true)`) on login and privilege changes.
- **Brute-Force Protection:** Rate-limit failed logins by email + IP (`login_attempts` sliding window) with temporary lockout and audit logging.

---

## 2. CSRF Protection

- On session bootstrap (`GET /v1/auth/csrf` or `/v1/auth/me`), the backend issues a cryptographically random 32-byte CSRF token (`bin2hex(random_bytes(32))`) stored in `$_SESSION['csrf_token']`.
- Every cookie-authenticated mutating request (`POST`, `PUT`, `PATCH`, `DELETE`) except `/v1/auth/login` must send `X-CSRF-Token`, verified with `hash_equals()`.

---

## 3. Authorization, RBAC & Multi-Tenant Isolation

- **Role-Based Access Control (RBAC):** Every protected route declares a required permission key (e.g., `weighbridge.create`, `invoice.finalize`, `stock.adjust.approve`, `payroll.manage`).
- **Company & Plant Scoping:**
  - Users are assigned to `companies` and optionally restricted to specific `plants` via `user_company_roles` / `user_plant_access`.
  - Every repository query for tenant-owned tables **must** include `WHERE company_id = :company_id` (and `AND plant_id = :plant_id` when plant-scoped) sourced exclusively from verified server-side session/membership context.
  - IDOR protection: Requesting `/v1/invoices/999` belonging to another company must return `404` or `403`.

---

## 4. Database, Upload & Input Security

- **PDO Prepared Statements:** Mandatory `PDO::ATTR_EMULATE_PREPARES => false` and `PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION`. Zero raw SQL string interpolation.
- **Whitelist Sorting & Filtering:** `ORDER BY` column names and sort directions (`ASC`/`DESC`) must map through an explicit allowlist array—never bound directly from query params.
- **Server-Side Validation:** Dedicated `Validators/` validate types, ranges, integer paise, enums, and same-company foreign keys before calling `Services/`.
- **Safe File Uploads:** Route all compliance/document uploads through `StorageInterface` (`backend/storage/uploads/`, never under web-executable `public/`), validate MIME type + max size + extension allowlist, and generate randomized storage keys.
- **Output Encoding:** Backend returns `Content-Type: application/json; charset=utf-8` with `X-Content-Type-Options: nosniff`. Frontend avoids unescaped HTML injection.

---

## 5. Financial & Operational Audit Logging

All sensitive actions append an immutable row to `audit_logs`:
- Authentication events (login success/failure, logout, password reset)
- Role, permission, and user-plant assignment changes
- Booking cancellations, rate overrides, and discount approvals
- Weighbridge tare/gross manual overrides
- Stock adjustments (with mandatory `reason` and approver)
- Invoice finalization, credit/debit notes, payments, and payment allocations
- Compliance document creation, updates, and renewal status transitions

---

## 6. Secrets Management, Logging & Backups

- `.env` files (`backend/.env`, `frontend/.env`) are excluded via `.gitignore`. Only `.env.example` templates are committed.
- Apache root `.htaccess` denies HTTP access to `.env*`, `.git/`, `backend/src/`, `backend/config/`, `backend/storage/`, and `database/`.
- Centralized logger writes sanitized operational/error events to `backend/storage/logs/app.log` without logging passwords, session IDs, or DB credentials.
- Automated local MariaDB backups via `scripts/backup-db.ps1` (`mysqldump --single-transaction --routines --triggers`) stored in `database/backups/` (excluded from Git).
