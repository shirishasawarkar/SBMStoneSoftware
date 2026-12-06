<?php
declare(strict_types=1);

/**
 * Reusable Audit Trail Logger for all SBM Stone modules.
 * Safely inserts into system_audit_logs without breaking parent requests if logging fails.
 */
function logAuditEvent(
    PDO $pdo,
    int $plantId,
    int $userId,
    string $module,
    string $table,
    ?int $entityId,
    string $action,
    string $summary,
    $oldValues = null,
    $newValues = null,
    ?string $reason = null
): void {
    try {
        $validActions = ['CREATE', 'UPDATE', 'DELETE', 'CANCEL', 'OVERRIDE', 'APPROVE', 'REJECT', 'LOGIN'];
        $actionUpper  = strtoupper(trim($action));
        if (!in_array($actionUpper, $validActions, true)) {
            $actionUpper = 'UPDATE';
        }

        $oldJson = $oldValues !== null ? json_encode($oldValues, JSON_UNESCAPED_UNICODE) : null;
        $newJson = $newValues !== null ? json_encode($newValues, JSON_UNESCAPED_UNICODE) : null;
        $ipAddr  = $_SERVER['REMOTE_ADDR'] ?? null;

        $stmt = $pdo->prepare('
            INSERT INTO system_audit_logs
                (plant_id, module_name, entity_table, entity_id, action_type, summary, old_values, new_values, reason, ip_address, user_id)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ');
        $stmt->execute([
            $plantId,
            substr($module, 0, 40),
            substr($table, 0, 60),
            $entityId,
            $actionUpper,
            substr($summary, 0, 255),
            $oldJson !== false ? $oldJson : null,
            $newJson !== false ? $newJson : null,
            $reason !== null ? substr($reason, 0, 255) : null,
            $ipAddr !== null ? substr((string)$ipAddr, 0, 45) : null,
            $userId,
        ]);
    } catch (Throwable $e) {
        // Never break parent request if audit logging fails
    }
}
