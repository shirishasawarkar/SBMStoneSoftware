<?php

declare(strict_types=1);

namespace App\Services;

use App\Database\Connection;
use App\Exceptions\ApiException;
use App\Exceptions\ValidationException;
use App\Http\RequestContext;
use App\Repositories\OperationsRepository;
use PDO;

/**
 * Enforces weighbridge two-pass math (net = gross - tare, tare > 0) and audit logging.
 */
final class WeighbridgeService
{
    public function __construct(
        private readonly Connection $connection,
        private readonly OperationsRepository $ops,
        private readonly AuditService $audit
    ) {
    }

    /** @param array<string, mixed> $data @return array<string, mixed> */
    public function createEntry(RequestContext $context, array $data): array
    {
        $companyId = (int) $context->companyId;
        $plantId = (int) $context->plantId;
        $gross = $data['gross_weight_kg'];
        $tare = $data['tare_weight_kg'];

        $net = null;
        $status = $tare !== null && $gross !== null ? 'COMPLETED' : ($tare !== null ? 'TARE_ONLY' : 'GROSS_ONLY');
        if ($status === 'COMPLETED') {
            $net = $this->computeAndValidateNet((int) $gross, (int) $tare);
        }

        return $this->connection->transaction(function (PDO $pdo) use ($context, $companyId, $plantId, $data, $gross, $tare, $net, $status): array {
            $seq = (int) $pdo->query("SELECT COUNT(*) FROM weighbridge_entries WHERE company_id = {$companyId}")->fetchColumn() + 1;
            $ticketNo = sprintf('WB-%s-%04d', date('ym'), $seq);

            $stmt = $pdo->prepare(
                'INSERT INTO weighbridge_entries
                 (company_id, plant_id, ticket_no, direction, vehicle_id, vehicle_no_snapshot, driver_id, gross_weight_kg, tare_weight_kg, net_weight_kg, gross_at, tare_at, operator_user_id, status)
                 VALUES (:cid, :pid, :tno, :dir, :vid, :vno, :did, :gross, :tare, :net, :gat, :tat, :op, :st)'
            );
            $now = date('Y-m-d H:i:s');
            $stmt->execute([
                ':cid' => $companyId,
                ':pid' => $plantId,
                ':tno' => $ticketNo,
                ':dir' => $data['direction'],
                ':vid' => $data['vehicle_id'],
                ':vno' => $data['vehicle_no_snapshot'],
                ':did' => $data['driver_id'],
                ':gross' => $gross,
                ':tare' => $tare,
                ':net' => $net,
                ':gat' => $gross !== null ? $now : null,
                ':tat' => $tare !== null ? $now : null,
                ':op' => $context->userId,
                ':st' => $status,
            ]);
            $id = (int) $pdo->lastInsertId();
            $created = $this->ops->findWeighbridgeEntry($id, $companyId, $plantId) ?? [];
            $this->audit->record($pdo, $companyId, $plantId, $context->userId, 'WEIGHBRIDGE_CREATE', 'weighbridge_entry', $id, null, $created);
            return $created;
        });
    }

    /** @param array{gross_weight_kg: ?int, tare_weight_kg: ?int} $input @return array<string, mixed> */
    public function completeEntry(RequestContext $context, int $id, array $input): array
    {
        $companyId = (int) $context->companyId;
        $plantId = (int) $context->plantId;

        return $this->connection->transaction(function (PDO $pdo) use ($context, $companyId, $plantId, $id, $input): array {
            $stmt = $pdo->prepare('SELECT * FROM weighbridge_entries WHERE id = :id AND company_id = :cid AND plant_id = :pid FOR UPDATE');
            $stmt->execute([':id' => $id, ':cid' => $companyId, ':pid' => $plantId]);
            $before = $stmt->fetch();
            if ($before === false) {
                throw new ApiException('NOT_FOUND', 'Weighbridge entry not found.', 404);
            }
            if ($before['status'] === 'VOID' || $before['status'] === 'COMPLETED') {
                throw new ApiException('CONFLICT', 'Weighbridge entry cannot be completed in its current status.', 409);
            }

            $gross = $input['gross_weight_kg'] ?? ($before['gross_weight_kg'] !== null ? (int) $before['gross_weight_kg'] : null);
            $tare = $input['tare_weight_kg'] ?? ($before['tare_weight_kg'] !== null ? (int) $before['tare_weight_kg'] : null);

            if ($gross === null || $tare === null) {
                throw new ValidationException(['gross_weight_kg' => ['Both gross_weight_kg and tare_weight_kg are required to complete.']]);
            }

            $net = $this->computeAndValidateNet($gross, $tare);
            $now = date('Y-m-d H:i:s');

            $pdo->prepare(
                'UPDATE weighbridge_entries
                 SET gross_weight_kg = :gross, tare_weight_kg = :tare, net_weight_kg = :net,
                     gross_at = COALESCE(gross_at, :gat), tare_at = COALESCE(tare_at, :tat), status = \'COMPLETED\'
                 WHERE id = :id'
            )->execute([
                ':gross' => $gross,
                ':tare' => $tare,
                ':net' => $net,
                ':gat' => $now,
                ':tat' => $now,
                ':id' => $id,
            ]);

            $after = $this->ops->findWeighbridgeEntry($id, $companyId, $plantId) ?? [];
            $this->audit->record($pdo, $companyId, $plantId, $context->userId, 'WEIGHBRIDGE_COMPLETE', 'weighbridge_entry', $id, $before, $after);
            return $after;
        });
    }

    /** @return array<string, mixed> */
    public function voidEntry(RequestContext $context, int $id, string $reason): array
    {
        if (trim($reason) === '') {
            throw new ValidationException(['reason' => ['Void reason is required.']]);
        }

        $companyId = (int) $context->companyId;
        $plantId = (int) $context->plantId;
        $before = $this->ops->findWeighbridgeEntry($id, $companyId, $plantId);
        if ($before === null) {
            throw new ApiException('NOT_FOUND', 'Weighbridge entry not found.', 404);
        }

        return $this->connection->transaction(function (PDO $pdo) use ($context, $companyId, $plantId, $id, $reason, $before): array {
            $pdo->prepare("UPDATE weighbridge_entries SET status = 'VOID', void_reason = :reason WHERE id = :id")
                ->execute([':reason' => trim($reason), ':id' => $id]);
            $after = $this->ops->findWeighbridgeEntry($id, $companyId, $plantId) ?? [];
            $this->audit->record($pdo, $companyId, $plantId, $context->userId, 'WEIGHBRIDGE_VOID', 'weighbridge_entry', $id, $before, $after);
            return $after;
        });
    }

    private function computeAndValidateNet(int $grossKg, int $tareKg): int
    {
        if ($tareKg <= 0) {
            throw new ValidationException(['tare_weight_kg' => ['Tare weight must be greater than zero.']]);
        }
        if ($grossKg < $tareKg) {
            throw new ValidationException(['gross_weight_kg' => ['Gross weight must be >= tare weight.']]);
        }
        return $grossKg - $tareKg;
    }
}
