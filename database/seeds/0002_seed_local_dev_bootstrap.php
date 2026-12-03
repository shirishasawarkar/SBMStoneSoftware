<?php

declare(strict_types=1);

use App\Config\Config;

/**
 * Local development bootstrap seed (idempotent).
 * Creates a baseline company, two plants, and initial Super Admin account for local testing.
 */
return static function (PDO $pdo, Config $config): void {
    if ($config->get('app.env', 'local') === 'production') {
        return;
    }

    $pdo->exec(
        "INSERT IGNORE INTO companies (id, code, legal_name, trade_name, gstin, pan, base_currency, tenant_status, is_active)
         VALUES (1, 'SBM-MAIN', 'SBM Stone Aggregates Pvt Ltd', 'SBM Stone', '36AABCS1429B1Z5', 'AABCS1429B', 'INR', 'ACTIVE', 1)"
    );

    $pdo->exec(
        "INSERT IGNORE INTO plants (id, company_id, code, name, location_address, state_code, weighbridge_unit, is_active) VALUES
         (1, 1, 'PLT-01', 'Bhongir Primary Crusher', 'Survey 42, Bhongir Quarry Zone, Telangana', '36', 'KG', 1),
         (2, 1, 'PLT-02', 'Nalgonda Secondary Plant', 'NH-65 Industrial Belt, Telangana', '36', 'KG', 1)"
    );

    $existingUser = $pdo->query("SELECT id FROM users WHERE email = 'admin@sbmstone.local'")->fetchColumn();
    if ($existingUser === false) {
        $passwordHash = password_hash('SbmAdmin@2026', PASSWORD_DEFAULT);
        $stmt = $pdo->prepare(
            "INSERT INTO users (email, phone, full_name, password_hash, is_super_admin, is_active)
             VALUES ('admin@sbmstone.local', '9848000001', 'SBM System Owner', :hash, 1, 1)"
        );
        $stmt->execute([':hash' => $passwordHash]);
        $userId = (int) $pdo->lastInsertId();
    } else {
        $userId = (int) $existingUser;
    }

    $stmtUcr = $pdo->prepare(
        "INSERT IGNORE INTO user_company_roles (user_id, company_id, role_id, all_plants, is_active)
         VALUES (:user_id, 1, 1, 1, 1)"
    );
    $stmtUcr->execute([':user_id' => $userId]);
};
