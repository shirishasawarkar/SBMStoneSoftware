-- SBM Stone Crusher ERP - Phase 3: Weighbridge Integration, Raw Material Inward & Sales Dispatch
-- Incremental migration for sbm_crusher_db (non-destructive)

USE `sbm_crusher_db`;

-- 1. Raw Boulder / Material Inward Slips
CREATE TABLE IF NOT EXISTS `inward_slips` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `plant_id` BIGINT UNSIGNED NOT NULL,
  `slip_no` VARCHAR(30) NOT NULL,
  `supplier_id` BIGINT UNSIGNED NOT NULL,
  `vehicle_id` BIGINT UNSIGNED DEFAULT NULL,
  `vehicle_number` VARCHAR(20) NOT NULL,
  `driver_name` VARCHAR(120) DEFAULT NULL,
  `material_id` BIGINT UNSIGNED NOT NULL,
  `gross_weight_mt` DECIMAL(10,3) NOT NULL,
  `tare_weight_mt` DECIMAL(10,3) DEFAULT NULL,
  `net_weight_mt` DECIMAL(10,3) DEFAULT NULL,
  `gross_time` DATETIME NOT NULL,
  `tare_time` DATETIME DEFAULT NULL,
  `gross_photo_path` VARCHAR(255) DEFAULT NULL,
  `tare_photo_path` VARCHAR(255) DEFAULT NULL,
  `status` ENUM('PENDING_TARE', 'COMPLETED', 'CANCELLED') NOT NULL DEFAULT 'PENDING_TARE',
  `remarks` VARCHAR(255) DEFAULT NULL,
  `created_by` BIGINT UNSIGNED NOT NULL,
  `cancelled_by` BIGINT UNSIGNED DEFAULT NULL,
  `cancel_reason` VARCHAR(255) DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_inward_plant_slip` (`plant_id`, `slip_no`),
  KEY `idx_inward_plant_status` (`plant_id`, `status`, `gross_time`),
  KEY `idx_inward_vehicle` (`plant_id`, `vehicle_number`, `status`),
  CONSTRAINT `fk_inward_plant` FOREIGN KEY (`plant_id`) REFERENCES `plants` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_inward_supplier` FOREIGN KEY (`supplier_id`) REFERENCES `suppliers` (`id`),
  CONSTRAINT `fk_inward_material` FOREIGN KEY (`material_id`) REFERENCES `materials` (`id`),
  CONSTRAINT `fk_inward_user` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Finished Aggregate Delivery Challans (Sales Dispatch)
CREATE TABLE IF NOT EXISTS `delivery_challans` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `plant_id` BIGINT UNSIGNED NOT NULL,
  `dc_no` VARCHAR(30) NOT NULL,
  `customer_id` BIGINT UNSIGNED NOT NULL,
  `site_id` BIGINT UNSIGNED DEFAULT NULL,
  `vehicle_id` BIGINT UNSIGNED DEFAULT NULL,
  `vehicle_number` VARCHAR(20) NOT NULL,
  `driver_name` VARCHAR(120) DEFAULT NULL,
  `driver_mobile` VARCHAR(20) DEFAULT NULL,
  `material_id` BIGINT UNSIGNED NOT NULL,
  `sale_type` ENUM('CASH', 'CREDIT') NOT NULL DEFAULT 'CREDIT',
  `tare_weight_mt` DECIMAL(10,3) NOT NULL,
  `gross_weight_mt` DECIMAL(10,3) DEFAULT NULL,
  `net_weight_mt` DECIMAL(10,3) DEFAULT NULL,
  `billing_unit` ENUM('MT', 'CFT', 'BRASS') NOT NULL DEFAULT 'MT',
  `billed_qty` DECIMAL(10,3) DEFAULT NULL,
  `material_rate` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `transport_rate` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `royalty_rate` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `subtotal` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `gst_rate` DECIMAL(5,2) NOT NULL DEFAULT 5.00,
  `gst_amount` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `total_amount` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `royalty_pass_no` VARCHAR(60) DEFAULT NULL,
  `tare_time` DATETIME NOT NULL,
  `gross_time` DATETIME DEFAULT NULL,
  `tare_photo_path` VARCHAR(255) DEFAULT NULL,
  `gross_photo_path` VARCHAR(255) DEFAULT NULL,
  `status` ENUM('PENDING_GROSS', 'DISPATCHED', 'INVOICED', 'CANCELLED') NOT NULL DEFAULT 'PENDING_GROSS',
  `credit_override_by` BIGINT UNSIGNED DEFAULT NULL,
  `remarks` VARCHAR(255) DEFAULT NULL,
  `created_by` BIGINT UNSIGNED NOT NULL,
  `cancelled_by` BIGINT UNSIGNED DEFAULT NULL,
  `cancel_reason` VARCHAR(255) DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_dc_plant_no` (`plant_id`, `dc_no`),
  KEY `idx_dc_plant_status` (`plant_id`, `status`, `tare_time`),
  KEY `idx_dc_vehicle` (`plant_id`, `vehicle_number`, `status`),
  CONSTRAINT `fk_dc_plant` FOREIGN KEY (`plant_id`) REFERENCES `plants` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_dc_customer` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`),
  CONSTRAINT `fk_dc_site` FOREIGN KEY (`site_id`) REFERENCES `customer_sites` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_dc_material` FOREIGN KEY (`material_id`) REFERENCES `materials` (`id`),
  CONSTRAINT `fk_dc_user` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. Live Stockyard Inventory Ledger
CREATE TABLE IF NOT EXISTS `stock_ledger` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `plant_id` BIGINT UNSIGNED NOT NULL,
  `material_id` BIGINT UNSIGNED NOT NULL,
  `txn_type` ENUM('OPENING', 'INWARD', 'PRODUCTION_IN', 'PRODUCTION_OUT', 'DISPATCH', 'ADJUSTMENT') NOT NULL,
  `ref_table` VARCHAR(50) NOT NULL,
  `ref_id` BIGINT UNSIGNED NOT NULL DEFAULT 0,
  `qty_in` DECIMAL(12,3) NOT NULL DEFAULT 0.000,
  `qty_out` DECIMAL(12,3) NOT NULL DEFAULT 0.000,
  `balance_after` DECIMAL(12,3) NOT NULL DEFAULT 0.000,
  `created_by` BIGINT UNSIGNED DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_stock_ledger_plant_mat` (`plant_id`, `material_id`, `id`),
  CONSTRAINT `fk_stock_ledger_plant` FOREIGN KEY (`plant_id`) REFERENCES `plants` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_stock_ledger_material` FOREIGN KEY (`material_id`) REFERENCES `materials` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. Weighbridge Audit Logs
CREATE TABLE IF NOT EXISTS `weighbridge_audit_logs` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `plant_id` BIGINT UNSIGNED NOT NULL,
  `entity_type` ENUM('INWARD', 'DISPATCH') NOT NULL,
  `entity_id` BIGINT UNSIGNED NOT NULL,
  `action` ENUM('MANUAL_WEIGHT', 'RATE_OVERRIDE', 'CREDIT_OVERRIDE', 'CANCELLED') NOT NULL,
  `old_values` JSON DEFAULT NULL,
  `new_values` JSON DEFAULT NULL,
  `reason` VARCHAR(255) DEFAULT NULL,
  `user_id` BIGINT UNSIGNED NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_wb_audit_plant_entity` (`plant_id`, `entity_type`, `entity_id`),
  CONSTRAINT `fk_wb_audit_plant` FOREIGN KEY (`plant_id`) REFERENCES `plants` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_wb_audit_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Initialize stock_ledger with OPENING balances from materials if empty for Plant 1
INSERT INTO `stock_ledger` (`plant_id`, `material_id`, `txn_type`, `ref_table`, `ref_id`, `qty_in`, `qty_out`, `balance_after`, `created_by`)
SELECT m.plant_id, m.id, 'OPENING', 'materials', m.id, m.opening_stock, 0.000, m.opening_stock, 1
FROM `materials` m
WHERE m.plant_id = 1 AND m.is_active = 1
  AND NOT EXISTS (SELECT 1 FROM `stock_ledger` sl WHERE sl.plant_id = 1 LIMIT 1);
