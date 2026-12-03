<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Database\Connection;
use App\Exceptions\ApiException;
use App\Http\Request;
use App\Http\Response;
use App\Repositories\OperationsRepository;
use App\Services\AuditService;
use App\Validators\OperationsValidator;
use PDO;

final class VehicleController
{
    public function __construct(
        private readonly Connection $connection,
        private readonly OperationsRepository $ops,
        private readonly OperationsValidator $validator,
        private readonly AuditService $audit
    ) {
    }

    public function index(Request $request): void
    {
        $rows = $this->ops->listVehicles((int) $request->context->companyId, (int) $request->context->plantId);
        Response::json($rows, 200, $request->requestId);
    }

    public function store(Request $request): void
    {
        $ctx = $request->context;
        $data = $this->validator->validateVehicle($request->body);

        $created = $this->connection->transaction(function (PDO $pdo) use ($ctx, $data): array {
            $stmt = $pdo->prepare(
                'INSERT INTO vehicles (company_id, plant_id, registration_no, ownership_type, vehicle_type, default_tare_kg, capacity_kg, is_active)
                 VALUES (:cid, :pid, :reg, :own, :vtype, :tare, :cap, :act)'
            );
            $stmt->execute([
                ':cid' => $ctx->companyId,
                ':pid' => $ctx->plantId,
                ':reg' => $data['registration_no'],
                ':own' => $data['ownership_type'],
                ':vtype' => $data['vehicle_type'],
                ':tare' => $data['default_tare_kg'],
                ':cap' => $data['capacity_kg'],
                ':act' => $data['is_active'],
            ]);
            $id = (int) $pdo->lastInsertId();
            $row = $pdo->query("SELECT * FROM vehicles WHERE id = {$id}")->fetch() ?: [];
            $this->audit->record($pdo, $ctx->companyId, $ctx->plantId, $ctx->userId, 'VEHICLE_CREATE', 'vehicle', $id, null, $row);
            return $row;
        });

        Response::json($created, 201, $request->requestId);
    }

    public function update(Request $request): void
    {
        $ctx = $request->context;
        $id = (int) $request->param('id', '0');
        $data = $this->validator->validateVehicle($request->body);

        $stmt = $this->connection->getPdo()->prepare('SELECT * FROM vehicles WHERE id = :id AND company_id = :cid LIMIT 1');
        $stmt->execute([':id' => $id, ':cid' => $ctx->companyId]);
        $before = $stmt->fetch();
        if ($before === false) {
            throw new ApiException('NOT_FOUND', 'Vehicle not found.', 404);
        }

        $this->connection->getPdo()->prepare(
            'UPDATE vehicles SET registration_no = :reg, ownership_type = :own, vehicle_type = :vtype, default_tare_kg = :tare, capacity_kg = :cap, is_active = :act WHERE id = :id AND company_id = :cid'
        )->execute([
            ':reg' => $data['registration_no'],
            ':own' => $data['ownership_type'],
            ':vtype' => $data['vehicle_type'],
            ':tare' => $data['default_tare_kg'],
            ':cap' => $data['capacity_kg'],
            ':act' => $data['is_active'],
            ':id' => $id,
            ':cid' => $ctx->companyId,
        ]);

        $stmt->execute([':id' => $id, ':cid' => $ctx->companyId]);
        Response::json($stmt->fetch() ?: [], 200, $request->requestId);
    }
}
