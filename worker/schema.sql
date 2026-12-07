-- Phase 1: Core Auth & Tenant Context Schema for Cloudflare D1 (SQLite)

CREATE TABLE IF NOT EXISTS users (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  email TEXT UNIQUE NOT NULL,
  phone TEXT,
  full_name TEXT NOT NULL,
  password_hash TEXT NOT NULL,
  is_super_admin INTEGER NOT NULL DEFAULT 0,
  is_active INTEGER NOT NULL DEFAULT 1,
  created_at TEXT NOT NULL DEFAULT (datetime('now'))
);

CREATE TABLE IF NOT EXISTS companies (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  code TEXT UNIQUE NOT NULL,
  legal_name TEXT NOT NULL,
  trade_name TEXT NOT NULL,
  base_currency TEXT NOT NULL DEFAULT 'INR',
  tenant_status TEXT NOT NULL DEFAULT 'ACTIVE',
  is_active INTEGER NOT NULL DEFAULT 1,
  created_at TEXT NOT NULL DEFAULT (datetime('now'))
);



CREATE TABLE IF NOT EXISTS user_company_roles (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  user_id INTEGER NOT NULL,
  company_id INTEGER NOT NULL,
  plant_id INTEGER,
  role_code TEXT NOT NULL,
  role_name TEXT NOT NULL,
  all_plants INTEGER NOT NULL DEFAULT 1,
  is_active INTEGER NOT NULL DEFAULT 1,
  FOREIGN KEY (user_id) REFERENCES users(id),
  FOREIGN KEY (company_id) REFERENCES companies(id)
);

CREATE TABLE IF NOT EXISTS sessions (
  id TEXT PRIMARY KEY,
  user_id INTEGER NOT NULL,
  company_id INTEGER NOT NULL,
  plant_id INTEGER,
  role_code TEXT NOT NULL,
  csrf_token TEXT NOT NULL,
  expires_at TEXT NOT NULL,
  created_at TEXT NOT NULL DEFAULT (datetime('now')),
  FOREIGN KEY (user_id) REFERENCES users(id)
);

-- Seed demo company & plant
INSERT OR IGNORE INTO companies (id, code, legal_name, trade_name, base_currency, tenant_status)
VALUES (1, 'SBSC-01', 'Shree Balaji Stone Crushers', 'Shree Balaji Stone Crushers', 'INR', 'ACTIVE');



-- Seed demo users (SHA-256 hex of password for Worker WebCrypto verification)
-- Balaji@2026 -> sha256: 8c6976e5b5410415bde908bd4dee15dfb167a9c873fc4bb8a81f6f2ab448a918 (placeholder, we will store plain sha256 or PBKDF2 in Worker)
INSERT OR IGNORE INTO users (id, email, phone, full_name, password_hash, is_super_admin)
VALUES
  (1, 'owner@balajicrushers.local', '9848000099', 'Shree Balaji Owner', 'plain:Balaji@2026', 0),
  (2, 'owner@sbmstone.local', '9848000001', 'Company Owner', 'plain:SbmAdmin@2026', 0),
  (3, 'admin@sbmstone.local', '9848000002', 'Super Admin', 'plain:SbmAdmin@2026', 1);

INSERT OR IGNORE INTO user_company_roles (id, user_id, company_id, plant_id, role_code, role_name, all_plants)
VALUES
  (1, 1, 1, 1, 'OWNER', 'Company Owner', 1),
  (2, 2, 1, 1, 'OWNER', 'Company Owner', 1),
  (3, 3, 1, 1, 'SUPER_ADMIN', 'Super Admin', 1);
