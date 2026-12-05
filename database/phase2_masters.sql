-- SBM Stone Crusher ERP - Phase 2 Core Master Data, Photo Uploads & Site-Wise Rate Cards
-- Safe incremental migration for sbm_crusher_db (non-destructive)

USE `sbm_crusher_db`;

-- 1. Customers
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
  `balance_type` ENUM('RECEIVABLE', 'ADVANCE') NOT NULL DEFAULT 'RECEIVABLE',
  `photo_path` VARCHAR(255) DEFAULT NULL,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_customers_plant_active` (`plant_id`, `is_active`),
  CONSTRAINT `fk_customers_plant` FOREIGN KEY (`plant_id`) REFERENCES `plants` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE `customers`
  ADD COLUMN IF NOT EXISTS `balance_type` ENUM('RECEIVABLE', 'ADVANCE') NOT NULL DEFAULT 'RECEIVABLE' AFTER `opening_balance`,
  ADD COLUMN IF NOT EXISTS `photo_path` VARCHAR(255) DEFAULT NULL;

-- 2. Customer Delivery Sites
CREATE TABLE IF NOT EXISTS `customer_sites` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `customer_id` BIGINT UNSIGNED NOT NULL,
  `site_name` VARCHAR(150) NOT NULL,
  `site_address` TEXT DEFAULT NULL,
  `distance_km` DECIMAL(8,2) NOT NULL DEFAULT 0.00,
  `contact_name` VARCHAR(120) DEFAULT NULL,
  `contact_mobile` VARCHAR(20) DEFAULT NULL,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_customer_sites_cust` (`customer_id`, `is_active`),
  CONSTRAINT `fk_customer_sites_customer` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. Suppliers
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
  `payment_terms` VARCHAR(50) DEFAULT '15 Days',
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

-- 4. Vehicles
CREATE TABLE IF NOT EXISTS `vehicles` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `plant_id` BIGINT UNSIGNED NOT NULL,
  `registration_no` VARCHAR(30) NOT NULL,
  `vehicle_type` ENUM('Tipper', 'Hyva', 'Tractor', 'Taurus', 'Trailer', 'Other') NOT NULL DEFAULT 'Tipper',
  `ownership_type` ENUM('Owned', 'Hired', 'Customer') NOT NULL DEFAULT 'Owned',
  `owner_party_id` BIGINT UNSIGNED DEFAULT NULL,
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
  CONSTRAINT `fk_vehicles_plant` FOREIGN KEY (`plant_id`) REFERENCES `plants` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE `vehicles`
  ADD COLUMN IF NOT EXISTS `owner_party_id` BIGINT UNSIGNED DEFAULT NULL AFTER `ownership_type`,
  ADD COLUMN IF NOT EXISTS `photo_path` VARCHAR(255) DEFAULT NULL;

-- 5. Site-Wise Rate Cards
CREATE TABLE IF NOT EXISTS `rate_cards` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `plant_id` BIGINT UNSIGNED NOT NULL,
  `customer_id` BIGINT UNSIGNED NOT NULL,
  `site_id` BIGINT UNSIGNED DEFAULT NULL,
  `material_id` BIGINT UNSIGNED NOT NULL,
  `billing_unit` ENUM('MT', 'CFT', 'BRASS') NOT NULL DEFAULT 'MT',
  `material_rate` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `transport_rate` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `royalty_rate` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `effective_from` DATE NOT NULL,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_rate_cards_lookup` (`plant_id`, `customer_id`, `site_id`, `material_id`, `is_active`),
  CONSTRAINT `fk_rate_cards_plant` FOREIGN KEY (`plant_id`) REFERENCES `plants` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_rate_cards_customer` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_rate_cards_material` FOREIGN KEY (`material_id`) REFERENCES `materials` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Seed sample delivery sites if customer_sites is empty
INSERT INTO `customer_sites` (`customer_id`, `site_name`, `site_address`, `distance_km`, `contact_name`, `contact_mobile`, `is_active`)
SELECT * FROM (
  SELECT 1 AS customer_id, 'NH-48 Package II (Talegaon)' AS site_name, 'Km 42, NH-48 Expressway' AS site_address, 14.50 AS distance_km, 'Suresh Rao' AS contact_name, '9849100299' AS contact_mobile, 1 AS is_active
  UNION ALL
  SELECT 1, 'Chakan Flyover Pier 12', 'Chakan Phata, Pune', 22.00, 'Anand Patil', '9849100288', 1
  UNION ALL
  SELECT 2, 'Chakan RMC Batching Unit', 'MIDC Phase II, Plot 18', 18.00, 'Sandeep Kulkarni', '9849200302', 1
) AS tmp
WHERE NOT EXISTS (SELECT 1 FROM `customer_sites` LIMIT 1)
  AND EXISTS (SELECT 1 FROM `customers` WHERE `id` IN (1, 2));

-- Seed sample rate cards for Plant 1 if rate_cards is empty
INSERT INTO `rate_cards` (`plant_id`, `customer_id`, `site_id`, `material_id`, `billing_unit`, `material_rate`, `transport_rate`, `royalty_rate`, `effective_from`, `is_active`)
SELECT 1, 1, NULL, m.id, 'MT',
       CASE WHEN m.material_name LIKE '%20mm%' THEN 680.00 WHEN m.material_name LIKE '%12mm%' THEN 710.00 ELSE 550.00 END,
       120.00, 45.00, CURDATE(), 1
FROM `materials` m
WHERE m.plant_id = 1 AND m.category = 'FINISHED' AND m.is_active = 1
  AND NOT EXISTS (SELECT 1 FROM `rate_cards` WHERE `plant_id` = 1 LIMIT 1)
  AND EXISTS (SELECT 1 FROM `customers` WHERE `id` = 1)
LIMIT 3;

-- Ensure 'masters' module permissions exist in role_permissions
INSERT IGNORE INTO `role_permissions` (`role_id`, `module_name`, `can_view`, `can_create`, `can_edit`, `can_delete`, `can_approve`)
SELECT r.id, 'masters',
       1,
       CASE WHEN r.id IN (1, 2, 4) THEN 1 ELSE 0 END,
       CASE WHEN r.id IN (1, 2, 4) THEN 1 ELSE 0 END,
       CASE WHEN r.id = 1 THEN 1 ELSE 0 END,
       CASE WHEN r.id IN (1, 2) THEN 1 ELSE 0 END
FROM `roles` r
WHERE NOT EXISTS (
  SELECT 1 FROM `role_permissions` rp WHERE rp.role_id = r.id AND rp.module_name = 'masters'
);
