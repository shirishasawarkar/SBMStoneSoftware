<?php

declare(strict_types=1);

namespace App\Repositories;

/**
 * Persistence for company-wide and plant-scoped settings.
 */
final class SettingsRepository extends BaseRepository
{
    /** @return array<string, mixed> */
    public function getForScope(int $companyId, ?int $plantId): array
    {
        $scopeId = $plantId ?? 0;
        $stmt = $this->pdo()->prepare(
            'SELECT setting_key, setting_value_json, updated_at
             FROM company_settings
             WHERE company_id = :company_id AND scope_plant_id = :scope_id
             ORDER BY setting_key ASC'
        );
        $stmt->execute([':company_id' => $companyId, ':scope_id' => $scopeId]);
        $out = [];
        foreach ($stmt->fetchAll() as $row) {
            $out[(string) $row['setting_key']] = json_decode((string) $row['setting_value_json'], true);
        }
        return $out;
    }

    /** @param array<string, mixed> $settings */
    public function upsert(int $companyId, ?int $plantId, array $settings, int $actorUserId): void
    {
        $scopeId = $plantId ?? 0;
        $stmt = $this->pdo()->prepare(
            'INSERT INTO company_settings (company_id, plant_id, scope_plant_id, setting_key, setting_value_json, updated_by_user_id)
             VALUES (:company_id, :plant_id, :scope_id, :setting_key, :value_json, :actor_id)
             ON DUPLICATE KEY UPDATE
                setting_value_json = VALUES(setting_value_json),
                updated_by_user_id = VALUES(updated_by_user_id)'
        );

        foreach ($settings as $key => $val) {
            $stmt->execute([
                ':company_id' => $companyId,
                ':plant_id' => $plantId,
                ':scope_id' => $scopeId,
                ':setting_key' => $key,
                ':value_json' => json_encode($val, JSON_UNESCAPED_UNICODE),
                ':actor_id' => $actorUserId,
            ]);
        }
    }
}
