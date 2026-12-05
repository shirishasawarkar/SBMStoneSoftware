-- Phase 5: Consolidated GST Invoicing, GSTR-1 Summary & Mining Royalty Compliance
-- Safe incremental migration for sbm_crusher_db

SET NAMES utf8mb4;

-- 1. GST Invoices
CREATE TABLE IF NOT EXISTS `gst_invoices` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `plant_id` BIGINT UNSIGNED NOT NULL,
  `invoice_no` VARCHAR(30) NOT NULL,
  `invoice_date` DATE NOT NULL,
  `due_date` DATE DEFAULT NULL,
  `customer_id` BIGINT UNSIGNED NOT NULL,
  `invoice_type` ENUM('CONSOLIDATED_DC', 'STANDALONE') NOT NULL DEFAULT 'CONSOLIDATED_DC',
  `supply_type` ENUM('INTRA_STATE', 'INTER_STATE') NOT NULL DEFAULT 'INTRA_STATE',
  `place_of_supply` VARCHAR(60) DEFAULT NULL,
  `billing_period_from` DATE DEFAULT NULL,
  `billing_period_to` DATE DEFAULT NULL,
  `taxable_value` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `cgst_amount` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `sgst_amount` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `igst_amount` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `discount_amount` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `round_off` DECIMAL(6,2) NOT NULL DEFAULT 0.00,
  `grand_total` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `eway_bill_no` VARCHAR(40) DEFAULT NULL,
  `eway_valid_until` DATETIME DEFAULT NULL,
  `status` ENUM('ISSUED', 'CANCELLED') NOT NULL DEFAULT 'ISSUED',
  `cancel_reason` VARCHAR(255) DEFAULT NULL,
  `notes` VARCHAR(255) DEFAULT NULL,
  `created_by` BIGINT UNSIGNED NOT NULL,
  `cancelled_by` BIGINT UNSIGNED DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_gst_inv_plant_no` (`plant_id`, `invoice_no`),
  KEY `idx_gst_inv_plant_date` (`plant_id`, `invoice_date`, `status`),
  KEY `idx_gst_inv_customer` (`plant_id`, `customer_id`),
  CONSTRAINT `fk_gst_inv_plant` FOREIGN KEY (`plant_id`) REFERENCES `plants` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_gst_inv_customer` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`),
  CONSTRAINT `fk_gst_inv_created_by` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. GST Invoice Items
CREATE TABLE IF NOT EXISTS `gst_invoice_items` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `invoice_id` BIGINT UNSIGNED NOT NULL,
  `dc_id` BIGINT UNSIGNED DEFAULT NULL,
  `dc_no` VARCHAR(30) DEFAULT NULL,
  `material_id` BIGINT UNSIGNED NOT NULL,
  `description` VARCHAR(150) NOT NULL,
  `hsn_code` VARCHAR(20) NOT NULL DEFAULT '2517',
  `billing_unit` ENUM('MT', 'CFT', 'BRASS') NOT NULL DEFAULT 'MT',
  `qty` DECIMAL(12,3) NOT NULL,
  `rate` DECIMAL(10,2) NOT NULL,
  `taxable_amount` DECIMAL(12,2) NOT NULL,
  `gst_rate` DECIMAL(5,2) NOT NULL DEFAULT 5.00,
  `cgst_amount` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `sgst_amount` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `igst_amount` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `line_total` DECIMAL(12,2) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_gst_item_invoice` (`invoice_id`),
  KEY `idx_gst_item_dc` (`dc_id`),
  CONSTRAINT `fk_gst_item_invoice` FOREIGN KEY (`invoice_id`) REFERENCES `gst_invoices` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_gst_item_dc` FOREIGN KEY (`dc_id`) REFERENCES `delivery_challans` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_gst_item_material` FOREIGN KEY (`material_id`) REFERENCES `materials` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. Royalty Permits (Mining Dept Bulk Royalty Quotas / Seigniorage Permits)
CREATE TABLE IF NOT EXISTS `royalty_permits` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `plant_id` BIGINT UNSIGNED NOT NULL,
  `permit_no` VARCHAR(60) NOT NULL,
  `issue_date` DATE NOT NULL,
  `valid_until` DATE NOT NULL,
  `material_id` BIGINT UNSIGNED DEFAULT NULL,
  `approved_qty_mt` DECIMAL(12,3) NOT NULL,
  `used_qty_mt` DECIMAL(12,3) NOT NULL DEFAULT 0.000,
  `fee_paid` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `status` ENUM('ACTIVE', 'EXHAUSTED', 'EXPIRED') NOT NULL DEFAULT 'ACTIVE',
  `remarks` VARCHAR(255) DEFAULT NULL,
  `created_by` BIGINT UNSIGNED NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_royalty_permit_plant_no` (`plant_id`, `permit_no`),
  KEY `idx_royalty_permit_status` (`plant_id`, `status`, `valid_until`),
  CONSTRAINT `fk_royalty_permit_plant` FOREIGN KEY (`plant_id`) REFERENCES `plants` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_royalty_permit_mat` FOREIGN KEY (`material_id`) REFERENCES `materials` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_royalty_permit_user` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. Royalty Passes (Trip-Wise Mining Transit Passes)
CREATE TABLE IF NOT EXISTS `royalty_passes` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `plant_id` BIGINT UNSIGNED NOT NULL,
  `permit_id` BIGINT UNSIGNED NOT NULL,
  `dc_id` BIGINT UNSIGNED DEFAULT NULL,
  `pass_no` VARCHAR(60) NOT NULL,
  `pass_date` DATETIME NOT NULL,
  `vehicle_number` VARCHAR(20) NOT NULL,
  `customer_id` BIGINT UNSIGNED DEFAULT NULL,
  `qty_mt` DECIMAL(10,3) NOT NULL,
  `royalty_amount` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `destination` VARCHAR(150) DEFAULT NULL,
  `status` ENUM('ISSUED', 'CANCELLED') NOT NULL DEFAULT 'ISSUED',
  `created_by` BIGINT UNSIGNED NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_royalty_pass_plant_no` (`plant_id`, `pass_no`),
  KEY `idx_royalty_pass_permit` (`permit_id`, `status`),
  KEY `idx_royalty_pass_dc` (`dc_id`),
  CONSTRAINT `fk_royalty_pass_plant` FOREIGN KEY (`plant_id`) REFERENCES `plants` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_royalty_pass_permit` FOREIGN KEY (`permit_id`) REFERENCES `royalty_permits` (`id`),
  CONSTRAINT `fk_royalty_pass_dc` FOREIGN KEY (`dc_id`) REFERENCES `delivery_challans` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_royalty_pass_customer` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_royalty_pass_user` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5. Safe Column Update on delivery_challans: add invoice_id if missing
SET @dc_col_exists := (
  SELECT COUNT(*)
  FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'delivery_challans'
    AND COLUMN_NAME = 'invoice_id'
);

SET @dc_sql := IF(
  @dc_col_exists = 0,
  'ALTER TABLE `delivery_challans` ADD COLUMN `invoice_id` BIGINT UNSIGNED DEFAULT NULL AFTER `status`, ADD KEY `idx_dc_invoice_id` (`invoice_id`)',
  'SELECT 1'
);

PREPARE stmt_dc_inv FROM @dc_sql;
EXECUTE stmt_dc_inv;
DEALLOCATE PREPARE stmt_dc_inv;
