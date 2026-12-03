CREATE TABLE IF NOT EXISTS saas_plans (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    code VARCHAR(40) NOT NULL UNIQUE,
    name VARCHAR(120) NOT NULL,
    monthly_price_paise BIGINT NOT NULL DEFAULT 0,
    max_plants INT NOT NULL DEFAULT 1,
    max_users INT NOT NULL DEFAULT 5,
    storage_quota_mb INT NOT NULL DEFAULT 1024,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS company_subscriptions (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    company_id BIGINT UNSIGNED NOT NULL UNIQUE,
    plan_id BIGINT UNSIGNED NOT NULL,
    status ENUM('TRIAL', 'ACTIVE', 'SUSPENDED', 'CANCELLED') NOT NULL DEFAULT 'TRIAL',
    starts_at DATE NOT NULL,
    ends_at DATE NULL,
    billing_gateway VARCHAR(40) NOT NULL DEFAULT 'LOCAL_MANUAL',
    external_ref VARCHAR(120) NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_csub_company FOREIGN KEY (company_id) REFERENCES companies (id) ON DELETE CASCADE,
    CONSTRAINT fk_csub_plan FOREIGN KEY (plan_id) REFERENCES saas_plans (id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS subscription_events (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    company_id BIGINT UNSIGNED NOT NULL,
    plan_id BIGINT UNSIGNED NULL,
    event_type VARCHAR(60) NOT NULL,
    amount_paise BIGINT NOT NULL DEFAULT 0,
    gateway_ref VARCHAR(120) NULL,
    notes VARCHAR(255) NULL,
    created_by BIGINT UNSIGNED NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_sub_evt_company (company_id, created_at),
    CONSTRAINT fk_sevt_company FOREIGN KEY (company_id) REFERENCES companies (id) ON DELETE CASCADE,
    CONSTRAINT fk_sevt_plan FOREIGN KEY (plan_id) REFERENCES saas_plans (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO saas_plans (id, code, name, monthly_price_paise, max_plants, max_users, storage_quota_mb, is_active) VALUES
(1, 'STARTER', 'Starter Quarry (1 Plant)', 299900, 1, 5, 1024, 1),
(2, 'GROWTH', 'Growth Multi-Plant (5 Plants)', 799900, 5, 25, 5120, 1),
(3, 'ENTERPRISE', 'Enterprise Group (Unlimited)', 1999900, 50, 500, 51200, 1);

INSERT IGNORE INTO company_subscriptions (company_id, plan_id, status, starts_at, billing_gateway)
SELECT id, 3, 'ACTIVE', CURDATE(), 'LOCAL_MANUAL' FROM companies WHERE id = 1;
