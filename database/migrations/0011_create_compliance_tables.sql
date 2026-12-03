CREATE TABLE IF NOT EXISTS compliance_documents (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    company_id BIGINT UNSIGNED NOT NULL,
    plant_id BIGINT UNSIGNED NOT NULL,
    document_type ENUM('CTO', 'CTE', 'QUARRY_LEASE', 'EXPLOSIVES', 'WEIGHBRIDGE_STAMPING', 'POLLUTION_CHECK', 'INSURANCE', 'OTHER') NOT NULL,
    document_number VARCHAR(80) NOT NULL,
    title VARCHAR(160) NOT NULL,
    issuing_authority VARCHAR(160) NULL,
    issue_date DATE NULL,
    expiry_date DATE NOT NULL,
    renewal_status ENUM('NONE', 'APPLIED', 'UNDER_REVIEW', 'APPROVED', 'REJECTED') NOT NULL DEFAULT 'NONE',
    renewal_applied_at DATE NULL,
    renewal_reference VARCHAR(100) NULL,
    renewal_notes VARCHAR(255) NULL,
    file_key VARCHAR(255) NULL,
    file_name VARCHAR(255) NULL,
    file_mime VARCHAR(100) NULL,
    file_size_bytes INT UNSIGNED NULL,
    created_by BIGINT UNSIGNED NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    KEY idx_comp_company_plant_expiry (company_id, plant_id, expiry_date),
    CONSTRAINT fk_comp_company FOREIGN KEY (company_id) REFERENCES companies (id) ON DELETE CASCADE,
    CONSTRAINT fk_comp_plant FOREIGN KEY (plant_id) REFERENCES plants (id) ON DELETE RESTRICT,
    CONSTRAINT fk_comp_user FOREIGN KEY (created_by) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS compliance_reminder_rules (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    company_id BIGINT UNSIGNED NOT NULL,
    document_type VARCHAR(40) NOT NULL DEFAULT 'ALL',
    lead_days INT NOT NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_comp_rem_rule (company_id, document_type, lead_days),
    CONSTRAINT fk_comp_rule_company FOREIGN KEY (company_id) REFERENCES companies (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
