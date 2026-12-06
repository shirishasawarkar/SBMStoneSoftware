<?php

declare(strict_types=1);

namespace App\Repositories;

/**
 * Persistence for Super Admin notification controls (which events notify the Owner / Web Push).
 */
final class NotificationSettingsRepository extends BaseRepository
{
    /**
     * @return array<int, array{event_key:string, event_label:string, category:string}>
     */
    public static function defaultEvents(): array
    {
        return [
            ['event_key' => 'weighbridge_dispatch', 'event_label' => 'Weighbridge & Dispatch Recorded', 'category' => 'Operations'],
            ['event_key' => 'invoice_finalized', 'event_label' => 'Invoice Finalized', 'category' => 'Billing'],
            ['event_key' => 'payment_received', 'event_label' => 'Payment / Receipt Recorded', 'category' => 'Finance'],
            ['event_key' => 'cheque_clearance', 'event_label' => 'Cheque Clearance & Bounce', 'category' => 'Finance'],
            ['event_key' => 'low_stock_alert', 'event_label' => 'Low Stock / Inventory Alert', 'category' => 'Inventory'],
            ['event_key' => 'booking_created', 'event_label' => 'New Booking Created', 'category' => 'Sales'],
            ['event_key' => 'compliance_expiry', 'event_label' => 'Compliance & Document Expiry', 'category' => 'Compliance'],
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listForCompany(int $companyId): array
    {
        $this->ensureDefaults($companyId);
        $stmt = $this->pdo()->prepare(
            'SELECT id, company_id, event_key, event_label, category, send_to_owner, send_push, updated_at
             FROM notification_settings
             WHERE company_id = :cid
             ORDER BY category ASC, id ASC'
        );
        $stmt->execute([':cid' => $companyId]);
        return $stmt->fetchAll() ?: [];
    }

    public function updateToggle(
        int $companyId,
        string $eventKey,
        bool $sendToOwner,
        bool $sendPush,
        int $updatedBy
    ): bool {
        $this->ensureDefaults($companyId);
        $stmt = $this->pdo()->prepare(
            'UPDATE notification_settings
             SET send_to_owner = :owner, send_push = :push, updated_by = :uid, updated_at = NOW()
             WHERE company_id = :cid AND event_key = :ekey'
        );
        $stmt->execute([
            ':owner' => $sendToOwner ? 1 : 0,
            ':push' => $sendPush ? 1 : 0,
            ':uid' => $updatedBy,
            ':cid' => $companyId,
            ':ekey' => $eventKey,
        ]);
        return $stmt->rowCount() > 0;
    }

    public function isOwnerNotificationEnabled(int $companyId, string $eventKey): bool
    {
        $stmt = $this->pdo()->prepare(
            'SELECT send_to_owner FROM notification_settings WHERE company_id = :cid AND event_key = :ekey LIMIT 1'
        );
        $stmt->execute([':cid' => $companyId, ':ekey' => $eventKey]);
        $val = $stmt->fetchColumn();
        return $val === false ? true : ((int) $val === 1);
    }

    private function ensureDefaults(int $companyId): void
    {
        $stmt = $this->pdo()->prepare(
            'INSERT IGNORE INTO notification_settings (company_id, event_key, event_label, category, send_to_owner, send_push)
             VALUES (:cid, :ekey, :elabel, :cat, 1, 1)'
        );
        foreach (self::defaultEvents() as $ev) {
            $stmt->execute([
                ':cid' => $companyId,
                ':ekey' => $ev['event_key'],
                ':elabel' => $ev['event_label'],
                ':cat' => $ev['category'],
            ]);
        }
    }
}
