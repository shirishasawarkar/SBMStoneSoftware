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

final class DriverController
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
        $rows = $this->ops->listDrivers((int) $request->context->companyId, (int) $request->context->plantId);
        Response::json($rows, 200, $request->requestId);
    }

    public function store(Request $request): void
    {
        $ctx = $request->context;
        $data = $this->validator->validateDriver($request->body);

        $created = $this->connection->transaction(function (PDO $pdo) use ($ctx, $data): array {
            $stmt = $pdo->prepare(
                'INSERT INTO drivers (company_id, plant_id, full_name, phone, license_no, license_expiry, is_active)
                 VALUES (:cid, :pid, :name, :phone, :lic, :exp, :act)'
            );
            $stmt->execute([
                ':cid' => $ctx->companyId,
                ':pid' => $ctx->plantId,
                ':name' => $data['full_name'],
                ':phone' => $data['phone'],
                ':lic' => $data['license_no'],
                ':exp' => $data['license_expiry'],
                ':act' => $data['is_active'],
            ]);
            $id = (int) $pdo->lastInsertId();
            $row = $pdo->query("SELECT * FROM drivers WHERE id = {$id}")->fetch() ?: [];
            $this->audit->record($pdo, $ctx->companyId, $ctx->plantId, $ctx->userId, 'DRIVER_CREATE', 'driver', $id, null, $row);
            return $row;
        });

        Response::json($created, 201, $request->requestId);
    }

    public function update(Request $request): void
    {
        $ctx = $request->context;
        $id = (int) $request->param('id', '0');
        $data = $this->validator->validateDriver($request->body);

        $stmt = $this->connection->getPdo()->prepare('SELECT * FROM drivers WHERE id = :id AND company_id = :cid LIMIT 1');
        $stmt->execute([':id' => $id, ':cid' => $ctx->companyId]);
        if ($stmt->fetch() === false) {
            throw new ApiException('NOT_FOUND', 'Driver not found.', 404);
        }

        $this->connection->getPdo()->prepare(
            'UPDATE drivers SET full_name = :name, phone = :phone, license_no = :lic, license_expiry = :exp, is_active = :act WHERE id = :id AND company_id = :cid'
        )->execute([
            ':name' => $data['full_name'],
            ':phone' => $data['phone'],
            ':lic' => $data['license_no'],
            ':exp' => $data['license_expiry'],
            ':act' => $data['is_active'],
            ':id' => $id,
            ':cid' => $ctx->companyId,
        ]);

        $stmt->execute([':id' => $id, ':cid' => $ctx->companyId]);
        Response::json($stmt->fetch() ?: [], 200, $request->requestId);
    }
}
