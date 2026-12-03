# Local Setup Guide — Windows + XAMPP

This guide walks through setting up and running **SBM Stone** completely locally on Windows using XAMPP, plus local backup/export/import workflows.

---

## 1. Verified Local Environment

| Tool | Verified Local Path / Endpoint | Verified Version |
| --- | --- | --- |
| XAMPP | `C:\xampp\xampp-control.exe` | Installed |
| Apache | `C:\xampp\apache\bin\httpd.exe` (Port `80`, `DocumentRoot "C:/xampp/htdocs"`) | `Apache/2.4.58 (Win64)` |
| PHP | `C:\xampp\php\php.exe` | `PHP 8.2.12 (cli)` |
| MariaDB | `C:\xampp\mysql\bin\mysql.exe` (`localhost:3306`) | `10.4.32-MariaDB` |
| phpMyAdmin | `http://localhost/phpmyadmin` | Installed at `C:\xampp\phpMyAdmin` |
| Node.js / npm | `node` / `npm` | `v26.3.1` / `12.0.2` |
| Git | `git` | `2.54.0.windows.1` |

> **Note:** On this workstation, `php` and `mysql` are not on the Windows system `PATH`. Commands below invoke `C:\xampp\php\php.exe` and `C:\xampp\mysql\bin\mysql.exe` directly. Do not assume another developer's machine installs XAMPP on `C:\xampp` — adjust drive/folder paths if XAMPP is installed elsewhere.

---

## 2. Start XAMPP Services

1. Open `C:\xampp\xampp-control.exe`.
2. Click **Start** next to **Apache** (Port `80`).
3. Click **Start** next to **MySQL** (Port `3306`).
4. Confirm phpMyAdmin opens at `http://localhost/phpmyadmin`.

---

## 3. Configure Environment Files

From `C:\xampp\htdocs\SBM`:

```powershell
Copy-Item backend\.env.example backend\.env
Copy-Item frontend\.env.example frontend\.env
```

Review `backend/.env` (default XAMPP MariaDB credentials are user `root` with an empty password; update `DB_PASS` if you set a root password). Never commit `.env` files to Git or place DB credentials inside `frontend/`.

---

## 4. Create the Database & Run Migrations

Create the `sbm_stone` database using MariaDB CLI (or in phpMyAdmin with collation `utf8mb4_unicode_ci`):

```powershell
C:\xampp\mysql\bin\mysql.exe -u root -e "CREATE DATABASE IF NOT EXISTS sbm_stone CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
```

Run migrations and initial seeds:

```powershell
C:\xampp\php\php.exe database\migrate.php
C:\xampp\php\php.exe database\seed.php
```

Or use the PowerShell helper scripts:

```powershell
.\scripts\db-migrate.ps1
.\scripts\db-seed.ps1
```

---

## 5. Backend API URLs (Apache)

### Option A — Standard `/sbm-stone/backend/public/` URL (Recommended Apache Alias)
Because this repository is checked out at `C:\xampp\htdocs\SBM` while Apache's `DocumentRoot` is `C:\xampp\htdocs`, configure an `Alias` in `C:\xampp\apache\conf\extra\httpd-vhosts.conf` (and restart Apache) to serve the standard URL `http://localhost/sbm-stone/backend/public/`:

```apache
Alias /sbm-stone/backend/public "C:/xampp/htdocs/SBM/backend/public"
<Directory "C:/xampp/htdocs/SBM/backend/public">
    Options -Indexes +FollowSymLinks
    AllowOverride All
    Require all granted
</Directory>
```

Verify: `http://localhost/sbm-stone/backend/public/v1/health`

Set inside `frontend/.env`:
```ini
PUBLIC_API_BASE_URL=http://localhost/sbm-stone/backend/public/v1
```

### Option B — Direct `htdocs\SBM` Path (No Apache Config Edits Required)
Without editing Apache config, Apache serves the same front controller under `C:\xampp\htdocs\SBM`:
- `http://localhost/SBM/backend/public/v1/health`
- `http://localhost/SBM/api/v1/health` (compatibility shim)

> **Security Note:** Root `.htaccess` denies HTTP access to `.git/`, `.env*`, `backend/src/`, `backend/config/`, `backend/storage/`, `database/`, `frontend/`, `docs/`, and `scripts/` even when hosted directly inside `htdocs`. Using an Apache `Alias` pointing directly to `backend/public` (or a dedicated `VirtualHost`) provides the cleanest document-root isolation.

---

## 6. Start the Astro.js Frontend

```powershell
cd C:\xampp\htdocs\SBM\frontend
# If npm hits UNABLE_TO_VERIFY_LEAF_SIGNATURE on Windows, enable system CA trust:
# $env:NODE_OPTIONS="--use-system-ca"
npm install
$env:ASTRO_TELEMETRY_DISABLED="1"
npm run dev
```

Open `http://localhost:4321` in your browser.

### API Communication Options (CORS vs Dev Proxy)
- **Configurable Direct URL + CORS:** Set `PUBLIC_API_BASE_URL` in `frontend/.env` and allow `http://localhost:4321` in `CORS_ALLOWED_ORIGINS` in `backend/.env` with `credentials: 'include'`.
- **Vite/Astro Dev Proxy (Same-Origin Local Dev):** Configure `vite.server.proxy` in `frontend/astro.config.mjs` to forward `/api` to the configured `DEV_API_PROXY_TARGET` env var so browser requests remain same-origin during local development without hardcoding URLs in application components.

---

## 7. Database Export, Import, Backup & Restore

### Backup (CLI)
Create a timestamped SQL backup in `database/backups/` (excluded from Git):

```powershell
.\scripts\backup-db.ps1
```

### Manual Export (`mysqldump` or phpMyAdmin)
- **CLI:** `C:\xampp\mysql\bin\mysqldump.exe -u root --single-transaction --routines --triggers sbm_stone > sbm_stone_export.sql`
- **phpMyAdmin:** Open `http://localhost/phpmyadmin` -> Select `sbm_stone` -> **Export** -> Quick/Custom SQL.

### Restore / Import
- **CLI:**
  ```powershell
  Get-Content database\backups\sbm_stone_YYYYMMDD_HHMMSS.sql | C:\xampp\mysql\bin\mysql.exe -u root sbm_stone
  ```
- **phpMyAdmin:** Select target database -> **Import** -> Choose `.sql` file -> **Import**.
