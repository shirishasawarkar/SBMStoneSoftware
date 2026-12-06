<?php
declare(strict_types=1);

require_once __DIR__ . '/../middleware/auth.php';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
    jsonResponse(['success' => false, 'error' => 'Method not allowed'], 405);
}

$user = requireAuth();
$pdo  = getDB();

$plantId = (int)($user['plant_id'] ?? 0);
if ($plantId <= 0) {
    $pStmt = $pdo->prepare('SELECT id FROM plants WHERE business_id = ? ORDER BY id ASC LIMIT 1');
    $pStmt->execute([(int)$user['business_id']]);
    $plantId = (int)($pStmt->fetchColumn() ?: 0);
}

$isOwner = ((int)$user['role_id'] === 1 && ($user['role_code'] ?? 'OWNER') === 'OWNER');
$canView = static function (string $module) use ($user, $isOwner): bool {
    if ($isOwner) {
        return true;
    }
    return !empty($user['permissions'][$module]['view']);
};

$alerts = [];
$whatsappLogs = [];

if ($plantId > 0) {
    // 1. Pending Owner Approvals
    if ($isOwner) {
        try {
            $stmt = $pdo->prepare('
                SELECT ar.id, ar.request_type, ar.module_name, ar.reference_no, ar.requested_amount, ar.reason, ar.created_at,
                       u.full_name AS requested_by_name
                FROM approval_requests ar
                INNER JOIN users u ON u.id = ar.requested_by
                WHERE ar.plant_id = ? AND ar.status = "PENDING"
                ORDER BY ar.created_at DESC
                LIMIT 20
            ');
            $stmt->execute([$plantId]);
            foreach ($stmt->fetchAll() as $r) {
                $amt = $r['requested_amount'] !== null ? ' · ₹' . number_format((float)$r['requested_amount'], 2) : '';
                $alerts[] = [
                    'id'       => 'apr_' . $r['id'],
                    'severity' => 'critical',
                    'category' => 'Approval',
                    'title'    => "{$r['request_type']} ({$r['module_name']}){$amt}",
                    'details'  => ($r['reference_no'] ? $r['reference_no'] . ' · ' : '') . $r['reason'] . " (by {$r['requested_by_name']})",
                    'time'     => $r['created_at'],
                    'href'     => '/analytics/approvals',
                    'action'   => 'Review Approval',
                ];
            }
        } catch (Throwable $e) {
        }
    }

    // 2. Plant Compliance & Royalty Permit Expiries
    if ($isOwner || $canView('settings') || $canView('reports')) {
        try {
            $pRow = $pdo->prepare('SELECT crusher_license_expiry, pollution_cto_expiry, mining_lease_expiry FROM plants WHERE id = ? LIMIT 1');
            $pRow->execute([$plantId]);
            $plant = $pRow->fetch();
            if ($plant) {
                $today = new DateTimeImmutable('today');
                $fields = [
                    'Crusher License' => $plant['crusher_license_expiry'] ?? null,
                    'Pollution CTO'   => $plant['pollution_cto_expiry'] ?? null,
                    'Mining Lease'    => $plant['mining_lease_expiry'] ?? null,
                ];
                foreach ($fields as $label => $dateStr) {
                    if (!$dateStr) {
                        continue;
                    }
                    $exp = DateTimeImmutable::createFromFormat('Y-m-d', $dateStr);
                    if (!$exp) {
                        continue;
                    }
                    $days = (int)$today->diff($exp)->format('%r%a');
                    if ($days <= 60) {
                        $alerts[] = [
                            'id'       => 'lic_' . md5($label),
                            'severity' => $days < 0 ? 'critical' : ($days <= 15 ? 'critical' : 'warning'),
                            'category' => 'Compliance',
                            'title'    => $days < 0 ? "{$label} Expired" : "{$label} Expiring in {$days}d",
                            'details'  => "Expiry date: {$dateStr}",
                            'time'     => $dateStr,
                            'href'     => '/compliance/documents',
                            'action'   => 'View Compliance',
                        ];
                    }
                }
            }

            $rpStmt = $pdo->prepare("SELECT id, permit_no, valid_until, approved_qty_mt, used_qty_mt FROM royalty_permits WHERE plant_id = ? AND status != 'EXPIRED'");
            $rpStmt->execute([$plantId]);
            $today = new DateTimeImmutable('today');
            foreach ($rpStmt->fetchAll() as $rp) {
                $approved = (float)$rp['approved_qty_mt'];
                $remaining = max(0.0, $approved - (float)$rp['used_qty_mt']);
                $exp = DateTimeImmutable::createFromFormat('Y-m-d', $rp['valid_until']);
                $days = $exp ? (int)$today->diff($exp)->format('%r%a') : 999;
                $lowQuota = ($approved > 0 && ($remaining / $approved) < 0.10);
                if ($days <= 15 || $lowQuota) {
                    $alerts[] = [
                        'id'       => 'rp_' . $rp['id'],
                        'severity' => ($days < 0 || $remaining <= 0) ? 'critical' : 'warning',
                        'category' => 'Royalty',
                        'title'    => "Royalty Permit {$rp['permit_no']}" . ($lowQuota ? ' (Low Quota)' : ''),
                        'details'  => "Valid until {$rp['valid_until']} · Remaining: " . number_format($remaining, 2) . ' MT',
                        'time'     => $rp['valid_until'],
                        'href'     => '/royalty',
                        'action'   => 'Manage Permits',
                    ];
                }
            }
        } catch (Throwable $e) {
        }
    }

    // 3. Vehicle Document Expiries
    if ($isOwner || $canView('weighbridge') || $canView('dispatch')) {
        try {
            $vStmt = $pdo->prepare('
                SELECT id, vehicle_number, rc_expiry, insurance_expiry, fitness_expiry, permit_expiry
                FROM vehicles
                WHERE plant_id = ? AND is_active = 1
            ');
            $vStmt->execute([$plantId]);
            $today = new DateTimeImmutable('today');
            foreach ($vStmt->fetchAll() as $v) {
                foreach (['RC' => $v['rc_expiry'], 'Insurance' => $v['insurance_expiry'], 'Fitness' => $v['fitness_expiry'], 'Permit' => $v['permit_expiry']] as $docLabel => $dStr) {
                    if (!$dStr) {
                        continue;
                    }
                    $exp = DateTimeImmutable::createFromFormat('Y-m-d', $dStr);
                    if (!$exp) {
                        continue;
                    }
                    $days = (int)$today->diff($exp)->format('%r%a');
                    if ($days <= 30) {
                        $alerts[] = [
                            'id'       => "veh_{$v['id']}_{$docLabel}",
                            'severity' => $days < 0 ? 'critical' : 'warning',
                            'category' => 'Fleet Doc',
                            'title'    => "{$v['vehicle_number']} · {$docLabel} " . ($days < 0 ? 'Expired' : "Due in {$days}d"),
                            'details'  => "Expiry: {$dStr}",
                            'time'     => $dStr,
                            'href'     => '/masters/vehicles',
                            'action'   => 'Update Vehicle',
                        ];
                    }
                }
            }
        } catch (Throwable $e) {
        }
    }

    // 4. Financial Alerts: Pending/Bounced Cheques, Missed PTP, Unbilled Challans
    if ($isOwner || $canView('accounts') || $canView('invoicing')) {
        try {
            $chqStmt = $pdo->prepare("
                SELECT t.id, t.voucher_no, t.cheque_no, t.cheque_date, t.cheque_status, t.credit_amount, c.customer_name
                FROM account_transactions t
                INNER JOIN customers c ON c.id = t.customer_id
                WHERE t.plant_id = ? AND t.is_cancelled = 0 AND t.payment_mode = 'CHEQUE' AND t.cheque_status IN ('PENDING', 'BOUNCED')
                ORDER BY t.id DESC
                LIMIT 20
            ");
            $chqStmt->execute([$plantId]);
            foreach ($chqStmt->fetchAll() as $chq) {
                $alerts[] = [
                    'id'       => 'chq_' . $chq['id'],
                    'severity' => $chq['cheque_status'] === 'BOUNCED' ? 'critical' : 'warning',
                    'category' => 'Cheque',
                    'title'    => "{$chq['cheque_status']} Cheque · {$chq['customer_name']}",
                    'details'  => "₹" . number_format((float)$chq['credit_amount'], 2) . " · Chq #{$chq['cheque_no']} ({$chq['voucher_no']})",
                    'time'     => (string)($chq['cheque_date'] ?? ''),
                    'href'     => '/accounts/dues',
                    'action'   => 'Clear / Bounce',
                ];
            }

            $ubStmt = $pdo->prepare("SELECT COUNT(*), COALESCE(SUM(total_amount), 0) FROM delivery_challans WHERE plant_id = ? AND status = 'DISPATCHED' AND invoice_id IS NULL");
            $ubStmt->execute([$plantId]);
            $ubRow = $ubStmt->fetch(PDO::FETCH_NUM);
            $ubCnt = (int)($ubRow[0] ?? 0);
            $ubVal = (float)($ubRow[1] ?? 0);
            if ($ubCnt > 0) {
                $alerts[] = [
                    'id'       => 'unbilled_dc',
                    'severity' => 'info',
                    'category' => 'GST Billing',
                    'title'    => "{$ubCnt} Dispatched Challan(s) Pending GST Invoice",
                    'details'  => 'Total unbilled value: ₹' . number_format($ubVal, 2),
                    'time'     => date('Y-m-d'),
                    'href'     => '/invoicing/new',
                    'action'   => 'Generate Invoice',
                ];
            }

            // WhatsApp Reminder Logs
            $waStmt = $pdo->prepare('
                SELECT w.id, w.whatsapp_number, w.message_type, w.balance_snapshot, w.message_text,
                       w.status, w.promised_date, w.promised_amount, w.followup_notes, w.created_at,
                       c.customer_name
                FROM whatsapp_reminder_logs w
                INNER JOIN customers c ON c.id = w.customer_id
                WHERE w.plant_id = ?
                ORDER BY w.id DESC
                LIMIT 50
            ');
            $waStmt->execute([$plantId]);
            $whatsappLogs = $waStmt->fetchAll();

            // Missed PTP
            $ptpStmt = $pdo->prepare("
                SELECT w.customer_id, c.customer_name, w.promised_date, w.promised_amount
                FROM whatsapp_reminder_logs w
                INNER JOIN customers c ON c.id = w.customer_id
                WHERE w.plant_id = ? AND w.promised_date IS NOT NULL AND w.promised_date < CURDATE()
                ORDER BY w.id DESC
                LIMIT 20
            ");
            $ptpStmt->execute([$plantId]);
            $seenCust = [];
            foreach ($ptpStmt->fetchAll() as $p) {
                $cid = (int)$p['customer_id'];
                if (isset($seenCust[$cid])) {
                    continue;
                }
                $seenCust[$cid] = true;
                $alerts[] = [
                    'id'       => 'ptp_' . $cid,
                    'severity' => 'warning',
                    'category' => 'Promise to Pay',
                    'title'    => "Missed Promise-to-Pay · {$p['customer_name']}",
                    'details'  => "Promised ₹" . number_format((float)$p['promised_amount'], 2) . " on {$p['promised_date']}",
                    'time'     => (string)$p['promised_date'],
                    'href'     => '/accounts/dues',
                    'action'   => 'Follow Up',
                ];
            }
        } catch (Throwable $e) {
        }
    }

    // 5. Low Stock & Diesel/Spares Alerts
    if ($isOwner || $canView('inventory') || $canView('diesel_spares')) {
        try {
            $lsStmt = $pdo->prepare("
                SELECT m.id, m.material_name, m.primary_unit,
                       (m.opening_stock + COALESCE(SUM(sl.qty_in), 0) - COALESCE(SUM(sl.qty_out), 0)) AS closing_stock_mt
                FROM materials m
                LEFT JOIN stock_ledger sl ON sl.material_id = m.id AND sl.plant_id = m.plant_id
                WHERE m.plant_id = ? AND m.is_active = 1
                GROUP BY m.id
                HAVING closing_stock_mt < 50
                ORDER BY closing_stock_mt ASC
                LIMIT 10
            ");
            $lsStmt->execute([$plantId]);
            foreach ($lsStmt->fetchAll() as $ls) {
                $alerts[] = [
                    'id'       => 'stk_' . $ls['id'],
                    'severity' => (float)$ls['closing_stock_mt'] <= 10 ? 'critical' : 'warning',
                    'category' => 'Inventory',
                    'title'    => "Low Stock: {$ls['material_name']}",
                    'details'  => 'Closing balance: ' . number_format((float)$ls['closing_stock_mt'], 3) . ' ' . $ls['primary_unit'],
                    'time'     => date('Y-m-d'),
                    'href'     => '/inventory/stock',
                    'action'   => 'View Stock',
                ];
            }

            $spStmt = $pdo->prepare('SELECT id, part_name, current_qty, reorder_level FROM spare_parts WHERE plant_id = ? AND is_active = 1 AND current_qty <= reorder_level LIMIT 10');
            $spStmt->execute([$plantId]);
            foreach ($spStmt->fetchAll() as $sp) {
                $alerts[] = [
                    'id'       => 'sp_' . $sp['id'],
                    'severity' => 'warning',
                    'category' => 'Spares',
                    'title'    => "Reorder Spare: {$sp['part_name']}",
                    'details'  => "Current qty: {$sp['current_qty']} (Reorder at {$sp['reorder_level']})",
                    'time'     => date('Y-m-d'),
                    'href'     => '/spares',
                    'action'   => 'Open Spares',
                ];
            }
        } catch (Throwable $e) {
        }
    }
}

$counts = ['total' => count($alerts), 'critical' => 0, 'warning' => 0, 'info' => 0];
foreach ($alerts as $a) {
    $sev = $a['severity'] ?? 'info';
    if (isset($counts[$sev])) {
        $counts[$sev]++;
    }
}

jsonResponse([
    'success'       => true,
    'counts'        => $counts,
    'alerts'        => $alerts,
    'whatsapp_logs' => $whatsappLogs,
]);
