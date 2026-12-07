-- Phase 3: Operations (Weighbridge Dispatches & Inwards) Schema for Cloudflare D1

CREATE TABLE IF NOT EXISTS weighbridge_dispatches (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  company_id INTEGER NOT NULL DEFAULT 1,
  slip_number TEXT NOT NULL,
  vehicle_number TEXT NOT NULL,
  customer_id INTEGER,
  site_id INTEGER,
  material_id INTEGER,
  tare_weight_kg INTEGER NOT NULL,
  gross_weight_kg INTEGER NOT NULL,
  net_weight_kg INTEGER NOT NULL,
  rate_paise INTEGER NOT NULL DEFAULT 0,
  freight_paise INTEGER NOT NULL DEFAULT 0,
  total_amount_paise INTEGER NOT NULL DEFAULT 0,
  status TEXT NOT NULL DEFAULT 'COMPLETED',
  remarks TEXT,
  created_at TEXT NOT NULL DEFAULT (datetime('now'))
);

CREATE TABLE IF NOT EXISTS weighbridge_inwards (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  company_id INTEGER NOT NULL DEFAULT 1,
  slip_number TEXT NOT NULL,
  vehicle_number TEXT NOT NULL,
  supplier_id INTEGER,
  material_id INTEGER,
  tare_weight_kg INTEGER NOT NULL,
  gross_weight_kg INTEGER NOT NULL,
  net_weight_kg INTEGER NOT NULL,
  status TEXT NOT NULL DEFAULT 'COMPLETED',
  remarks TEXT,
  created_at TEXT NOT NULL DEFAULT (datetime('now'))
);
