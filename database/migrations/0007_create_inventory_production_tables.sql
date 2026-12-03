-- Phase 8 Inventory Items, Immutable Stock Ledger, Adjustments & Crusher Production

CREATE TABLE IF NOT EXISTS inventory_items (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    company_id BIGINT UNSIGNED NOT NULL,
    plant_id BIGINT UNSIGNED NOT NULL,
    product_id BIGINT UNSIGNED NOT NULL,
    unit_code ENUM('MT', 'CUM', 'CFT', 'KG', 'TRIP') NOT NULL DEFAULT 'MT',
    current_qty DECIMAL(14,3) NOT NULL DEFAULT 0.000,
    reorder_level_qty DECIMAL(14,3) NOT NULL DEFAULT 0.000,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_inv_scope (company_id, plant_id, product_id, unit_code),
    KEY idx_inv_company_plant (company_id, plant_id),
    CONSTRAINT fk_inv_company FOREIGN KEY (company_id) REFERENCES companies (id) ON DELETE RESTRICT,
    CONSTRAINT fk_inv_plant FOREIGN KEY (plant_id) REFERENCES plants (id) ON DELETE RESTRICT,
    CONSTRAINT fk_inv_product FOREIGN KEY (product_id) REFERENCES products (id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS stock_adjustments (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    company_id BIGINT UNSIGNED NOT NULL,
    plant_id BIGINT UNSIGNED NOT NULL,
    inventory_item_id BIGINT UNSIGNED NOT NULL,
    adjustment_qty DECIMAL(14,3) NOT NULL,
    allow_negative TINYINT(1) NOT NULL DEFAULT 0,
    reason VARCHAR(255) NOT NULL,
    requested_by_user_id BIGINT UNSIGNED NOT NULL,
    approved_by_user_id BIGINT UNSIGNED NULL,
    status ENUM('PENDING', 'APPROVED', 'REJECTED') NOT NULL DEFAULT 'PENDING',
    reviewed_at DATETIME NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_sa_scope (company_id, plant_id, status),
    CONSTRAINT fk_sa_company FOREIGN KEY (company_id) REFERENCES companies (id) ON DELETE RESTRICT,
    CONSTRAINT fk_sa_plant FOREIGN KEY (plant_id) REFERENCES plants (id) ON DELETE RESTRICT,
    CONSTRAINT fk_sa_inv FOREIGN KEY (inventory_item_id) REFERENCES inventory_items (id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS stock_transactions (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    company_id BIGINT UNSIGNED NOT NULL,
    plant_id BIGINT UNSIGNED NOT NULL,
    inventory_item_id BIGINT UNSIGNED NOT NULL,
    product_id BIGINT UNSIGNED NOT NULL,
    txn_type ENUM('INWARD_PURCHASE', 'PRODUCTION_CONSUME', 'PRODUCTION_OUTPUT', 'DISPATCH_OUT', 'ADJUSTMENT_IN', 'ADJUSTMENT_OUT') NOT NULL,
    qty_delta DECIMAL(14,3) NOT NULL,
    balance_after_qty DECIMAL(14,3) NOT NULL,
    reference_type VARCHAR(48) NOT NULL,
    reference_id BIGINT UNSIGNED NOT NULL,
    reason VARCHAR(255) NULL,
    approved_by_user_id BIGINT UNSIGNED NULL,
    created_by_user_id BIGINT UNSIGNED NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_stxn_scope (company_id, plant_id, product_id, created_at),
    KEY idx_stxn_item (inventory_item_id, id),
    CONSTRAINT fk_stxn_company FOREIGN KEY (company_id) REFERENCES companies (id) ON DELETE RESTRICT,
    CONSTRAINT fk_stxn_plant FOREIGN KEY (plant_id) REFERENCES plants (id) ON DELETE RESTRICT,
    CONSTRAINT fk_stxn_inv FOREIGN KEY (inventory_item_id) REFERENCES inventory_items (id) ON DELETE RESTRICT,
    CONSTRAINT fk_stxn_product FOREIGN KEY (product_id) REFERENCES products (id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS production_records (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    company_id BIGINT UNSIGNED NOT NULL,
    plant_id BIGINT UNSIGNED NOT NULL,
    batch_number VARCHAR(48) NOT NULL,
    shift_date DATE NOT NULL,
    shift_code VARCHAR(24) NOT NULL DEFAULT 'DAY',
    crusher_machinery_id BIGINT UNSIGNED NULL,
    input_product_id BIGINT UNSIGNED NOT NULL,
    input_unit_code ENUM('MT', 'CUM', 'CFT', 'KG', 'TRIP') NOT NULL DEFAULT 'MT',
    input_consumed_qty DECIMAL(14,3) NOT NULL,
    running_hours DECIMAL(6,2) NOT NULL DEFAULT 0.00,
    status ENUM('DRAFT', 'POSTED') NOT NULL DEFAULT 'POSTED',
    created_by_user_id BIGINT UNSIGNED NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_prod_company_batch (company_id, batch_number),
    KEY idx_prod_scope (company_id, plant_id, shift_date),
    CONSTRAINT fk_pr_company FOREIGN KEY (company_id) REFERENCES companies (id) ON DELETE RESTRICT,
    CONSTRAINT fk_pr_plant FOREIGN KEY (plant_id) REFERENCES plants (id) ON DELETE RESTRICT,
    CONSTRAINT fk_pr_input_prod FOREIGN KEY (input_product_id) REFERENCES products (id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS production_outputs (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    production_record_id BIGINT UNSIGNED NOT NULL,
    output_product_id BIGINT UNSIGNED NOT NULL,
    unit_code ENUM('MT', 'CUM', 'CFT', 'KG', 'TRIP') NOT NULL DEFAULT 'MT',
    output_qty DECIMAL(14,3) NOT NULL,
    yield_percent DECIMAL(6,2) NOT NULL,
    CONSTRAINT fk_po_record FOREIGN KEY (production_record_id) REFERENCES production_records (id) ON DELETE CASCADE,
    CONSTRAINT fk_po_prod FOREIGN KEY (output_product_id) REFERENCES products (id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
