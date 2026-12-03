# SBM Stone ERP — Production Deployment & Cloud Migration Guide

This guide documents migrating **SBM Stone** from local Windows XAMPP development to any standard **Linux VPS / Cloud Hosting** stack running **PHP 8.2+**, **MySQL 8.0 / MariaDB 10.4+**, **Apache or Nginx**, and static **Astro** assets — with zero vendor lock-in.

---

## 1. Architecture Summary

| Layer | Local Development | Production / Cloud Target |
| --- | --- | --- |
| Frontend | Astro dev (`http://localhost:4321`) | Static `frontend/dist/` served via Nginx / Apache / CDN |
| Backend API | XAMPP Apache + PHP 8.2 (`backend/public/`) | Apache (`mod_rewrite`) or Nginx + PHP-FPM 8.2+ |
| Database | XAMPP MariaDB 10.4 (`127.0.0.1:3306`) | Managed MySQL 8.0 / MariaDB 10.4+ (InnoDB, `utf8mb4`) |
| File Storage | `backend/storage/uploads/` (`LocalFilesystemStorage`) | Local volume or S3-compatible adapter implementing `StorageInterface` |
| Mailer & SMS | `MAILER_DRIVER=log` (`LocalLogMailer`) | `MAILER_DRIVER=smtp` (`SmtpMailer`) or external provider implementing `MailerInterface` / `SmsProviderInterface` |
| Scheduled Jobs | Windows Task Scheduler (`database/jobs/run_reminders.php`) | Linux `cron` running `php database/jobs/run_reminders.php` daily |

---

## 2. Production Environment Configuration (`backend/.env`)

Copy `backend/.env.example` to `backend/.env` outside version control and configure production values:

```env
APP_ENV=production
APP_DEBUG=false
APP_TIMEZONE=Asia/Kolkata
APP_URL=https://api.yourdomain.com

DB_HOST=127.0.0.1
DB_PORT=3306
DB_NAME=sbm_stone
DB_USER=sbm_erp_user
DB_PASS=<strong-generated-password>

SESSION_NAME=sbm_stone_session
SESSION_LIFETIME_SECONDS=28800
SESSION_COOKIE_SECURE=true
SESSION_COOKIE_SAMESITE=Lax

CORS_ALLOWED_ORIGINS=https://erp.yourdomain.com

MAILER_DRIVER=smtp
SMTP_HOST=smtp.yourmailprovider.com
SMTP_PORT=587
SMTP_USERNAME=<smtp-user>
SMTP_PASSWORD=<smtp-password>
SMTP_FROM=no-reply@yourdomain.com

AI_ASSISTANT_ENABLED=false
```

---

## 3. Frontend Production Build (`frontend/dist/`)

Set `PUBLIC_API_BASE_URL` in `frontend/.env` before building:

```env
PUBLIC_API_BASE_URL=https://api.yourdomain.com/v1
```

Build the static site:

```bash
npm --prefix frontend ci
ASTRO_TELEMETRY_DISABLED=1 npm --prefix frontend run check
ASTRO_TELEMETRY_DISABLED=1 npm --prefix frontend run build
```

Upload `frontend/dist/` to your web server root (or configure fallback SPA/static HTML routing for clean paths like `/finance/invoices/index.html`).

---

## 4. Web Server Security Rules

- **Document Root:** Point the API virtual host exclusively to `backend/public/` (never the repository root).
- **Protected Paths:** Ensure `.htaccess` (Apache) or `location ~*` rules (Nginx) deny direct access to `.env`, `.git`, `backend/src/`, `backend/storage/`, `database/`, and `*.sql` / `*.log`.
- **HTTPS:** Terminate TLS at Nginx/Apache or load balancer and set `SESSION_COOKIE_SECURE=true`.

---

## 5. Database Migration, Export, Backup & Restore

### Apply Schema Migrations
```bash
php database/migrate.php
php database/seed.php
```

### Automated Daily Backup (Linux `mysqldump` / Local `scripts/backup-db.ps1`)
```bash
mysqldump -u sbm_erp_user -p --single-transaction --routines --triggers sbm_stone > sbm_stone_$(date +%F_%H%M%S).sql
```

### Restore Drill Verification
```bash
mysql -u root -p -e "CREATE DATABASE sbm_stone_restore_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
mysql -u root -p sbm_stone_restore_test < sbm_stone_backup.sql
```

### Daily Reminder Scheduler (`cron`)
```cron
0 8 * * * /usr/bin/php /var/www/sbm/database/jobs/run_reminders.php >> /var/www/sbm/backend/storage/logs/reminders.log 2>&1
```
