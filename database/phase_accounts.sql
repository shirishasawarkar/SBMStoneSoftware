-- SBM Stone Crusher ERP - Accounts, Customer Advances, Daily Cashbook & Free WhatsApp Reminders
-- Incremental migration for sbm_crusher_db (does NOT modify or wipe existing Phase 1 / Phase 2 tables)

USE `sbm_crusher_db`;

-- Ensure customers table exists for FK references (non-destructive if Phase 2 already created it)
CREATE TABLE IF NOT EXISTS `customers` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `plant_id` BIGINT UNSIGNED NOT NULL,
  `customer_name` VARCHAR(191) NOT NULL,
  `contact_person` VARCHAR(120) DEFAULT NULL,
  `mobile` VARCHAR(20) NOT NULL,
  `whatsapp_number` VARCHAR(20) DEFAULT NULL,
  `gstin` VARCHAR(15) DEFAULT NULL,
  `billing_address` TEXT DEFAULT NULL,
  `credit_limit` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `credit_days` INT NOT NULL DEFAULT 15,
  `opening_balance` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_customers_plant_active` (`plant_id`, `is_active`),
  CONSTRAINT `fk_customers_plant` FOREIGN KEY (`plant_id`) REFERENCES `plants` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 1. Unified Customer Ledger / Khata
CREATE TABLE IF NOT EXISTS `account_transactions` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `plant_id` BIGINT UNSIGNED NOT NULL,
  `customer_id` BIGINT UNSIGNED NOT NULL,
  `txn_date` DATE NOT NULL,
  `txn_type` ENUM(
    'OPENING',
    'BILL_SALE',
    'PAYMENT_RECEIPT',
    'ADVANCE_RECEIVED',
    'ADVANCE_REFUND',
    'CREDIT_NOTE',
    'DEBIT_NOTE'
  ) NOT NULL,
  `voucher_no` VARCHAR(30) NOT NULL,
  `ref_no` VARCHAR(60) DEFAULT NULL,
  `debit_amount` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `credit_amount` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `payment_mode` ENUM('NA', 'CASH', 'UPI', 'BANK_TRANSFER', 'CHEQUE') NOT NULL DEFAULT 'NA',
  `cheque_no` VARCHAR(40) DEFAULT NULL,
  `cheque_date` DATE DEFAULT NULL,
  `cheque_status` ENUM('NA', 'PENDING', 'CLEARED', 'BOUNCED') NOT NULL DEFAULT 'NA',
  `bank_ref` VARCHAR(80) DEFAULT NULL,
  `remarks` VARCHAR(255) DEFAULT NULL,
  `is_cancelled` TINYINT(1) NOT NULL DEFAULT 0,
  `created_by` BIGINT UNSIGNED NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_acct_txn_plant_voucher` (`plant_id`, `voucher_no`),
  KEY `idx_acct_txn_plant_cust_date` (`plant_id`, `customer_id`, `txn_date`),
  KEY `idx_acct_txn_cheque_status` (`plant_id`, `cheque_status`),
  KEY `idx_acct_txn_date` (`plant_id`, `txn_date`),
  CONSTRAINT `fk_acct_txn_plant` FOREIGN KEY (`plant_id`) REFERENCES `plants` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_acct_txn_customer` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_acct_txn_user` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Daily Site Cashbook / Petty Cash Expenses
CREATE TABLE IF NOT EXISTS `daily_expenses` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `plant_id` BIGINT UNSIGNED NOT NULL,
  `expense_date` DATE NOT NULL,
  `category` ENUM(
    'DIESEL_CASH',
    'DRIVER_BHATTA',
    'PLANT_REPAIR',
    'FOOD_TEA',
    'OFFICE',
    'LABOUR_ADVANCE',
    'OTHER'
  ) NOT NULL,
  `paid_to` VARCHAR(100) NOT NULL,
  `amount` DECIMAL(12,2) NOT NULL,
  `payment_mode` ENUM('CASH', 'UPI', 'BANK_TRANSFER') NOT NULL DEFAULT 'CASH',
  `remarks` VARCHAR(255) DEFAULT NULL,
  `created_by` BIGINT UNSIGNED NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_daily_expenses_plant_date` (`plant_id`, `expense_date`),
  CONSTRAINT `fk_daily_expenses_plant` FOREIGN KEY (`plant_id`) REFERENCES `plants` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_daily_expenses_user` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. Free WhatsApp Reminder & Promise-to-Pay Logs
CREATE TABLE IF NOT EXISTS `whatsapp_reminder_logs` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `plant_id` BIGINT UNSIGNED NOT NULL,
  `customer_id` BIGINT UNSIGNED NOT NULL,
  `whatsapp_number` VARCHAR(20) NOT NULL,
  `message_type` ENUM('DUE_REMINDER', 'ADVANCE_STATEMENT', 'PAYMENT_RECEIPT', 'LEDGER_SUMMARY') NOT NULL,
  `balance_snapshot` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `message_text` TEXT NOT NULL,
  `status` ENUM('OPENED_WA', 'SENT_CONFIRMED') NOT NULL DEFAULT 'OPENED_WA',
  `promised_date` DATE DEFAULT NULL,
  `promised_amount` DECIMAL(12,2) DEFAULT NULL,
  `followup_notes` VARCHAR(255) DEFAULT NULL,
  `sent_by` BIGINT UNSIGNED NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_wa_logs_plant_cust_created` (`plant_id`, `customer_id`, `created_at`),
  KEY `idx_wa_logs_promised_date` (`plant_id`, `promised_date`),
  CONSTRAINT `fk_wa_logs_plant` FOREIGN KEY (`plant_id`) REFERENCES `plants` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_wa_logs_customer` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_wa_logs_user` FOREIGN KEY (`sent_by`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Idempotent demo seed for Plant 1 if no customers exist yet
INSERT INTO `customers` (`id`, `plant_id`, `customer_name`, `contact_person`, `mobile`, `whatsapp_number`, `gstin`, `billing_address`, `credit_limit`, `credit_days`, `is_active`)
SELECT * FROM (
  SELECT 1 AS id, 1 AS plant_id, 'L&T Infra Highways Ltd' AS customer_name, 'Vikram Joshi' AS contact_person, '9849100201' AS mobile, '9849100201' AS whatsapp_number, '27AAACL0140P1Z8' AS gstin, 'NH-48 Expressway Package II, Pune' AS billing_address, 500000.00 AS credit_limit, 30 AS credit_days, 1 AS is_active
  UNION ALL
  SELECT 2, 1, 'Deccan ReadyMix Concrete Pvt Ltd', 'Sandeep Kulkarni', '9849200302', '9849200302', '27AABCD8821K1Z2', 'Chakan MIDC Phase II, Pune', 300000.00, 15, 1
  UNION ALL
  SELECT 3, 1, 'Sri Sai Builders & Infra', 'Mahesh Deshpande', '9849300403', '9849300403', '27AABCS4412M1Z9', 'Talegaon Dabhade, Pune', 200000.00, 15, 1
) AS tmp
WHERE NOT EXISTS (SELECT 1 FROM `customers` WHERE `plant_id` = 1 LIMIT 1);

INSERT IGNORE INTO `account_transactions`
  (`id`, `plant_id`, `customer_id`, `txn_date`, `txn_type`, `voucher_no`, `ref_no`, `debit_amount`, `credit_amount`, `payment_mode`, `cheque_no`, `cheque_date`, `cheque_status`, `bank_ref`, `remarks`, `is_cancelled`, `created_by`)
VALUES
  (1, 1, 1, DATE_SUB(CURDATE(), INTERVAL 42 DAY), 'OPENING', 'OPN-26-001', 'FY26-OB', 85000.00, 0.00, 'NA', NULL, NULL, 'NA', NULL, 'Opening receivable balance', 0, 1),
  (2, 1, 1, DATE_SUB(CURDATE(), INTERVAL 18 DAY), 'BILL_SALE', 'INV-26-101', 'DC-26-041', 142500.00, 0.00, 'NA', NULL, NULL, 'NA', NULL, '20mm Aggregate 190 MT supply', 0, 1),
  (3, 1, 1, DATE_SUB(CURDATE(), INTERVAL 8 DAY), 'PAYMENT_RECEIPT', 'RCP-26-001', 'UTR-LNT-88421', 0.00, 100000.00, 'BANK_TRANSFER', NULL, NULL, 'NA', 'UTR884210091', 'Part payment via NEFT', 0, 1),
  (4, 1, 1, DATE_SUB(CURDATE(), INTERVAL 2 DAY), 'PAYMENT_RECEIPT', 'RCP-26-002', 'CHQ-441902', 0.00, 45000.00, 'CHEQUE', '441902', DATE_ADD(CURDATE(), INTERVAL 3 DAY), 'PENDING', 'HDFC Clearing', 'Cheque under clearing (excluded from cleared due)', 0, 1),
  (5, 1, 2, DATE_SUB(CURDATE(), INTERVAL 10 DAY), 'ADVANCE_RECEIVED', 'RCP-26-003', 'UPI-RMC-1102', 0.00, 150000.00, 'UPI', NULL, NULL, 'NA', 'UPI409112883', 'Advance deposit for M-Sand booking', 0, 1),
  (6, 1, 2, DATE_SUB(CURDATE(), INTERVAL 4 DAY), 'BILL_SALE', 'INV-26-102', 'DC-26-048', 64000.00, 0.00, 'NA', NULL, NULL, 'NA', NULL, 'M-Sand 65 MT supplied against advance', 0, 1),
  (7, 1, 3, DATE_SUB(CURDATE(), INTERVAL 25 DAY), 'BILL_SALE', 'INV-26-103', 'DC-26-052', 78500.00, 0.00, 'NA', NULL, NULL, 'NA', NULL, '12mm & Crusher Dust supply', 0, 1),
  (8, 1, 3, CURDATE(), 'PAYMENT_RECEIPT', 'RCP-26-004', 'CASH-001', 0.00, 20000.00, 'CASH', NULL, NULL, 'NA', NULL, 'Cash received at weighbridge counter', 0, 1);

INSERT IGNORE INTO `daily_expenses`
  (`id`, `plant_id`, `expense_date`, `category`, `paid_to`, `amount`, `payment_mode`, `remarks`, `created_by`)
VALUES
  (1, 1, CURDATE(), 'DIESEL_CASH', 'HPCL Highway Pump', 4500.00, 'CASH', 'DG Set & Loader emergency diesel', 1),
  (2, 1, CURDATE(), 'DRIVER_BHATTA', 'Ramesh & Raju (Tipper Drivers)', 1200.00, 'CASH', 'Daily trip bhatta', 1),
  (3, 1, CURDATE(), 'FOOD_TEA', 'Site Canteen', 480.00, 'CASH', 'Quarry & weighbridge staff tea/snacks', 1);

INSERT IGNORE INTO `whatsapp_reminder_logs`
  (`id`, `plant_id`, `customer_id`, `whatsapp_number`, `message_type`, `balance_snapshot`, `message_text`, `status`, `promised_date`, `promised_amount`, `followup_notes`, `sent_by`)
VALUES
  (1, 1, 3, '919849300403', 'DUE_REMINDER', 78500.00, 'Payment reminder for Rs. 78,500.00', 'SENT_CONFIRMED', DATE_SUB(CURDATE(), INTERVAL 2 DAY), 58500.00, 'Promised balance settlement', 1);
