-- Phase 7: Finance, Accounts & Commercial Schema for Cloudflare D1

CREATE TABLE IF NOT EXISTS payments (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  company_id INTEGER NOT NULL DEFAULT 1,
  customer_id INTEGER,
  supplier_id INTEGER,
  payment_date TEXT NOT NULL,
  amount_paise INTEGER NOT NULL DEFAULT 0,
  mode TEXT NOT NULL DEFAULT 'BANK',
  reference TEXT,
  remarks TEXT,
  created_at TEXT NOT NULL DEFAULT (datetime('now'))
);

CREATE TABLE IF NOT EXISTS supplier_bills (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  company_id INTEGER NOT NULL DEFAULT 1,
  supplier_id INTEGER NOT NULL,
  bill_number TEXT NOT NULL,
  bill_date TEXT NOT NULL,
  amount_paise INTEGER NOT NULL DEFAULT 0,
  status TEXT NOT NULL DEFAULT 'PENDING',
  created_at TEXT NOT NULL DEFAULT (datetime('now'))
);

CREATE TABLE IF NOT EXISTS cashbook_entries (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  company_id INTEGER NOT NULL DEFAULT 1,
  entry_date TEXT NOT NULL,
  entry_type TEXT NOT NULL DEFAULT 'RECEIPT',
  amount_paise INTEGER NOT NULL DEFAULT 0,
  description TEXT,
  created_at TEXT NOT NULL DEFAULT (datetime('now'))
);

CREATE TABLE IF NOT EXISTS quotations (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  company_id INTEGER NOT NULL DEFAULT 1,
  quote_number TEXT NOT NULL,
  customer_id INTEGER NOT NULL,
  quote_date TEXT NOT NULL,
  total_paise INTEGER NOT NULL DEFAULT 0,
  status TEXT NOT NULL DEFAULT 'DRAFT',
  created_at TEXT NOT NULL DEFAULT (datetime('now'))
);

CREATE TABLE IF NOT EXISTS bookings (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  company_id INTEGER NOT NULL DEFAULT 1,
  booking_number TEXT NOT NULL,
  customer_id INTEGER NOT NULL,
  material_id INTEGER NOT NULL,
  booked_mt REAL NOT NULL DEFAULT 0,
  dispatched_mt REAL NOT NULL DEFAULT 0,
  status TEXT NOT NULL DEFAULT 'OPEN',
  created_at TEXT NOT NULL DEFAULT (datetime('now'))
);
