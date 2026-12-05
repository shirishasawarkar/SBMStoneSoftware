-- 0016_create_onboarding_tables.sql
-- Guided Business Onboarding tables for SBM Stone ERP

CREATE TABLE IF NOT EXISTS onboarding_progress (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    company_id BIGINT UNSIGNED NOT NULL,
    plant_id BIGINT UNSIGNED NULL,
    business_type VARCHAR(64) NULL,
    status ENUM('NOT_STARTED', 'IN_PROGRESS', 'COMPLETED') NOT NULL DEFAULT 'NOT_STARTED',
    current_step VARCHAR(64) NOT NULL DEFAULT 'welcome',
    completed_steps_json JSON NULL,
    skipped_steps_json JSON NULL,
    started_by_user_id BIGINT UNSIGNED NULL,
    completed_by_user_id BIGINT UNSIGNED NULL,
    started_at DATETIME NULL,
    completed_at DATETIME NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_onboarding_progress_company (company_id),
    CONSTRAINT fk_onboarding_progress_company FOREIGN KEY (company_id) REFERENCES companies (id) ON DELETE CASCADE,
    CONSTRAINT fk_onboarding_progress_plant FOREIGN KEY (plant_id) REFERENCES plants (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS onboarding_steps (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    company_id BIGINT UNSIGNED NOT NULL,
    step_key VARCHAR(64) NOT NULL,
    step_order INT UNSIGNED NOT NULL,
    status ENUM('PENDING', 'IN_PROGRESS', 'COMPLETED', 'SKIPPED') NOT NULL DEFAULT 'PENDING',
    is_required TINYINT(1) NOT NULL DEFAULT 0,
    payload_json JSON NULL,
    completed_by_user_id BIGINT UNSIGNED NULL,
    completed_at DATETIME NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_onboarding_step_company_key (company_id, step_key),
    INDEX idx_onboarding_steps_order (company_id, step_order),
    CONSTRAINT fk_onboarding_steps_company FOREIGN KEY (company_id) REFERENCES companies (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS weighbridges (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    company_id BIGINT UNSIGNED NOT NULL,
    plant_id BIGINT UNSIGNED NOT NULL,
    name VARCHAR(120) NOT NULL,
    code VARCHAR(40) NOT NULL,
    capacity_mt DECIMAL(10,2) NOT NULL DEFAULT 60.00,
    serial_number VARCHAR(80) NULL,
    calibration_due_date DATE NULL,
    status ENUM('ACTIVE', 'INACTIVE', 'MAINTENANCE') NOT NULL DEFAULT 'ACTIVE',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_weighbridge_company_code (company_id, code),
    INDEX idx_weighbridge_plant (company_id, plant_id),
    CONSTRAINT fk_weighbridge_company FOREIGN KEY (company_id) REFERENCES companies (id) ON DELETE CASCADE,
    CONSTRAINT fk_weighbridge_plant FOREIGN KEY (plant_id) REFERENCES plants (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS opening_stock (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    company_id BIGINT UNSIGNED NOT NULL,
    plant_id BIGINT UNSIGNED NOT NULL,
    product_id BIGINT UNSIGNED NULL,
    item_name VARCHAR(150) NOT NULL,
    unit VARCHAR(20) NOT NULL DEFAULT 'MT',
    quantity DECIMAL(14,3) NOT NULL DEFAULT 0.000,
    rate_paise BIGINT NOT NULL DEFAULT 0,
    total_value_paise BIGINT NOT NULL DEFAULT 0,
    as_of_date DATE NOT NULL,
    created_by_user_id BIGINT UNSIGNED NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_opening_stock_company_plant (company_id, plant_id),
    CONSTRAINT fk_opening_stock_company FOREIGN KEY (company_id) REFERENCES companies (id) ON DELETE CASCADE,
    CONSTRAINT fk_opening_stock_plant FOREIGN KEY (plant_id) REFERENCES plants (id) ON DELETE CASCADE,
    CONSTRAINT fk_opening_stock_product FOREIGN KEY (product_id) REFERENCES products (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS opening_balances (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    company_id BIGINT UNSIGNED NOT NULL,
    plant_id BIGINT UNSIGNED NULL,
    account_type ENUM('CASH', 'BANK', 'CUSTOMER_RECEIVABLE', 'SUPPLIER_PAYABLE') NOT NULL,
    party_name VARCHAR(160) NOT NULL,
    reference_id BIGINT UNSIGNED NULL,
    amount_paise BIGINT NOT NULL DEFAULT 0,
    balance_side ENUM('DEBIT', 'CREDIT') NOT NULL DEFAULT 'DEBIT',
    as_of_date DATE NOT NULL,
    notes VARCHAR(255) NULL,
    created_by_user_id BIGINT UNSIGNED NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_opening_balances_company (company_id, account_type),
    CONSTRAINT fk_opening_balances_company FOREIGN KEY (company_id) REFERENCES companies (id) ON DELETE CASCADE,
    CONSTRAINT fk_opening_balances_plant FOREIGN KEY (plant_id) REFERENCES plants (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
