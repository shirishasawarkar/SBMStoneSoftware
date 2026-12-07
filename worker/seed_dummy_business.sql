-- Extra tables for Worker parity with frontend modules
CREATE TABLE IF NOT EXISTS approval_requests (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  company_id INTEGER NOT NULL DEFAULT 1,
  request_type TEXT NOT NULL DEFAULT 'RATE_OVERRIDE',
  module_name TEXT NOT NULL DEFAULT 'operations',
  reference_no TEXT,
  requested_amount REAL DEFAULT 0,
  reason TEXT NOT NULL,
  requested_by_name TEXT NOT NULL DEFAULT 'Plant Manager',
  status TEXT NOT NULL DEFAULT 'PENDING',
  reviewed_by_name TEXT,
  review_notes TEXT,
  created_at TEXT NOT NULL DEFAULT (datetime('now'))
);

CREATE TABLE IF NOT EXISTS audit_logs (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  company_id INTEGER NOT NULL DEFAULT 1,
  user_name TEXT NOT NULL,
  role_name TEXT,
  module_name TEXT NOT NULL,
  action_type TEXT NOT NULL,
  summary TEXT NOT NULL,
  reason TEXT,
  old_values TEXT,
  new_values TEXT,
  created_at TEXT NOT NULL DEFAULT (datetime('now'))
);

CREATE TABLE IF NOT EXISTS diesel_purchases (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  company_id INTEGER NOT NULL DEFAULT 1,
  purchase_date TEXT NOT NULL,
  supplier_name TEXT DEFAULT 'Bharat Petroleum Fleet',
  bill_no TEXT,
  liters_added REAL NOT NULL DEFAULT 0,
  rate_per_liter REAL NOT NULL DEFAULT 0,
  total_amount REAL NOT NULL DEFAULT 0,
  payment_mode TEXT NOT NULL DEFAULT 'BANK',
  created_at TEXT NOT NULL DEFAULT (datetime('now'))
);

CREATE TABLE IF NOT EXISTS spare_transactions (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  company_id INTEGER NOT NULL DEFAULT 1,
  part_id INTEGER NOT NULL,
  txn_type TEXT NOT NULL DEFAULT 'PURCHASE_IN',
  txn_date TEXT NOT NULL,
  qty REAL NOT NULL DEFAULT 0,
  unit_cost REAL NOT NULL DEFAULT 0,
  total_cost REAL NOT NULL DEFAULT 0,
  machine_id INTEGER,
  supplier_name TEXT,
  remarks TEXT,
  created_at TEXT NOT NULL DEFAULT (datetime('now'))
);

CREATE TABLE IF NOT EXISTS freight_settlements (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  company_id INTEGER NOT NULL DEFAULT 1,
  trip_date TEXT NOT NULL,
  supplier_id INTEGER,
  vehicle_id INTEGER,
  vehicle_number TEXT NOT NULL,
  ref_type TEXT NOT NULL DEFAULT 'DISPATCH',
  ref_id INTEGER,
  ref_no TEXT,
  qty_mt REAL NOT NULL DEFAULT 0,
  rate_basis TEXT NOT NULL DEFAULT 'PER_MT',
  freight_rate REAL NOT NULL DEFAULT 0,
  gross_freight REAL NOT NULL DEFAULT 0,
  diesel_advance REAL NOT NULL DEFAULT 0,
  cash_advance REAL NOT NULL DEFAULT 0,
  net_payable REAL NOT NULL DEFAULT 0,
  payment_status TEXT NOT NULL DEFAULT 'UNPAID',
  paid_date TEXT,
  created_at TEXT NOT NULL DEFAULT (datetime('now'))
);

CREATE TABLE IF NOT EXISTS overheads (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  company_id INTEGER NOT NULL DEFAULT 1,
  cost_month TEXT NOT NULL,
  category TEXT NOT NULL,
  description TEXT,
  amount REAL NOT NULL DEFAULT 0,
  created_at TEXT NOT NULL DEFAULT (datetime('now'))
);

-- Complete Business & Plant Settings for Shree Balaji Stone Crushers
INSERT INTO business_settings (
  company_id, legal_name, trade_name, financial_year, phone, email, gstin, pan,
  default_gst_rate, default_payment_terms, bank_name, account_number, ifsc_code, upi_id,
  plant_name, address, capacity_tph, gps_pin, diesel_opening_liters,
  crusher_license_expiry, pollution_cto_expiry, mining_lease_expiry
) VALUES (
  1, 'Shree Balaji Stone Crushers Pvt Ltd', 'Shree Balaji Stone Crushers', '2026-27',
  '9876543210', 'owner@balajicrushers.local', '27AABCS1429B1Z5', 'AABCS1429B',
  '5', 'Net 15 Days', 'HDFC Bank Ltd', '50200048192011', 'HDFC0000412', 'balajicrushers@hdfcbank',
  'Chakan Primary & Secondary Plant', 'Survey No. 48/2, MIDC Road, Chakan, Pune, Maharashtra 410501',
  '250', '18.7606, 73.8636', '6500',
  '2027-06-30', '2026-12-28', '2028-03-31'
)
ON CONFLICT(company_id) DO UPDATE SET
  legal_name = excluded.legal_name,
  trade_name = excluded.trade_name,
  phone = excluded.phone,
  email = excluded.email,
  gstin = excluded.gstin,
  pan = excluded.pan,
  default_gst_rate = excluded.default_gst_rate,
  bank_name = excluded.bank_name,
  account_number = excluded.account_number,
  ifsc_code = excluded.ifsc_code,
  upi_id = excluded.upi_id,
  plant_name = excluded.plant_name,
  address = excluded.address,
  capacity_tph = excluded.capacity_tph,
  diesel_opening_liters = excluded.diesel_opening_liters,
  crusher_license_expiry = excluded.crusher_license_expiry,
  pollution_cto_expiry = excluded.pollution_cto_expiry,
  mining_lease_expiry = excluded.mining_lease_expiry;

-- Add more vehicles & machines for richer fleet/plant view
INSERT OR IGNORE INTO vehicles (id, company_id, registration_number, vehicle_type, tare_weight_kg, ownership_type)
VALUES
  (3, 1, 'MH12PQ8890', 'TIPPER', 10400, 'OWNED'),
  (4, 1, 'MH14XY4521', 'HYVA', 11800, 'HIRED');

INSERT OR IGNORE INTO machines (id, company_id, code, name, machine_type)
VALUES
  (3, 1, 'VSI-01', 'VSI Sand Maker 200TPH', 'CRUSHER'),
  (4, 1, 'SCR-01', '3-Deck Vibrating Screen', 'SCREEN'),
  (5, 1, 'DG-01', 'Kirloskar 500kVA DG Set', 'DG_SET');

-- Weighbridge Dispatches (last 14 days up to 2026-12-07)
INSERT OR IGNORE INTO weighbridge_dispatches (id, company_id, slip_number, vehicle_number, customer_id, material_id, tare_weight_kg, gross_weight_kg, net_weight_kg, rate_paise, freight_paise, total_amount_paise, status, remarks, created_at) VALUES
  (1, 1, 'WB-D-261125-01', 'TS09UA1234', 1, 1, 9500, 31500, 22000, 65000, 150000, 1580000, 'COMPLETED', 'Site delivery Chakan Phase 2', '2026-11-25 09:15:00'),
  (2, 1, 'WB-D-261126-01', 'TS08UB5678', 3, 3, 11200, 36200, 25000, 75000, 200000, 2075000, 'COMPLETED', 'Pune Metro Pier 14', '2026-11-26 11:20:00'),
  (3, 1, 'WB-D-261127-01', 'MH12PQ8890', 2, 2, 10400, 30400, 20000, 62000, 120000, 1360000, 'COMPLETED', 'RMC Plant Lot B', '2026-11-27 14:10:00'),
  (4, 1, 'WB-D-261128-01', 'MH14XY4521', 4, 1, 11800, 38800, 27000, 65000, 220000, 1975000, 'COMPLETED', 'NH-48 Highway widening', '2026-11-28 10:05:00'),
  (5, 1, 'WB-D-261129-01', 'TS09UA1234', 5, 4, 9500, 29500, 20000, 42000, 100000, 940000, 'COMPLETED', 'Sub-base filling', '2026-11-29 15:40:00'),
  (6, 1, 'WB-D-261130-01', 'TS08UB5678', 3, 1, 11200, 35200, 24000, 65000, 180000, 1740000, 'COMPLETED', 'Metro Viaduct Batch 3', '2026-11-30 12:30:00'),
  (7, 1, 'WB-D-261201-01', 'MH12PQ8890', 1, 3, 10400, 33400, 23000, 75000, 150000, 1875000, 'COMPLETED', 'M-Sand for slab casting', '2026-12-01 09:45:00'),
  (8, 1, 'WB-D-261202-01', 'MH14XY4521', 4, 2, 11800, 37800, 26000, 62000, 210000, 1822000, 'COMPLETED', 'IRB Batching Plant', '2026-12-02 13:15:00'),
  (9, 1, 'WB-D-261203-01', 'TS09UA1234', 2, 1, 9500, 32500, 23000, 65000, 140000, 1635000, 'COMPLETED', 'Tower B foundation', '2026-12-03 10:50:00'),
  (10, 1, 'WB-D-261204-01', 'TS08UB5678', 3, 3, 11200, 37200, 26000, 75000, 200000, 2150000, 'COMPLETED', 'Pune Metro Segment Yard', '2026-12-04 16:05:00'),
  (11, 1, 'WB-D-261205-01', 'MH12PQ8890', 5, 1, 10400, 34400, 24000, 65000, 160000, 1720000, 'COMPLETED', 'Ashoka Ring Road', '2026-12-05 11:25:00'),
  (12, 1, 'WB-D-261206-01', 'MH14XY4521', 1, 2, 11800, 36800, 25000, 62000, 190000, 1740000, 'COMPLETED', 'Apex RMC Plant', '2026-12-06 14:45:00'),
  (13, 1, 'WB-D-261206-02', 'TS09UA1234', 4, 3, 9500, 31500, 22000, 75000, 150000, 1800000, 'COMPLETED', 'Expressway M-Sand', '2026-12-06 17:10:00'),
  (14, 1, 'WB-D-261207-01', 'TS08UB5678', 3, 1, 11200, 36200, 25000, 65000, 180000, 1805000, 'COMPLETED', 'Morning Metro Trip 1', '2026-12-07 08:30:00'),
  (15, 1, 'WB-D-261207-02', 'MH12PQ8890', 1, 3, 10400, 34400, 24000, 75000, 150000, 1950000, 'COMPLETED', 'Morning M-Sand Trip', '2026-12-07 10:15:00'),
  (16, 1, 'WB-D-261207-03', 'MH14XY4521', 2, 2, 11800, 35800, 24000, 62000, 170000, 1658000, 'IN_YARD', 'Loading at Hopper 2', '2026-12-07 11:55:00');

-- Weighbridge Inwards (Raw Boulder)
INSERT OR IGNORE INTO weighbridge_inwards (id, company_id, slip_number, vehicle_number, supplier_id, material_id, tare_weight_kg, gross_weight_kg, net_weight_kg, status, remarks, created_at) VALUES
  (1, 1, 'WB-I-261126-01', 'MH14XY4521', 1, 1, 11800, 41800, 30000, 'COMPLETED', 'Quarry Bench 1 Basalt', '2026-11-26 08:20:00'),
  (2, 1, 'WB-I-261128-01', 'TS09UA1234', 1, 1, 9500, 38500, 29000, 'COMPLETED', 'Quarry Bench 2 Basalt', '2026-11-28 08:40:00'),
  (3, 1, 'WB-I-261130-01', 'TS08UB5678', 1, 1, 11200, 42200, 31000, 'COMPLETED', 'Raw boulder feed', '2026-11-30 09:00:00'),
  (4, 1, 'WB-I-261202-01', 'MH12PQ8890', 1, 1, 10400, 39400, 29000, 'COMPLETED', 'Raw boulder feed', '2026-12-02 09:10:00'),
  (5, 1, 'WB-I-261204-01', 'MH14XY4521', 1, 1, 11800, 43800, 32000, 'COMPLETED', 'Quarry Bench 1', '2026-12-04 08:30:00'),
  (6, 1, 'WB-I-261206-01', 'TS08UB5678', 1, 1, 11200, 41200, 30000, 'COMPLETED', 'Quarry Bench 2', '2026-12-06 08:45:00'),
  (7, 1, 'WB-I-261207-01', 'TS09UA1234', 1, 1, 9500, 39500, 30000, 'COMPLETED', 'Morning boulder trip 1', '2026-12-07 07:45:00'),
  (8, 1, 'WB-I-261207-02', 'MH12PQ8890', 1, 1, 10400, 40400, 30000, 'COMPLETED', 'Morning boulder trip 2', '2026-12-07 09:30:00');

-- Production Shifts (last 7 days)
INSERT OR IGNORE INTO production_shifts (id, company_id, shift_date, shift_name, machine_id, input_mt, output_mt, status, remarks, created_at) VALUES
  (1, 1, '2026-12-01', 'DAY', 1, 145.0, 136.3, 'COMPLETED', 'Smooth crushing run', '2026-12-01 18:00:00'),
  (2, 1, '2026-12-02', 'DAY', 2, 152.0, 142.8, 'COMPLETED', 'High 20mm & M-Sand output', '2026-12-02 18:00:00'),
  (3, 1, '2026-12-03', 'DAY', 1, 138.0, 128.5, 'COMPLETED', 'Minor screen mesh check', '2026-12-03 18:00:00'),
  (4, 1, '2026-12-04', 'DAY', 3, 160.0, 151.2, 'COMPLETED', 'Peak VSI output', '2026-12-04 18:00:00'),
  (5, 1, '2026-12-05', 'DAY', 1, 148.0, 139.0, 'COMPLETED', 'Normal shift', '2026-12-05 18:00:00'),
  (6, 1, '2026-12-06', 'DAY', 2, 155.0, 146.5, 'COMPLETED', 'Double hopper feed', '2026-12-06 18:00:00'),
  (7, 1, '2026-12-07', 'DAY', 1, 110.0, 104.2, 'COMPLETED', 'Morning shift completed', '2026-12-07 12:00:00');

INSERT OR IGNORE INTO production_downtime (id, company_id, downtime_date, machine_id, category, duration_minutes, remarks) VALUES
  (1, 1, '2026-12-03', 4, 'MECHANICAL', 35, 'Vibrating screen wire mesh tightened'),
  (2, 1, '2026-12-05', 1, 'ELECTRICAL', 20, 'MSEDCL feeder voltage trip');

-- Invoices (6 FINALIZED, 2 DRAFT)
INSERT OR IGNORE INTO invoices (id, company_id, invoice_number, customer_id, invoice_date, subtotal_paise, cgst_paise, sgst_paise, igst_paise, total_paise, status, remarks, created_at) VALUES
  (1, 1, 'INV-2627-001', 1, '2026-11-26', 3455000, 86375, 86375, 0, 3627750, 'FINALIZED', 'November Batch 1', '2026-11-26 18:30:00'),
  (2, 1, 'INV-2627-002', 3, '2026-11-30', 3815000, 95375, 95375, 0, 4005750, 'FINALIZED', 'Pune Metro Nov Billing', '2026-11-30 19:00:00'),
  (3, 1, 'INV-2627-003', 4, '2026-12-02', 3797000, 94925, 94925, 0, 3986850, 'FINALIZED', 'IRB NH-48 Supply', '2026-12-02 18:15:00'),
  (4, 1, 'INV-2627-004', 2, '2026-12-03', 2995000, 74875, 74875, 0, 3144750, 'FINALIZED', 'Sri Sai RMC Supply', '2026-12-03 18:45:00'),
  (5, 1, 'INV-2627-005', 3, '2026-12-05', 2150000, 53750, 53750, 0, 2257500, 'FINALIZED', 'Metro Segment Yard', '2026-12-05 17:30:00'),
  (6, 1, 'INV-2627-006', 5, '2026-12-06', 2660000, 66500, 66500, 0, 2793000, 'FINALIZED', 'Ashoka Ring Road', '2026-12-06 18:00:00'),
  (7, 1, 'INV-2627-007', 1, '2026-12-07', 1950000, 48750, 48750, 0, 2047500, 'DRAFT', 'Today M-Sand draft', '2026-12-07 11:00:00');

-- Payments (Receipts from Customers)
INSERT OR IGNORE INTO payments (id, company_id, customer_id, payment_date, amount_paise, mode, reference, remarks, created_at) VALUES
  (1, 1, 1, '2026-11-28', 3000000, 'NEFT', 'UTR2611280041', 'Part payment INV-001', '2026-11-28 14:00:00'),
  (2, 1, 3, '2026-12-01', 4005750, 'RTGS', 'RTGS261201992', 'Full settlement INV-002', '2026-12-01 15:20:00'),
  (3, 1, 4, '2026-12-04', 2500000, 'NEFT', 'UTR261204771', 'On-account IRB', '2026-12-04 12:10:00'),
  (4, 1, 2, '2026-12-05', 2000000, 'UPI', 'UPI261205118', 'Sri Sai Builders receipt', '2026-12-05 16:40:00'),
  (5, 1, 5, '2026-12-06', 1500000, 'CHEQUE', 'CHQ-448291', 'Pending clearing HDFC', '2026-12-06 17:00:00');

-- Supplier Bills & Cashbook Entries
INSERT OR IGNORE INTO supplier_bills (id, company_id, supplier_id, bill_number, bill_date, amount_paise, status) VALUES
  (1, 1, 1, 'DEC-EXP-104', '2026-12-01', 4850000, 'PAID'),
  (2, 1, 2, 'BPCL-9921', '2026-12-03', 18400000, 'PENDING');

INSERT OR IGNORE INTO cashbook_entries (id, company_id, entry_date, entry_type, amount_paise, description, created_at) VALUES
  (1, 1, '2026-12-01', 'RECEIPT', 2500000, 'Counter cash sale - Crusher Dust', '2026-12-01 17:00:00'),
  (2, 1, '2026-12-02', 'EXPENSE', 850000, 'Loader hydraulic hose & oil', '2026-12-02 15:00:00'),
  (3, 1, '2026-12-04', 'EXPENSE', 1200000, 'Site labour & canteen weekly advance', '2026-12-04 18:00:00'),
  (4, 1, '2026-12-06', 'RECEIPT', 1800000, 'Retail aggregate cash sale', '2026-12-06 16:30:00'),
  (5, 1, '2026-12-07', 'EXPENSE', 450000, 'Weighbridge printer & stationery', '2026-12-07 10:30:00');

-- Quotations & Bookings
INSERT OR IGNORE INTO quotations (id, company_id, quote_number, customer_id, quote_date, total_paise, status) VALUES
  (1, 1, 'QT-2627-011', 3, '2026-12-01', 16250000, 'APPROVED'),
  (2, 1, 'QT-2627-012', 4, '2026-12-05', 9750000, 'SENT'),
  (3, 1, 'QT-2627-013', 5, '2026-12-06', 7500000, 'DRAFT');

INSERT OR IGNORE INTO bookings (id, company_id, booking_number, customer_id, material_id, booked_mt, dispatched_mt, status) VALUES
  (1, 1, 'BK-2627-001', 3, 1, 500.0, 145.0, 'OPEN'),
  (2, 1, 'BK-2627-002', 1, 3, 300.0, 92.0, 'OPEN'),
  (3, 1, 'BK-2627-003', 4, 2, 250.0, 68.0, 'OPEN');

-- HR: Employees, Attendance, Advances, Payroll
INSERT OR IGNORE INTO employees (id, company_id, name, phone, role, daily_wage_paise) VALUES
  (1, 1, 'Ramesh Pawar', '9822011221', 'CRUSHER_OPERATOR', 85000),
  (2, 1, 'Ganesh More', '9822011222', 'LOADER_OPERATOR', 80000),
  (3, 1, 'Santosh Kale', '9822011223', 'TIPPER_DRIVER', 75000),
  (4, 1, 'Mahesh Bhosale', '9822011224', 'FITTER_WELDER', 70000),
  (5, 1, 'Dinesh Chavan', '9822011225', 'HELPER', 55000),
  (6, 1, 'Prakash Yadav', '9822011226', 'SECURITY', 50000);

INSERT OR IGNORE INTO attendance (id, company_id, employee_id, attendance_date, status) VALUES
  (1, 1, 1, '2026-12-07', 'PRESENT'),
  (2, 1, 2, '2026-12-07', 'PRESENT'),
  (3, 1, 3, '2026-12-07', 'PRESENT'),
  (4, 1, 4, '2026-12-07', 'PRESENT'),
  (5, 1, 5, '2026-12-07', 'PRESENT'),
  (6, 1, 6, '2026-12-07', 'HALF_DAY');

INSERT OR IGNORE INTO hr_advances (id, company_id, employee_id, advance_date, amount_paise, remarks) VALUES
  (1, 1, 1, '2026-12-02', 300000, 'Family medical advance'),
  (2, 1, 3, '2026-12-05', 200000, 'Festival advance');

INSERT OR IGNORE INTO payroll (id, company_id, employee_id, month, days_worked, gross_paise, advance_deduction_paise, net_paise, status) VALUES
  (1, 1, 1, '2026-11', 26, 2210000, 200000, 2010000, 'PAID'),
  (2, 1, 2, '2026-11', 25, 2000000, 0, 2000000, 'PAID'),
  (3, 1, 3, '2026-11', 24, 1800000, 100000, 1700000, 'APPROVED');

-- Quarry Blasting & Royalty
INSERT OR IGNORE INTO quarry_blasting (id, company_id, blast_date, holes_count, explosive_kg, estimated_mt, remarks) VALUES
  (1, 1, '2026-12-01', 42, 185.5, 1450.0, 'Bench 1 East Face'),
  (2, 1, '2026-12-05', 38, 162.0, 1280.0, 'Bench 2 North Face');

INSERT OR IGNORE INTO royalty_permits (id, company_id, permit_number, material_id, total_mt, used_mt, valid_until) VALUES
  (1, 1, 'ROY-MH-2026-881', 1, 5000.0, 1420.0, '2027-03-31'),
  (2, 1, 'ROY-MH-2026-882', 3, 3000.0, 680.0, '2027-03-31');

INSERT OR IGNORE INTO royalty_passes (id, company_id, permit_id, pass_number, vehicle_number, quantity_mt, issued_at) VALUES
  (1, 1, 1, 'ETP-90124', 'TS08UB5678', 25.0, '2026-12-07 08:30:00'),
  (2, 1, 2, 'ETP-90125', 'MH12PQ8890', 24.0, '2026-12-07 10:15:00');

-- Diesel, Maintenance, Spares, Compliance
INSERT OR IGNORE INTO diesel_purchases (id, company_id, purchase_date, supplier_name, bill_no, liters_added, rate_per_liter, total_amount, payment_mode) VALUES
  (1, 1, '2026-12-01', 'Bharat Petroleum Fleet', 'BP-8841', 2000, 92.5, 185000, 'BANK'),
  (2, 1, '2026-12-05', 'Bharat Petroleum Fleet', 'BP-9012', 1500, 92.8, 139200, 'BANK');

INSERT OR IGNORE INTO fuel_logs (id, company_id, log_date, vehicle_id, machine_id, liters, cost_paise, remarks) VALUES
  (1, 1, '2026-12-02', 1, NULL, 120, 1110000, 'Tipper TS09UA1234'),
  (2, 1, '2026-12-04', NULL, 5, 240, 2220000, 'DG Set 500kVA run'),
  (3, 1, '2026-12-06', 3, NULL, 135, 1252800, 'Tipper MH12PQ8890'),
  (4, 1, '2026-12-07', NULL, 5, 180, 1670400, 'Morning DG Set refill');

INSERT OR IGNORE INTO maintenance_logs (id, company_id, log_date, machine_id, description, cost_paise, status) VALUES
  (1, 1, '2026-12-02', 1, 'Jaw plate torque & grease check', 450000, 'COMPLETED'),
  (2, 1, '2026-12-05', 2, 'Cone mantle oil filter replacement', 1280000, 'COMPLETED');

INSERT OR IGNORE INTO spares (id, company_id, code, name, quantity, unit, min_stock) VALUES
  (1, 1, 'SP-JAW-01', 'Manganese Jaw Plate (Fixed)', 4, 'PCS', 2),
  (2, 1, 'SP-SCR-02', 'Vibrating Screen Wire Mesh 20mm', 2, 'ROLL', 3),
  (3, 1, 'SP-BRG-03', 'SKF Spherical Roller Bearing 22226', 6, 'PCS', 2),
  (4, 1, 'SP-BLT-04', 'V-Belt C-144 Heavy Duty', 3, 'PCS', 5),
  (5, 1, 'SP-OIL-05', 'Hydraulic Oil ISO VG 68 (210L)', 3, 'DRUM', 1);

INSERT OR IGNORE INTO spare_transactions (id, company_id, part_id, txn_type, txn_date, qty, unit_cost, total_cost, machine_id, remarks) VALUES
  (1, 1, 1, 'PURCHASE_IN', '2026-12-01', 2, 18500, 37000, NULL, 'Opening stock topup'),
  (2, 1, 2, 'ISSUE_OUT', '2026-12-03', 1, 9200, 9200, 4, 'Replaced worn 20mm deck');

INSERT OR IGNORE INTO compliance_documents (id, company_id, title, category, expiry_date, renewal_status) VALUES
  (1, 1, 'MPCB Consent to Operate (CTO)', 'POLLUTION', '2026-12-28', 'APPLIED'),
  (2, 1, 'District Mining Lease Permit', 'MINING', '2028-03-31', 'NONE'),
  (3, 1, 'PESO Explosive Magazine License', 'EXPLOSIVE', '2027-09-15', 'NONE'),
  (4, 1, 'Weighbridge Stamping Certificate', 'WEIGHTS', '2027-02-10', 'NONE');

INSERT OR IGNORE INTO notifications (id, company_id, title, message, severity, is_read, created_at) VALUES
  (1, 1, 'MPCB CTO Expiring in 21 Days', 'Consent to Operate expires on 2026-12-28 (Renewal Applied).', 'warning', 0, '2026-12-07 08:00:00'),
  (2, 1, 'Low Spare Stock: Screen Mesh & V-Belt', '2 spare items are below minimum reorder level.', 'warning', 0, '2026-12-07 09:00:00'),
  (3, 1, 'Pending Cheque Clearing (₹15,000)', 'Ashoka Buildcon CHQ-448291 awaiting bank realization.', 'info', 0, '2026-12-06 17:05:00');

INSERT OR IGNORE INTO approval_requests (id, company_id, request_type, module_name, reference_no, requested_amount, reason, requested_by_name, status, created_at) VALUES
  (1, 1, 'RATE_OVERRIDE', 'operations', 'WB-D-261207-02', 720, 'Special M-Sand rate for Apex bulk order', 'Rajesh Patil (Plant Manager)', 'PENDING', '2026-12-07 10:20:00'),
  (2, 1, 'CREDIT_LIMIT', 'invoicing', 'INV-2627-007', 20475, 'Allow dispatch beyond ₹2L credit limit for Apex Infra', 'Priya Kulkarni (Accountant)', 'PENDING', '2026-12-07 11:05:00'),
  (3, 1, 'SPARE_PURCHASE', 'spares', 'PO-SP-109', 28500, 'Urgent reorder of 20mm Screen Mesh & V-Belts', 'Vikram Shinde (Storekeeper)', 'PENDING', '2026-12-07 09:15:00');

INSERT OR IGNORE INTO audit_logs (id, company_id, user_name, role_name, module_name, action_type, summary, created_at) VALUES
  (1, 1, 'Suresh Jadhav (Weighbridge)', 'Weighbridge Operator', 'weighbridge', 'CREATE', 'Created dispatch slip WB-D-261207-01 (25.000 MT)', '2026-12-07 08:30:00'),
  (2, 1, 'Priya Kulkarni (Accountant)', 'Accountant', 'invoicing', 'APPROVE', 'Finalized GST Invoice INV-2627-006 (₹27,930)', '2026-12-06 18:00:00'),
  (3, 1, 'Rajesh Patil (Plant Manager)', 'Plant Manager', 'production', 'CREATE', 'Recorded DAY shift production 104.20 MT', '2026-12-07 12:00:00'),
  (4, 1, 'Vikram Shinde (Storekeeper)', 'Storekeeper', 'diesel_spares', 'CREATE', 'Issued 180 L diesel to Kirloskar 500kVA DG Set', '2026-12-07 09:45:00');
