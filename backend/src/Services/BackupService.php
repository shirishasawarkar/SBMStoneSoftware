<?php

declare(strict_types=1);

namespace App\Services;

use App\Database\Connection;
use RuntimeException;

final class BackupService
{
    private const SLOTS = ['A', 'B', 'C'];

    private string $backupDir;

    public function __construct(
        private Connection $connection,
        private ?AuditService $auditService = null,
        ?string $backupDir = null
    ) {
        $this->backupDir = $backupDir ?? dirname(__DIR__, 2) . '/storage/backups';
    }

    /**
     * Create a new backup and rotate slots: A <- B, B <- C, C <- new.
     */
    public function createRotatingBackup(int $companyId, int $userId, string $trigger = 'manual', ?string $ipAddress = null): array
    {
        $companyDir = $this->getCompanyBackupDir($companyId);
        if (!is_dir($companyDir) && !mkdir($companyDir, 0775, true) && !is_dir($companyDir)) {
            throw new RuntimeException('Unable to create backup directory.');
        }

        $payload = $this->buildSnapshotPayload($companyId, $userId, $trigger);
        $encoded = json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
        if ($encoded === false) {
            throw new RuntimeException('Failed to encode backup payload.');
        }

        $fileA = $this->slotPath($companyId, 'A');
        $fileB = $this->slotPath($companyId, 'B');
        $fileC = $this->slotPath($companyId, 'C');

        // Rotate: A <- B, B <- C, C <- new
        if (is_file($fileB)) {
            copy($fileB, $fileA);
        } elseif (is_file($fileA)) {
            // Keep A if B doesn't exist yet? No, on first 3 backups:
            // 1st: C = new
            // 2nd: B = C, C = new
            // 3rd: A = B, B = C, C = new
        }

        if (is_file($fileC)) {
            copy($fileC, $fileB);
        }

        $tmpFile = $fileC . '.tmp';
        if (file_put_contents($tmpFile, $encoded) === false) {
            throw new RuntimeException('Failed to write backup file.');
        }
        rename($tmpFile, $fileC);

        $this->auditService?->log(
            actorUserId: $userId,
            companyId: $companyId,
            plantId: null,
            action: 'backup.rotate',
            entityType: 'backup',
            entityId: null,
            beforeData: null,
            afterData: [
                'trigger' => $trigger,
                'slot' => 'C',
                'counts' => $payload['record_counts'],
            ],
            ipAddress: $ipAddress
        );

        return $this->getStatus($companyId);
    }

    public function getStatus(int $companyId): array
    {
        $slots = [];
        foreach (self::SLOTS as $slot) {
            $path = $this->slotPath($companyId, $slot);
            if (is_file($path)) {
                $raw = file_get_contents($path);
                $decoded = is_string($raw) ? json_decode($raw, true) : null;
                $slots[$slot] = [
                    'slot' => $slot,
                    'exists' => true,
                    'filename' => basename($path),
                    'size_bytes' => filesize($path) ?: 0,
                    'created_at' => $decoded['created_at'] ?? date('c', filemtime($path) ?: time()),
                    'trigger' => $decoded['trigger'] ?? 'unknown',
                    'record_counts' => $decoded['record_counts'] ?? [],
                ];
            } else {
                $slots[$slot] = [
                    'slot' => $slot,
                    'exists' => false,
                    'filename' => "backup_{$slot}.json",
                    'size_bytes' => 0,
                    'created_at' => null,
                    'trigger' => null,
                    'record_counts' => [],
                ];
            }
        }

        return [
            'company_id' => $companyId,
            'rotation_order' => 'A <- B <- C <- new',
            'slots' => $slots,
            'last_backup_at' => $slots['C']['created_at'],
        ];
    }

    public function getSlotFilePath(int $companyId, string $slot): ?string
    {
        $upper = strtoupper($slot);
        if (!in_array($upper, self::SLOTS, true)) {
            return null;
        }
        $path = $this->slotPath($companyId, $upper);
        return is_file($path) ? $path : null;
    }

    private function getCompanyBackupDir(int $companyId): string
    {
        return $this->backupDir . '/company_' . $companyId;
    }

    private function slotPath(int $companyId, string $slot): string
    {
        return $this->getCompanyBackupDir($companyId) . "/backup_{$slot}.json";
    }

    private function buildSnapshotPayload(int $companyId, int $userId, string $trigger): array
    {
        $tables = [
            'customers',
            'suppliers',
            'products',
            'quotations',
            'bookings',
            'dispatches',
            'invoices',
            'payments',
            'employees',
            'company_settings',
        ];

        $data = [];
        $counts = [];
        $pdo = $this->connection->pdo();

        foreach ($tables as $table) {
            try {
                $stmt = $pdo->prepare("SELECT * FROM `{$table}` WHERE company_id = :company_id");
                $stmt->execute(['company_id' => $companyId]);
                $rows = $stmt->fetchAll(\PDO::FETCH_ASSOC);
                $data[$table] = $rows;
                $counts[$table] = count($rows);
            } catch (\Throwable) {
                // Table may not exist or may not have company_id in some setups; skip safely
                $counts[$table] = 0;
            }
        }

        return [
            'version' => '1.0',
            'company_id' => $companyId,
            'created_by' => $userId,
            'trigger' => $trigger,
            'created_at' => gmdate('c'),
            'record_counts' => $counts,
            'data' => $data,
        ];
    }
}
