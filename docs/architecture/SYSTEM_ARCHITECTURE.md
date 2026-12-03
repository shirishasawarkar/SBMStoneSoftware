# System Architecture — SBM Stone ERP

## 1. Architectural Principles

1. **Local-First Execution:** Developed, operated, and tested entirely on a Windows workstation using XAMPP (Apache 2.4, PHP 8.2, MariaDB 10.4, phpMyAdmin) and Node.js (Astro.js). Zero external cloud services are required locally.
2. **Strict Separation of Frontend & Backend:**
   - `frontend/` is a TypeScript + Astro.js presentation layer communicating exclusively over HTTP JSON REST APIs with `backend/`.
   - `frontend/` never connects directly to MySQL/MariaDB or stores database credentials.
   - No `localhost` URLs are hardcoded in application business or UI code; all endpoints come from environment configuration (`PUBLIC_API_BASE_URL`, `APP_URL`, `CORS_ALLOWED_ORIGINS`) or configurable dev proxies.
3. **Modular PHP Backend Layers:**
   - **Middleware (`Middleware/`, `Http/`):** CORS, authentication, CSRF verification, company/plant tenant scoping, RBAC permission checks.
   - **Controllers (`Controllers/`):** Thin HTTP transport layer mapping requests to validators/services and returning standard JSON envelopes.
   - **Validators (`Validators/`):** Server-side type, range, precision, and schema validation before business execution.
   - **Services (`Services/`):** Owns all business rules (weighbridge calculations, booking dispatch limits, stock ledger mutations, invoice immutability, integer paise math) and database transactions.
   - **Repositories (`Repositories/`):** Parameterized PDO SQL queries with mandatory `company_id` (and `plant_id` where applicable) tenant filtering.
4. **Multi-Company & Multi-Plant Ready:** All business tables include `company_id` and `plant_id` from day one for clean isolation now and SaaS readiness in Phase 15.
5. **Cloud-Migration Portable (Zero Vendor Lock-In):** Built on standard PHP 8.x + PDO + MySQL/MariaDB + Astro static/SSR assets so it deploys cleanly to any standard Linux Apache/Nginx + PHP-FPM + MySQL host without rewriting core logic.

---

## 2. Local Runtime Topology

```text
+-----------------------------------+      HTTP JSON + Session/CSRF       +------------------------------------+
| Browser (Developer / Operator)    | <---------------------------------> | Apache 2.4 (XAMPP, Port 80)        |
| http://localhost:4321             |                                     | http://localhost/sbm-stone/        |
| (Astro Dev Server / Proxy / Dist) |                                     |   backend/public/v1/*              |
+-----------------------------------+                                     | (or /SBM/backend/public/v1/*)      |
                 ^                                                        +------------------------------------+
                 | HMR / Dev Assets                                                         |
+-----------------------------------+                                                       v
| Astro.js + TypeScript (Node v26)  |                                     +------------------------------------+
| frontend/                         |                                     | PHP 8.2 REST Backend               |
+-----------------------------------+                                     | backend/public/index.php           |
                                                                          | Middleware -> Controllers ->       |
                                                                          | Validators -> Services -> Repos    |
                                                                          +------------------------------------+
                                                                                            |
                                                                                            | PDO (Prepared Statements)
                                                                                            v
                                                                          +------------------------------------+
                                                                          | MariaDB 10.4 (localhost:3306)      |
                                                                          | Database: sbm_stone              |
                                                                          | Admin: http://localhost/phpmyadmin|
                                                                          +------------------------------------+
```

---

## 3. Apache URL Mapping & Security Boundary

Because the repository is located at `C:\xampp\htdocs\SBM` and XAMPP Apache `DocumentRoot` is `C:\xampp\htdocs`:

1. **Recommended Alias (`http://localhost/sbm-stone/backend/public/`):** Mapping `Alias /sbm-stone/backend/public "C:/xampp/htdocs/SBM/backend/public"` in `httpd-vhosts.conf` exposes only `backend/public/` at the standard local backend URL.
2. **Out-of-the-Box Path (`http://localhost/SBM/backend/public/`):** Works immediately under default XAMPP `htdocs` without modifying Apache config (and `http://localhost/SBM/api/` remains a thin compatibility shim).
3. **Root `.htaccess` Protection:** Blocks direct HTTP access to `.git`, `.env*`, `backend/src`, `backend/config`, `backend/storage`, `database`, `frontend`, `docs`, and `scripts` when served inside `htdocs`.
4. **API Communication (CORS vs Dev Proxy):**
   - Option 1: Configure `PUBLIC_API_BASE_URL` in `frontend/.env` and allow the frontend origin in `CORS_ALLOWED_ORIGINS` in `backend/.env` (`Access-Control-Allow-Credentials: true`).
   - Option 2: Configure Astro/Vite `server.proxy` via an env-configured target (`DEV_API_PROXY_TARGET`) so browser calls use relative `/api/v1/...` paths during development without cross-origin cookies or hardcoded hostnames.

---

## 4. Portability & Cloud-Migration Abstractions

To keep local-first execution simple while ensuring seamless future cloud migration:

| Concern | Interface Contract | Local-First Implementation | Future Cloud Adapter |
| --- | --- | --- | --- |
| **File Storage** | `App\Contracts\StorageInterface` (`put`, `get`, `delete`, `exists`) | `LocalFilesystemStorage` writing under `backend/storage/uploads/` | Standard S3-compatible object storage or mounted volume |
| **Email Delivery** | `App\Contracts\MailerInterface` (`send`) | `LocalLogMailer` (logs to `storage/logs/`) or SMTP (`SmtpMailer`) | Standard SMTP relay / transactional email API |
| **SMS / WhatsApp** | `App\Contracts\SmsProviderInterface` (`send`) | `LocalLogSmsProvider` writing test payloads to `notification_logs` | Pluggable HTTP gateway adapter |
| **Logging** | `App\Contracts\LoggerInterface` | Centralized structured JSON/line logger in `backend/storage/logs/app.log` | Syslog / stdout / centralized log collector |
| **Configuration** | `App\Config\Config` + `EnvLoader` | Local `.env` files (excluded from Git) | Server environment variables / secrets manager |
| **Database** | `PDO` (`Connection`) + SQL migrations | XAMPP MariaDB `10.4` (`localhost:3306`) | Managed MySQL 8 / MariaDB |

---

## 5. Cloud Migration Checklist (Future Milestone)

When migrating from local XAMPP to standard PHP + MySQL cloud hosting:
1. Export local database schema + data via `mysqldump --single-transaction --routines --triggers` or run `database/migrate.php` on target MySQL/MariaDB.
2. Point Apache `DocumentRoot` or Nginx `root` directly to `backend/public/` (never expose repo root).
3. Build static/production Astro bundle (`npm run build` -> `frontend/dist/`) with target `PUBLIC_API_BASE_URL` or same-origin reverse proxy.
4. Set production `.env` variables (`APP_ENV=production`, `APP_DEBUG=false`, `SESSION_COOKIE_SECURE=true`, TLS/HTTPS enabled, production `CORS_ALLOWED_ORIGINS`, SMTP/storage drivers).
5. Schedule automated daily `mysqldump` backups and log rotation.
