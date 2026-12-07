-- Phase 4: Inventory & Production Schema for Cloudflare D1

CREATE TABLE IF NOT EXISTS stockyard_balances (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  company_id INTEGER NOT NULL DEFAULT 1,
  material_id INTEGER NOT NULL,
  quantity_mt REAL NOT NULL DEFAULT 0,
  updated_at TEXT NOT NULL DEFAULT (datetime('now'))
);

CREATE TABLE IF NOT EXISTS machines (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  company_id INTEGER NOT NULL DEFAULT 1,
  code TEXT NOT NULL,
  name TEXT NOT NULL,
  machine_type TEXT NOT NULL DEFAULT 'CRUSHER',
  is_active INTEGER NOT NULL DEFAULT 1
);

CREATE TABLE IF NOT EXISTS production_shifts (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  company_id INTEGER NOT NULL DEFAULT 1,
  shift_date TEXT NOT NULL,
  shift_name TEXT NOT NULL DEFAULT 'DAY',
  machine_id INTEGER,
  input_mt REAL NOT NULL DEFAULT 0,
  output_mt REAL NOT NULL DEFAULT 0,
  status TEXT NOT NULL DEFAULT 'COMPLETED',
  remarks TEXT,
  created_at TEXT NOT NULL DEFAULT (datetime('now'))
);

CREATE TABLE IF NOT EXISTS production_downtime (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  company_id INTEGER NOT NULL DEFAULT 1,
  downtime_date TEXT NOT NULL,
  machine_id INTEGER,
  category TEXT NOT NULL DEFAULT 'MECHANICAL',
  duration_minutes INTEGER NOT NULL DEFAULT 0,
  remarks TEXT,
  created_at TEXT NOT NULL DEFAULT (datetime('now'))
);

INSERT OR IGNORE INTO machines (id, company_id, code, name, machine_type)
VALUES
  (1, 1, 'JAW-01', 'Primary Jaw Crusher', 'CRUSHER'),
  (2, 1, 'CONE-01', 'Secondary Cone Crusher', 'CRUSHER');

INSERT OR IGNORE INTO stockyard_balances (id, company_id, material_id, quantity_mt)
VALUES
  (1, 1, 1, 450.0),
  (2, 1, 2, 320.0),
  (3, 1, 3, 210.0),
  (4, 1, 4, 180.0);
