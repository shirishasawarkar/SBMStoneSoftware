<?php

declare(strict_types=1);

namespace App\Repositories;

/**
 * Persistence for browser Web Push API subscriptions (company- and user-scoped).
 */
final class PushSubscriptionRepository extends BaseRepository
{
    public function upsert(
        int $companyId,
        int $userId,
        string $endpoint,
        string $p256dhKey,
        string $authToken,
        ?string $userAgent = null
    ): int {
        $hash = hash('sha256', $endpoint);
        $stmt = $this->pdo()->prepare(
            'INSERT INTO push_subscriptions
                (company_id, user_id, endpoint, endpoint_hash, p256dh_key, auth_token, user_agent, is_active, last_used_at)
             VALUES
                (:cid, :uid, :endpoint, :hash, :p256dh, :auth, :ua, 1, NOW())
             ON DUPLICATE KEY UPDATE
                endpoint = VALUES(endpoint),
                p256dh_key = VALUES(p256dh_key),
                auth_token = VALUES(auth_token),
                user_agent = VALUES(user_agent),
                is_active = 1,
                last_used_at = NOW(),
                updated_at = NOW()'
        );
        $stmt->execute([
            ':cid' => $companyId,
            ':uid' => $userId,
            ':endpoint' => $endpoint,
            ':hash' => $hash,
            ':p256dh' => $p256dhKey,
            ':auth' => $authToken,
            ':ua' => $userAgent !== null ? substr($userAgent, 0, 255) : null,
        ]);

        return (int) $this->pdo()->lastInsertId();
    }

    public function deactivateByEndpoint(int $companyId, int $userId, string $endpoint): bool
    {
        $hash = hash('sha256', $endpoint);
        $stmt = $this->pdo()->prepare(
            'UPDATE push_subscriptions
             SET is_active = 0, updated_at = NOW()
             WHERE company_id = :cid AND user_id = :uid AND endpoint_hash = :hash'
        );
        $stmt->execute([
            ':cid' => $companyId,
            ':uid' => $userId,
            ':hash' => $hash,
        ]);
        return $stmt->rowCount() > 0;
    }

    public function deactivateById(int $id): void
    {
        $stmt = $this->pdo()->prepare(
            'UPDATE push_subscriptions SET is_active = 0, updated_at = NOW() WHERE id = :id'
        );
        $stmt->execute([':id' => $id]);
    }

    public function touchLastUsed(int $id): void
    {
        $stmt = $this->pdo()->prepare(
            'UPDATE push_subscriptions SET last_used_at = NOW() WHERE id = :id'
        );
        $stmt->execute([':id' => $id]);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listActiveForTarget(int $companyId, ?int $userId = null): array
    {
        if ($userId !== null && $userId > 0) {
            $stmt = $this->pdo()->prepare(
                'SELECT id, company_id, user_id, endpoint, p256dh_key, auth_token
                 FROM push_subscriptions
                 WHERE company_id = :cid AND user_id = :uid AND is_active = 1'
            );
            $stmt->execute([':cid' => $companyId, ':uid' => $userId]);
        } else {
            $stmt = $this->pdo()->prepare(
                'SELECT id, company_id, user_id, endpoint, p256dh_key, auth_token
                 FROM push_subscriptions
                 WHERE company_id = :cid AND is_active = 1'
            );
            $stmt->execute([':cid' => $companyId]);
        }

        return $stmt->fetchAll() ?: [];
    }

    public function countActiveForUser(int $companyId, int $userId): int
    {
        $stmt = $this->pdo()->prepare(
            'SELECT COUNT(*) FROM push_subscriptions WHERE company_id = :cid AND user_id = :uid AND is_active = 1'
        );
        $stmt->execute([':cid' => $companyId, ':uid' => $userId]);
        return (int) $stmt->fetchColumn();
    }
}
