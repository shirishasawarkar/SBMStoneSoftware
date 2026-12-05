-- SBM Stone Crusher ERP - Phase 2 Photos & Guided Master Onboarding Schema Update
-- Safe incremental migration for sbm_crusher_db (non-destructive)

USE `sbm_crusher_db`;

-- 1. Customers table & photo/wizard columns
CREATE TABLE IF NOT EXISTS `customers` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `plant_id` BIGINT UNSIGNED NOT NULL,
  `customer_name` VARCHAR(191) NOT NULL,
  `contact_person` VARCHAR(120) DEFAULT NULL,
  `mobile` VARCHAR(20) NOT NULL,
  `whatsapp_number` VARCHAR(20) DEFAULT NULL,
  `whatsapp_opt_in` TINYINT(1) NOT NULL DEFAULT 1,
  `email` VARCHAR(191) DEFAULT NULL,
  `gstin` VARCHAR(15) DEFAULT NULL,
  `pan` VARCHAR(10) DEFAULT NULL,
  `billing_address` TEXT DEFAULT NULL,
  `credit_limit` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `credit_days` INT NOT NULL DEFAULT 15,
  `payment_terms` VARCHAR(50) NOT NULL DEFAULT '15 Days',
  `opening_balance` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `photo_path` VARCHAR(255) DEFAULT NULL,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_customers_plant_active` (`plant_id`, `is_active`),
  CONSTRAINT `fk_customers_plant` FOREIGN KEY (`plant_id`) REFERENCES `plants` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE `customers`
  ADD COLUMN IF NOT EXISTS `whatsapp_opt_in` TINYINT(1) NOT NULL DEFAULT 1 AFTER `whatsapp_number`,
  ADD COLUMN IF NOT EXISTS `email` VARCHAR(191) DEFAULT NULL AFTER `whatsapp_opt_in`,
  ADD COLUMN IF NOT EXISTS `pan` VARCHAR(10) DEFAULT NULL AFTER `gstin`,
  ADD COLUMN IF NOT EXISTS `payment_terms` VARCHAR(50) NOT NULL DEFAULT '15 Days' AFTER `credit_days`,
  ADD COLUMN IF NOT EXISTS `photo_path` VARCHAR(255) DEFAULT NULL AFTER `opening_balance`;

CREATE TABLE IF NOT EXISTS `customer_delivery_sites` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `customer_id` BIGINT UNSIGNED NOT NULL,
  `site_name` VARCHAR(150) NOT NULL,
  `address` TEXT DEFAULT NULL,
  `distance_km` DECIMAL(8,2) DEFAULT NULL,
  `site_contact` VARCHAR(120) DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_cds_customer` (`customer_id`),
  CONSTRAINT `fk_cds_customer` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Vehicles table & photo column
CREATE TABLE IF NOT EXISTS `vehicles` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `plant_id` BIGINT UNSIGNED NOT NULL,
  `registration_no` VARCHAR(30) NOT NULL,
  `vehicle_type` ENUM('Tipper', 'Hyva', 'Tractor', 'Taurus', 'Trailer', 'Other') NOT NULL DEFAULT 'Tipper',
  `ownership_type` ENUM('Owned', 'Hired', 'Customer') NOT NULL DEFAULT 'Owned',
  `linked_customer_id` BIGINT UNSIGNED DEFAULT NULL,
  `transporter_name` VARCHAR(150) DEFAULT NULL,
  `tare_weight_mt` DECIMAL(10,3) NOT NULL DEFAULT 0.000,
  `load_capacity_mt` DECIMAL(10,3) NOT NULL DEFAULT 0.000,
  `driver_name` VARCHAR(120) DEFAULT NULL,
  `driver_mobile` VARCHAR(20) DEFAULT NULL,
  `rc_expiry` DATE DEFAULT NULL,
  `insurance_expiry` DATE DEFAULT NULL,
  `fitness_expiry` DATE DEFAULT NULL,
  `permit_expiry` DATE DEFAULT NULL,
  `photo_path` VARCHAR(255) DEFAULT NULL,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_vehicles_plant_reg` (`plant_id`, `registration_no`),
  KEY `idx_vehicles_plant_active` (`plant_id`, `is_active`),
  CONSTRAINT `fk_vehicles_plant` FOREIGN KEY (`plant_id`) REFERENCES `plants` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_vehicles_customer` FOREIGN KEY (`linked_customer_id`) REFERENCES `customers` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE `vehicles`
  ADD COLUMN IF NOT EXISTS `photo_path` VARCHAR(255) DEFAULT NULL;

-- 3. Suppliers table & photo column
CREATE TABLE IF NOT EXISTS `suppliers` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `plant_id` BIGINT UNSIGNED NOT NULL,
  `supplier_name` VARCHAR(191) NOT NULL,
  `category` ENUM('Boulder / Quarry', 'Diesel', 'Spare Parts', 'Transporter', 'Other') NOT NULL DEFAULT 'Other',
  `contact_person` VARCHAR(120) DEFAULT NULL,
  `mobile` VARCHAR(20) NOT NULL,
  `email` VARCHAR(191) DEFAULT NULL,
  `gstin` VARCHAR(15) DEFAULT NULL,
  `address` TEXT DEFAULT NULL,
  `opening_balance` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `payment_terms` VARCHAR(50) NOT NULL DEFAULT '15 Days',
  `remarks` VARCHAR(255) DEFAULT NULL,
  `photo_path` VARCHAR(255) DEFAULT NULL,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_suppliers_plant_active` (`plant_id`, `is_active`),
  CONSTRAINT `fk_suppliers_plant` FOREIGN KEY (`plant_id`) REFERENCES `plants` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE `suppliers`
  ADD COLUMN IF NOT EXISTS `photo_path` VARCHAR(255) DEFAULT NULL;

-- Seed sample vehicles and suppliers for Plant 1 if empty
INSERT INTO `vehicles` (`plant_id`, `registration_no`, `vehicle_type`, `ownership_type`, `tare_weight_mt`, `load_capacity_mt`, `driver_name`, `driver_mobile`, `insurance_expiry`, `fitness_expiry`, `is_active`)
SELECT * FROM (
  SELECT 1 AS plant_id, 'MH12UC4512' AS registration_no, 'Tipper' AS vehicle_type, 'Owned' AS ownership_type, 10.200 AS tare_weight_mt, 28.000 AS load_capacity_mt, 'Ramesh Goud' AS driver_name, '9848112201' AS driver_mobile, DATE_ADD(CURDATE(), INTERVAL 22 DAY) AS insurance_expiry, DATE_ADD(CURDATE(), INTERVAL 180 DAY) AS fitness_expiry, 1 AS is_active
  UNION ALL
  SELECT 1, 'MH14TA9910', 'Hyva', 'Customer', 11.400, 32.000, 'Venkatesh Yadav', '9848112202', DATE_ADD(CURDATE(), INTERVAL 120 DAY), DATE_ADD(CURDATE(), INTERVAL 90 DAY), 1
) AS tmp
WHERE NOT EXISTS (SELECT 1 FROM `vehicles` WHERE `plant_id` = 1 LIMIT 1);

INSERT INTO `suppliers` (`plant_id`, `supplier_name`, `category`, `contact_person`, `mobile`, `gstin`, `address`, `opening_balance`, `payment_terms`, `is_active`)
SELECT * FROM (
  SELECT 1 AS plant_id, 'Bhongir HPCL Diesel & Lubes' AS supplier_name, 'Diesel' AS category, 'Anil Kulkarni' AS contact_person, '9849500501' AS mobile, '27AABCH9920L1Z4' AS gstin, 'NH-48 Bypass, Talegaon' AS address, 24500.00 AS opening_balance, '15 Days' AS payment_terms, 1 AS is_active
  UNION ALL
  SELECT 1, 'Metso & Sandvik Crusher Spares', 'Spare Parts', 'Prakash Nair', '9849600602', '27AABCM7711P1Z1', 'Bhosari MIDC, Pune', 0.00, '30 Days', 1
) AS tmp
WHERE NOT EXISTS (SELECT 1 FROM `suppliers` WHERE `plant_id` = 1 LIMIT 1);
