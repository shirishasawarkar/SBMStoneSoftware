<?php
declare(strict_types=1);

require_once __DIR__ . '/../middleware/auth.php';

$user    = requireAuth();
$pdo     = getDB();
$plantId = (int)($user['plant_id'] ?? 0);
$method  = $_SERVER['REQUEST_METHOD'] ?? 'GET';

if ($plantId <= 0) {
    $stmt = $pdo->prepare('SELECT id FROM plants WHERE business_id = ? ORDER BY id ASC LIMIT 1');
    $stmt->execute([(int)$user['business_id']]);
    $plantId = (int)($stmt->fetchColumn() ?: 0);
}
if ($plantId <= 0) {
    jsonResponse(['success' => false, 'error' => 'No plant configured for user.'], 400);
}

if ($method === 'GET') {
    requirePermission($user, 'accounts', 'can_view');
    $month = trim((string)($_GET['month'] ?? date('Y-m')));

    $runStmt = $pdo->prepare('SELECT * FROM payroll_runs WHERE plant_id = ? AND payroll_month = ? LIMIT 1');
    $runStmt->execute([$plantId, $month]);
    $run = $runStmt->fetch() ?: null;

    $items = [];
    if ($run) {
        $itemStmt = $pdo->prepare('
            SELECT pi.*, e.emp_code, e.full_name, e.role_title, e.wage_type, e.base_salary, e.mobile
            FROM payroll_items pi
            INNER JOIN employees e ON e.id = pi.employee_id
            WHERE pi.payroll_run_id = ?
            ORDER BY e.full_name ASC
        ');
        $itemStmt->execute([(int)$run['id']]);
        $items = $itemStmt->fetchAll();
    }

    jsonResponse([
        'success' => true,
        'month'   => $month,
        'run'     => $run,
        'items'   => $items,
    ]);
}

if ($method === 'POST') {
    requirePermission($user, 'accounts', 'can_create');
    $data  = getJsonInput();
    $month = trim((string)($data['month'] ?? date('Y-m')));
    if (preg_match('/^\d{4}-\d{2}$/', $month) !== 1) {
        jsonResponse(['success' => false, 'error' => 'Invalid month format. Use YYYY-MM.'], 422);
    }

    $daysInMonth = (int)date('t', strtotime($month . '-01'));

    $pdo->beginTransaction();
    try {
        $existStmt = $pdo->prepare('SELECT * FROM payroll_runs WHERE plant_id = ? AND payroll_month = ? FOR UPDATE');
        $existStmt->execute([$plantId, $month]);
        $existing = $existStmt->fetch();
        if ($existing && $existing['status'] === 'PAID') {
            $pdo->rollBack();
            jsonResponse(['success' => false, 'error' => 'Payroll for ' . $month . ' is already PAID and locked.'], 422);
        }

        if ($existing) {
            $runId = (int)$existing['id'];
            $pdo->prepare('DELETE FROM payroll_items WHERE payroll_run_id = ?')->execute([$runId]);
        } else {
            $insRun = $pdo->prepare('
                INSERT INTO payroll_runs (plant_id, payroll_month, status, created_by)
                VALUES (?, ?, "DRAFT", ?)
            ');
            $insRun->execute([$plantId, $month, (int)$user['id']]);
            $runId = (int)$pdo->lastInsertId();
        }

        $empStmt = $pdo->prepare('SELECT * FROM employees WHERE plant_id = ? AND is_active = 1 ORDER BY full_name ASC');
        $empStmt->execute([$plantId]);
        $employees = $empStmt->fetchAll();

        $attStmt = $pdo->prepare('
            SELECT
                SUM(CASE WHEN status = "PRESENT" THEN 1 WHEN status = "HALF_DAY" THEN 0.5 ELSE 0 END) AS days_present,
                COALESCE(SUM(overtime_hrs), 0) AS overtime_hrs,
                COALESCE(SUM(trips_count), 0) AS trips_count
            FROM attendance_logs
            WHERE plant_id = ? AND employee_id = ? AND DATE_FORMAT(att_date, "%Y-%m") = ?
        ');

        $advStmt = $pdo->prepare('
            SELECT COALESCE(SUM(amount), 0)
            FROM staff_advances
            WHERE plant_id = ? AND employee_id = ? AND is_recovered = 0
        ');

        $insItem = $pdo->prepare('
            INSERT INTO payroll_items
                (payroll_run_id, employee_id, days_present, overtime_hrs, trips_count,
                 basic_earned, overtime_amount, bhatta_amount, advance_deducted, net_salary, payment_status)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, "PENDING")
        ');

        $totalGross   = 0.0;
        $totalAdv     = 0.0;
        $totalNet     = 0.0;

        foreach ($employees as $emp) {
            $empId = (int)$emp['id'];
            $attStmt->execute([$plantId, $empId, $month]);
            $att = $attStmt->fetch();

            $daysPresent = (float)($att['days_present'] ?? 0);
            $otHrs       = (float)($att['overtime_hrs'] ?? 0);
            $tripsCount  = (int)($att['trips_count'] ?? 0);

            $baseSalary = (float)$emp['base_salary'];
            if ($emp['wage_type'] === 'DAILY') {
                $basicEarned = round($daysPresent * $baseSalary, 2);
            } else {
                $basicEarned = $daysInMonth > 0 ? round(($baseSalary / $daysInMonth) * $daysPresent, 2) : 0.0;
            }

            $otAmount     = round($otHrs * (float)$emp['overtime_rate_hr'], 2);
            $bhattaAmount = round($tripsCount * (float)$emp['trip_bhatta_rate'], 2);
            $gross        = $basicEarned + $otAmount + $bhattaAmount;

            $advStmt->execute([$plantId, $empId]);
            $unrecoveredAdv = (float)$advStmt->fetchColumn();
            $advDeducted    = round(min($gross, $unrecoveredAdv), 2);
            $netSalary      = round($gross - $advDeducted, 2);

            $insItem->execute([
                $runId, $empId, $daysPresent, $otHrs, $tripsCount,
                $basicEarned, $otAmount, $bhattaAmount, $advDeducted, $netSalary
            ]);

            $totalGross += $gross;
            $totalAdv   += $advDeducted;
            $totalNet   += $netSalary;
        }

        $pdo->prepare('
            UPDATE payroll_runs
            SET total_gross = ?, total_advances_deducted = ?, total_net_payable = ?, status = "FINALIZED"
            WHERE id = ?
        ')->execute([round($totalGross, 2), round($totalAdv, 2), round($totalNet, 2), $runId]);

        $pdo->commit();
        jsonResponse(['success' => true, 'run_id' => $runId, 'message' => 'Payroll generated for ' . $month . '.'], 201);
    } catch (Throwable $e) {
        $pdo->rollBack();
        jsonResponse(['success' => false, 'error' => 'Failed to generate payroll: ' . $e->getMessage()], 500);
    }
}

if ($method === 'PUT') {
    requirePermission($user, 'accounts', 'can_edit');
    $data     = getJsonInput();
    $runId    = (int)($data['payroll_run_id'] ?? 0);
    $itemId   = !empty($data['payroll_item_id']) ? (int)$data['payroll_item_id'] : null;
    $paidDate = trim((string)($data['paid_date'] ?? date('Y-m-d')));

    if ($runId <= 0 && !$itemId) {
        jsonResponse(['success' => false, 'error' => 'payroll_run_id or payroll_item_id is required.'], 400);
    }

    $pdo->beginTransaction();
    try {
        if ($itemId) {
            $itStmt = $pdo->prepare('
                SELECT pi.*, pr.plant_id
                FROM payroll_items pi
                INNER JOIN payroll_runs pr ON pr.id = pi.payroll_run_id
                WHERE pi.id = ? AND pr.plant_id = ? FOR UPDATE
            ');
            $itStmt->execute([$itemId, $plantId]);
            $item = $itStmt->fetch();
            if (!$item) {
                $pdo->rollBack();
                jsonResponse(['success' => false, 'error' => 'Payroll item not found.'], 404);
            }
            $pdo->prepare('UPDATE payroll_items SET payment_status = "PAID", paid_date = ? WHERE id = ?')->execute([$paidDate, $itemId]);
            $pdo->prepare('
                UPDATE staff_advances
                SET is_recovered = 1, payroll_item_id = ?
                WHERE plant_id = ? AND employee_id = ? AND is_recovered = 0
            ')->execute([$itemId, $plantId, (int)$item['employee_id']]);
        } else {
            $rStmt = $pdo->prepare('SELECT * FROM payroll_runs WHERE id = ? AND plant_id = ? FOR UPDATE');
            $rStmt->execute([$runId, $plantId]);
            if (!$rStmt->fetch()) {
                $pdo->rollBack();
                jsonResponse(['success' => false, 'error' => 'Payroll run not found.'], 404);
            }
            $itemsStmt = $pdo->prepare('SELECT id, employee_id FROM payroll_items WHERE payroll_run_id = ?');
            $itemsStmt->execute([$runId]);
            foreach ($itemsStmt->fetchAll() as $it) {
                $pdo->prepare('UPDATE payroll_items SET payment_status = "PAID", paid_date = ? WHERE id = ?')
                    ->execute([$paidDate, (int)$it['id']]);
                $pdo->prepare('
                    UPDATE staff_advances
                    SET is_recovered = 1, payroll_item_id = ?
                    WHERE plant_id = ? AND employee_id = ? AND is_recovered = 0
                ')->execute([(int)$it['id'], $plantId, (int)$it['employee_id']]);
            }
            $pdo->prepare('UPDATE payroll_runs SET status = "PAID" WHERE id = ?')->execute([$runId]);
        }

        $pdo->commit();
        jsonResponse(['success' => true, 'message' => 'Payroll marked as PAID and advances recovered.']);
    } catch (Throwable $e) {
        $pdo->rollBack();
        jsonResponse(['success' => false, 'error' => 'Failed to mark payroll paid: ' . $e->getMessage()], 500);
    }
}

jsonResponse(['success' => false, 'error' => 'Method not allowed'], 405);
