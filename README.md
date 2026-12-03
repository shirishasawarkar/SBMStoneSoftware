# SBM Stone — Stone Crusher Management ERP

**SBM Stone** is a local-first, multi-company and multi-plant **Stone Crusher Management ERP** built with **Astro.js + TypeScript + Material Design 3** on the frontend, **PHP 8.x REST API** on the backend, and **MariaDB/MySQL** running locally on **Windows + XAMPP**.

> **Current Status:** Phase 0 (Architecture & Design) **Completed**; Phase 1 (Local Project Foundation) **In Progress** — see [`PROJECT_STATUS.md`](PROJECT_STATUS.md).

---

## Approved Technology Stack (Local-First)

| Layer | Technology | Local Endpoint / Port |
| --- | --- | --- |
| Frontend | Astro.js + TypeScript + Material Design 3 | `http://localhost:4321` |
| Backend API | PHP 8.2 REST API (PDO, modular PSR-4) | `http://localhost/sbm-stone/backend/public/v1` (via Apache Alias) or `http://localhost/SBM/backend/public/v1` |
| Web Server | Apache 2.4 (XAMPP) | Port `80` |
| Database | MariaDB 10.4 / MySQL (XAMPP) | `localhost:3306` |
| DB Admin | phpMyAdmin (XAMPP) | `http://localhost/phpmyadmin` |

---

## Repository Structure

```text
SBM/
├── AGENTS.md                 # Engineering, security & business-logic rules
├── PROJECT_STATUS.md         # Evidence-based Phase 0–17 tracker
├── README.md                 # This overview
├── .env.example              # Root environment configuration template
├── api/                      # Optional /SBM/api/* shim delegating to backend/public/index.php
├── backend/                  # PHP 8.2 REST API (config, public, src, storage, tests)
├── database/                 # SQL migrations, seeds, CLI runners, backups
├── docs/                     # Architecture, DB, API, security, setup, roadmap & phase prompts
│   ├── architecture/
│   └── prompts/              # PHASE_00.md through PHASE_17.md
├── frontend/                 # Astro.js + TypeScript + Material Design 3 UI
└── scripts/                  # Windows PowerShell helper scripts
```

---

## Quick Start (Windows + XAMPP)

Full step-by-step instructions are in [`docs/LOCAL_SETUP.md`](docs/LOCAL_SETUP.md).

1. **Start XAMPP Services:** Open `C:\xampp\xampp-control.exe` and start **Apache** and **MySQL**.
2. **Configure Environment:** Copy `backend/.env.example` to `backend/.env` and `frontend/.env.example` to `frontend/.env`.
3. **Create & Migrate Database:**
   ```powershell
   C:\xampp\mysql\bin\mysql.exe -u root -e "CREATE DATABASE IF NOT EXISTS sbm_stone CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
   C:\xampp\php\php.exe database\migrate.php
   C:\xampp\php\php.exe database\seed.php
   ```
4. **Verify Backend API:** Open `http://localhost/SBM/backend/public/v1/health` (or `http://localhost/sbm-stone/backend/public/v1/health` when Apache Alias is configured).
5. **Start Astro Frontend:**
   ```powershell
   cd frontend
   npm install
   npm run dev
   ```
   Open `http://localhost:4321`.

---

## Documentation Index

- [`docs/LOCAL_SETUP.md`](docs/LOCAL_SETUP.md) — Windows + XAMPP setup, Apache path options, DB export/import & backups
- [`docs/DEVELOPMENT_ROADMAP.md`](docs/DEVELOPMENT_ROADMAP.md) — Phases 0–17 roadmap & scope overview
- [`docs/prompts/`](docs/prompts/PHASE_00.md) — Complete implementation prompts (`PHASE_00.md` through `PHASE_17.md`)
- [`docs/architecture/SYSTEM_ARCHITECTURE.md`](docs/architecture/SYSTEM_ARCHITECTURE.md) — System boundaries, abstractions & future cloud migration plan
- [`docs/architecture/DATABASE_DESIGN.md`](docs/architecture/DATABASE_DESIGN.md) — Full MySQL/MariaDB relational schema across all ERP domains
- [`docs/architecture/API_STANDARDS.md`](docs/architecture/API_STANDARDS.md) — REST conventions, JSON envelopes, pagination, idempotency & error codes
- [`docs/architecture/SECURITY_STANDARDS.md`](docs/architecture/SECURITY_STANDARDS.md) — Auth, RBAC, CSRF, PDO safety, audit logging & backups
- [`docs/architecture/MD3_DESIGN_SYSTEM.md`](docs/architecture/MD3_DESIGN_SYSTEM.md) — Google Material Design 3 tokens, layout shell & accessibility rules
