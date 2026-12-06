<?php
declare(strict_types=1);

/**
 * Compute live stock balance for a material in a plant.
 * Must be called inside a DB transaction if used for atomic updates.
 */
function getMaterialStockBalance(PDO $pdo, int $plantId, int $materialId, bool $forUpdate = false): float
{
    $lock = $forUpdate ? ' FOR UPDATE' : '';
    $matStmt = $pdo->prepare("SELECT opening_stock FROM materials WHERE id = ? AND plant_id = ? LIMIT 1{$lock}");
    $matStmt->execute([$materialId, $plantId]);
    $opening = (float)($matStmt->fetchColumn() ?: 0);

    $ledStmt = $pdo->prepare('
        SELECT COALESCE(SUM(qty_in), 0) - COALESCE(SUM(qty_out), 0)
        FROM stock_ledger
        WHERE plant_id = ? AND material_id = ?
    ');
    $ledStmt->execute([$plantId, $materialId]);
    $net = (float)$ledStmt->fetchColumn();

    return round($opening + $net, 3);
}

/**
 * Append an immutable row to stock_ledger and return the new balance_after.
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
    $current = getMaterialStockBalance($pdo, $plantId, $materialId, true);
    $balanceAfter = round($current + $qtyIn - $qtyOut, 3);

    $stmt = $pdo->prepare('
        INSERT INTO stock_ledger
            (plant_id, material_id, txn_type, ref_table, ref_id, qty_in, qty_out, balance_after, created_by)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
    ');
    $stmt->execute([
        $plantId,
        $materialId,
        $txnType,
        $refTable,
        $refId,
        round($qtyIn, 3),
        round($qtyOut, 3),
        $balanceAfter,
        $userId,
    ]);

    return $balanceAfter;
}
