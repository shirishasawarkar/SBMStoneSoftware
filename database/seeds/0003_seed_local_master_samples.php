<?php

declare(strict_types=1);

use App\Config\Config;

/**
 * Local dev baseline products, sample customer/supplier, and standard rates for Company 1.
 */
return static function (PDO $pdo, Config $config): void {
    if ($config->get('app.env', 'local') === 'production') {
        return;
    }

    $companyExists = $pdo->query('SELECT id FROM companies WHERE id = 1')->fetchColumn();
    if ($companyExists === false) {
        return;
    }

    $pdo->exec(
        "INSERT IGNORE INTO products (id, company_id, sku, name, category, hsn_code, default_unit, gst_rate_bps, is_active) VALUES
         (1, 1, 'RAW-BLD', 'Raw Quarry Boulder', 'RAW_MATERIAL', '25169090', 'MT', 500, 1),
         (2, 1, 'AGG-20', '20mm Crushed Aggregate', 'FINISHED_GOOD', '25171010', 'MT', 500, 1),
         (3, 1, 'AGG-10', '10mm Baby Jelly', 'FINISHED_GOOD', '25171010', 'MT', 500, 1),
         (4, 1, 'MSAND', 'Manufactured Sand (M-Sand)', 'FINISHED_GOOD', '25059000', 'MT', 500, 1),
         (5, 1, 'DUST', 'Crusher Stone Dust', 'BYPRODUCT', '25171090', 'MT', 500, 1)"
    );

    $pdo->exec(
        "INSERT IGNORE INTO customers (id, company_id, code, name, gstin, phone, billing_address, credit_limit_paise, credit_days, is_active) VALUES
         (1, 1, 'CUST-001', 'Deccan Infra Projects Ltd', '36AAACD1234F1Z2', '9849011223', 'Hyderabad, Telangana', 50000000, 30, 1)"
    );

    $pdo->exec(
        "INSERT IGNORE INTO suppliers (id, company_id, code, name, supplier_type, gstin, phone, address, is_active) VALUES
         (1, 1, 'SUP-001', 'Yadadri Quarry Logistics', 'BOULDER', '36AAACY5678G1Z9', '9849099887', 'Bhongir Quarry Belt', 1)"
    );

    $existingRates = (int) $pdo->query('SELECT COUNT(*) FROM product_rates WHERE company_id = 1')->fetchColumn();
    if ($existingRates === 0) {
        $pdo->exec(
            "INSERT INTO product_rates (company_id, plant_id, product_id, customer_id, unit_code, rate_paise, effective_from, is_active) VALUES
             (1, 1, 2, NULL, 'MT', 68000, '2026-01-01', 1),
             (1, 1, 3, NULL, 'MT', 71000, '2026-01-01', 1),
             (1, 1, 4, NULL, 'MT', 92000, '2026-01-01', 1)"
        );
    }
};
