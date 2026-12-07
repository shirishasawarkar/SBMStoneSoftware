-- Phase 2: Dashboard & Masters Schema for Cloudflare D1 (SQLite)

CREATE TABLE IF NOT EXISTS customers (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  company_id INTEGER NOT NULL DEFAULT 1,
  code TEXT,
  name TEXT NOT NULL,
  phone TEXT,
  email TEXT,
  gstin TEXT,
  address TEXT,
  credit_limit_paise INTEGER NOT NULL DEFAULT 0,
  is_active INTEGER NOT NULL DEFAULT 1,
  created_at TEXT NOT NULL DEFAULT (datetime('now'))
);

CREATE TABLE IF NOT EXISTS customer_sites (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  company_id INTEGER NOT NULL DEFAULT 1,
  customer_id INTEGER NOT NULL,
  site_name TEXT NOT NULL,
  address TEXT,
  distance_km REAL NOT NULL DEFAULT 0,
  is_active INTEGER NOT NULL DEFAULT 1,
  created_at TEXT NOT NULL DEFAULT (datetime('now'))
);

CREATE TABLE IF NOT EXISTS suppliers (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  company_id INTEGER NOT NULL DEFAULT 1,
  name TEXT NOT NULL,
  category TEXT NOT NULL DEFAULT 'RAW_MATERIAL',
  phone TEXT,
  email TEXT,
  gstin TEXT,
  address TEXT,
  is_active INTEGER NOT NULL DEFAULT 1,
  created_at TEXT NOT NULL DEFAULT (datetime('now'))
);

CREATE TABLE IF NOT EXISTS vehicles (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  company_id INTEGER NOT NULL DEFAULT 1,
  registration_number TEXT NOT NULL,
  vehicle_type TEXT NOT NULL DEFAULT 'TIPPER',
  ownership_type TEXT NOT NULL DEFAULT 'OWNED',
  tare_weight_kg INTEGER NOT NULL DEFAULT 0,
  capacity_ton REAL NOT NULL DEFAULT 0,
  driver_name TEXT,
  driver_phone TEXT,
  is_active INTEGER NOT NULL DEFAULT 1,
  created_at TEXT NOT NULL DEFAULT (datetime('now'))
);

CREATE TABLE IF NOT EXISTS materials (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  company_id INTEGER NOT NULL DEFAULT 1,
  code TEXT,
  name TEXT NOT NULL,
  category TEXT NOT NULL DEFAULT 'FINISHED',
  unit TEXT NOT NULL DEFAULT 'MT',
  hsn_code TEXT,
  gst_rate REAL NOT NULL DEFAULT 5.0,
  base_rate_paise INTEGER NOT NULL DEFAULT 0,
  is_active INTEGER NOT NULL DEFAULT 1,
  created_at TEXT NOT NULL DEFAULT (datetime('now'))
);

CREATE TABLE IF NOT EXISTS rate_cards (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  company_id INTEGER NOT NULL DEFAULT 1,
  customer_id INTEGER NOT NULL,
  site_id INTEGER,
  material_id INTEGER NOT NULL,
  rate_paise INTEGER NOT NULL DEFAULT 0,
  freight_paise INTEGER NOT NULL DEFAULT 0,
  is_active INTEGER NOT NULL DEFAULT 1,
  created_at TEXT NOT NULL DEFAULT (datetime('now'))
);

CREATE TABLE IF NOT EXISTS notifications (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  company_id INTEGER NOT NULL DEFAULT 1,
  title TEXT NOT NULL,
  message TEXT NOT NULL,
  severity TEXT NOT NULL DEFAULT 'INFO',
  is_read INTEGER NOT NULL DEFAULT 0,
  created_at TEXT NOT NULL DEFAULT (datetime('now'))
);

-- Seed sample Masters data
INSERT OR IGNORE INTO customers (id, company_id, code, name, phone, gstin, address)
VALUES
  (1, 1, 'CUST-001', 'Apex Infra Projects Pvt Ltd', '9848011122', '36AABCA1234F1Z5', 'Hyderabad, TS'),
  (2, 1, 'CUST-002', 'Sri Sai Builders & Developers', '9848022233', '36AABCS5678G1Z2', 'Warangal, TS');

INSERT OR IGNORE INTO materials (id, company_id, code, name, category, unit, hsn_code, gst_rate, base_rate_paise)
VALUES
  (1, 1, 'AGG-20', '20mm Aggregate', 'FINISHED', 'MT', '25171010', 5.0, 65000),
  (2, 1, 'AGG-10', '10mm Aggregate', 'FINISHED', 'MT', '25171010', 5.0, 62000),
  (3, 1, 'M-SAND', 'Manufactured Sand (M-Sand)', 'FINISHED', 'MT', '25171010', 5.0, 75000),
  (4, 1, 'DUST', 'Crusher Dust', 'FINISHED', 'MT', '25171010', 5.0, 42000);

INSERT OR IGNORE INTO vehicles (id, company_id, registration_number, vehicle_type, ownership_type, tare_weight_kg, capacity_ton, driver_name, driver_phone)
VALUES
  (1, 1, 'TS09UA1234', 'TIPPER', 'OWNED', 9500, 25, 'Ramesh Kumar', '9848033344'),
  (2, 1, 'TS08UB5678', 'TRUCK', 'HIRED', 11200, 30, 'Suresh Reddy', '9848044455');

INSERT OR IGNORE INTO suppliers (id, company_id, name, category, phone, gstin)
VALUES
  (1, 1, 'Deccan Explosives & Blasting', 'EXPLOSIVES', '9848055566', '36AABCD1111E1Z9'),
  (2, 1, 'Bharat Petroleum Fleet', 'FUEL', '9848066677', '36AABCB2222F1Z1');
