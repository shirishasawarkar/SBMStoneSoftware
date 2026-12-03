<?php

declare(strict_types=1);

namespace App\Repositories;

use PDO;

/**
 * Persistence queries for in-app notifications and delivery logs.
 */
final class NotificationRepository extends BaseRepository
{
    public function listNotifications(int $companyId, int $userId, bool $unreadOnly, int $page, int $perPage): array
    {
        $fromWhere = 'FROM notifications WHERE company_id = :cid AND (user_id IS NULL OR user_id = :uid)';
        $params = [':cid' => $companyId, ':uid' => $userId];
        if ($unreadOnly) {
            $fromWhere .= ' AND is_read = 0';
        }
        return $this->paginateSql($fromWhere, '*', 'is_read ASC, id DESC', $params, $page, $perPage);
    }

    public function countUnread(int $companyId, int $userId): int
    {
        $stmt = $this->pdo()->prepare(
            'SELECT COUNT(*) FROM notifications WHERE company_id = :cid AND (user_id IS NULL OR user_id = :uid) AND is_read = 0'
        );
        $stmt->execute([':cid' => $companyId, ':uid' => $userId]);
        return (int) $stmt->fetchColumn();
    }

    public function markRead(int $id, int $companyId, int $userId): bool
    {
        $stmt = $this->pdo()->prepare(
            'UPDATE notifications
             SET is_read = 1, read_at = COALESCE(read_at, NOW())
             WHERE id = :id AND company_id = :cid AND (user_id IS NULL OR user_id = :uid)'
        );
        $stmt->execute([':id' => $id, ':cid' => $companyId, ':uid' => $userId]);
        return $stmt->rowCount() > 0;
    }

    public function listLogs(int $companyId, int $page, int $perPage): array
    {
        return $this->paginateSql(
            'FROM notification_logs WHERE company_id = :cid',
            '*',
            'id DESC',
            [':cid' => $companyId],
            $page,
            $perPage
        );
    }
}
