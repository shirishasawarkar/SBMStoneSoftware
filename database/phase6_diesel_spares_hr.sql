-- Phase 6: Diesel & Fuel Theft Control, Spare Parts & Wear-Part Maintenance,
-- Hired Freight & Shift HR/Payroll
-- Safe incremental migration for sbm_crusher_db

SET NAMES utf8mb4;

-- ============================================================
-- A. DIESEL & LUBRICANT CONTROL
-- ============================================================

CREATE TABLE IF NOT EXISTS `diesel_purchases` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `plant_id` BIGINT UNSIGNED NOT NULL,
    `purchase_date` DATE NOT NULL,
    `supplier_id` BIGINT UNSIGNED NULL,
    `bill_no` VARCHAR(50) NULL,
    `liters_added` DECIMAL(10,2) NOT NULL,
    `rate_per_liter` DECIMAL(8,2) NOT NULL,
    `total_amount` DECIMAL(12,2) NOT NULL,
    `payment_mode` ENUM('CREDIT', 'CASH', 'UPI', 'BANK_TRANSFER') NOT NULL DEFAULT 'CREDIT',
    `remarks` VARCHAR(255) NULL,
    `created_by` BIGINT UNSIGNED NOT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_dp_plant_date` (`plant_id`, `purchase_date`),
    CONSTRAINT `fk_dp_plant` FOREIGN KEY (`plant_id`) REFERENCES `plants` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_dp_supplier` FOREIGN KEY (`supplier_id`) REFERENCES `suppliers` (`id`) ON DELETE SET NULL,
    CONSTRAINT `fk_dp_user` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `diesel_issues` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `plant_id` BIGINT UNSIGNED NOT NULL,
    `issue_date` DATETIME NOT NULL,
    `target_type` ENUM('VEHICLE', 'MACHINE') NOT NULL,
    `vehicle_id` BIGINT UNSIGNED NULL,
    `machine_id` BIGINT UNSIGNED NULL,
    `liters_issued` DECIMAL(10,2) NOT NULL,
    `meter_type` ENUM('KM', 'HOURS', 'NONE') NOT NULL DEFAULT 'KM',
    `prev_reading` DECIMAL(12,2) NULL,
    `curr_reading` DECIMAL(12,2) NULL,
    `usage_delta` DECIMAL(12,2) NULL COMMENT 'km driven or hours run',
    `efficiency_value` DECIMAL(8,2) NULL COMMENT 'km/L for vehicles or L/hr for machines',
    `expected_min` DECIMAL(8,2) NULL,
    `expected_max` DECIMAL(8,2) NULL,
    `is_anomaly` TINYINT(1) NOT NULL DEFAULT 0 COMMENT '1 if outside normal range',
    `issued_to_name` VARCHAR(100) NULL,
    `remarks` VARCHAR(255) NULL,
    `created_by` BIGINT UNSIGNED NOT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_di_plant_date` (`plant_id`, `issue_date`),
    KEY `idx_di_vehicle` (`vehicle_id`),
    KEY `idx_di_machine` (`machine_id`),
    KEY `idx_di_anomaly` (`plant_id`, `is_anomaly`),
    CONSTRAINT `fk_di_plant` FOREIGN KEY (`plant_id`) REFERENCES `plants` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_di_vehicle` FOREIGN KEY (`vehicle_id`) REFERENCES `vehicles` (`id`) ON DELETE SET NULL,
    CONSTRAINT `fk_di_machine` FOREIGN KEY (`machine_id`) REFERENCES `plant_machines` (`id`) ON DELETE SET NULL,
    CONSTRAINT `fk_di_user` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- B. SPARE PARTS & WEAR-PART MAINTENANCE
-- ============================================================

CREATE TABLE IF NOT EXISTS `spare_parts` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `plant_id` BIGINT UNSIGNED NOT NULL,
    `part_code` VARCHAR(40) NULL,
    `part_name` VARCHAR(120) NOT NULL,
    `category` ENUM('JAW_PLATE', 'CONE_MANTLE', 'SCREEN_MESH', 'CONVEYOR_BELT', 'BEARING', 'LUBRICANT', 'HYDRAULIC', 'ELECTRICAL', 'OTHER') NOT NULL DEFAULT 'OTHER',
    `unit` VARCHAR(20) NOT NULL DEFAULT 'PCS',
    `opening_qty` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    `current_qty` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    `reorder_level` DECIMAL(10,2) NOT NULL DEFAULT 2.00,
    `avg_unit_cost` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    `expected_life_days` INT NULL,
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_sp_plant` (`plant_id`, `is_active`),
    CONSTRAINT `fk_sp_plant` FOREIGN KEY (`plant_id`) REFERENCES `plants` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `spare_part_txns` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `plant_id` BIGINT UNSIGNED NOT NULL,
    `part_id` BIGINT UNSIGNED NOT NULL,
    `txn_date` DATE NOT NULL,
    `txn_type` ENUM('PURCHASE_IN', 'ISSUE_OUT', 'ADJUSTMENT') NOT NULL,
    `qty` DECIMAL(10,2) NOT NULL,
    `unit_cost` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    `total_cost` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    `supplier_id` BIGINT UNSIGNED NULL,
    `bill_no` VARCHAR(50) NULL,
    `machine_id` BIGINT UNSIGNED NULL,
    `vehicle_id` BIGINT UNSIGNED NULL,
    `next_replacement_date` DATE NULL,
    `remarks` VARCHAR(255) NULL,
    `created_by` BIGINT UNSIGNED NOT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_spt_plant_date` (`plant_id`, `txn_date`),
    KEY `idx_spt_part` (`part_id`),
    KEY `idx_spt_next_repl` (`plant_id`, `next_replacement_date`),
    CONSTRAINT `fk_spt_plant` FOREIGN KEY (`plant_id`) REFERENCES `plants` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_spt_part` FOREIGN KEY (`part_id`) REFERENCES `spare_parts` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_spt_supplier` FOREIGN KEY (`supplier_id`) REFERENCES `suppliers` (`id`) ON DELETE SET NULL,
    CONSTRAINT `fk_spt_machine` FOREIGN KEY (`machine_id`) REFERENCES `plant_machines` (`id`) ON DELETE SET NULL,
    CONSTRAINT `fk_spt_vehicle` FOREIGN KEY (`vehicle_id`) REFERENCES `vehicles` (`id`) ON DELETE SET NULL,
    CONSTRAINT `fk_spt_user` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- C. HIRED TRANSPORTER FREIGHT & DRIVER BHATTA
-- ============================================================

CREATE TABLE IF NOT EXISTS `freight_settlements` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `plant_id` BIGINT UNSIGNED NOT NULL,
    `trip_date` DATE NOT NULL,
    `supplier_id` BIGINT UNSIGNED NOT NULL COMMENT 'Transporter',
    `vehicle_id` BIGINT UNSIGNED NULL,
    `vehicle_number` VARCHAR(20) NOT NULL,
    `ref_type` ENUM('DISPATCH_DC', 'INWARD_SLIP', 'MANUAL') NOT NULL DEFAULT 'MANUAL',
    `ref_id` BIGINT UNSIGNED NULL,
    `ref_no` VARCHAR(40) NULL,
    `qty_mt` DECIMAL(10,3) NOT NULL DEFAULT 0.000,
    `freight_rate` DECIMAL(10,2) NOT NULL,
    `rate_basis` ENUM('PER_MT', 'PER_TRIP') NOT NULL DEFAULT 'PER_MT',
    `gross_freight` DECIMAL(12,2) NOT NULL,
    `diesel_advance` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    `cash_advance` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    `net_payable` DECIMAL(12,2) NOT NULL,
    `payment_status` ENUM('UNPAID', 'PAID') NOT NULL DEFAULT 'UNPAID',
    `paid_date` DATE NULL,
    `remarks` VARCHAR(255) NULL,
    `created_by` BIGINT UNSIGNED NOT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_fs_plant_date` (`plant_id`, `trip_date`),
    KEY `idx_fs_supplier` (`supplier_id`, `payment_status`),
    KEY `idx_fs_ref` (`ref_type`, `ref_id`),
    CONSTRAINT `fk_fs_plant` FOREIGN KEY (`plant_id`) REFERENCES `plants` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_fs_supplier` FOREIGN KEY (`supplier_id`) REFERENCES `suppliers` (`id`),
    CONSTRAINT `fk_fs_vehicle` FOREIGN KEY (`vehicle_id`) REFERENCES `vehicles` (`id`) ON DELETE SET NULL,
    CONSTRAINT `fk_fs_user` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- D. SITE HR, SHIFT ATTENDANCE, ADVANCES & PAYROLL
-- ============================================================

CREATE TABLE IF NOT EXISTS `employees` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `plant_id` BIGINT UNSIGNED NOT NULL,
    `emp_code` VARCHAR(30) NOT NULL,
    `full_name` VARCHAR(100) NOT NULL,
    `role_title` VARCHAR(80) NOT NULL,
    `mobile` VARCHAR(20) NOT NULL,
    `wage_type` ENUM('MONTHLY', 'DAILY') NOT NULL DEFAULT 'MONTHLY',
    `base_salary` DECIMAL(12,2) NOT NULL,
    `overtime_rate_hr` DECIMAL(8,2) NOT NULL DEFAULT 0.00,
    `trip_bhatta_rate` DECIMAL(8,2) NOT NULL DEFAULT 0.00,
    `joining_date` DATE NULL,
    `photo_path` VARCHAR(255) NULL,
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uniq_emp_plant_code` (`plant_id`, `emp_code`),
    KEY `idx_emp_plant_active` (`plant_id`, `is_active`),
    CONSTRAINT `fk_emp_plant` FOREIGN KEY (`plant_id`) REFERENCES `plants` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `attendance_logs` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `plant_id` BIGINT UNSIGNED NOT NULL,
    `employee_id` BIGINT UNSIGNED NOT NULL,
    `att_date` DATE NOT NULL,
    `shift_name` ENUM('DAY', 'NIGHT', 'GENERAL') NOT NULL DEFAULT 'DAY',
    `status` ENUM('PRESENT', 'HALF_DAY', 'ABSENT', 'LEAVE') NOT NULL DEFAULT 'PRESENT',
    `overtime_hrs` DECIMAL(5,2) NOT NULL DEFAULT 0.00,
    `trips_count` INT NOT NULL DEFAULT 0 COMMENT 'for driver bhatta',
    `remarks` VARCHAR(150) NULL,
    `marked_by` BIGINT UNSIGNED NOT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uniq_emp_date` (`employee_id`, `att_date`),
    KEY `idx_att_plant_date` (`plant_id`, `att_date`),
    CONSTRAINT `fk_att_plant` FOREIGN KEY (`plant_id`) REFERENCES `plants` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_att_emp` FOREIGN KEY (`employee_id`) REFERENCES `employees` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_att_user` FOREIGN KEY (`marked_by`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `staff_advances` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `plant_id` BIGINT UNSIGNED NOT NULL,
    `employee_id` BIGINT UNSIGNED NOT NULL,
    `advance_date` DATE NOT NULL,
    `amount` DECIMAL(12,2) NOT NULL,
    `payment_mode` ENUM('CASH', 'UPI', 'BANK_TRANSFER') NOT NULL DEFAULT 'CASH',
    `is_recovered` TINYINT(1) NOT NULL DEFAULT 0,
    `payroll_item_id` BIGINT UNSIGNED NULL,
    `remarks` VARCHAR(255) NULL,
    `created_by` BIGINT UNSIGNED NOT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_sa_plant_emp` (`plant_id`, `employee_id`, `is_recovered`),
    CONSTRAINT `fk_sa_plant` FOREIGN KEY (`plant_id`) REFERENCES `plants` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_sa_emp` FOREIGN KEY (`employee_id`) REFERENCES `employees` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_sa_user` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `payroll_runs` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `plant_id` BIGINT UNSIGNED NOT NULL,
    `payroll_month` VARCHAR(7) NOT NULL COMMENT 'YYYY-MM',
    `total_gross` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    `total_advances_deducted` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    `total_net_payable` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    `status` ENUM('DRAFT', 'FINALIZED', 'PAID') NOT NULL DEFAULT 'DRAFT',
    `created_by` BIGINT UNSIGNED NOT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uniq_plant_month` (`plant_id`, `payroll_month`),
    CONSTRAINT `fk_pr_plant` FOREIGN KEY (`plant_id`) REFERENCES `plants` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_pr_user` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `payroll_items` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `payroll_run_id` BIGINT UNSIGNED NOT NULL,
    `employee_id` BIGINT UNSIGNED NOT NULL,
    `days_present` DECIMAL(5,2) NOT NULL DEFAULT 0.00,
    `overtime_hrs` DECIMAL(6,2) NOT NULL DEFAULT 0.00,
    `trips_count` INT NOT NULL DEFAULT 0,
    `basic_earned` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    `overtime_amount` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    `bhatta_amount` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    `advance_deducted` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    `net_salary` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    `payment_status` ENUM('PENDING', 'PAID') NOT NULL DEFAULT 'PENDING',
    `paid_date` DATE NULL,
    PRIMARY KEY (`id`),
    KEY `idx_pi_run` (`payroll_run_id`),
    KEY `idx_pi_emp` (`employee_id`),
    CONSTRAINT `fk_pi_run` FOREIGN KEY (`payroll_run_id`) REFERENCES `payroll_runs` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_pi_emp` FOREIGN KEY (`employee_id`) REFERENCES `employees` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
