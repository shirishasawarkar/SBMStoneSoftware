-- 0019_create_notification_settings.sql
-- Super Admin controls for which business notifications are sent to the Owner (and via Web Push).

CREATE TABLE IF NOT EXISTS notification_settings (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    company_id BIGINT UNSIGNED NOT NULL,
    event_key VARCHAR(64) NOT NULL,
    event_label VARCHAR(120) NOT NULL,
    category VARCHAR(48) NOT NULL DEFAULT 'General',
    send_to_owner TINYINT(1) NOT NULL DEFAULT 1,
    send_push TINYINT(1) NOT NULL DEFAULT 1,
    updated_by BIGINT UNSIGNED NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_notif_setting_company_event (company_id, event_key),
    KEY idx_notif_setting_company (company_id),
    CONSTRAINT fk_notif_setting_company FOREIGN KEY (company_id) REFERENCES companies (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
