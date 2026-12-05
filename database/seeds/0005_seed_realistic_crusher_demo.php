<?php

declare(strict_types=1);

use App\Config\Config;

/**
 * Realistic end-to-end Stone Crusher Business demo dataset for Company 1 (SBM-MAIN).
 * Demonstrates real crusher workflows: quarry boulders -> crusher yield -> weighbridge -> multi-dispatch -> GST invoices -> advances -> HR payroll -> machinery -> compliance expiry.
 * Idempotent & disabled when APP_ENV=production.
 */
return static function (PDO $pdo, Config $config): void {
    if ($config->get('app.env', 'local') === 'production') {
        return;
    }

    $companyExists = $pdo->query('SELECT id FROM companies WHERE id = 1')->fetchColumn();
    if ($companyExists === false) {
        return;
    }

    $alreadySeeded = (int) $pdo->query("SELECT COUNT(*) FROM bookings WHERE company_id = 1 AND booking_number = 'BK-2026-001'")->fetchColumn();
    if ($alreadySeeded > 0) {
        return;
    }

    $today = date('Y-m-d');
    $yesterday = date('Y-m-d', strtotime('-1 day'));
    $fiveDaysAgo = date('Y-m-d', strtotime('-5 days'));
    $tenDaysAgo = date('Y-m-d', strtotime('-10 days'));
    $twentyDaysAgo = date('Y-m-d', strtotime('-20 days'));
    $inEighteenDays = date('Y-m-d', strtotime('+18 days'));
    $inSixMonths = date('Y-m-d', strtotime('+180 days'));
    $periodMonth = date('Y-m');

    $adminUserId = (int) ($pdo->query("SELECT id FROM users WHERE email = 'admin@sbmstone.local' LIMIT 1")->fetchColumn() ?: 1);

    // 1. Additional Customers & Suppliers + Plant 2 Rates
        $pdo->exec(
            "INSERT IGNORE INTO customers (company_id, code, name, gstin, phone, email, billing_address, credit_limit_paise, credit_days, is_active) VALUES
             (1, 'CUST-LNT', 'L&T Infra Highways Ltd', '36AAACL0140P1Z8', '9849100201', 'procurement.hyd@lntinfra.local', 'ORR Exit 12, Hyderabad, Telangana', 250000000, 30, 1),
             (1, 'CUST-RMC', 'Deccan ReadyMix Concrete Pvt Ltd', '36AABCD8821K1Z2', '9849200302', 'accounts@deccanrmc.local', 'Nacharam Industrial Area, Telangana', 100000000, 15, 1),
             (1, 'CUST-SSB', 'Sri Sai Builders & Infra', '29AABCS4412M1Z9', '9849300403', 'billing@srisaibuilders.local', 'Bengaluru Highway Sector, Karnataka', 75000000, 15, 1)"
        );

        $custLnt = (int) $pdo->query("SELECT id FROM customers WHERE company_id = 1 AND code = 'CUST-LNT'")->fetchColumn();
        $custRmc = (int) $pdo->query("SELECT id FROM customers WHERE company_id = 1 AND code = 'CUST-RMC'")->fetchColumn();
        $custSsb = (int) $pdo->query("SELECT id FROM customers WHERE company_id = 1 AND code = 'CUST-SSB'")->fetchColumn();

        $pdo->exec(
            "INSERT IGNORE INTO suppliers (company_id, code, name, supplier_type, gstin, phone, email, address, is_active) VALUES
             (1, 'SUP-DSL', 'Bhongir HPCL Diesel & Lubes', 'FUEL', '36AABCH9920L1Z4', '9849500501', 'sales@bhongirfuels.local', 'NH-163 Bhongir Bypass, Telangana', 1),
             (1, 'SUP-SPR', 'Metso & Sandvik Crusher Spares', 'SPARES', '36AABCM7711P1Z1', '9849600602', 'spares@crushersupport.local', 'Jeedimetla Phase II, Hyderabad', 1)"
        );
        $supBoulder = 1;
        $supDiesel = (int) $pdo->query("SELECT id FROM suppliers WHERE company_id = 1 AND code = 'SUP-DSL'")->fetchColumn();
        $supSpares = (int) $pdo->query("SELECT id FROM suppliers WHERE company_id = 1 AND code = 'SUP-SPR'")->fetchColumn();

        // Standard rates for Dust + Plant 2 + L&T negotiated rate
        $pdo->exec(
            "INSERT IGNORE INTO product_rates (company_id, plant_id, product_id, customer_id, unit_code, rate_paise, effective_from, is_active) VALUES
             (1, 1, 5, NULL, 'MT', 42000, '2026-01-01', 1),
             (1, 2, 2, NULL, 'MT', 69000, '2026-01-01', 1),
             (1, 2, 3, NULL, 'MT', 72000, '2026-01-01', 1),
             (1, 2, 4, NULL, 'MT', 95000, '2026-01-01', 1),
             (1, 1, 2, {$custLnt}, 'MT', 68000, '2026-01-01', 1)"
        );

        // 2. Vehicles & Drivers
        $pdo->exec(
            "INSERT IGNORE INTO vehicles (company_id, plant_id, registration_no, ownership_type, vehicle_type, default_tare_kg, capacity_kg, is_active) VALUES
             (1, 1, 'TS09UC4512', 'OWNED', '12-Wheeler Tipper', 10200, 28000, 1),
             (1, 1, 'TS09UC8821', 'OWNED', '10-Wheeler Tipper', 9100, 22000, 1),
             (1, 1, 'TS08TA9910', 'CUSTOMER', '14-Wheeler Taurus', 11400, 32000, 1),
             (1, 2, 'AP28DB7721', 'HIRED', '12-Wheeler Tipper', 10500, 28000, 1)"
        );
        $veh1 = (int) $pdo->query("SELECT id FROM vehicles WHERE company_id = 1 AND registration_no = 'TS09UC4512'")->fetchColumn();
        $veh2 = (int) $pdo->query("SELECT id FROM vehicles WHERE company_id = 1 AND registration_no = 'TS09UC8821'")->fetchColumn();
        $veh3 = (int) $pdo->query("SELECT id FROM vehicles WHERE company_id = 1 AND registration_no = 'TS08TA9910'")->fetchColumn();
        $veh4 = (int) $pdo->query("SELECT id FROM vehicles WHERE company_id = 1 AND registration_no = 'AP28DB7721'")->fetchColumn();

        $pdo->exec(
            "INSERT INTO drivers (company_id, plant_id, full_name, phone, license_no, license_expiry, is_active) VALUES
             (1, 1, 'Ramesh Goud', '9848112201', 'TS09-2019001122', '2028-06-30', 1),
             (1, 1, 'Venkatesh Yadav', '9848112202', 'TS09-2020004411', '2027-09-15', 1),
             (1, 2, 'Srinivasulu Reddy', '9848112203', 'TS05-2018008819', '2027-03-31', 1)"
        );
        $drv1 = (int) $pdo->query("SELECT id FROM drivers WHERE company_id = 1 AND license_no = 'TS09-2019001122'")->fetchColumn();
        $drv2 = (int) $pdo->query("SELECT id FROM drivers WHERE company_id = 1 AND license_no = 'TS09-2020004411'")->fetchColumn();
        $drv3 = (int) $pdo->query("SELECT id FROM drivers WHERE company_id = 1 AND license_no = 'TS05-2018008819'")->fetchColumn();

        // 3. Quotations, Bookings, Sales Orders & Customer Advances
        $pdo->exec(
            "INSERT INTO quotations (company_id, plant_id, customer_id, quote_number, quote_date, valid_until, status, total_paise, notes, created_by_user_id) VALUES
             (1, 1, {$custLnt}, 'QT-2026-001', '{$twentyDaysAgo}', '{$inEighteenDays}', 'ACCEPTED', 35700000, 'ORR Highway Contract - 500 MT 20mm Aggregate', {$adminUserId}),
             (1, 1, {$custSsb}, 'QT-2026-002', '{$tenDaysAgo}', '{$inEighteenDays}', 'SENT', 18637500, '10mm Baby Jelly Supply Quote', {$adminUserId})"
        );
        $qt1 = (int) $pdo->query("SELECT id FROM quotations WHERE company_id = 1 AND quote_number = 'QT-2026-001'")->fetchColumn();
        $qt2 = (int) $pdo->query("SELECT id FROM quotations WHERE company_id = 1 AND quote_number = 'QT-2026-002'")->fetchColumn();

        $pdo->exec(
            "INSERT INTO quotation_items (quotation_id, product_id, quantity, unit_code, unit_rate_paise, gst_rate_bps, line_total_paise) VALUES
             ({$qt1}, 2, 500.000, 'MT', 68000, 500, 35700000),
             ({$qt2}, 3, 250.000, 'MT', 71000, 500, 18637500)"
        );

        $pdo->exec(
            "INSERT INTO bookings (company_id, plant_id, customer_id, quotation_id, booking_number, booking_date, product_id, unit_code, booked_qty, dispatched_qty, cancelled_qty, agreed_rate_paise, status, notes, created_by_user_id) VALUES
             (1, 1, {$custLnt}, {$qt1}, 'BK-2026-001', '{$twentyDaysAgo}', 2, 'MT', 500.000, 180.000, 0.000, 68000, 'PARTIAL', 'Multi-dispatch highway package (320 MT remaining)', {$adminUserId}),
             (1, 1, {$custRmc}, NULL, 'BK-2026-002', '{$tenDaysAgo}', 4, 'MT', 120.000, 120.000, 0.000, 95000, 'COMPLETED', 'M-Sand batching plant supply', {$adminUserId}),
             (1, 2, {$custSsb}, {$qt2}, 'BK-2026-003', '{$fiveDaysAgo}', 3, 'MT', 250.000, 60.000, 0.000, 72000, 'PARTIAL', '10mm aggregate inter-state supply', {$adminUserId})"
        );
        $bk1 = (int) $pdo->query("SELECT id FROM bookings WHERE company_id = 1 AND booking_number = 'BK-2026-001'")->fetchColumn();
        $bk2 = (int) $pdo->query("SELECT id FROM bookings WHERE company_id = 1 AND booking_number = 'BK-2026-002'")->fetchColumn();
        $bk3 = (int) $pdo->query("SELECT id FROM bookings WHERE company_id = 1 AND booking_number = 'BK-2026-003'")->fetchColumn();

        $pdo->exec(
            "INSERT INTO sales_orders (company_id, plant_id, customer_id, booking_id, order_number, order_date, product_id, ordered_qty, unit_code, delivery_site, status, created_by_user_id) VALUES
             (1, 1, {$custLnt}, {$bk1}, 'SO-2026-001', '{$twentyDaysAgo}', 2, 180.000, 'MT', 'ORR Junction Ghatkesar', 'DISPATCHED', {$adminUserId}),
             (1, 2, {$custSsb}, {$bk3}, 'SO-2026-002', '{$fiveDaysAgo}', 3, 60.000, 'MT', 'Bidar Road Concrete Yard', 'OPEN', {$adminUserId})"
        );
        $so1 = (int) $pdo->query("SELECT id FROM sales_orders WHERE company_id = 1 AND order_number = 'SO-2026-001'")->fetchColumn();
        $so2 = (int) $pdo->query("SELECT id FROM sales_orders WHERE company_id = 1 AND order_number = 'SO-2026-002'")->fetchColumn();

        // Advances: ₹2,50,000 from L&T (₹1,22,400 allocated to INV-1, ₹1,27,600 remaining liability!) + ₹50,000 unallocated from Sri Sai
        $pdo->exec(
            "INSERT INTO advances (company_id, plant_id, customer_id, booking_id, receipt_number, received_date, amount_paise, unallocated_paise, payment_mode, reference_no, status, idempotency_key, created_by_user_id) VALUES
             (1, 1, {$custLnt}, {$bk1}, 'ADV-2026-001', '{$twentyDaysAgo}', 25000000, 12760000, 'NEFT_RTGS', 'UTR-LNT-884210', 'PARTIAL', 'seed_adv_1', {$adminUserId}),
             (1, 2, {$custSsb}, {$bk3}, 'ADV-2026-002', '{$fiveDaysAgo}', 5000000, 5000000, 'UPI', 'UPI-SSB-339120', 'UNALLOCATED', 'seed_adv_2', {$adminUserId})"
        );
        $adv1 = (int) $pdo->query("SELECT id FROM advances WHERE company_id = 1 AND receipt_number = 'ADV-2026-001'")->fetchColumn();

        // 4. Inventory & Crusher Production (Maintaining SUM(stock_transactions.qty_delta) == inventory_items.current_qty)
        $upsertStock = static function (PDO $pdo, int $plantId, int $prodId, string $txnType, string $delta, string $refType, int $refId, string $reason, int $actor, ?int $approver = null): int {
            $sel = $pdo->prepare('SELECT id, current_qty FROM inventory_items WHERE company_id = 1 AND plant_id = :pid AND product_id = :prod AND unit_code = "MT" LIMIT 1');
            $sel->execute([':pid' => $plantId, ':prod' => $prodId]);
            $item = $sel->fetch(PDO::FETCH_ASSOC);
            if (!$item) {
                $pdo->prepare('INSERT INTO inventory_items (company_id, plant_id, product_id, unit_code, current_qty, reorder_level_qty) VALUES (1, :pid, :prod, "MT", 0.000, 50.000)')
                    ->execute([':pid' => $plantId, ':prod' => $prodId]);
                $itemId = (int) $pdo->lastInsertId();
                $cur = '0.000';
            } else {
                $itemId = (int) $item['id'];
                $cur = (string) $item['current_qty'];
            }
            $newBal = bcadd($cur, $delta, 3);
            $pdo->prepare('UPDATE inventory_items SET current_qty = :bal WHERE id = :id')->execute([':bal' => $newBal, ':id' => $itemId]);
            $pdo->prepare(
                'INSERT INTO stock_transactions (company_id, plant_id, inventory_item_id, product_id, txn_type, qty_delta, balance_after_qty, reference_type, reference_id, reason, approved_by_user_id, created_by_user_id)
                 VALUES (1, :pid, :iid, :prod, :tt, :qd, :baq, :rt, :rid, :rsn, :app, :uid)'
            )->execute([
                ':pid' => $plantId,
                ':iid' => $itemId,
                ':prod' => $prodId,
                ':tt' => $txnType,
                ':qd' => $delta,
                ':baq' => $newBal,
                ':rt' => $refType,
                ':rid' => $refId,
                ':rsn' => $reason,
                ':app' => $approver,
                ':uid' => $actor,
            ]);
            return $itemId;
        };

        // Raw Boulder Inward
        $upsertStock($pdo, 1, 1, 'INWARD_PURCHASE', '1200.000', 'inward_receipt', 101, 'Quarry Blast Lot #QB-41 (Yadadri)', $adminUserId);
        $upsertStock($pdo, 2, 1, 'INWARD_PURCHASE', '650.000', 'inward_receipt', 102, 'Quarry Blast Lot #QB-42 (Nalgonda)', $adminUserId);

        // Crusher Production Batches
        $pdo->exec(
            "INSERT INTO production_records (company_id, plant_id, batch_number, shift_date, shift_code, input_product_id, input_unit_code, input_consumed_qty, running_hours, status, created_by_user_id) VALUES
             (1, 1, 'BATCH-P1-001', '{$tenDaysAgo}', 'DAY', 1, 'MT', 600.000, 8.50, 'POSTED', {$adminUserId}),
             (1, 2, 'BATCH-P2-001', '{$fiveDaysAgo}', 'DAY', 1, 'MT', 350.000, 6.00, 'POSTED', {$adminUserId})"
        );
        $pr1 = (int) $pdo->query("SELECT id FROM production_records WHERE company_id = 1 AND batch_number = 'BATCH-P1-001'")->fetchColumn();
        $pr2 = (int) $pdo->query("SELECT id FROM production_records WHERE company_id = 1 AND batch_number = 'BATCH-P2-001'")->fetchColumn();

        $pdo->exec(
            "INSERT INTO production_outputs (production_record_id, output_product_id, unit_code, output_qty, yield_percent) VALUES
             ({$pr1}, 2, 'MT', 252.000, 42.00),
             ({$pr1}, 3, 'MT', 144.000, 24.00),
             ({$pr1}, 4, 'MT', 132.000, 22.00),
             ({$pr1}, 5, 'MT', 60.000, 10.00),
             ({$pr2}, 2, 'MT', 154.000, 44.00),
             ({$pr2}, 3, 'MT', 84.000, 24.00),
             ({$pr2}, 4, 'MT', 70.000, 20.00),
             ({$pr2}, 5, 'MT', 35.000, 10.00)"
        );

        // Ledger updates for Production Consumption & Output
        $upsertStock($pdo, 1, 1, 'PRODUCTION_CONSUME', '-600.000', 'production_record', $pr1, 'Crusher Batch BATCH-P1-001', $adminUserId);
        $p1Agg20Item = $upsertStock($pdo, 1, 2, 'PRODUCTION_OUTPUT', '252.000', 'production_record', $pr1, 'Yield 42% 20mm Aggregate', $adminUserId);
        $upsertStock($pdo, 1, 3, 'PRODUCTION_OUTPUT', '144.000', 'production_record', $pr1, 'Yield 24% 10mm Aggregate', $adminUserId);
        $upsertStock($pdo, 1, 4, 'PRODUCTION_OUTPUT', '132.000', 'production_record', $pr1, 'Yield 22% M-Sand', $adminUserId);
        $upsertStock($pdo, 1, 5, 'PRODUCTION_OUTPUT', '60.000', 'production_record', $pr1, 'Yield 10% Quarry Dust', $adminUserId);

        $upsertStock($pdo, 2, 1, 'PRODUCTION_CONSUME', '-350.000', 'production_record', $pr2, 'Crusher Batch BATCH-P2-001', $adminUserId);
        $upsertStock($pdo, 2, 2, 'PRODUCTION_OUTPUT', '154.000', 'production_record', $pr2, 'Yield 44% 20mm Aggregate', $adminUserId);
        $upsertStock($pdo, 2, 3, 'PRODUCTION_OUTPUT', '84.000', 'production_record', $pr2, 'Yield 24% 10mm Aggregate', $adminUserId);
        $upsertStock($pdo, 2, 4, 'PRODUCTION_OUTPUT', '70.000', 'production_record', $pr2, 'Yield 20% M-Sand', $adminUserId);
        $upsertStock($pdo, 2, 5, 'PRODUCTION_OUTPUT', '35.000', 'production_record', $pr2, 'Yield 10% Quarry Dust', $adminUserId);

        // 5. Weighbridge Entries (showing Gross-Tare=Net, Voided Audit, and active TARE_ONLY truck)
        $pdo->exec(
            "INSERT INTO weighbridge_entries (company_id, plant_id, ticket_no, direction, vehicle_id, vehicle_no_snapshot, driver_id, gross_weight_kg, tare_weight_kg, net_weight_kg, gross_at, tare_at, operator_user_id, status, void_reason) VALUES
             (1, 1, 'WB-P1-0001', 'OUTWARD_SALE', {$veh1}, 'TS09UC4512', {$drv1}, 190200, 10200, 180000, '{$tenDaysAgo} 14:20:00', '{$tenDaysAgo} 13:45:00', {$adminUserId}, 'COMPLETED', NULL),
             (1, 1, 'WB-P1-0002', 'OUTWARD_SALE', {$veh3}, 'TS08TA9910', {$drv2}, 131400, 11400, 120000, '{$fiveDaysAgo} 11:15:00', '{$fiveDaysAgo} 10:30:00', {$adminUserId}, 'COMPLETED', NULL),
             (1, 1, 'WB-P1-0003', 'OUTWARD_SALE', {$veh2}, 'TS09UC8821', {$drv2}, 28100, 9100, 19000, '{$yesterday} 16:00:00', '{$yesterday} 15:30:00', {$adminUserId}, 'VOID', 'Wrong vehicle plate selected by operator; re-weighed safely'),
             (1, 1, 'WB-P1-0004', 'OUTWARD_SALE', {$veh1}, 'TS09UC4512', {$drv1}, NULL, 10200, NULL, NULL, '{$today} 08:30:00', {$adminUserId}, 'TARE_ONLY', NULL)"
        );
        $wb1 = (int) $pdo->query("SELECT id FROM weighbridge_entries WHERE company_id = 1 AND ticket_no = 'WB-P1-0001'")->fetchColumn();
        $wb2 = (int) $pdo->query("SELECT id FROM weighbridge_entries WHERE company_id = 1 AND ticket_no = 'WB-P1-0002'")->fetchColumn();

        // 6. Dispatches (linked to Bookings, Sales Orders & Weighbridge + Stock Deductions!)
        $pdo->exec(
            "INSERT INTO dispatches (company_id, plant_id, dispatch_number, dispatch_date, customer_id, booking_id, sales_order_id, weighbridge_entry_id, product_id, unit_code, quantity, rate_paise, line_amount_paise, vehicle_id, driver_id, challan_no, delivery_status, delivered_at, idempotency_key, created_by_user_id) VALUES
             (1, 1, 'DSP-2026-0001', '{$tenDaysAgo}', {$custLnt}, {$bk1}, {$so1}, {$wb1}, 2, 'MT', 180.000, 68000, 12240000, {$veh1}, {$drv1}, 'DC-P1-0001', 'DELIVERED', '{$tenDaysAgo} 16:00:00', 'seed_dsp_1', {$adminUserId}),
             (1, 1, 'DSP-2026-0002', '{$fiveDaysAgo}', {$custRmc}, {$bk2}, NULL, {$wb2}, 4, 'MT', 120.000, 95000, 11400000, {$veh3}, {$drv2}, 'DC-P1-0002', 'DELIVERED', '{$fiveDaysAgo} 13:10:00', 'seed_dsp_2', {$adminUserId}),
             (1, 2, 'DSP-2026-0003', '{$fiveDaysAgo}', {$custSsb}, {$bk3}, {$so2}, NULL, 3, 'MT', 60.000, 72000, 4320000, {$veh4}, {$drv3}, 'DC-P2-0001', 'DELIVERED', '{$fiveDaysAgo} 17:45:00', 'seed_dsp_3', {$adminUserId}),
             (1, 1, 'DSP-2026-0004', '{$yesterday}', 1, NULL, NULL, NULL, 5, 'MT', 25.000, 42000, 1050000, {$veh2}, {$drv2}, 'DC-P1-0003', 'DELIVERED', '{$yesterday} 17:30:00', 'seed_dsp_4', {$adminUserId})"
        );
        $dsp1 = (int) $pdo->query("SELECT id FROM dispatches WHERE company_id = 1 AND dispatch_number = 'DSP-2026-0001'")->fetchColumn();
        $dsp2 = (int) $pdo->query("SELECT id FROM dispatches WHERE company_id = 1 AND dispatch_number = 'DSP-2026-0002'")->fetchColumn();
        $dsp3 = (int) $pdo->query("SELECT id FROM dispatches WHERE company_id = 1 AND dispatch_number = 'DSP-2026-0003'")->fetchColumn();
        $dsp4 = (int) $pdo->query("SELECT id FROM dispatches WHERE company_id = 1 AND dispatch_number = 'DSP-2026-0004'")->fetchColumn();

        $upsertStock($pdo, 1, 2, 'DISPATCH_OUT', '-180.000', 'dispatch', $dsp1, 'Dispatch DSP-2026-0001 to L&T', $adminUserId);
        $upsertStock($pdo, 1, 4, 'DISPATCH_OUT', '-120.000', 'dispatch', $dsp2, 'Dispatch DSP-2026-0002 to Deccan RMC', $adminUserId);
        $upsertStock($pdo, 2, 3, 'DISPATCH_OUT', '-60.000', 'dispatch', $dsp3, 'Dispatch DSP-2026-0003 to Sri Sai Builders', $adminUserId);
        $upsertStock($pdo, 1, 5, 'DISPATCH_OUT', '-25.000', 'dispatch', $dsp4, 'Dispatch DSP-2026-0004 Quarry Dust', $adminUserId);

        // Authorized Stock Adjustment + 1 Pending Request awaiting Approval
        $pdo->exec(
            "INSERT INTO stock_adjustments (company_id, plant_id, inventory_item_id, adjustment_qty, allow_negative, reason, requested_by_user_id, approved_by_user_id, status, reviewed_at) VALUES
             (1, 1, {$p1Agg20Item}, -2.000, 0, 'Monsoon moisture & weighbridge calibration variance', {$adminUserId}, {$adminUserId}, 'APPROVED', '{$yesterday} 18:00:00'),
             (1, 1, {$p1Agg20Item}, -5.500, 0, 'Yard stock re-measurement shortfall — pending Owner/Manager approval', {$adminUserId}, NULL, 'PENDING', NULL)"
        );
        $adj1 = (int) $pdo->query("SELECT id FROM stock_adjustments WHERE company_id = 1 AND status = 'APPROVED' ORDER BY id DESC LIMIT 1")->fetchColumn();
        $upsertStock($pdo, 1, 2, 'ADJUSTMENT_OUT', '-2.000', 'stock_adjustment', $adj1, 'Approved monsoon moisture variance', $adminUserId, $adminUserId);

        // 7. Invoices (3 FINALIZED + 1 DRAFT), Credit Note, Supplier Bills, Payments & Allocations
        // INV 1: L&T 180 MT 20mm @ 680 = 1,22,400 + 5% (CGST 3060 + SGST 3060 = 6,120) = 1,28,520.00 (12,852,000 paise); Advance allocated 12,240,000 + Credit Note 612,000 -> Settled cleanly!
        // INV 2: Deccan RMC 120 MT M-Sand @ 950 = 1,14,000 + 5% (5,700) = 1,19,700.00 (11,970,000 paise); Receipt allocated 7,000,000 -> ₹49,700.00 overdue!
        // INV 3: Sri Sai 60 MT 10mm @ 720 = 43,200 + 5% IGST (2,160) = 45,360.00 (4,536,000 paise) -> ₹45,360.00 overdue!
        // INV 4: DRAFT for Deccan Infra Quarry Dust 25 MT @ 420 = 10,500 + 5% = 11,025.00
        $pdo->exec(
            "INSERT INTO invoices (company_id, plant_id, customer_id, invoice_number, invoice_date, due_date, is_inter_state, subtotal_paise, tax_paise, round_off_paise, total_paise, allocated_paise, status, finalized_at, finalized_by_user_id, created_by_user_id) VALUES
             (1, 1, {$custLnt}, 'INV/26-27/0001', '{$tenDaysAgo}', '{$inEighteenDays}', 0, 12240000, 612000, 0, 12852000, 12240000, 'FINALIZED', '{$tenDaysAgo} 17:00:00', {$adminUserId}, {$adminUserId}),
             (1, 1, {$custRmc}, 'INV/26-27/0002', '{$tenDaysAgo}', '{$yesterday}', 0, 11400000, 570000, 0, 11970000, 7000000, 'FINALIZED', '{$tenDaysAgo} 18:10:00', {$adminUserId}, {$adminUserId}),
             (1, 2, {$custSsb}, 'INV/26-27/0003', '{$fiveDaysAgo}', '{$yesterday}', 1, 4320000, 216000, 0, 4536000, 0, 'FINALIZED', '{$fiveDaysAgo} 19:00:00', {$adminUserId}, {$adminUserId}),
             (1, 1, 1, 'DRAFT-2612-0004', '{$yesterday}', '{$inEighteenDays}', 0, 1050000, 52500, 0, 1102500, 0, 'DRAFT', NULL, NULL, {$adminUserId})"
        );
        $inv1 = (int) $pdo->query("SELECT id FROM invoices WHERE company_id = 1 AND invoice_number = 'INV/26-27/0001'")->fetchColumn();
        $inv2 = (int) $pdo->query("SELECT id FROM invoices WHERE company_id = 1 AND invoice_number = 'INV/26-27/0002'")->fetchColumn();
        $inv3 = (int) $pdo->query("SELECT id FROM invoices WHERE company_id = 1 AND invoice_number = 'INV/26-27/0003'")->fetchColumn();
        $inv4 = (int) $pdo->query("SELECT id FROM invoices WHERE company_id = 1 AND invoice_number = 'DRAFT-2612-0004'")->fetchColumn();

        $pdo->exec(
            "INSERT INTO invoice_items (invoice_id, dispatch_id, product_id, description, hsn_code, quantity, unit_code, unit_rate_paise, gst_rate_bps, taxable_paise, cgst_paise, sgst_paise, igst_paise, total_paise) VALUES
             ({$inv1}, {$dsp1}, 2, '20mm Crushed Aggregate (DC-P1-0001)', '25171010', 180.000, 'MT', 68000, 500, 12240000, 306000, 306000, 0, 12852000),
             ({$inv2}, {$dsp2}, 4, 'Manufactured Sand (M-Sand) (DC-P1-0002)', '25059000', 120.000, 'MT', 95000, 500, 11400000, 285000, 285000, 0, 11970000),
             ({$inv3}, {$dsp3}, 3, '10mm Baby Jelly (DC-P2-0001)', '25171010', 60.000, 'MT', 72000, 500, 4320000, 0, 0, 216000, 4536000),
             ({$inv4}, {$dsp4}, 5, 'Crusher Stone Dust (DC-P1-0003)', '25171090', 25.000, 'MT', 42000, 500, 1050000, 26250, 26250, 0, 1102500)"
        );

        $pdo->exec(
            "INSERT INTO credit_debit_notes (company_id, plant_id, customer_id, invoice_id, note_type, note_number, note_date, reason, total_paise, status, idempotency_key, created_by_user_id) VALUES
             (1, 1, {$custLnt}, {$inv1}, 'CREDIT_NOTE', 'CN/26-27/0001', '{$fiveDaysAgo}', 'Approved transit dust & weighbridge tolerance deduction', 612000, 'POSTED', 'seed_cn_1', {$adminUserId})"
        );

        $pdo->exec(
            "INSERT INTO supplier_bills (company_id, plant_id, supplier_id, bill_number, bill_date, due_date, total_paise, paid_paise, status, notes, created_by_user_id) VALUES
             (1, 1, {$supDiesel}, 'HPCL-DEC-441', '{$tenDaysAgo}', '{$inEighteenDays}', 18500000, 10000000, 'PARTIAL', 'Bulk HSD Diesel Tanker 2,000L', {$adminUserId}),
             (1, 1, {$supSpares}, 'METSO-9921', '{$fiveDaysAgo}', '{$inEighteenDays}', 6450000, 0, 'POSTED', 'Jaw toggle plate & manganese liner set', {$adminUserId})"
        );
        $bill1 = (int) $pdo->query("SELECT id FROM supplier_bills WHERE company_id = 1 AND bill_number = 'HPCL-DEC-441'")->fetchColumn();

        $pdo->exec(
            "INSERT INTO payments (company_id, plant_id, direction, party_type, party_id, payment_number, payment_date, amount_paise, unallocated_paise, payment_mode, reference_no, idempotency_key, created_by_user_id) VALUES
             (1, 1, 'RECEIPT_FROM_CUSTOMER', 'CUSTOMER', {$custRmc}, 'RCPT-2026-001', '{$fiveDaysAgo}', 7000000, 0, 'NEFT_RTGS', 'NEFT-RMC-77412', 'seed_pay_1', {$adminUserId}),
             (1, 1, 'PAYMENT_TO_SUPPLIER', 'SUPPLIER', {$supDiesel}, 'PAY-2026-001', '{$yesterday}', 10000000, 0, 'NEFT_RTGS', 'NEFT-HPCL-8812', 'seed_pay_2', {$adminUserId})"
        );
        $pay1 = (int) $pdo->query("SELECT id FROM payments WHERE company_id = 1 AND payment_number = 'RCPT-2026-001'")->fetchColumn();
        $pay2 = (int) $pdo->query("SELECT id FROM payments WHERE company_id = 1 AND payment_number = 'PAY-2026-001'")->fetchColumn();

        $pdo->exec(
            "INSERT INTO payment_allocations (company_id, payment_id, advance_id, target_type, target_id, allocated_paise, created_by_user_id) VALUES
             (1, NULL, {$adv1}, 'INVOICE', {$inv1}, 12240000, {$adminUserId}),
             (1, {$pay1}, NULL, 'INVOICE', {$inv2}, 7000000, {$adminUserId}),
             (1, {$pay2}, NULL, 'SUPPLIER_BILL', {$bill1}, 10000000, {$adminUserId})"
        );

        // 8. HR Employees, Advances, Attendance & Payroll
        $pdo->exec(
            "INSERT INTO employees (company_id, plant_id, employee_code, full_name, category, designation, phone, wage_type, base_rate_paise, overtime_hourly_paise, advance_balance_paise, joined_on, is_active) VALUES
             (1, 1, 'EMP-001', 'Maheshwar Rao', 'STAFF', 'Crusher Plant Supervisor', '9848201101', 'MONTHLY', 3800000, 0, 0, '2024-03-01', 1),
             (1, 1, 'EMP-002', 'Narasimha Chary', 'LABOUR', 'Primary Jaw Operator', '9848201102', 'DAILY', 85000, 12000, 500000, '2024-06-15', 1),
             (1, 1, 'EMP-003', 'Kiran Kumar', 'STAFF', 'Weighbridge Operator', '9848201103', 'MONTHLY', 2200000, 0, 0, '2025-01-10', 1),
             (1, 1, 'EMP-004', 'Mallesh Goud', 'LABOUR', 'Loader & Dumper Helper', '9848201104', 'DAILY', 65000, 9000, 200000, '2025-05-01', 1),
             (1, 2, 'EMP-005', 'Satyanarayana V', 'CONTRACT', 'Cone Screen Technician', '9848201105', 'DAILY', 90000, 13000, 0, '2025-09-01', 1)"
        );
        $emp1 = (int) $pdo->query("SELECT id FROM employees WHERE company_id = 1 AND employee_code = 'EMP-001'")->fetchColumn();
        $emp2 = (int) $pdo->query("SELECT id FROM employees WHERE company_id = 1 AND employee_code = 'EMP-002'")->fetchColumn();
        $emp3 = (int) $pdo->query("SELECT id FROM employees WHERE company_id = 1 AND employee_code = 'EMP-003'")->fetchColumn();
        $emp4 = (int) $pdo->query("SELECT id FROM employees WHERE company_id = 1 AND employee_code = 'EMP-004'")->fetchColumn();

        $pdo->exec(
            "INSERT INTO employee_advances (company_id, plant_id, employee_id, advance_date, amount_paise, notes, created_by) VALUES
             (1, 1, {$emp2}, '{$tenDaysAgo}', 500000, 'Festival & family medical advance', {$adminUserId}),
             (1, 1, {$emp4}, '{$fiveDaysAgo}', 200000, 'Bike repair advance', {$adminUserId})"
        );

        $pdo->exec(
            "INSERT INTO attendance (company_id, plant_id, employee_id, attendance_date, status, overtime_hours, remarks, marked_by) VALUES
             (1, 1, {$emp1}, '{$yesterday}', 'PRESENT', 0.00, 'Full day shift', {$adminUserId}),
             (1, 1, {$emp2}, '{$yesterday}', 'PRESENT', 2.50, 'Extra evening crushing run', {$adminUserId}),
             (1, 1, {$emp3}, '{$yesterday}', 'PRESENT', 0.00, NULL, {$adminUserId}),
             (1, 1, {$emp4}, '{$yesterday}', 'HALF_DAY', 0.00, 'Left post-lunch', {$adminUserId}),
             (1, 1, {$emp1}, '{$today}', 'PRESENT', 0.00, NULL, {$adminUserId}),
             (1, 1, {$emp2}, '{$today}', 'PRESENT', 1.50, NULL, {$adminUserId}),
             (1, 1, {$emp3}, '{$today}', 'PRESENT', 0.00, NULL, {$adminUserId}),
             (1, 1, {$emp4}, '{$today}', 'PRESENT', 0.00, NULL, {$adminUserId})"
        );

        $pdo->exec(
            "INSERT INTO payroll (company_id, plant_id, employee_id, period_month, wage_type, base_rate_paise, days_worked_units, overtime_hours, gross_wage_paise, overtime_pay_paise, other_deductions_paise, advance_recovery_paise, net_payable_paise, status, approved_by, approved_at, created_by) VALUES
             (1, 1, {$emp2}, '{$periodMonth}', 'DAILY', 85000, 2.00, 4.00, 170000, 48000, 0, 50000, 168000, 'DRAFT', NULL, NULL, {$adminUserId}),
             (1, 1, {$emp1}, '{$periodMonth}', 'MONTHLY', 3800000, 2.00, 0.00, 245161, 0, 0, 0, 245161, 'APPROVED', {$adminUserId}, NOW(), {$adminUserId})"
        );

        // 9. Machinery, Maintenance Schedules/Records & Fuel Logs
        $pdo->exec(
            "INSERT INTO machinery (company_id, plant_id, machine_code, name, category, make_model, serial_number, hour_meter_reading, status, commissioned_on, is_active) VALUES
             (1, 1, 'JAW-01', 'Primary Jaw Crusher 250 TPH', 'JAW_CRUSHER', 'Metso Nordberg C116', 'MNC-116-9082', 1420.50, 'OPERATIONAL', '2024-02-15', 1),
             (1, 1, 'CONE-01', 'Secondary Cone Crusher', 'CONE_CRUSHER', 'Sandvik CH440', 'SVC-440-3321', 1180.00, 'OPERATIONAL', '2024-02-15', 1),
             (1, 1, 'VSI-01', 'VSI M-Sand Impact Rotor', 'VSI', 'Terex Canica 2050', 'TXC-2050-441', 940.00, 'MAINTENANCE', '2024-08-01', 1),
             (1, 2, 'DG-250', 'Cummins 250 kVA DG Set', 'DG_SET', 'Cummins C250D5', 'CMN-250-7710', 610.00, 'OPERATIONAL', '2024-05-10', 1)"
        );
        $mJaw = (int) $pdo->query("SELECT id FROM machinery WHERE company_id = 1 AND machine_code = 'JAW-01'")->fetchColumn();
        $mCone = (int) $pdo->query("SELECT id FROM machinery WHERE company_id = 1 AND machine_code = 'CONE-01'")->fetchColumn();
        $mVsi = (int) $pdo->query("SELECT id FROM machinery WHERE company_id = 1 AND machine_code = 'VSI-01'")->fetchColumn();
        $mDg = (int) $pdo->query("SELECT id FROM machinery WHERE company_id = 1 AND machine_code = 'DG-250'")->fetchColumn();

        // JAW-01 schedule is OVERDUE (due at 1400 hrs, meter at 1420.50); CONE-01 is DUE_SOON (due at 1210 hrs)
        $pdo->exec(
            "INSERT INTO maintenance_schedules (company_id, plant_id, machinery_id, task_name, interval_hours, interval_days, last_service_hours, last_service_date, next_due_hours, next_due_date, is_active) VALUES
             (1, 1, {$mJaw}, 'Jaw Toggle Lubrication & Cheek Plate Inspection', 250.00, 45, 1150.00, '{$twentyDaysAgo}', 1400.00, '{$inEighteenDays}', 1),
             (1, 1, {$mCone}, 'Hydroset Oil & Mantle Clearance Check', 200.00, 60, 1010.00, '{$twentyDaysAgo}', 1210.00, '{$inEighteenDays}', 1),
             (1, 1, {$mVsi}, 'Rotor Tip Replacement & Balancing', 300.00, 90, 900.00, '{$fiveDaysAgo}', 1200.00, '{$inSixMonths}', 1)"
        );

        $pdo->exec(
            "INSERT INTO maintenance_records (company_id, plant_id, machinery_id, maintenance_type, service_date, hour_meter_at_service, description, vendor_name, parts_cost_paise, labour_cost_paise, total_cost_paise, created_by) VALUES
             (1, 1, {$mVsi}, 'BREAKDOWN', '{$yesterday}', 940.00, 'Replaced worn tungsten carbide rotor tips & anvil ring', 'Metso & Sandvik Crusher Spares', 5200000, 1250000, 6450000, {$adminUserId}),
             (1, 1, {$mJaw}, 'PREVENTIVE', '{$twentyDaysAgo}', 1150.00, '250-hour central grease pump flush & bearing check', 'In-house Millwright Team', 850000, 300000, 1150000, {$adminUserId})"
        );

        $pdo->exec(
            "INSERT INTO fleet_fuel_logs (company_id, plant_id, vehicle_id, machinery_id, log_date, fuel_type, liters, rate_per_liter_paise, fuel_cost_paise, trip_reference, trip_cost_paise, total_cost_paise, meter_reading, notes, created_by) VALUES
             (1, 1, {$veh1}, NULL, '{$tenDaysAgo}', 'DIESEL', 140.000, 9650, 1351000, 'ORR-Ghatkesar Trip', 120000, 1471000, 48210.00, 'Tipper diesel refill before highway dispatch', {$adminUserId}),
             (1, 2, NULL, {$mDg}, '{$fiveDaysAgo}', 'DIESEL', 220.000, 9650, 2123000, 'DG Power Backup', 0, 2123000, 610.00, 'Evening shift grid outage backup', {$adminUserId})"
        );

        // 10. Compliance & Environmental Certificates (strict separation: CTO EXPIRED while renewal_status = APPLIED!)
        $pdo->exec(
            "INSERT INTO compliance_documents (company_id, plant_id, document_type, document_number, title, issuing_authority, issue_date, expiry_date, renewal_status, renewal_applied_at, renewal_reference, renewal_notes, created_by) VALUES
             (1, 1, 'CTO', 'TSPCB/HYD/CTO-2024-882', 'Consent to Operate (Air & Noise Pollution)', 'Telangana State Pollution Control Board', '2024-01-01', '{$fiveDaysAgo}', 'APPLIED', '{$tenDaysAgo}', 'TSPCB-REN-99410', 'Renewal application filed online; overdue expiry alert intentionally remains active until certificate approved', {$adminUserId}),
             (1, 1, 'QUARRY_LEASE', 'DMG/YDR/QL-2021-44', 'Black Stone Quarry Mining Lease Agreement', 'Dept of Mines & Geology, Yadadri', '2021-12-01', '{$inEighteenDays}', 'UNDER_REVIEW', '{$twentyDaysAgo}', 'DMG-EXT-2026-12', 'Survey inspection scheduled next week', {$adminUserId}),
             (1, 1, 'WEIGHBRIDGE_STAMPING', 'LM/TS/WB-2026-309', '60-MT Electronic Weighbridge Verification Stamp', 'Legal Metrology Dept, Telangana', '2026-04-01', '{$inSixMonths}', 'NONE', NULL, NULL, 'Annual calibration seal intact', {$adminUserId}),
             (1, 2, 'EXPLOSIVES', 'PESO/SC/EXP-5521', 'Blasting Magazine & Detonator Storage License', 'PESO Nagpur / South Circle', '2026-01-15', '{$inSixMonths}', 'NONE', NULL, NULL, 'Quarterly stock register compliant', {$adminUserId})"
        );
};
