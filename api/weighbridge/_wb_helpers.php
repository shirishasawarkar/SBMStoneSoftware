<?php
declare(strict_types=1);

require_once __DIR__ . '/../accounts/_helpers.php';

/**
 * Atomically generate next document number from document_series.
 */
function nextWeighbridgeDocNo(PDO $pdo, int $plantId, string $docType, string $fallbackPrefix, string $table, string $col): string
{
    $stmt = $pdo->prepare('
        SELECT id, prefix, current_number
        FROM document_series
        WHERE plant_id = ? AND doc_type = ?
        LIMIT 1
        FOR UPDATE
    ');
    $stmt->execute([$plantId, $docType]);
    $series = $stmt->fetch();
    if ($series) {
        $num = (int) $series['current_number'];
        $docNo = $series['prefix'] . str_pad((string) $num, 3, '0', STR_PAD_LEFT);
        $pdo->prepare('UPDATE document_series SET current_number = current_number + 1 WHERE id = ?')
            ->execute([(int) $series['id']]);
        return $docNo;
    }

    $cntStmt = $pdo->prepare("SELECT COUNT(*) FROM `{$table}` WHERE plant_id = ?");
    $cntStmt->execute([$plantId]);
    $seq = ((int) $cntStmt->fetchColumn()) + 1;
    $candidate = $fallbackPrefix . str_pad((string) $seq, 3, '0', STR_PAD_LEFT);
    $chk = $pdo->prepare("SELECT 1 FROM `{$table}` WHERE plant_id = ? AND `{$col}` = ? LIMIT 1");
    while (true) {
        $chk->execute([$plantId, $candidate]);
        if (!$chk->fetch()) {
            return $candidate;
        }
        $seq++;
        $candidate = $fallbackPrefix . str_pad((string) $seq, 3, '0', STR_PAD_LEFT);
    }
}

/**
 * Append an immutable row to stock_ledger inside an active transaction.
 */
function appendStockLedger(
    PDO $pdo,
    int $plantId,
    int $materialId,
    string $txnType,
    string $refTable,
    int $refId,
    float $qtyIn,
    float $qtyOut,
    int $userId
): float {
    $balStmt = $pdo->prepare('
        SELECT balance_after
        FROM stock_ledger
        WHERE plant_id = ? AND material_id = ?
        ORDER BY id DESC
        LIMIT 1
        FOR UPDATE
    ');
    $balStmt->execute([$plantId, $materialId]);
    $prev = $balStmt->fetchColumn();
    $prevBal = $prev !== false ? (float) $prev : 0.0;
    $newBal = round($prevBal + $qtyIn - $qtyOut, 3);

    $ins = $pdo->prepare('
        INSERT INTO stock_ledger (plant_id, material_id, txn_type, ref_table, ref_id, qty_in, qty_out, balance_after, created_by)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
    ');
    $ins->execute([$plantId, $materialId, $txnType, $refTable, $refId, $qtyIn, $qtyOut, $newBal, $userId]);

    return $newBal;
}

/**
 * Record weighbridge audit event (MANUAL_WEIGHT, RATE_OVERRIDE, CREDIT_OVERRIDE, CANCELLED).
 */
function recordWbAudit(
    PDO $pdo,
    int $plantId,
    string $entityType,
    int $entityId,
    string $action,
    ?array $oldValues,
    ?array $newValues,
    ?string $reason,
    int $userId
): void {
    $stmt = $pdo->prepare('
        INSERT INTO weighbridge_audit_logs (plant_id, entity_type, entity_id, action, old_values, new_values, reason, user_id)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?)
    ');
    $stmt->execute([
        $plantId,
        $entityType,
        $entityId,
        $action,
        $oldValues !== null ? json_encode($oldValues, JSON_UNESCAPED_UNICODE) : null,
        $newValues !== null ? json_encode($newValues, JSON_UNESCAPED_UNICODE) : null,
        $reason,
        $userId,
    ]);
}
