CREATE TABLE IF NOT EXISTS notifications (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    company_id BIGINT UNSIGNED NOT NULL,
    plant_id BIGINT UNSIGNED NULL,
    user_id BIGINT UNSIGNED NULL,
    category ENUM('COMPLIANCE_EXPIRY', 'PAYMENT_OVERDUE', 'MAINTENANCE_DUE', 'SYSTEM') NOT NULL DEFAULT 'SYSTEM',
    severity ENUM('INFO', 'WARNING', 'CRITICAL') NOT NULL DEFAULT 'INFO',
    title VARCHAR(180) NOT NULL,
    body VARCHAR(500) NOT NULL,
    entity_type VARCHAR(60) NULL,
    entity_id VARCHAR(60) NULL,
    dedup_key VARCHAR(120) NULL,
    is_read TINYINT(1) NOT NULL DEFAULT 0,
    read_at DATETIME NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_notif_company_dedup (company_id, dedup_key),
    KEY idx_notif_company_read (company_id, is_read, created_at),
    CONSTRAINT fk_notif_company FOREIGN KEY (company_id) REFERENCES companies (id) ON DELETE CASCADE,
    CONSTRAINT fk_notif_plant FOREIGN KEY (plant_id) REFERENCES plants (id) ON DELETE SET NULL,
    CONSTRAINT fk_notif_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS notification_logs (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    company_id BIGINT UNSIGNED NOT NULL,
    plant_id BIGINT UNSIGNED NULL,
    channel ENUM('IN_APP', 'EMAIL', 'SMS') NOT NULL,
    recipient VARCHAR(191) NOT NULL,
    template_code VARCHAR(80) NOT NULL,
    subject VARCHAR(200) NULL,
    message_preview VARCHAR(500) NOT NULL,
    dedup_key VARCHAR(120) NULL,
    status ENUM('SENT', 'FAILED', 'SKIPPED') NOT NULL DEFAULT 'SENT',
    error_message VARCHAR(255) NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_nlog_company_channel_dedup (company_id, channel, dedup_key),
    KEY idx_nlog_company_date (company_id, created_at),
    CONSTRAINT fk_nlog_company FOREIGN KEY (company_id) REFERENCES companies (id) ON DELETE CASCADE,
    CONSTRAINT fk_nlog_plant FOREIGN KEY (plant_id) REFERENCES plants (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS notification_templates (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    company_id BIGINT UNSIGNED NULL,
    template_code VARCHAR(80) NOT NULL,
    channel ENUM('EMAIL', 'SMS', 'IN_APP') NOT NULL,
    subject_template VARCHAR(200) NULL,
    body_template TEXT NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_ntpl_code_channel (company_id, template_code, channel)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
