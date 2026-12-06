-- SBM Stone Crusher ERP - Phase 4: Quarry Operations, Crushing Production & Stockyard Yield
-- Incremental migration for sbm_crusher_db (non-destructive)

USE `sbm_crusher_db`;

-- 1. Daily Shift Crushing Run
CREATE TABLE IF NOT EXISTS `production_shifts` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `plant_id` BIGINT UNSIGNED NOT NULL,
  `shift_date` DATE NOT NULL,
  `shift_name` ENUM('DAY', 'NIGHT', 'GENERAL') NOT NULL DEFAULT 'DAY',
  `supervisor_name` VARCHAR(100) DEFAULT NULL,
  `raw_material_id` BIGINT UNSIGNED NOT NULL,
  `raw_input_mt` DECIMAL(12,3) NOT NULL DEFAULT 0.000,
  `hopper_trips_count` INT NOT NULL DEFAULT 0,
  `total_output_mt` DECIMAL(12,3) NOT NULL DEFAULT 0.000,
  `wastage_mt` DECIMAL(12,3) NOT NULL DEFAULT 0.000,
  `yield_percentage` DECIMAL(5,2) NOT NULL DEFAULT 0.00,
  `eb_meter_open` DECIMAL(12,2) DEFAULT NULL,
  `eb_meter_close` DECIMAL(12,2) DEFAULT NULL,
  `eb_units_consumed` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `dg_hours_run` DECIMAL(6,2) NOT NULL DEFAULT 0.00,
  `dg_diesel_liters` DECIMAL(8,2) NOT NULL DEFAULT 0.00,
  `total_runtime_hrs` DECIMAL(6,2) NOT NULL DEFAULT 0.00,
  `total_downtime_mins` INT NOT NULL DEFAULT 0,
  `status` ENUM('DRAFT', 'POSTED', 'CANCELLED') NOT NULL DEFAULT 'POSTED',
  `remarks` VARCHAR(255) DEFAULT NULL,
  `created_by` BIGINT UNSIGNED NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_prod_shift_plant_date` (`plant_id`, `shift_date`, `status`),
  CONSTRAINT `fk_prod_shift_plant` FOREIGN KEY (`plant_id`) REFERENCES `plants` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_prod_shift_raw_mat` FOREIGN KEY (`raw_material_id`) REFERENCES `materials` (`id`),
  CONSTRAINT `fk_prod_shift_user` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Size-Wise Finished Aggregate Output per Shift
CREATE TABLE IF NOT EXISTS `production_outputs` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `shift_id` BIGINT UNSIGNED NOT NULL,
  `material_id` BIGINT UNSIGNED NOT NULL,
  `output_mt` DECIMAL(12,3) NOT NULL DEFAULT 0.000,
  `output_percentage` DECIMAL(5,2) NOT NULL DEFAULT 0.00,
  PRIMARY KEY (`id`),
  KEY `idx_prod_out_shift` (`shift_id`),
  CONSTRAINT `fk_prod_out_shift` FOREIGN KEY (`shift_id`) REFERENCES `production_shifts` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_prod_out_material` FOREIGN KEY (`material_id`) REFERENCES `materials` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. Saved Plant Split Ratios for 1-Click Operator Entry
CREATE TABLE IF NOT EXISTS `production_yield_presets` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `plant_id` BIGINT UNSIGNED NOT NULL,
  `material_id` BIGINT UNSIGNED NOT NULL,
  `default_percentage` DECIMAL(5,2) NOT NULL DEFAULT 0.00,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_plant_mat` (`plant_id`, `material_id`),
  CONSTRAINT `fk_yield_preset_plant` FOREIGN KEY (`plant_id`) REFERENCES `plants` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_yield_preset_material` FOREIGN KEY (`material_id`) REFERENCES `materials` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. Machine Breakdowns & Maintenance Stops
CREATE TABLE IF NOT EXISTS `machine_downtime_logs` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `plant_id` BIGINT UNSIGNED NOT NULL,
  `shift_id` BIGINT UNSIGNED DEFAULT NULL,
  `machine_id` BIGINT UNSIGNED NOT NULL,
  `downtime_date` DATE NOT NULL,
  `start_time` TIME NOT NULL,
  `end_time` TIME NOT NULL,
  `duration_mins` INT NOT NULL DEFAULT 0,
  `category` ENUM('MECHANICAL', 'ELECTRICAL', 'BELT_CONVEYOR', 'SCREEN_MESH', 'POWER_CUT', 'NO_RAW_MATERIAL', 'WEATHER', 'OTHER') NOT NULL DEFAULT 'OTHER',
  `reason` VARCHAR(255) NOT NULL,
  `action_taken` VARCHAR(255) DEFAULT NULL,
  `created_by` BIGINT UNSIGNED NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_downtime_plant_date` (`plant_id`, `downtime_date`),
  KEY `idx_downtime_machine` (`machine_id`),
  CONSTRAINT `fk_downtime_plant` FOREIGN KEY (`plant_id`) REFERENCES `plants` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_downtime_shift` FOREIGN KEY (`shift_id`) REFERENCES `production_shifts` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_downtime_machine` FOREIGN KEY (`machine_id`) REFERENCES `plant_machines` (`id`),
  CONSTRAINT `fk_downtime_user` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5. Quarry Drilling & Blasting Register
CREATE TABLE IF NOT EXISTS `quarry_blasting_logs` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `plant_id` BIGINT UNSIGNED NOT NULL,
  `blast_date` DATE NOT NULL,
  `quarry_face` VARCHAR(80) NOT NULL,
  `holes_drilled` INT NOT NULL DEFAULT 0,
  `avg_depth_ft` DECIMAL(6,2) NOT NULL DEFAULT 0.00,
  `total_drilling_ft` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `explosive_kg` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `detonators_used` INT NOT NULL DEFAULT 0,
  `booster_kg` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `estimated_boulders_mt` DECIMAL(12,3) NOT NULL DEFAULT 0.000,
  `added_to_raw_stock` TINYINT(1) NOT NULL DEFAULT 0,
  `blaster_name` VARCHAR(100) DEFAULT NULL,
  `contractor_name` VARCHAR(100) DEFAULT NULL,
  `remarks` VARCHAR(255) DEFAULT NULL,
  `created_by` BIGINT UNSIGNED NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_blast_plant_date` (`plant_id`, `blast_date`),
  CONSTRAINT `fk_blast_plant` FOREIGN KEY (`plant_id`) REFERENCES `plants` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_blast_user` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 6. Physical Stockyard Audits & Corrections
CREATE TABLE IF NOT EXISTS `stock_adjustments` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `plant_id` BIGINT UNSIGNED NOT NULL,
  `adjustment_date` DATE NOT NULL,
  `material_id` BIGINT UNSIGNED NOT NULL,
  `system_stock_mt` DECIMAL(12,3) NOT NULL DEFAULT 0.000,
  `physical_stock_mt` DECIMAL(12,3) NOT NULL DEFAULT 0.000,
  `variance_mt` DECIMAL(12,3) NOT NULL DEFAULT 0.000,
  `reason` VARCHAR(255) NOT NULL,
  `approved_by` BIGINT UNSIGNED NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_stock_adj_plant_date` (`plant_id`, `adjustment_date`),
  CONSTRAINT `fk_stock_adj_plant` FOREIGN KEY (`plant_id`) REFERENCES `plants` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_stock_adj_material` FOREIGN KEY (`material_id`) REFERENCES `materials` (`id`),
  CONSTRAINT `fk_stock_adj_user` FOREIGN KEY (`approved_by`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
