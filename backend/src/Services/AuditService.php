<?php

declare(strict_types=1);

namespace App\Services;

use PDO;

/**
 * Persists immutable audit trail records into `audit_logs`.
 */
final class AuditService
{
    public function record(
        PDO $pdo,
        ?int $companyId,
        ?int $plantId,
        ?int $actorUserId,
        string $action,
        string $entityType,
        int|string $entityId,
        ?array $before = null,
        ?array $after = null
    ): void {
        $stmt = $pdo->prepare(
            'INSERT INTO audit_logs
             (company_id, plant_id, actor_user_id, action, entity_type, entity_id, before_json, after_json, ip_address, user_agent, created_at)
             VALUES (:company_id, :plant_id, :actor_user_id, :action, :entity_type, :entity_id, :before_json, :after_json, :ip_address, :user_agent, NOW())'
        );

        $stmt->execute([
            ':company_id' => $companyId,
            ':plant_id' => $plantId,
            ':actor_user_id' => $actorUserId,
            ':action' => $action,
            ':entity_type' => $entityType,
            ':entity_id' => (string) $entityId,
            ':before_json' => $before !== null ? json_encode($before, JSON_UNESCAPED_UNICODE) : null,
            ':after_json' => $after !== null ? json_encode($after, JSON_UNESCAPED_UNICODE) : null,
            ':ip_address' => $_SERVER['REMOTE_ADDR'] ?? null,
            ':user_agent' => substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 255),
        ]);
    }
}
