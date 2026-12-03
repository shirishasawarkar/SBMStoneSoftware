CREATE TABLE IF NOT EXISTS ai_query_logs (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    company_id BIGINT UNSIGNED NOT NULL,
    plant_id BIGINT UNSIGNED NULL,
    user_id BIGINT UNSIGNED NOT NULL,
    question VARCHAR(500) NOT NULL,
    resolved_tool VARCHAR(80) NOT NULL,
    status ENUM('COMPLETED', 'DENIED', 'DISABLED', 'FAILED') NOT NULL DEFAULT 'COMPLETED',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_aiq_company_user (company_id, user_id, created_at),
    CONSTRAINT fk_aiq_company FOREIGN KEY (company_id) REFERENCES companies (id) ON DELETE CASCADE,
    CONSTRAINT fk_aiq_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
