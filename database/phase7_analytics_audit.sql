-- Phase 7: Executive Owner P&L, Cost-per-Ton Analytics, Unified Audit Trail & Owner Approval Center
-- Safe incremental migration for sbm_crusher_db

SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS `system_audit_logs` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `plant_id` BIGINT UNSIGNED NOT NULL,
    `module_name` VARCHAR(40) NOT NULL,
    `entity_table` VARCHAR(60) NOT NULL,
    `entity_id` BIGINT UNSIGNED NULL,
    `action_type` ENUM('CREATE', 'UPDATE', 'DELETE', 'CANCEL', 'OVERRIDE', 'APPROVE', 'REJECT', 'LOGIN') NOT NULL,
    `summary` VARCHAR(255) NOT NULL,
    `old_values` JSON NULL,
    `new_values` JSON NULL,
    `reason` VARCHAR(255) NULL,
    `ip_address` VARCHAR(45) NULL,
    `user_id` BIGINT UNSIGNED NOT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_sal_plant_mod_date` (`plant_id`, `module_name`, `created_at`),
    KEY `idx_sal_user_date` (`user_id`, `created_at`),
    CONSTRAINT `fk_sal_plant` FOREIGN KEY (`plant_id`) REFERENCES `plants` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_sal_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `approval_requests` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `plant_id` BIGINT UNSIGNED NOT NULL,
    `request_type` ENUM('CREDIT_OVERRIDE', 'RATE_OVERRIDE', 'SLIP_CANCEL', 'INVOICE_CANCEL', 'LEDGER_CANCEL', 'HIGH_EXPENSE', 'STOCK_ADJUSTMENT', 'OTHER') NOT NULL,
    `module_name` VARCHAR(40) NOT NULL,
    `entity_table` VARCHAR(60) NULL,
    `entity_id` BIGINT UNSIGNED NULL,
    `reference_no` VARCHAR(50) NULL,
    `requested_amount` DECIMAL(12,2) NULL,
    `details_json` JSON NULL,
    `reason` VARCHAR(255) NOT NULL,
    `status` ENUM('PENDING', 'APPROVED', 'REJECTED') NOT NULL DEFAULT 'PENDING',
    `requested_by` BIGINT UNSIGNED NOT NULL,
    `reviewed_by` BIGINT UNSIGNED NULL,
    `review_notes` VARCHAR(255) NULL,
    `reviewed_at` DATETIME NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_ar_plant_status` (`plant_id`, `status`, `created_at`),
    CONSTRAINT `fk_ar_plant` FOREIGN KEY (`plant_id`) REFERENCES `plants` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_ar_req_user` FOREIGN KEY (`requested_by`) REFERENCES `users` (`id`),
    CONSTRAINT `fk_ar_rev_user` FOREIGN KEY (`reviewed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `monthly_overhead_costs` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `plant_id` BIGINT UNSIGNED NOT NULL,
    `cost_month` VARCHAR(7) NOT NULL COMMENT 'YYYY-MM',
    `category` ENUM('ELECTRICITY_EB', 'QUARRY_LEASE', 'RAW_BOULDER_PURCHASE', 'MACHINERY_EMI', 'INSURANCE_TAX', 'OTHER') NOT NULL DEFAULT 'OTHER',
    `description` VARCHAR(150) NOT NULL,
    `amount` DECIMAL(12,2) NOT NULL,
    `remarks` VARCHAR(255) NULL,
    `created_by` BIGINT UNSIGNED NOT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_moc_plant_month` (`plant_id`, `cost_month`),
    CONSTRAINT `fk_moc_plant` FOREIGN KEY (`plant_id`) REFERENCES `plants` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_moc_user` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
