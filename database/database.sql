-- SBM Stone Crusher ERP - Phase 1 Database Schema & Seed Data
-- Target: MariaDB 10.4+ / MySQL 8.0+ (XAMPP Local-First)

CREATE DATABASE IF NOT EXISTS `sbm_crusher_db`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `sbm_crusher_db`;

SET FOREIGN_KEY_CHECKS = 0;

-- 1. Businesses
DROP TABLE IF EXISTS `users`;
DROP TABLE IF EXISTS `role_permissions`;
DROP TABLE IF EXISTS `roles`;
DROP TABLE IF EXISTS `weighbridge_settings`;
DROP TABLE IF EXISTS `materials`;
DROP TABLE IF EXISTS `document_series`;
DROP TABLE IF EXISTS `plant_machines`;
DROP TABLE IF EXISTS `plants`;
DROP TABLE IF EXISTS `businesses`;

CREATE TABLE `businesses` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `legal_name` VARCHAR(191) NOT NULL,
  `trade_name` VARCHAR(191) DEFAULT NULL,
  `logo_path` VARCHAR(255) DEFAULT NULL,
  `gstin` VARCHAR(15) DEFAULT NULL,
  `pan` VARCHAR(10) DEFAULT NULL,
  `state_code` VARCHAR(2) DEFAULT NULL,
  `phone` VARCHAR(20) NOT NULL,
  `email` VARCHAR(191) DEFAULT NULL,
  `financial_year` VARCHAR(20) NOT NULL DEFAULT '2026-27',
  `default_gst_rate` DECIMAL(5,2) NOT NULL DEFAULT 5.00,
  `default_payment_terms` VARCHAR(100) NOT NULL DEFAULT 'Net 15 Days',
  `bank_name` VARCHAR(150) DEFAULT NULL,
  `account_number` VARCHAR(50) DEFAULT NULL,
  `ifsc_code` VARCHAR(20) DEFAULT NULL,
  `upi_id` VARCHAR(100) DEFAULT NULL,
  `onboarding_step` INT NOT NULL DEFAULT 1,
  `onboarding_completed` TINYINT(1) NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_businesses_gstin` (`gstin`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Plants
CREATE TABLE `plants` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `business_id` BIGINT UNSIGNED NOT NULL,
  `plant_name` VARCHAR(191) NOT NULL,
  `address` TEXT DEFAULT NULL,
  `gps_pin` VARCHAR(100) DEFAULT NULL,
  `capacity_tph` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `crusher_license_expiry` DATE DEFAULT NULL,
  `pollution_cto_expiry` DATE DEFAULT NULL,
  `mining_lease_expiry` DATE DEFAULT NULL,
  `diesel_opening_liters` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_plants_business_id` (`business_id`),
  CONSTRAINT `fk_plants_business` FOREIGN KEY (`business_id`) REFERENCES `businesses` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. Plant Machines
CREATE TABLE `plant_machines` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `plant_id` BIGINT UNSIGNED NOT NULL,
  `machine_name` VARCHAR(150) NOT NULL,
  `machine_type` ENUM('Jaw Crusher', 'Cone Crusher', 'VSI', 'Vibrating Screen', 'DG Set', 'Weighbridge', 'Other') NOT NULL DEFAULT 'Other',
  `status` ENUM('ACTIVE', 'MAINTENANCE', 'INACTIVE') NOT NULL DEFAULT 'ACTIVE',
  PRIMARY KEY (`id`),
  KEY `idx_plant_machines_plant_id` (`plant_id`),
  CONSTRAINT `fk_plant_machines_plant` FOREIGN KEY (`plant_id`) REFERENCES `plants` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. Document Series
CREATE TABLE `document_series` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `plant_id` BIGINT UNSIGNED NOT NULL,
  `doc_type` ENUM('DC', 'GST_INVOICE', 'INWARD_SLIP', 'RECEIPT') NOT NULL,
  `prefix` VARCHAR(30) NOT NULL,
  `starting_number` INT UNSIGNED NOT NULL DEFAULT 1,
  `current_number` INT UNSIGNED NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_doc_series_plant_type` (`plant_id`, `doc_type`),
  CONSTRAINT `fk_doc_series_plant` FOREIGN KEY (`plant_id`) REFERENCES `plants` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5. Materials
CREATE TABLE `materials` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `plant_id` BIGINT UNSIGNED NOT NULL,
  `material_name` VARCHAR(150) NOT NULL,
  `category` ENUM('RAW', 'FINISHED') NOT NULL DEFAULT 'FINISHED',
  `hsn_code` VARCHAR(20) NOT NULL DEFAULT '2517',
  `gst_rate` DECIMAL(5,2) NOT NULL DEFAULT 5.00,
  `primary_unit` ENUM('MT', 'CFT', 'BRASS') NOT NULL DEFAULT 'MT',
  `conversion_factor` DECIMAL(10,4) NOT NULL DEFAULT 1.0000,
  `opening_stock` DECIMAL(12,3) NOT NULL DEFAULT 0.000,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_materials_plant_name` (`plant_id`, `material_name`),
  CONSTRAINT `fk_materials_plant` FOREIGN KEY (`plant_id`) REFERENCES `plants` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 6. Weighbridge Settings
CREATE TABLE `weighbridge_settings` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `plant_id` BIGINT UNSIGNED NOT NULL,
  `com_port` VARCHAR(30) NOT NULL DEFAULT 'COM3',
  `baud_rate` INT UNSIGNED NOT NULL DEFAULT 9600,
  `camera_ip_url` VARCHAR(255) DEFAULT NULL,
  `printer_format` ENUM('80mm_Thermal', 'A5', 'A4') NOT NULL DEFAULT '80mm_Thermal',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_weighbridge_plant` (`plant_id`),
  CONSTRAINT `fk_weighbridge_plant` FOREIGN KEY (`plant_id`) REFERENCES `plants` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 7. Roles
CREATE TABLE `roles` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `role_name` VARCHAR(100) NOT NULL,
  `description` VARCHAR(255) DEFAULT NULL,
  `is_system_role` TINYINT(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_roles_name` (`role_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 8. Role Permissions
CREATE TABLE `role_permissions` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `role_id` BIGINT UNSIGNED NOT NULL,
  `module_name` ENUM('weighbridge', 'dispatch', 'production', 'inventory', 'invoicing', 'accounts', 'diesel_spares', 'reports', 'settings') NOT NULL,
  `can_view` TINYINT(1) NOT NULL DEFAULT 0,
  `can_create` TINYINT(1) NOT NULL DEFAULT 0,
  `can_edit` TINYINT(1) NOT NULL DEFAULT 0,
  `can_delete` TINYINT(1) NOT NULL DEFAULT 0,
  `can_approve` TINYINT(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_role_module` (`role_id`, `module_name`),
  CONSTRAINT `fk_role_permissions_role` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 9. Users
CREATE TABLE `users` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `business_id` BIGINT UNSIGNED NOT NULL,
  `plant_id` BIGINT UNSIGNED DEFAULT NULL,
  `role_id` BIGINT UNSIGNED NOT NULL,
  `full_name` VARCHAR(150) NOT NULL,
  `mobile` VARCHAR(20) NOT NULL,
  `email` VARCHAR(191) DEFAULT NULL,
  `password_hash` VARCHAR(255) NOT NULL,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_users_mobile` (`mobile`),
  KEY `idx_users_business_id` (`business_id`),
  KEY `idx_users_plant_id` (`plant_id`),
  KEY `idx_users_role_id` (`role_id`),
  CONSTRAINT `fk_users_business` FOREIGN KEY (`business_id`) REFERENCES `businesses` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_users_plant` FOREIGN KEY (`plant_id`) REFERENCES `plants` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_users_role` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;

-- ============================================================================
-- Seed Data: System Roles & Realistic Default Permissions
-- ============================================================================

INSERT INTO `roles` (`id`, `role_name`, `description`, `is_system_role`) VALUES
  (1, 'Super Admin (Owner)', 'Full unrestricted access across all modules, settings, and approvals.', 1),
  (2, 'Plant Manager', 'Manages daily crushing operations, weighbridge, dispatch, inventory, and diesel/spares.', 1),
  (3, 'Weighbridge Operator', 'Operates weighbridge and creates dispatch/inward slips without edit, delete, or approval rights.', 1),
  (4, 'Accountant', 'Manages GST invoicing, customer accounts, receipts, and financial reports.', 1),
  (5, 'Storekeeper', 'Manages raw/finished inventory, diesel, and spare parts.', 1);

-- 1. Super Admin (Owner) -> Full access
INSERT INTO `role_permissions` (`role_id`, `module_name`, `can_view`, `can_create`, `can_edit`, `can_delete`, `can_approve`) VALUES
  (1, 'weighbridge', 1, 1, 1, 1, 1),
  (1, 'dispatch', 1, 1, 1, 1, 1),
  (1, 'production', 1, 1, 1, 1, 1),
  (1, 'inventory', 1, 1, 1, 1, 1),
  (1, 'invoicing', 1, 1, 1, 1, 1),
  (1, 'accounts', 1, 1, 1, 1, 1),
  (1, 'diesel_spares', 1, 1, 1, 1, 1),
  (1, 'reports', 1, 1, 1, 1, 1),
  (1, 'settings', 1, 1, 1, 1, 1);

-- 2. Plant Manager
INSERT INTO `role_permissions` (`role_id`, `module_name`, `can_view`, `can_create`, `can_edit`, `can_delete`, `can_approve`) VALUES
  (2, 'weighbridge', 1, 1, 1, 0, 1),
  (2, 'dispatch', 1, 1, 1, 0, 1),
  (2, 'production', 1, 1, 1, 0, 1),
  (2, 'inventory', 1, 1, 1, 0, 1),
  (2, 'invoicing', 1, 0, 0, 0, 0),
  (2, 'accounts', 1, 0, 0, 0, 0),
  (2, 'diesel_spares', 1, 1, 1, 0, 1),
  (2, 'reports', 1, 0, 0, 0, 0),
  (2, 'settings', 0, 0, 0, 0, 0);

-- 3. Weighbridge Operator (View & Create on weighbridge & dispatch only)
INSERT INTO `role_permissions` (`role_id`, `module_name`, `can_view`, `can_create`, `can_edit`, `can_delete`, `can_approve`) VALUES
  (3, 'weighbridge', 1, 1, 0, 0, 0),
  (3, 'dispatch', 1, 1, 0, 0, 0),
  (3, 'production', 0, 0, 0, 0, 0),
  (3, 'inventory', 0, 0, 0, 0, 0),
  (3, 'invoicing', 0, 0, 0, 0, 0),
  (3, 'accounts', 0, 0, 0, 0, 0),
  (3, 'diesel_spares', 0, 0, 0, 0, 0),
  (3, 'reports', 0, 0, 0, 0, 0),
  (3, 'settings', 0, 0, 0, 0, 0);

-- 4. Accountant
INSERT INTO `role_permissions` (`role_id`, `module_name`, `can_view`, `can_create`, `can_edit`, `can_delete`, `can_approve`) VALUES
  (4, 'weighbridge', 1, 0, 0, 0, 0),
  (4, 'dispatch', 1, 0, 0, 0, 0),
  (4, 'production', 1, 0, 0, 0, 0),
  (4, 'inventory', 1, 0, 0, 0, 0),
  (4, 'invoicing', 1, 1, 1, 0, 1),
  (4, 'accounts', 1, 1, 1, 0, 1),
  (4, 'diesel_spares', 1, 0, 0, 0, 0),
  (4, 'reports', 1, 1, 0, 0, 0),
  (4, 'settings', 0, 0, 0, 0, 0);

-- 5. Storekeeper
INSERT INTO `role_permissions` (`role_id`, `module_name`, `can_view`, `can_create`, `can_edit`, `can_delete`, `can_approve`) VALUES
  (5, 'weighbridge', 0, 0, 0, 0, 0),
  (5, 'dispatch', 1, 0, 0, 0, 0),
  (5, 'production', 1, 1, 0, 0, 0),
  (5, 'inventory', 1, 1, 1, 0, 0),
  (5, 'invoicing', 0, 0, 0, 0, 0),
  (5, 'accounts', 0, 0, 0, 0, 0),
  (5, 'diesel_spares', 1, 1, 1, 0, 0),
  (5, 'reports', 1, 0, 0, 0, 0),
  (5, 'settings', 0, 0, 0, 0, 0);
